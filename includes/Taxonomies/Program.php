<?php
/**
 * Taxonomy: sc_program — Training programme classification.
 *
 * @package SwimClub\Taxonomies
 */

namespace SwimClub\Taxonomies;

defined( 'ABSPATH' ) || exit;

class Program {

    const TAXONOMY = 'sc_program';

    public function register(): void {
        register_taxonomy( self::TAXONOMY, [ 'sc_group', 'sc_member' ], [
            'labels'            => $this->labels(),
            'hierarchical'      => true,
            'public'            => false,
            'show_ui'           => true,
            'show_in_menu'      => false,
            'show_in_rest'      => true,
            'show_admin_column' => true,
            'rewrite'           => false,
            'capabilities'      => [
                'manage_terms' => 'manage_sc_groups',
                'edit_terms'   => 'manage_sc_groups',
                'delete_terms' => 'manage_sc_groups',
                'assign_terms' => 'manage_sc_members',
            ],
        ] );
    }

    private function labels(): array {
        return [
            'name'              => __( 'Programmes',           'sc-plugin' ),
            'singular_name'     => __( 'Programme',            'sc-plugin' ),
            'search_items'      => __( 'Search Programmes',    'sc-plugin' ),
            'all_items'         => __( 'All Programmes',       'sc-plugin' ),
            'parent_item'       => __( 'Parent Programme',     'sc-plugin' ),
            'parent_item_colon' => __( 'Parent Programme:',    'sc-plugin' ),
            'edit_item'         => __( 'Edit Programme',       'sc-plugin' ),
            'update_item'       => __( 'Update Programme',     'sc-plugin' ),
            'add_new_item'      => __( 'Add New Programme',    'sc-plugin' ),
            'new_item_name'     => __( 'New Programme Name',   'sc-plugin' ),
            'not_found'         => __( 'No programmes found.', 'sc-plugin' ),
        ];
    }
}