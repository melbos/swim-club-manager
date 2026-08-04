<?php
/**
 * Taxonomy: sc_season — Season classification.
 *
 * @package SwimClub\Taxonomies
 */

namespace SwimClub\Taxonomies;

defined( 'ABSPATH' ) || exit;

class Season {

    const TAXONOMY = 'sc_season';

    public function register(): void {
        register_taxonomy( self::TAXONOMY, [ 'sc_group', 'sc_competition' ], [
            'labels'            => $this->labels(),
            'hierarchical'      => false,
            'public'            => false,
            'show_ui'           => true,
            'show_in_menu'      => false,
            'show_in_rest'      => true,
            'show_admin_column' => true,
            'rewrite'           => false,
            'capabilities'      => [
                'manage_terms' => 'manage_sc_settings',
                'edit_terms'   => 'manage_sc_settings',
                'delete_terms' => 'manage_sc_settings',
                'assign_terms' => 'manage_sc_groups',
            ],
        ] );
    }

    private function labels(): array {
        return [
            'name'          => __( 'Seasons',           'sc-plugin' ),
            'singular_name' => __( 'Season',            'sc-plugin' ),
            'search_items'  => __( 'Search Seasons',    'sc-plugin' ),
            'all_items'     => __( 'All Seasons',       'sc-plugin' ),
            'edit_item'     => __( 'Edit Season',       'sc-plugin' ),
            'update_item'   => __( 'Update Season',     'sc-plugin' ),
            'add_new_item'  => __( 'Add New Season',    'sc-plugin' ),
            'new_item_name' => __( 'New Season Name',   'sc-plugin' ),
            'not_found'     => __( 'No seasons found.', 'sc-plugin' ),
        ];
    }
}