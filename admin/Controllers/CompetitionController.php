<?php
/**
 * Competition CRUD (admin_post_swimclma_save_competition / admin_post_swimclma_delete_competition).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class CompetitionController extends Controller {

    public function save(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_competition_nonce'] ?? '' ), 'swimclma_save_competition' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_competitions' );

        $competition_id = absint( $_POST['competition_id'] ?? 0 );
        $name           = sanitize_text_field( wp_unslash( $_POST['swimclma_name'] ?? '' ) );

        if ( ! $name ) {
            wp_die( esc_html__( 'Competition name is required.', 'swim-club-manager' ) );
        }

        $competition_id = $this->upsert_post( $competition_id, [
            'post_type'   => 'swimclma_competition',
            'post_title'  => $name,
            'post_status' => 'publish',
        ], __( 'Failed to save competition.', 'swim-club-manager' ) );

        $this->save_meta_fields( 'swimclma_competition_nonce', 'swimclma_save_competition', $competition_id, \SwimClub\PostTypes\Competition::META_FIELDS );

        $season_id = absint( $_POST['swimclma_season'] ?? 0 );
        wp_set_post_terms( $competition_id, $season_id ? [ $season_id ] : [], 'swimclma_season' );

        // Empty selection means "all categories" — no restriction.
        $age_category_ids = array_map( 'absint', (array) ( $_POST['swimclma_age_categories'] ?? [] ) );
        wp_set_post_terms( $competition_id, $age_category_ids, 'swimclma_age_category' );

        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-competitions&saved=1' ) );
        exit;
    }

    public function delete(): void {
        $this->delete_post_and_redirect(
            'swimclma_delete_competition_',
            'manage_swimclma_competitions',
            admin_url( 'admin.php?page=swimclma-competitions&deleted=1' )
        );
    }
}