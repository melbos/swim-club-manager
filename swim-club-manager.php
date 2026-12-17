<?php
/**
 * Plugin Name:       Swim Club Manager
 * Plugin URI:        https://github.com/melbos/sc-plugin
 * Description:       Member management, training attendance, groups & schedules, competition calendar, and club equipment catalog for swimming clubs.
 * Version:           1.3.3
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            melbos
 * Author URI:        https://github.com/melbos
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       swim-club-manager
 * Domain Path:       /languages
 *
 * @package SwimClub
 */

defined( 'ABSPATH' ) || exit;

// ─── Constants ───────────────────────────────────────────────────────────────

define( 'SWIM_CLUB_MANAGER_VERSION',     '1.3.3' );
define( 'SWIM_CLUB_MANAGER_PLUGIN_FILE', __FILE__ );
define( 'SWIM_CLUB_MANAGER_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'SWIM_CLUB_MANAGER_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );
define( 'SWIM_CLUB_MANAGER_PLUGIN_BASE', plugin_basename( __FILE__ ) );
define( 'SWIM_CLUB_MANAGER_DB_VERSION',  '1.0.4' );

// ─── Autoloader ──────────────────────────────────────────────────────────────

require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'vendor/autoload.php';

// ─── Activation / Deactivation / Uninstall ───────────────────────────────────
// Callbacks are only invoked once WordPress fires the (de)activation hook,
// by which point the Composer autoloader above has long been loaded —
// no explicit require needed.
register_activation_hook(
    SWIM_CLUB_MANAGER_PLUGIN_FILE,
    [ 'SwimClub\\Activator', 'activate' ]
);

register_deactivation_hook(
    SWIM_CLUB_MANAGER_PLUGIN_FILE,
    [ 'SwimClub\\Deactivator', 'deactivate' ]
);

// Cleanup handled by uninstall.php

// ─── Bootstrap ───────────────────────────────────────────────────────────────

/**
 * Returns the main plugin instance (singleton).
 *
 * @return SwimClub\Plugin
 */
function swim_club_manager(): SwimClub\Plugin {
    return SwimClub\Plugin::instance();
}

add_action( 'plugins_loaded', 'swim_club_manager' );