/* ============================================================================
   uninstall.php
   ============================================================================

<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

global $wpdb;

// Drop custom tables
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sc_attendance" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sc_membership_fees" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sc_equipment_orders" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}sc_competition_entries" );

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

