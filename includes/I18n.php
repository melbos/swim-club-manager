<?php
/**
 * Loads the plugin text domain for translations.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class I18n {

    public function load_plugin_textdomain(): void {
        load_plugin_textdomain(
            'swim-club-manager',
            false,
            dirname( plugin_basename( SC_PLUGIN_FILE ) ) . '/languages/'
        );
    }
}