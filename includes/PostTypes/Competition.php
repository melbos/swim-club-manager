<?php
/**
 * Custom Post Type: swimclma_competition — Swimming competition.
 *
 * @package SwimClub\PostTypes
 */

namespace SwimClub\PostTypes;

defined( 'ABSPATH' ) || exit;

class Competition {

    const POST_TYPE = 'swimclma_competition';

    const META_FIELDS = [
        '_swimclma_date_start'  => 'sanitize_text_field',  // Y-m-d
        '_swimclma_date_end'    => 'sanitize_text_field',  // Y-m-d
        '_swimclma_location'    => 'sanitize_text_field',
        '_swimclma_city'        => 'sanitize_text_field',
        '_swimclma_type'        => 'sanitize_key',         // local|regional|national|international
        '_swimclma_organizer'   => 'sanitize_text_field',
        '_swimclma_notes'       => 'wp_kses_post',
        '_swimclma_obligation'  => 'sanitize_key',         // none|mandatory|club_funded
        '_swimclma_pool_length' => 'sanitize_key',         // 25|50
        '_swimclma_fee_full'    => 'sanitize_text_field',  // full entry fee (EUR) a competitor pays when applying
        '_swimclma_fee_reduced' => 'sanitize_text_field',  // reduced fee for club-funded (co-financed) meets
    ];

    // Obligation status, per PK Pula's calendar legend:
    // none         — optional, not required to attend
    // mandatory    — required for all eligible/registered competitors (calendar: yellow)
    // club_funded  — required meet whose qualifying results earn club co-financing (calendar: green)
    const OBLIGATIONS = [ 'none', 'mandatory', 'club_funded' ];

    // Swimming disciplines a member can be entered in at a competition.
    const DISCIPLINES = [
        '25m_free'          => '25m Freestyle',
        '25m_back'          => '25m Backstroke',
        '25m_breast'        => '25m Breaststroke',
        '25m_fly'           => '25m Butterfly',
        '50m_free'          => '50m Freestyle',
        '50m_back'          => '50m Backstroke',
        '50m_breast'        => '50m Breaststroke',
        '50m_fly'           => '50m Butterfly',
        '100m_free'         => '100m Freestyle',
        '100m_back'         => '100m Backstroke',
        '100m_breast'       => '100m Breaststroke',
        '100m_fly'          => '100m Butterfly',
        '200m_free'         => '200m Freestyle',
        '200m_back'         => '200m Backstroke',
        '200m_breast'       => '200m Breaststroke',
        '200m_fly'          => '200m Butterfly',
        '400m_free'         => '400m Freestyle',
        '800m_free'         => '800m Freestyle',
        '1500m_free'        => '1500m Freestyle',
        '100m_medley'       => '100m Individual Medley',
        '200m_medley'       => '200m Individual Medley',
        '400m_medley'       => '400m Individual Medley',
        '4x50m_relay'       => '4x50m Relay',
        '4x100m_relay'      => '4x100m Relay',
        '4x50m_free_relay'  => '4x50m Freestyle Relay',
        '4x100m_free_relay' => '4x100m Freestyle Relay',
    ];

    // Relay disciplines where each of the 4 legs may be swum in a different
    // stroke — the entry form additionally asks which leg and stroke a
    // member swam. (The freestyle-relay disciplines don't need this: every
    // leg is freestyle.)
    const RELAY_DISCIPLINES = [ '4x50m_relay', '4x100m_relay' ];

    // Strokes a member can be recorded as having swum on a relay leg.
    const RELAY_STROKES = [
        'free'   => 'Freestyle',
        'back'   => 'Backstroke',
        'breast' => 'Breaststroke',
        'fly'    => 'Butterfly',
    ];

    /**
     * The fee a member owes when applying to this competition — the reduced rate
     * for club-funded (co-financed) meets, otherwise the full entry fee.
     */
    public static function expected_entry_fee( int $competition_id ): string {
        $obligation = get_post_meta( $competition_id, '_swimclma_obligation', true );
        $key        = 'club_funded' === $obligation ? '_swimclma_fee_reduced' : '_swimclma_fee_full';
        return get_post_meta( $competition_id, $key, true );
    }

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
                'edit_posts'             => 'manage_swimclma_competitions',
                'edit_others_posts'      => 'manage_swimclma_competitions',
                'publish_posts'          => 'manage_swimclma_competitions',
                'read_private_posts'     => 'manage_swimclma_competitions',
                'delete_posts'           => 'manage_swimclma_competitions',
                'delete_private_posts'   => 'manage_swimclma_competitions',
                'delete_published_posts' => 'manage_swimclma_competitions',
                'delete_others_posts'    => 'manage_swimclma_competitions',
                'edit_private_posts'     => 'manage_swimclma_competitions',
                'edit_published_posts'   => 'manage_swimclma_competitions',
                'create_posts'           => 'manage_swimclma_competitions',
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
                'auth_callback'     => fn() => current_user_can( 'manage_swimclma_competitions' ),
            ] );
        }
    }

    private function labels(): array {
        return [
            'name'               => __( 'Competitions',              'swim-club-manager' ),
            'singular_name'      => __( 'Competition',               'swim-club-manager' ),
            'add_new'            => __( 'Add Competition',           'swim-club-manager' ),
            'add_new_item'       => __( 'Add New Competition',       'swim-club-manager' ),
            'edit_item'          => __( 'Edit Competition',          'swim-club-manager' ),
            'new_item'           => __( 'New Competition',           'swim-club-manager' ),
            'view_item'          => __( 'View Competition',          'swim-club-manager' ),
            'search_items'       => __( 'Search Competitions',       'swim-club-manager' ),
            'not_found'          => __( 'No competitions found.',    'swim-club-manager' ),
            'not_found_in_trash' => __( 'No competitions in trash.', 'swim-club-manager' ),
        ];
    }
}
