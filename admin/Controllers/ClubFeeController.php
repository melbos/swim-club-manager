<?php
/**
 * Enrolment fee and competition entry fee slips, and the membership
 * application form: downloading a PDF (staff, or the member's own parent)
 * and sending it by email (staff).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

use SwimClub\ApplicationForm;
use SwimClub\ClubFees;
use SwimClub\PaymentSlip;
use SwimClub\Season;
use SwimClub\SlipMailer;
use SwimClub\PostTypes\Member;

defined( 'ABSPATH' ) || exit;

class ClubFeeController extends Controller {

    // ── Application form ──────────────────────────────────────────────────────

    public function application_pdf(): void {
        $member_id = $this->checked_member( 'swimclma_application_' );
        $this->send_pdf( ApplicationForm::pdf( $member_id ), ApplicationForm::file_name( $member_id ) );
    }

    public function application_send(): void {
        $member_id = $this->checked_member( 'swimclma_application_', true );
        $problem   = ClubFees::send_approval( $member_id );
        $this->done( $problem, admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&application_sent=1" ) );
    }

    // ── Enrolment fee ─────────────────────────────────────────────────────────

    public function enrolment_pdf(): void {
        $member_id = $this->checked_member( 'swimclma_enrolment_' );
        $season    = $this->season();
        if ( ! ClubFees::enrolment_due( $member_id, $season ) ) {
            wp_die( esc_html__( 'There is no payment slip for this record.', 'swim-club-manager' ) );
        }
        $slip = ClubFees::enrolment_slip( $member_id, $season );
        $this->send_pdf( PaymentSlip::pdf( $slip ), SlipMailer::file_name( $slip ) );
    }

    public function enrolment_send(): void {
        $member_id = $this->checked_member( 'swimclma_enrolment_', true );
        $problem   = ClubFees::send_enrolment( $member_id, $this->season() );
        $this->done( $problem, admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=fees&enrolment_sent=1" ) );
    }

    public function enrolment_status(): void {
        $member_id = $this->checked_member( 'swimclma_enrolment_', true );
        $status    = sanitize_key( wp_unslash( $_GET['status'] ?? '' ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in checked_member().
        ClubFees::set_enrolment( $member_id, $this->season(), $status );
        wp_safe_redirect( admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=fees&fee_saved=1" ) );
        exit;
    }

    public function enrolment_send_all(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['_wpnonce'] ?? '' ), 'swimclma_enrolment_all' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );
        $run = ClubFees::send_enrolment_to_all( $this->season( true ) );
        set_transient( 'swimclma_fee_run_' . get_current_user_id(), $run, 10 * MINUTE_IN_SECONDS );
        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-settings&fee_run=enrolment' ) );
        exit;
    }

    // ── Competition entry fee ─────────────────────────────────────────────────

    public function entry_pdf(): void {
        $member_id = $this->checked_member( 'swimclma_entry_slip_' );
        $entry     = $this->due_entry( $member_id );
        $slip      = PaymentSlip::competition( $entry );
        $this->send_pdf( PaymentSlip::pdf( $slip ), SlipMailer::file_name( $slip ) );
    }

    public function entry_send(): void {
        $member_id = $this->checked_member( 'swimclma_entry_slip_', true );
        $problem   = ClubFees::send_entry( $this->due_entry( $member_id ) );
        $this->done( $problem, admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=competitions&entry_slip_sent=1" ) );
    }

    public function competition_send(): void {
        $competition_id = absint( $_GET['id'] ?? 0 );
        if ( ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_competition_slips_' . $competition_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );
        $run = ClubFees::send_competition( $competition_id );
        set_transient( 'swimclma_fee_run_' . get_current_user_id(), $run, 10 * MINUTE_IN_SECONDS );
        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-competitions&fee_run=competition' ) );
        exit;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * The member from the request, after the nonce ($prefix . member id) and
     * the permission: staff, or (unless $staff_only) the member's own parent.
     */
    private function checked_member( string $prefix, bool $staff_only = false ): int {
        $member_id = absint( $_GET['member_id'] ?? 0 );
        if ( ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), $prefix . $member_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        if ( Member::POST_TYPE !== get_post_type( $member_id ) ) {
            wp_die( esc_html__( 'Member not found.', 'swim-club-manager' ) );
        }
        $own = in_array( $member_id, Member::linked_member_ids( get_current_user_id() ), true );
        if ( ! current_user_can( 'manage_swimclma_members' ) && ( $staff_only || ! $own ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'swim-club-manager' ) );
        }
        return $member_id;
    }

    private function season( bool $post = false ): string {
        // phpcs:ignore WordPress.Security.NonceVerification -- every caller has checked a nonce first.
        $season = sanitize_key( wp_unslash( ( $post ? $_POST['season'] ?? '' : $_GET['season'] ?? '' ) ) );
        return Season::is_valid( $season ) ? $season : Season::active();
    }

    /** @return array<string,mixed> */
    private function due_entry( int $member_id ): array {
        $entry = ClubFees::entry( $member_id, absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in checked_member().
        if ( ! $entry || ! ClubFees::entry_due( $entry ) ) {
            wp_die( esc_html__( 'There is no payment slip for this record.', 'swim-club-manager' ) );
        }
        return $entry;
    }

    private function send_pdf( string $pdf, string $name ): void {
        nocache_headers();
        header( 'Content-Type: application/pdf' );
        header( 'Content-Disposition: inline; filename="' . $name . '"' );
        header( 'Content-Length: ' . strlen( $pdf ) );
        echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary PDF built by this plugin.
        exit;
    }

    private function done( string $problem, string $redirect ): void {
        if ( '' !== $problem ) {
            /* translators: %s: reason */
            wp_die( esc_html( sprintf( __( 'The email was not sent: %s.', 'swim-club-manager' ), $problem ) ), '', [ 'back_link' => true ] );
        }
        wp_safe_redirect( $redirect );
        exit;
    }
}
