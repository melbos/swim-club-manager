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
            'name'              => __( 'Programmes',           'swim-club-manager' ),
            'singular_name'     => __( 'Programme',            'swim-club-manager' ),
            'search_items'      => __( 'Search Programmes',    'swim-club-manager' ),
            'all_items'         => __( 'All Programmes',       'swim-club-manager' ),
            'parent_item'       => __( 'Parent Programme',     'swim-club-manager' ),
            'parent_item_colon' => __( 'Parent Programme:',    'swim-club-manager' ),
            'edit_item'         => __( 'Edit Programme',       'swim-club-manager' ),
            'update_item'       => __( 'Update Programme',     'swim-club-manager' ),
            'add_new_item'      => __( 'Add New Programme',    'swim-club-manager' ),
            'new_item_name'     => __( 'New Programme Name',   'swim-club-manager' ),
            'not_found'         => __( 'No programmes found.', 'swim-club-manager' ),
        ];
    }
}