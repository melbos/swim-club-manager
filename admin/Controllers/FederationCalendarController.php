<?php
/**
 * Competitions → Federation calendar
 * (admin_post_swimclma_federation_fetch / admin_post_swimclma_federation_add).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

use SwimClub\FederationCalendar;

defined( 'ABSPATH' ) || exit;

class FederationCalendarController extends Controller {

    /** Message shown once after the redirect. */
    public static function notice_key(): string {
        return 'swimclma_federation_notice_' . get_current_user_id();
    }

    public function fetch(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_federation_nonce'] ?? '' ), 'swimclma_federation_fetch' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_competitions' );

        $count = FederationCalendar::fetch();
        $this->back( is_wp_error( $count )
            ? [ 'type' => 'error', 'text' => $count->get_error_message() ]
            : [ 'type' => 'success', 'text' => __( 'The federation\'s calendar was fetched.', 'swim-club-manager' ) ] );
    }

    public function add(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_federation_nonce'] ?? '' ), 'swimclma_federation_add' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_competitions' );

        $post_id = FederationCalendar::add( absint( $_POST['federation_id'] ?? 0 ) );
        $this->back( is_wp_error( $post_id )
            ? [ 'type' => 'error', 'text' => $post_id->get_error_message() ]
            /* translators: %s: competition name */
            : [ 'type' => 'success', 'text' => sprintf( __( '"%s" is in the club calendar. Add the place and the entry fee.', 'swim-club-manager' ), get_post_field( 'post_title', $post_id, 'raw' ) ), 'edit' => $post_id ] );
    }

    private function back( array $notice ): void {
        set_transient( self::notice_key(), $notice, 5 * MINUTE_IN_SECONDS );
        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-competitions&action=federation' ) );
        exit;
    }
}
