<?php
/**
 * Results from croswimspace.org on a member's Results tab
 * (admin_post_swimclma_croswim_fetch / admin_post_swimclma_croswim_forget).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

use SwimClub\Croswim;

defined( 'ABSPATH' ) || exit;

class CroswimController extends Controller {

    /** Message and swimmers to choose from, shown once after the redirect. */
    public static function notice_key( int $member_id ): string {
        return 'swimclma_croswim_' . get_current_user_id() . '_' . $member_id;
    }

    public function fetch(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_croswim_nonce'] ?? '' ), 'swimclma_croswim_fetch' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );
        $member_id = $this->member_or_die( absint( $_POST['member_id'] ?? 0 ) );

        $chosen = sanitize_text_field( wp_unslash( $_POST['croswim_id'] ?? '' ) );
        $linked = (string) get_post_meta( $member_id, Croswim::META_ID, true );
        $id     = $linked;
        $notice = [];

        if ( '' === $id ) {
            $found = Croswim::find( $member_id );
            if ( is_wp_error( $found ) ) {
                $notice = [ 'type' => 'error', 'text' => $found->get_error_message() ];
            } elseif ( ! $found ) {
                $notice = [ 'type' => 'warning', 'text' => __( 'No swimmer with this name and year of birth was found on croswimspace.org.', 'swim-club-manager' ) ];
            } else {
                $born  = (string) get_post_meta( $member_id, '_swimclma_date_of_birth', true );
                $exact = array_values( array_filter( $found, static fn( $s ) => $s['born'] === $born ) );

                if ( '' !== $chosen && in_array( $chosen, array_column( $found, 'id' ), true ) ) {
                    $id = $chosen;
                } elseif ( 1 === count( $found ) && $exact ) {
                    $id = $exact[0]['id'];
                } else {
                    // Not certain: the same name and year can belong to two children, so a person decides.
                    $notice = [ 'type' => 'warning', 'text' => __( 'The date of birth does not settle it. Choose the right swimmer:', 'swim-club-manager' ), 'found' => $found ];
                }
            }
        }

        if ( '' !== $id ) {
            $count  = Croswim::import( $member_id, $id );
            $notice = is_wp_error( $count )
                ? [ 'type' => 'error', 'text' => $count->get_error_message() ]
                /* translators: %d: number of competitions */
                : [ 'type' => 'success', 'text' => sprintf( _n( 'Results from %d competition fetched.', 'Results from %d competitions fetched.', $count, 'swim-club-manager' ), $count ) ];
        }

        $this->back( $member_id, $notice );
    }

    public function forget(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_croswim_nonce'] ?? '' ), 'swimclma_croswim_forget' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );
        $member_id = $this->member_or_die( absint( $_POST['member_id'] ?? 0 ) );

        Croswim::forget( $member_id );
        $this->back( $member_id, [ 'type' => 'success', 'text' => __( 'The fetched results were removed.', 'swim-club-manager' ) ] );
    }

    private function member_or_die( int $member_id ): int {
        if ( ! $member_id || 'swimclma_member' !== get_post_type( $member_id ) ) {
            wp_die( esc_html__( 'Invalid member.', 'swim-club-manager' ) );
        }
        return $member_id;
    }

    private function back( int $member_id, array $notice ): void {
        set_transient( self::notice_key( $member_id ), $notice, 5 * MINUTE_IN_SECONDS );
        wp_safe_redirect( admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=results" ) );
        exit;
    }
}
