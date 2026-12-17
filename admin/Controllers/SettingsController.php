<?php
/**
 * Plugin settings (admin_post_swimclma_save_settings).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class SettingsController extends Controller {

    public function save(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_settings_nonce'] ?? '' ), 'swimclma_save_settings' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_options' );

        $orders_email = sanitize_email( wp_unslash( $_POST['swimclma_club_email'] ?? '' ) );
        update_option( 'swimclma_club_email', $orders_email );

        foreach ( [ 'swimclma_membership_fee', 'swimclma_membership_fee_2nd_child', 'swimclma_membership_fee_3rd_child' ] as $key ) {
            update_option( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ) );
        }

        $season = sanitize_key( wp_unslash( $_POST['swimclma_active_season'] ?? '' ) );
        update_option(
            \SwimClub\Season::OPTION,
            \SwimClub\Season::is_valid( $season ) ? $season : \SwimClub\Season::AUTO
        );

        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-settings&saved=1' ) );
        exit;
    }
}