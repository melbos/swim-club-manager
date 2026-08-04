<?php
/**
 * Database helpers for the sc_equipment_orders table.
 *
 * @package SwimClub\DB
 */

namespace SwimClub\DB;

defined( 'ABSPATH' ) || exit;

class EquipmentOrders {

    const STATUSES = [ 'pending', 'delivered', 'closed', 'completed' ];

    // Members have this many days from the order date to pay before it auto-closes.
    const PAYMENT_WINDOW_DAYS = 7;

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'sc_equipment_orders';
    }

    /**
     * Return all equipment orders for a member, newest purchase first, joined
     * with the equipment item's title.
     *
     * @return array<int, array{id:int, equipment_id:int, equipment_title:string, quantity:int, purchase_date:string, price:string, notes:string, status:string}>
     */
    public static function get_for_member( int $member_id ): array {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT o.id, o.equipment_id, p.post_title AS equipment_title,
                    o.quantity, o.purchase_date, o.price, o.notes, o.status
             FROM %i o
             LEFT JOIN {$wpdb->posts} p ON p.ID = o.equipment_id
             WHERE o.member_id = %d
             ORDER BY o.purchase_date IS NULL, o.purchase_date DESC, o.id DESC",
            self::table(), $member_id
        ), ARRAY_A );

        return array_map( static function ( $row ) {
            $row['id']           = (int) $row['id'];
            $row['equipment_id'] = (int) $row['equipment_id'];
            $row['quantity']     = (int) $row['quantity'];
            return $row;
        }, $rows );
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

        if ( $status_filter ) {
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

        return array_map( static function ( $row ) {
            $row['id']           = (int) $row['id'];
            $row['member_id']    = (int) $row['member_id'];
            $row['equipment_id'] = (int) $row['equipment_id'];
            $row['quantity']     = (int) $row['quantity'];
            return $row;
        }, $rows );
    }

    public static function update_status( int $order_id, string $status ): bool {
        if ( ! in_array( $status, self::STATUSES, true ) ) {
            return false;
        }
        global $wpdb;
        return false !== $wpdb->update( self::table(), [ 'status' => $status ], [ 'id' => $order_id ], [ '%s' ], [ '%d' ] );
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

        return $inserted ? (int) $wpdb->insert_id : false;
    }

    public static function delete( int $order_id ): bool {
        global $wpdb;
        return (bool) $wpdb->delete( self::table(), [ 'id' => $order_id ], [ '%d' ] );
    }

    /**
     * Auto-close any order still 'pending' more than PAYMENT_WINDOW_DAYS after it was placed —
     * run daily via the sc_close_overdue_orders cron event.
     *
     * @return int Number of orders closed.
     */
    public static function close_overdue_pending(): int {
        global $wpdb;

        $cutoff = gmdate( 'Y-m-d H:i:s', strtotime( '-' . self::PAYMENT_WINDOW_DAYS . ' days', current_time( 'timestamp', true ) ) );

        return (int) $wpdb->query( $wpdb->prepare(
            "UPDATE %i SET status = 'closed' WHERE status = 'pending' AND created_at <= %s",
            self::table(), $cutoff
        ) );
    }
}