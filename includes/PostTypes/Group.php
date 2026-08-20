<?php
/**
 * Custom Post Type: swimclma_group — Training group.
 *
 * @package SwimClub\PostTypes
 */

namespace SwimClub\PostTypes;

defined( 'ABSPATH' ) || exit;

class Group {

    const POST_TYPE = 'swimclma_group';

    /** Default groups seeded on activation (slug => display name). */
    const DEFAULT_GROUPS = [
        'obuka-neplivaca-2'   => 'OBUKA NEPLIVAČA 2',
        'obuka-neplivaca-4'   => 'OBUKA NEPLIVAČA 4',
        'obuka-neplivaca-5'   => 'OBUKA NEPLIVAČA 5',
        'obuka-neplivaca-6'   => 'OBUKA NEPLIVAČA 6',
        'obuka-neplivaca-7'   => 'OBUKA NEPLIVAČA 7',
        'skola-plivanja-1'    => 'ŠKOLA PLIVANJA 1',
        'skola-plivanja-2-mb' => 'ŠKOLA PLIVANJA 2 - MB',
        'skola-plivanja-3-mb' => 'ŠKOLA PLIVANJA 3 - MB',
        'skola-plivanja-4-mb' => 'ŠKOLA PLIVANJA 4 - MB',
        'skola-plivanja-5-mb' => 'ŠKOLA PLIVANJA 5 - MB',
        'nat-1'               => 'NAT 1',
        'nat-2'               => 'NAT 2',
        'nat-3'               => 'NAT 3',
        'nat-5'               => 'NAT 5',
    ];

    const META_FIELDS = [
        '_swimclma_trainer'    => 'sanitize_text_field',
        '_swimclma_days'       => 'sanitize_text_field',  // comma-separated: mon,tue,wed
        '_swimclma_time_start'     => 'sanitize_text_field',  // HH:MM
        '_swimclma_time_end'       => 'sanitize_text_field',  // HH:MM
        '_swimclma_time_sat_start' => 'sanitize_text_field',  // HH:MM — Saturday only
        '_swimclma_time_sat_end'   => 'sanitize_text_field',  // HH:MM — Saturday only
        '_swimclma_has_morning'       => 'absint',                // 0|1 — double training (morning + afternoon)
        '_swimclma_days_am'           => 'sanitize_text_field',  // comma-separated days for morning session
        '_swimclma_time_am_start'     => 'sanitize_text_field',  // HH:MM — morning session
        '_swimclma_time_am_end'       => 'sanitize_text_field',  // HH:MM — morning session
        '_swimclma_time_am_pm_start'  => 'sanitize_text_field',  // HH:MM — shorter afternoon on double-training days
        '_swimclma_time_am_pm_end'    => 'sanitize_text_field',  // HH:MM — shorter afternoon on double-training days
        '_swimclma_location'       => 'sanitize_text_field',
        '_swimclma_capacity'   => 'absint',
        '_swimclma_notes'      => 'wp_kses_post',
    ];

    public function register(): void {
        register_post_type( self::POST_TYPE, [
            'labels'       => $this->labels(),
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => false,
            'show_in_rest' => true,
            'supports'     => [ 'title' ],
            'rewrite'      => false,
            'capabilities' => [
                'edit_posts'             => 'manage_swimclma_groups',
                'edit_others_posts'      => 'manage_swimclma_groups',
                'publish_posts'          => 'manage_swimclma_groups',
                'read_private_posts'     => 'manage_swimclma_groups',
                'delete_posts'           => 'manage_swimclma_groups',
                'delete_private_posts'   => 'manage_swimclma_groups',
                'delete_published_posts' => 'manage_swimclma_groups',
                'delete_others_posts'    => 'manage_swimclma_groups',
                'edit_private_posts'     => 'manage_swimclma_groups',
                'edit_published_posts'   => 'manage_swimclma_groups',
                'create_posts'           => 'manage_swimclma_groups',
            ],
            'map_meta_cap' => true,
        ] );

        $this->register_meta();
    }

    private function register_meta(): void {
        foreach ( self::META_FIELDS as $key => $cb ) {
            register_post_meta( self::POST_TYPE, $key, [
                'single'            => true,
                'type'              => 'string',
                'show_in_rest'      => false,
                'sanitize_callback' => $cb,
                'auth_callback'     => fn() => current_user_can( 'manage_swimclma_groups' ),
            ] );
        }
    }

    private function labels(): array {
        return [
            'name'               => __( 'Groups',              'swim-club-manager' ),
            'singular_name'      => __( 'Group',               'swim-club-manager' ),
            'add_new'            => __( 'Add Group',           'swim-club-manager' ),
            'add_new_item'       => __( 'Add New Group',       'swim-club-manager' ),
            'edit_item'          => __( 'Edit Group',          'swim-club-manager' ),
            'new_item'           => __( 'New Group',           'swim-club-manager' ),
            'view_item'          => __( 'View Group',          'swim-club-manager' ),
            'search_items'       => __( 'Search Groups',       'swim-club-manager' ),
            'not_found'          => __( 'No groups found.',    'swim-club-manager' ),
            'not_found_in_trash' => __( 'No groups in trash.', 'swim-club-manager' ),
        ];
    }
}
