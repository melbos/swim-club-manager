<?php
/**
 * World Aquatics Points base times 2026, in seconds: pool => gender => event.
 *
 * Source: World Aquatics, "Points - Base times SCM and LCM 2026"
 * (worldaquatics.com/swimming/points). SCM valid 01.09.2026 - 31.08.2027,
 * LCM valid 01.01.2026 - 31.12.2026. Points = 1000 * (base / time)^3.
 * Update once a year when World Aquatics publishes new base times.
 *
 * @package SwimClub
 */

defined( 'ABSPATH' ) || exit;

return [
    '25' => [
        'm' => [
            '50m_free' => 19.90,
            '100m_free' => 44.84,
            '200m_free' => 98.61,
            '400m_free' => 212.25,
            '800m_free' => 440.46,
            '1500m_free' => 846.88,
            '50m_back' => 22.11,
            '100m_back' => 48.16,
            '200m_back' => 105.12,
            '50m_breast' => 24.95,
            '100m_breast' => 55.28,
            '200m_breast' => 119.52,
            '50m_fly' => 21.32,
            '100m_fly' => 47.68,
            '200m_fly' => 106.85,
            '100m_medley' => 49.28,
            '200m_medley' => 108.88,
            '400m_medley' => 234.81,
        ],
        'f' => [
            '50m_free' => 22.83,
            '100m_free' => 49.93,
            '200m_free' => 109.36,
            '400m_free' => 230.25,
            '800m_free' => 474.00,
            '1500m_free' => 908.24,
            '50m_back' => 25.23,
            '100m_back' => 54.02,
            '200m_back' => 117.33,
            '50m_breast' => 28.37,
            '100m_breast' => 62.36,
            '200m_breast' => 132.50,
            '50m_fly' => 23.72,
            '100m_fly' => 52.71,
            '200m_fly' => 119.32,
            '100m_medley' => 55.11,
            '200m_medley' => 121.63,
            '400m_medley' => 255.48,
        ],
    ],
    '50' => [
        'm' => [
            '50m_free' => 20.91,
            '100m_free' => 46.40,
            '200m_free' => 102.00,
            '400m_free' => 219.96,
            '800m_free' => 452.12,
            '1500m_free' => 870.67,
            '50m_back' => 23.55,
            '100m_back' => 51.60,
            '200m_back' => 111.92,
            '50m_breast' => 25.95,
            '100m_breast' => 56.88,
            '200m_breast' => 125.48,
            '50m_fly' => 22.27,
            '100m_fly' => 49.45,
            '200m_fly' => 110.34,
            '200m_medley' => 112.69,
            '400m_medley' => 242.50,
        ],
        'f' => [
            '50m_free' => 23.61,
            '100m_free' => 51.71,
            '200m_free' => 112.23,
            '400m_free' => 234.18,
            '800m_free' => 484.12,
            '1500m_free' => 920.48,
            '50m_back' => 26.86,
            '100m_back' => 57.13,
            '200m_back' => 123.14,
            '50m_breast' => 29.16,
            '100m_breast' => 64.13,
            '200m_breast' => 137.55,
            '50m_fly' => 24.43,
            '100m_fly' => 54.60,
            '200m_fly' => 121.81,
            '200m_medley' => 125.70,
            '400m_medley' => 263.65,
        ],
    ],
];
