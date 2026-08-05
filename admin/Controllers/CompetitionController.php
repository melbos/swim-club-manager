<?php
/**
 * Competition CRUD (admin_post_sc_save_competition / admin_post_sc_delete_competition).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class CompetitionController extends Controller {

    public function save(): void {
        $this->die_unless_verified( wp_verify_nonce( sanitize_key( $_POST['sc_competition_nonce'] ?? '' ), 'sc_save_competition' ) );
        $this->require_cap_or_die( 'manage_sc_competitions' );

        $competition_id = absint( $_POST['competition_id'] ?? 0 );
        $name           = sanitize_text_field( wp_unslash( $_POST['sc_name'] ?? '' ) );

        if ( ! $name ) {
            wp_die( esc_html__( 'Competition name is required.', 'swim-club-manager' ) );
        }

        $competition_id = $this->upsert_post( $competition_id, [
            'post_type'   => 'sc_competition',
            'post_title'  => $name,
            'post_status' => 'publish',
        ], __( 'Failed to save competition.', 'swim-club-manager' ) );

        $this->save_meta_fields( 'sc_competition_nonce', 'sc_save_competition', $competition_id, \SwimClub\PostTypes\Competition::META_FIELDS );

        $season_id = absint( $_POST['sc_season'] ?? 0 );
        wp_set_post_terms( $competition_id, $season_id ? [ $season_id ] : [], 'sc_season' );

        // Empty selection means "all categories" — no restriction.
        $age_category_ids = array_map( 'absint', (array) ( $_POST['sc_age_categories'] ?? [] ) );
        wp_set_post_terms( $competition_id, $age_category_ids, 'sc_age_category' );

        wp_safe_redirect( admin_url( 'admin.php?page=sc-competitions&saved=1' ) );
        exit;
    }

    public function delete(): void {
        $this->delete_post_and_redirect(
            'sc_delete_competition_',
            'manage_sc_competitions',
            admin_url( 'admin.php?page=sc-competitions&deleted=1' )
        );
    }
}