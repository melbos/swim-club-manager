<?php
/**
 * Translated names of swimming disciplines and strokes.
 *
 * Kept apart from PostTypes\Competition, whose constants can't be translated
 * and stay the list of valid keys. Adding methods to that existing class could
 * be fatal right after an update, while PHP still has the old file cached.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Disciplines {

    /** @return array<string,string> Discipline key => translated name. */
    public static function all(): array {
        return [
            '25m_free'          => __( '25m Freestyle', 'swim-club-manager' ),
            '25m_back'          => __( '25m Backstroke', 'swim-club-manager' ),
            '25m_breast'        => __( '25m Breaststroke', 'swim-club-manager' ),
            '25m_fly'           => __( '25m Butterfly', 'swim-club-manager' ),
            '50m_free'          => __( '50m Freestyle', 'swim-club-manager' ),
            '50m_back'          => __( '50m Backstroke', 'swim-club-manager' ),
            '50m_breast'        => __( '50m Breaststroke', 'swim-club-manager' ),
            '50m_fly'           => __( '50m Butterfly', 'swim-club-manager' ),
            '100m_free'         => __( '100m Freestyle', 'swim-club-manager' ),
            '100m_back'         => __( '100m Backstroke', 'swim-club-manager' ),
            '100m_breast'       => __( '100m Breaststroke', 'swim-club-manager' ),
            '100m_fly'          => __( '100m Butterfly', 'swim-club-manager' ),
            '200m_free'         => __( '200m Freestyle', 'swim-club-manager' ),
            '200m_back'         => __( '200m Backstroke', 'swim-club-manager' ),
            '200m_breast'       => __( '200m Breaststroke', 'swim-club-manager' ),
            '200m_fly'          => __( '200m Butterfly', 'swim-club-manager' ),
            '400m_free'         => __( '400m Freestyle', 'swim-club-manager' ),
            '800m_free'         => __( '800m Freestyle', 'swim-club-manager' ),
            '1500m_free'        => __( '1500m Freestyle', 'swim-club-manager' ),
            '100m_medley'       => __( '100m Individual Medley', 'swim-club-manager' ),
            '200m_medley'       => __( '200m Individual Medley', 'swim-club-manager' ),
            '400m_medley'       => __( '400m Individual Medley', 'swim-club-manager' ),
            '4x50m_relay'       => __( '4x50m Relay', 'swim-club-manager' ),
            '4x100m_relay'      => __( '4x100m Relay', 'swim-club-manager' ),
            '4x50m_free_relay'  => __( '4x50m Freestyle Relay', 'swim-club-manager' ),
            '4x100m_free_relay' => __( '4x100m Freestyle Relay', 'swim-club-manager' ),
        ];
    }

    /** @return array<string,string> Stroke key => translated name. */
    public static function strokes(): array {
        return [
            'free'   => __( 'Freestyle', 'swim-club-manager' ),
            'back'   => __( 'Backstroke', 'swim-club-manager' ),
            'breast' => __( 'Breaststroke', 'swim-club-manager' ),
            'fly'    => __( 'Butterfly', 'swim-club-manager' ),
        ];
    }
}
