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
    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sc_attendance" );
    wp_cache_delete( 'global', 'sc_attendance' );

    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sc_membership_fees" );
    wp_cache_delete( 'v', 'sc_membership_fees' );

    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sc_equipment_orders" );
    wp_cache_delete( 'v', 'sc_equipment_orders' );

    $wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sc_competition_entries" );
    wp_cache_delete( 'v', 'sc_competition_entries' );

    // Remove options
    foreach ( [ 'sc_active_season','sc_club_name','sc_club_email','sc_currency','sc_version','sc_db_version','sc_membership_fee','sc_membership_fee_2nd_child','sc_membership_fee_3rd_child' ] as $opt ) {
        delete_option( $opt );
    }

    // Delete all custom post type posts + meta
    foreach ( [ 'sc_member', 'sc_group', 'sc_competition', 'sc_equipment' ] as $cpt ) {
        $ids = get_posts( [ 'post_type' => $cpt, 'posts_per_page' => -1, 'post_status' => 'any', 'fields' => 'ids' ] );
        foreach ( $ids as $id ) {
            wp_delete_post( $id, true );
        }
    }

    // Remove custom roles
    remove_role( 'sc_admin' );
    remove_role( 'sc_trainer' );
    remove_role( 'sc_parent' );
}
swim_club_manager_uninstall();

