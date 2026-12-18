<?php
/**
 * uninstall.php
 *
 * @package SwimClub
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Wrapped in a function (rather than top-level script code) so that each
 * DROP TABLE's wp_cache_delete() call — flushing that table's cache-version
 * token, same mechanism as DB\Attendance/Fees/EquipmentOrders/CompetitionEntries
 * use elsewhere — is recognized by WordPress.DB.DirectDatabaseQuery.NoCaching as
 * being in the same scope as the query it follows; that sniff doesn't link
 * $wpdb/wp_cache_* calls together at top-level file scope the way it does
 * inside a function.
 */
function swim_club_manager_uninstall(): void {
    global $wpdb;

    // Drop custom tables, flushing each one's cache-version token so no
    // stale cached reads could resurface if the plugin were ever reinstalled
    // against a persistent object cache.
    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}swimclma_attendance" );
    wp_cache_delete( 'global', 'swimclma_attendance' );

    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}swimclma_membership_fees" );
    wp_cache_delete( 'v', 'swimclma_membership_fees' );

    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}swimclma_equipment_orders" );
    wp_cache_delete( 'v', 'swimclma_equipment_orders' );

    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}swimclma_competition_entries" );
    wp_cache_delete( 'v', 'swimclma_competition_entries' );

    // Remove options
    foreach ( [ 'swimclma_active_season','swimclma_seasons_synced','swimclma_club_name','swimclma_club_email','swimclma_currency','swimclma_version','swimclma_db_version','swimclma_membership_fee','swimclma_membership_fee_2nd_child','swimclma_membership_fee_3rd_child','swimclma_club_iban','swimclma_club_street','swimclma_club_city','swimclma_slip_due_day','swimclma_slip_months','swimclma_slips_from','swimclma_slips_run','swimclma_require_oib' ] as $opt ) {
        delete_option( $opt );
    }

    // Delete all custom post type posts + meta
    foreach ( [ 'swimclma_member', 'swimclma_group', 'swimclma_competition', 'swimclma_equipment' ] as $cpt ) {
        $ids = get_posts( [ 'post_type' => $cpt, 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'ids' ] );
        foreach ( $ids as $id ) {
            wp_delete_post( $id, true );
        }
    }

    // Remove custom roles
    remove_role( 'swimclma_admin' );
    remove_role( 'swimclma_trainer' );
    remove_role( 'swimclma_parent' );
}
swim_club_manager_uninstall();

