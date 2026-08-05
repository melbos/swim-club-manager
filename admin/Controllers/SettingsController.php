<?php
/**
 * Plugin settings (admin_post_sc_save_settings).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class SettingsController extends Controller {

    public function save(): void {
        $this->die_unless_verified( wp_verify_nonce( sanitize_key( $_POST['sc_settings_nonce'] ?? '' ), 'sc_save_settings' ) );
        $this->require_cap_or_die( 'manage_options' );

        $orders_email = sanitize_email( wp_unslash( $_POST['sc_club_email'] ?? '' ) );
        update_option( 'sc_club_email', $orders_email );

        foreach ( [ 'sc_membership_fee', 'sc_membership_fee_2nd_child', 'sc_membership_fee_3rd_child' ] as $key ) {
            update_option( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ) );
        }

        wp_safe_redirect( admin_url( 'admin.php?page=sc-settings&saved=1' ) );
        exit;
    }
}