<?php
/**
 * Runs on plugin deactivation.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Deactivator {

    public static function deactivate(): void {
        wp_clear_scheduled_hook( 'swimclma_close_overdue_orders' );
        wp_clear_scheduled_hook( 'swimclma_send_slips' );
        wp_clear_scheduled_hook( 'swimclma_croswim_sync' );
        flush_rewrite_rules();
    }
}
