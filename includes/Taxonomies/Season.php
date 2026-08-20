<?php
/**
 * Taxonomy: swimclma_season — Season classification.
 *
 * @package SwimClub\Taxonomies
 */

namespace SwimClub\Taxonomies;

defined( 'ABSPATH' ) || exit;

class Season {

    const TAXONOMY = 'swimclma_season';

    public function register(): void {
        register_taxonomy( self::TAXONOMY, [ 'swimclma_group', 'swimclma_competition' ], [
            'labels'            => $this->labels(),
            'hierarchical'      => false,
            'public'            => false,
            'show_ui'           => true,
            'show_in_menu'      => false,
            'show_in_rest'      => true,
            'show_admin_column' => true,
            'rewrite'           => false,
            'capabilities'      => [
                'manage_terms' => 'manage_swimclma_settings',
                'edit_terms'   => 'manage_swimclma_settings',
                'delete_terms' => 'manage_swimclma_settings',
                'assign_terms' => 'manage_swimclma_groups',
            ],
        ] );
    }

    private function labels(): array {
        return [
            'name'          => __( 'Seasons',           'swim-club-manager' ),
            'singular_name' => __( 'Season',            'swim-club-manager' ),
            'search_items'  => __( 'Search Seasons',    'swim-club-manager' ),
            'all_items'     => __( 'All Seasons',       'swim-club-manager' ),
            'edit_item'     => __( 'Edit Season',       'swim-club-manager' ),
            'update_item'   => __( 'Update Season',     'swim-club-manager' ),
            'add_new_item'  => __( 'Add New Season',    'swim-club-manager' ),
            'new_item_name' => __( 'New Season Name',   'swim-club-manager' ),
            'not_found'     => __( 'No seasons found.', 'swim-club-manager' ),
        ];
    }
}