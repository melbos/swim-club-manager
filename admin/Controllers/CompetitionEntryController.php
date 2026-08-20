<?php
/**
 * Competition entry CRUD (admin_post_swimclma_save_competition_entry /
 * admin_post_swimclma_delete_competition_entry).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class CompetitionEntryController extends Controller {

    public function save(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_competition_entry_nonce'] ?? '' ), 'swimclma_save_competition_entry' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );

        $member_id      = absint( $_POST['member_id'] ?? 0 );
        $competition_id = absint( $_POST['competition_id'] ?? 0 );

        if ( ! $member_id || ! get_post( $member_id ) ) {
            wp_die( esc_html__( 'Invalid member.', 'swim-club-manager' ) );
        }
        if ( ! $competition_id || 'swimclma_competition' !== get_post_type( $competition_id ) ) {
            wp_die( esc_html__( 'Please choose a competition.', 'swim-club-manager' ) );
        }

        $disciplines = array_values( array_intersect(
            array_map( 'sanitize_key', (array) ( $_POST['disciplines'] ?? [] ) ),
            array_keys( \SwimClub\PostTypes\Competition::DISCIPLINES )
        ) );

        $results = [];
        foreach ( $disciplines as $slug ) {
            $time = sanitize_text_field( wp_unslash( $_POST['result_time'][ $slug ] ?? '' ) );

            if ( in_array( $slug, \SwimClub\PostTypes\Competition::RELAY_DISCIPLINES, true ) ) {
                $leg    = sanitize_key( wp_unslash( $_POST['relay_leg'][ $slug ] ?? '' ) );
                $stroke = sanitize_key( wp_unslash( $_POST['relay_stroke'][ $slug ] ?? '' ) );
                $leg    = in_array( $leg, [ '1', '2', '3', '4' ], true ) ? $leg : '';
                $stroke = isset( \SwimClub\PostTypes\Competition::RELAY_STROKES[ $stroke ] ) ? $stroke : '';

                if ( '' !== $time || '' !== $leg || '' !== $stroke ) {
                    $results[ $slug ] = [ 'time' => $time, 'leg' => $leg, 'stroke' => $stroke ];
                }
                continue;
            }

            if ( '' !== $time ) {
                $results[ $slug ] = $time;
            }
        }

        \SwimClub\DB\CompetitionEntries::save( [
            'member_id'      => $member_id,
            'competition_id' => $competition_id,
            'pool_length'    => sanitize_key( wp_unslash( $_POST['pool_length'] ?? '' ) ),
            'consent'        => ! empty( $_POST['consent'] ) ? 1 : 0,
            'consent_date'   => sanitize_text_field( wp_unslash( $_POST['consent_date'] ?? '' ) ),
            'disciplines'    => $disciplines,
            'results'        => $results,
            'fee_amount'     => sanitize_text_field( wp_unslash( $_POST['fee_amount'] ?? '' ) ),
            'fee_status'     => sanitize_key( wp_unslash( $_POST['fee_status'] ?? 'pending' ) ),
            'payment_date'   => sanitize_text_field( wp_unslash( $_POST['payment_date'] ?? '' ) ),
            'notes'          => sanitize_textarea_field( wp_unslash( $_POST['notes'] ?? '' ) ),
            'created_by'     => get_current_user_id(),
        ] );

        wp_safe_redirect( admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&entry_saved=1" ) );
        exit;
    }

    public function delete(): void {
        $entry_id  = absint( $_REQUEST['id'] ?? 0 );
        $member_id = absint( $_REQUEST['member_id'] ?? 0 );

        if ( ! $entry_id ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        if ( ! wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ?? '' ), 'swimclma_delete_competition_entry_' . $entry_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );

        \SwimClub\DB\CompetitionEntries::delete( $entry_id );

        wp_safe_redirect( admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&entry_deleted=1" ) );
        exit;
    }
}