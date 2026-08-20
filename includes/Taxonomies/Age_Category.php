<?php
/**
 * Taxonomy: swimclma_age_category — HPS age categories a competition is open to.
 *
 * @package SwimClub\Taxonomies
 */

namespace SwimClub\Taxonomies;

defined( 'ABSPATH' ) || exit;

class Age_Category {

    const TAXONOMY = 'swimclma_age_category';

    // Official HPS age categories (same age bands for both plivačice/plivači).
    // slug => [ name, min_age, max_age (null = no upper bound) ]
    const CATEGORIES = [
        'pocetnici'      => [ 'Početnici',      0,  10   ],
        'mladji-kadeti'  => [ 'Mlađi kadeti',   11, 12   ],
        'kadeti'         => [ 'Kadeti',         13, 14   ],
        'mladji-juniori' => [ 'Mlađi juniori',  15, 16   ],
        'juniori'        => [ 'Juniori',        17, 18   ],
        'mladji-seniori' => [ 'Mlađi seniori',  19, 20   ],
        'seniori'        => [ 'Seniori',        21, null ],
        'veterani'       => [ 'Veterani',       25, null ],
    ];

    public function register(): void {
        register_taxonomy( self::TAXONOMY, [ 'swimclma_competition' ], [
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
                'assign_terms' => 'manage_swimclma_competitions',
            ],
        ] );
    }

    private function labels(): array {
        return [
            'name'          => __( 'Age Categories',       'swim-club-manager' ),
            'singular_name' => __( 'Age Category',         'swim-club-manager' ),
            'search_items'  => __( 'Search Age Categories', 'swim-club-manager' ),
            'all_items'     => __( 'All Age Categories',    'swim-club-manager' ),
            'edit_item'     => __( 'Edit Age Category',     'swim-club-manager' ),
            'update_item'   => __( 'Update Age Category',   'swim-club-manager' ),
            'add_new_item'  => __( 'Add New Age Category',  'swim-club-manager' ),
            'new_item_name' => __( 'New Age Category Name', 'swim-club-manager' ),
            'not_found'     => __( 'No age categories found.', 'swim-club-manager' ),
        ];
    }
}
