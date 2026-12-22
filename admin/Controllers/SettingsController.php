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

        update_option( \SwimClub\OibRule::OPTION, empty( $_POST['swimclma_require_oib'] ) ? '0' : '1' );

        $orders_email = sanitize_email( wp_unslash( $_POST['swimclma_club_email'] ?? '' ) );
        update_option( 'swimclma_club_email', $orders_email );

        foreach ( [ 'swimclma_membership_fee', 'swimclma_membership_fee_2nd_child', 'swimclma_membership_fee_3rd_child' ] as $key ) {
            update_option( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ) );
        }

        foreach ( [ 'swimclma_club_name', 'swimclma_club_street', 'swimclma_club_city' ] as $key ) {
            update_option( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ?? '' ) ) );
        }
        $iban       = sanitize_text_field( wp_unslash( $_POST['swimclma_club_iban'] ?? '' ) );
        $valid_iban = \SwimClub\PaymentSlip::sanitize_iban( $iban );
        update_option( 'swimclma_club_iban', $valid_iban );
        $enrolment = str_replace( ',', '.', sanitize_text_field( wp_unslash( $_POST['swimclma_enrolment_fee'] ?? '' ) ) );
        update_option( \SwimClub\ClubFees::OPTION_ENROLMENT, is_numeric( $enrolment ) && (float) $enrolment > 0 ? number_format( (float) $enrolment, 2, '.', '' ) : '' );
        update_option( \SwimClub\ApplicationForm::OPTION_TEXT, sanitize_textarea_field( wp_unslash( $_POST['swimclma_application_text'] ?? '' ) ) );
        update_option( 'swimclma_slip_due_day', min( 28, max( 1, absint( $_POST['swimclma_slip_due_day'] ?? 15 ) ) ) );
        update_option(
            \SwimClub\SlipMailer::OPTION_MONTHS,
            array_values( array_intersect( range( 1, 12 ), array_map( 'absint', (array) wp_unslash( $_POST['swimclma_slip_months'] ?? [] ) ) ) )
        );
        $wants_slips = ! empty( $_POST['swimclma_send_slips'] );
        \SwimClub\SlipMailer::switch_to( $wants_slips && \SwimClub\PaymentSlip::is_ready() );

        $season = sanitize_key( wp_unslash( $_POST['swimclma_active_season'] ?? '' ) );
        update_option(
            \SwimClub\Season::OPTION,
            \SwimClub\Season::is_valid( $season ) ? $season : \SwimClub\Season::AUTO
        );

        \SwimClub\CroswimSync::switch_to( ! empty( $_POST['swimclma_croswim_auto'] ) );
        $norms = \SwimClub\Norms::parse( sanitize_textarea_field( wp_unslash( $_POST['swimclma_norms'] ?? '' ) ) );
        update_option( \SwimClub\Norms::OPTION, $norms['norms'], false );
        if ( $norms['errors'] ) {
            set_transient( 'swimclma_norm_errors_' . get_current_user_id(), $norms['errors'], 10 * MINUTE_IN_SECONDS );
        }

        $problem = '';
        if ( '' !== $iban && '' === $valid_iban ) {
            $problem = '&problem=iban';
        } elseif ( $wants_slips && ! \SwimClub\PaymentSlip::is_ready() ) {
            $problem = '&problem=slips';
        }
        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-settings&saved=1' . $problem ) );
        exit;
    }
}