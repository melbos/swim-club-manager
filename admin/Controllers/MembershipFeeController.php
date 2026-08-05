<?php
/**
 * Membership fee CRUD (admin_post_sc_save_membership_fee /
 * admin_post_sc_delete_membership_fee).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class MembershipFeeController extends Controller {

    public function save(): void {
        $this->die_unless_verified( wp_verify_nonce( sanitize_key( $_POST['sc_membership_fee_nonce'] ?? '' ), 'sc_save_membership_fee' ) );
        $this->require_cap_or_die( 'manage_sc_members' );

        $member_id = absint( $_POST['member_id'] ?? 0 );
        $month     = absint( $_POST['month'] ?? 0 );
        $year      = absint( $_POST['year'] ?? 0 );

        if ( ! $member_id || ! get_post( $member_id ) || $month < 1 || $month > 12 || ! $year ) {
            wp_die( esc_html__( 'Invalid member, month, or year.', 'swim-club-manager' ) );
        }

        \SwimClub\DB\Fees::save( [
            'member_id' => $member_id,
            'month'     => $month,
            'year'      => $year,
            'amount'    => sanitize_text_field( wp_unslash( $_POST['amount'] ?? '' ) ),
            'paid_date' => sanitize_text_field( wp_unslash( $_POST['paid_date'] ?? '' ) ),
            'status'    => sanitize_key( wp_unslash( $_POST['status'] ?? 'pending' ) ),
            'reference' => sanitize_text_field( wp_unslash( $_POST['reference'] ?? '' ) ),
        ] );

        wp_safe_redirect( admin_url( "admin.php?page=sc-members&action=edit&id={$member_id}&fee_saved=1" ) );
        exit;
    }

    public function delete(): void {
        $fee_id    = absint( $_REQUEST['id'] ?? 0 );
        $member_id = absint( $_REQUEST['member_id'] ?? 0 );

        if ( ! $fee_id ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->die_unless_verified( wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ?? '' ), 'sc_delete_membership_fee_' . $fee_id ) );
        $this->require_cap_or_die( 'manage_sc_members' );

        \SwimClub\DB\Fees::delete( $fee_id );

        wp_safe_redirect( admin_url( "admin.php?page=sc-members&action=edit&id={$member_id}&fee_deleted=1" ) );
        exit;
    }
}