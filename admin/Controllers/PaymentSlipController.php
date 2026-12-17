<?php
/**
 * Payment slip of one fee record: the PDF, for staff and the member's own
 * parent (admin_post_swimclma_slip_pdf), and sending it by email, for staff
 * (admin_post_swimclma_slip_send).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

use SwimClub\PaymentSlip;
use SwimClub\SlipMailer;

defined( 'ABSPATH' ) || exit;

class PaymentSlipController extends Controller {

    public function pdf(): void {
        $member_id = absint( $_GET['member_id'] ?? 0 );
        $fee_id    = absint( $_GET['id'] ?? 0 );
        if ( ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_slip_' . $fee_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        if ( ! current_user_can( 'manage_swimclma_members' )
            && ! in_array( $member_id, \SwimClub\PostTypes\Member::linked_member_ids( get_current_user_id() ), true ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'swim-club-manager' ) );
        }

        $slip = PaymentSlip::data( $this->pending_fee( $member_id, $fee_id ) );
        $pdf  = PaymentSlip::pdf( $slip );

        nocache_headers();
        header( 'Content-Type: application/pdf' );
        header( 'Content-Disposition: inline; filename="' . SlipMailer::file_name( $slip ) . '"' );
        header( 'Content-Length: ' . strlen( $pdf ) );
        echo $pdf; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- binary PDF built by this plugin.
        exit;
    }

    public function send(): void {
        $member_id = absint( $_GET['member_id'] ?? 0 );
        $fee_id    = absint( $_GET['id'] ?? 0 );
        if ( ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_slip_' . $fee_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );

        $problem = SlipMailer::send( $this->pending_fee( $member_id, $fee_id ) );
        if ( '' !== $problem ) {
            /* translators: %s: reason */
            wp_die( esc_html( sprintf( __( 'The payment slip was not sent: %s.', 'swim-club-manager' ), $problem ) ), '', [ 'back_link' => true ] );
        }

        wp_safe_redirect( admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=fees&slip_sent=1" ) );
        exit;
    }

    /** The record has to belong to the member that was checked above. @return array<string,mixed> */
    private function pending_fee( int $member_id, int $fee_id ): array {
        foreach ( \SwimClub\DB\Fees::get_for_member( $member_id ) as $fee ) {
            if ( $fee['id'] === $fee_id && 'pending' === $fee['status'] && (float) $fee['amount'] > 0 && PaymentSlip::is_ready() ) {
                return $fee;
            }
        }
        wp_die( esc_html__( 'There is no payment slip for this record.', 'swim-club-manager' ) );
    }
}
