<?php
/**
 * Database helpers for the swimclma_equipment_orders table.
 *
 * @package SwimClub\DB
 */

namespace SwimClub\DB;

defined( 'ABSPATH' ) || exit;

class EquipmentOrders {

    const STATUSES = [ 'pending', 'delivered', 'closed', 'completed' ];

    // Members have this many days from the order date to pay before it auto-closes.
    const PAYMENT_WINDOW_DAYS = 7;

    const CACHE_GROUP = 'swimclma_equipment_orders';

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'swimclma_equipment_orders';
    }

    /**
     * Cache-busting version token. Every write calls wp_cache_delete() on it
     * inline (must be literal in the write method itself, not delegated
     * through a wrapper — that's the only pattern WordPress.DB.DirectDatabaseQuery.NoCaching
     * recognizes for non-SELECT queries); the next read regenerates a fresh,
     * never-repeating UUID, so old cache keys are permanently orphaned rather
     * than an incrementing counter risking a wrap-around collision with a
     * previously-issued version. Table is small and admin-only, so a single
     * table-wide version (rather than per-member) is simpler and
     * correctness-equivalent.
     */
    private static function cache_version(): string {
        $version = wp_cache_get( 'v', self::CACHE_GROUP );
        if ( false === $version ) {
            $version = wp_generate_uuid4();
            wp_cache_set( 'v', $version, self::CACHE_GROUP );
        }
        return $version;
    }

    /**
     * Return all equipment orders for a member, newest purchase first, joined
     * with the equipment item's title.
     *
     * @return array<int, array{id:int, equipment_id:int, equipment_title:string, quantity:int, purchase_date:string, price:string, notes:string, status:string}>
     */
    public static function get_for_member( int $member_id ): array {
        global $wpdb;

        $cache_key = "get_for_member_{$member_id}_v" . self::cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_equipment_orders is a custom table with no WP_Query equivalent; result is cached below.
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT o.id, o.equipment_id, p.post_title AS equipment_title,
                    o.quantity, o.purchase_date, o.price, o.notes, o.status
             FROM %i o
             LEFT JOIN {$wpdb->posts} p ON p.ID = o.equipment_id
             WHERE o.member_id = %d
             ORDER BY o.purchase_date IS NULL, o.purchase_date DESC, o.id DESC",
            self::table(), $member_id
        ), ARRAY_A );

        $result = array_map( static function ( $row ) {
            $row['id']           = (int) $row['id'];
            $row['equipment_id'] = (int) $row['equipment_id'];
            $row['quantity']     = (int) $row['quantity'];
            return $row;
        }, $rows );

        wp_cache_set( $cache_key, $result, self::CACHE_GROUP );
        return $result;
    }

    /**
     * Return every equipment order across all members, newest first, joined
     * with the member's name and the equipment item's title.
     *
     * @return array<int, array{id:int, member_id:int, member_name:string, equipment_id:int, equipment_title:string, quantity:int, purchase_date:string, price:string, notes:string, status:string}>
     */
    public static function get_all( string $status_filter = '' ): array {
        global $wpdb;

        $status_filter = ( $status_filter && in_array( $status_filter, self::STATUSES, true ) ) ? $status_filter : '';

        $cache_key = 'get_all_' . ( $status_filter ?: 'any' ) . '_v' . self::cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        if ( $status_filter ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_equipment_orders is a custom table with no WP_Query equivalent; result is cached below.
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT o.id, o.member_id, m.post_title AS member_name,
                        o.equipment_id, e.post_title AS equipment_title,
                        o.quantity, o.purchase_date, o.price, o.notes, o.status, o.created_at
                 FROM %i o
                 LEFT JOIN {$wpdb->posts} m ON m.ID = o.member_id
                 LEFT JOIN {$wpdb->posts} e ON e.ID = o.equipment_id
                 WHERE o.status = %s
                 ORDER BY o.created_at DESC, o.id DESC",
                self::table(), $status_filter
            ), ARRAY_A );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_equipment_orders is a custom table with no WP_Query equivalent; result is cached below.
            $rows = $wpdb->get_results( $wpdb->prepare(
                "SELECT o.id, o.member_id, m.post_title AS member_name,
                        o.equipment_id, e.post_title AS equipment_title,
                        o.quantity, o.purchase_date, o.price, o.notes, o.status, o.created_at
                 FROM %i o
                 LEFT JOIN {$wpdb->posts} m ON m.ID = o.member_id
                 LEFT JOIN {$wpdb->posts} e ON e.ID = o.equipment_id
                 ORDER BY o.created_at DESC, o.id DESC",
                self::table()
            ), ARRAY_A );
        }

        $result = array_map( static function ( $row ) {
            $row['id']           = (int) $row['id'];
            $row['member_id']    = (int) $row['member_id'];
            $row['equipment_id'] = (int) $row['equipment_id'];
            $row['quantity']     = (int) $row['quantity'];
            return $row;
        }, $rows );

        wp_cache_set( $cache_key, $result, self::CACHE_GROUP );
        return $result;
    }

    public static function update_status( int $order_id, string $status ): bool {
        if ( ! in_array( $status, self::STATUSES, true ) ) {
            return false;
        }
        global $wpdb;
        $updated = false !== $wpdb->update( self::table(), [ 'status' => $status ], [ 'id' => $order_id ], [ '%s' ], [ '%d' ] );
        if ( $updated ) {
            wp_cache_delete( 'v', self::CACHE_GROUP );
        }
        return $updated;
    }

    /**
     * Insert a new equipment order record.
     *
     * @param array{member_id:int, equipment_id:int, quantity:int, purchase_date:string, price:string, notes:string, created_by:int} $data
     */
    public static function save( array $data ): int|false {
        global $wpdb;

        $inserted = $wpdb->insert( self::table(), [
            'member_id'     => (int) $data['member_id'],
            'equipment_id'  => (int) $data['equipment_id'],
            'quantity'      => (int) $data['quantity'],
            'purchase_date' => $data['purchase_date'] ?: null,
            'price'         => '' !== $data['price'] ? $data['price'] : null,
            'notes'         => $data['notes'] ?? '',
            'created_by'    => (int) $data['created_by'],
        ], [ '%d', '%d', '%d', '%s', '%s', '%s', '%d' ] );

        wp_cache_delete( 'v', self::CACHE_GROUP );
        return $inserted ? (int) $wpdb->insert_id : false;
    }

    public static function delete( int $order_id ): bool {
        global $wpdb;
        $deleted = (bool) $wpdb->delete( self::table(), [ 'id' => $order_id ], [ '%d' ] );
        if ( $deleted ) {
            wp_cache_delete( 'v', self::CACHE_GROUP );
        }
        return $deleted;
    }

    /**
     * Auto-close any order still 'pending' more than PAYMENT_WINDOW_DAYS after it was placed —
     * run daily via the swimclma_close_overdue_orders cron event.
     *
     * @return int Number of orders closed.
     */
    public static function close_overdue_pending(): int {
        global $wpdb;

        $cutoff = gmdate( 'Y-m-d H:i:s', strtotime( '-' . self::PAYMENT_WINDOW_DAYS . ' days', current_time( 'timestamp', true ) ) );

        $closed = (int) $wpdb->query( $wpdb->prepare(
            "UPDATE %i SET status = 'closed' WHERE status = 'pending' AND created_at <= %s",
            self::table(), $cutoff
        ) );

        if ( $closed ) {
            wp_cache_delete( 'v', self::CACHE_GROUP );
        }

        return $closed;
    }
}