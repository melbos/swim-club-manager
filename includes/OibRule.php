<?php
/**
 * Whether a member added by hand must have an OIB (Croatian personal ID number).
 *
 * Clubs in Croatia keep it required, which is the default. Clubs elsewhere can
 * switch it off in Settings, or a developer can use the swimclma_require_oib filter.
 * An OIB that is entered is always checked, whether it is required or not.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class OibRule {

    const OPTION = 'swimclma_require_oib';

    public static function required(): bool {
        /**
         * Filters whether a member added by hand must have an OIB.
         *
         * @param bool $required True when the Settings option is on (the default).
         */
        return (bool) apply_filters( 'swimclma_require_oib', '0' !== get_option( self::OPTION, '1' ) );
    }
}
