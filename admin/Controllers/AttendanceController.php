<?php
/**
 * Attendance CRUD (admin_post_swimclma_save_attendance).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class AttendanceController extends Controller {

    public function save(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_attendance_nonce'] ?? '' ), 'swimclma_save_attendance' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_attendance' );

        $group_id = absint( $_POST['group_id'] ?? 0 );
        $date     = sanitize_text_field( wp_unslash( $_POST['session_date'] ?? '' ) );

        if ( ! $group_id || ! $date || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
            wp_die( esc_html__( 'Invalid group or date.', 'swim-club-manager' ) );
        }

        $entries = [];
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each $data field is sanitized individually below; WPCS can't trace sanitization through a foreach destructure. No effect on Plugin Check (it ignores ignore comments) — left as documentation.
        foreach ( (array) wp_unslash( $_POST['att'] ?? [] ) as $member_id => $data ) {
            $entries[ absint( $member_id ) ] = [
                'status' => sanitize_key( $data['s'] ?? 'present' ),
                'note'   => sanitize_text_field( $data['n'] ?? '' ),
            ];
        }

        \SwimClub\DB\Attendance::save( $group_id, $date, $entries, get_current_user_id() );

        wp_safe_redirect( add_query_arg(
            [ 'page' => 'swimclma-attendance', 'group_id' => $group_id, 'date' => $date, 'saved' => '1' ],
            admin_url( 'admin.php' )
        ) );
        exit;
    }
}
