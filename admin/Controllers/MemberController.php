<?php
/**
 * Member CRUD (admin_post_swimclma_save_member / admin_post_swimclma_delete_member).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class MemberController extends Controller {

    public function save(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_member_nonce'] ?? '' ), 'swimclma_save_member' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }

        $can_manage = current_user_can( 'manage_swimclma_members' );

        if ( ! $can_manage && ! current_user_can( 'view_swimclma_members' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'swim-club-manager' ) );
        }

        $member_id = absint( $_POST['member_id'] ?? 0 );

        // View-only (Parent) accounts may only update their own linked child's
        // personal info — never create a member or touch someone else's record.
        if ( ! $can_manage ) {
            $linked_ids = \SwimClub\PostTypes\Member::linked_member_ids( get_current_user_id() );
            if ( ! $member_id || ! in_array( $member_id, $linked_ids, true ) ) {
                wp_die( esc_html__( 'Insufficient permissions.', 'swim-club-manager' ) );
            }
        }

        $first_name = sanitize_text_field( wp_unslash( $_POST['_swimclma_first_name'] ?? '' ) );
        $last_name  = sanitize_text_field( wp_unslash( $_POST['_swimclma_last_name']  ?? '' ) );
        $name       = trim( $first_name . ' ' . $last_name );

        if ( ! $name ) {
            wp_die( esc_html__( 'First name and last name are required.', 'swim-club-manager' ) );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by Member::sanitize_oib() (digit-extraction has no built-in WPCS-recognized equivalent) and rejected below unless it matches the full OIB format. No effect on Plugin Check (it ignores ignore comments) — left as local-dev/documentation only.
        $oib = \SwimClub\PostTypes\Member::sanitize_oib( wp_unslash( $_POST['_swimclma_oib'] ?? '' ) );

        // The OIB may be left empty when the club does not require it (Settings), or for
        // someone who registered online or was imported and has no OIB yet. Once entered,
        // it can be changed but not removed.
        $oib_not_given_yet = '' === $oib
            && ( ! \SwimClub\OibRule::required() || ( $member_id
                && ( get_post_meta( $member_id, \SwimClub\Registration::META_DATE, true ) || get_post_meta( $member_id, \SwimClub\MemberImport::META_DATE, true ) ) ) )
            && ! ( $member_id && get_post_meta( $member_id, '_swimclma_oib', true ) );

        if ( ! $oib_not_given_yet && ! \SwimClub\PostTypes\Member::is_valid_oib( $oib ) ) {
            wp_die( esc_html__( 'A valid 11-digit OIB is required.', 'swim-club-manager' ) );
        }

        // Filtered out the current member in PHP rather than via 'exclude' (post__not_in)
        // -- OIB is meant to be unique, so this result set is always tiny (0-1 rows in
        // practice), and avoiding an exclusionary query param sidesteps
        // WPVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude.
        $oib_owner = $oib_not_given_yet ? [] : get_posts( [
            'post_type'      => 'swimclma_member',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'meta_key'       => '_swimclma_oib',
            'meta_value'     => $oib,
            'fields'         => 'ids',
        ] );
        if ( $member_id ) {
            $oib_owner = array_diff( $oib_owner, [ $member_id ] );
        }

        if ( $oib_owner ) {
            wp_die( esc_html__( 'This OIB is already assigned to another member.', 'swim-club-manager' ) );
        }

        $member_id = $this->upsert_post( $member_id, [
            'post_type'   => 'swimclma_member',
            'post_title'  => $name,
            'post_status' => 'publish',
        ], __( 'Failed to save member.', 'swim-club-manager' ) );

        // Handle photo upload (personal info — allowed for view-only accounts too).
        if ( ! empty( $_FILES['swimclma_photo']['name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            $photo_id = media_handle_upload( 'swimclma_photo', $member_id );
            if ( ! is_wp_error( $photo_id ) ) {
                update_post_meta( $member_id, '_swimclma_photo_id', $photo_id );
            }
        }

        // Handle pristupnica PDF upload — Club Details, staff-only.
        if ( $can_manage && ! empty( $_FILES['swimclma_pristupnica']['name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            $pdf_id = media_handle_upload( 'swimclma_pristupnica', $member_id );
            if ( ! is_wp_error( $pdf_id ) ) {
                update_post_meta( $member_id, '_swimclma_pristupnica_id', $pdf_id );
            }
        }

        $old_status = (string) get_post_meta( $member_id, '_swimclma_status', true );

        // Save scalar meta fields (file fields are handled above).
        $this->save_meta_fields(
            'swimclma_member_nonce',
            'swimclma_save_member',
            $member_id,
            \SwimClub\PostTypes\Member::META_FIELDS,
            function ( $key ) use ( $can_manage ) {
                // View-only accounts may only touch personal-info fields — skip
                // Club Details fields entirely so they're never cleared/overwritten.
                if ( ! $can_manage && ! in_array( $key, \SwimClub\PostTypes\Member::PERSONAL_FIELDS, true ) ) {
                    return true;
                }
                return in_array( $key, [ '_swimclma_photo_id', '_swimclma_pristupnica_id' ], true );
            },
            [
                // Checkboxes — absent from POST when unchecked.
                '_swimclma_is_contestant' => isset( $_POST['_swimclma_is_contestant'] ) ? 1 : 0,
                '_swimclma_hide_public'   => isset( $_POST['_swimclma_hide_public'] ) ? 1 : 0,
            ]
        );

        // If a matching Parent account already exists, link it automatically —
        // covers the case where the member's email was entered before the
        // Parent user account was created.
        \SwimClub\PostTypes\Member::auto_link_member_by_email(
            $member_id,
            get_post_meta( $member_id, '_swimclma_email', true )
        );

        // Approving an online registration sends the parent the application
        // form to sign, with the enrolment fee slip if the club charges one.
        $approved = '';
        if ( $can_manage && 'pending' === $old_status && 'active' === get_post_meta( $member_id, '_swimclma_status', true ) ) {
            $approved = '' === \SwimClub\ClubFees::send_approval( $member_id ) ? '&application_sent=1' : '&application_failed=1';
        }

        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-members&saved=1' . $approved ) );
        exit;
    }

    public function delete(): void {
        $this->delete_post_and_redirect(
            'swimclma_delete_member_',
            'manage_swimclma_members',
            admin_url( 'admin.php?page=swimclma-members&deleted=1' )
        );
    }
}