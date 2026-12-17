<?php
/**
 * Database helpers for the swimclma_membership_fees table.
 *
 * @package SwimClub\DB
 */

namespace SwimClub\DB;

defined( 'ABSPATH' ) || exit;

class Fees {

    const STATUSES    = [ 'pending', 'paid', 'waived' ];
    const CACHE_GROUP  = 'swimclma_membership_fees';

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'swimclma_membership_fees';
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
     * Return all fee/payment records for a member, newest first.
     *
     * @return array<int, array{id:int, member_id:int, season:string, month:int, year:int, amount:string, paid_date:?string, status:string, reference:string}>
     */
    public static function get_for_member( int $member_id ): array {
        global $wpdb;

        $cache_key = "get_for_member_{$member_id}_v" . self::cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_membership_fees is a custom table with no WP_Query equivalent; result is cached above.
        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT * FROM %i WHERE member_id = %d ORDER BY year DESC, month DESC',
            self::table(), $member_id
        ), ARRAY_A );

        $result = array_map( static function ( $row ) {
            $row['id']        = (int) $row['id'];
            $row['member_id'] = (int) $row['member_id'];
            $row['month']     = (int) $row['month'];
            $row['year']      = (int) $row['year'];
            return $row;
        }, $rows );

        wp_cache_set( $cache_key, $result, self::CACHE_GROUP );
        return $result;
    }

    /**
     * Insert or update (by member_id + year + month) a fee/payment record.
     *
     * @param array{member_id:int, month:int, year:int, amount:string, paid_date:string, status:string, reference:string} $data
     */
    public static function save( array $data ): int|false {
        global $wpdb;

        $member_id = (int) $data['member_id'];
        $month     = (int) $data['month'];
        $year      = (int) $data['year'];
        $status    = in_array( $data['status'], self::STATUSES, true ) ? $data['status'] : 'pending';

        $row = [
            'member_id' => $member_id,
            'season'    => \SwimClub\Season::for_month( $year, $month ),
            'month'     => $month,
            'year'      => $year,
            'amount'    => '' !== $data['amount'] ? $data['amount'] : '0.00',
            'paid_date' => $data['paid_date'] ?: null,
            'status'    => $status,
            'reference' => $data['reference'] ?? '',
        ];

        $existing_id_cache_key = "existing_id_{$member_id}_{$year}_{$month}_v" . self::cache_version();
        $existing_id           = wp_cache_get( $existing_id_cache_key, self::CACHE_GROUP );
        if ( false === $existing_id ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_membership_fees is a custom table with no WP_Query equivalent; result is cached below.
            $existing_id = $wpdb->get_var( $wpdb->prepare(
                'SELECT id FROM %i WHERE member_id = %d AND year = %d AND month = %d',
                self::table(), $member_id, $year, $month
            ) );
            wp_cache_set( $existing_id_cache_key, $existing_id, self::CACHE_GROUP );
        }

        if ( $existing_id ) {
            $wpdb->update(
                self::table(), $row, [ 'id' => (int) $existing_id ],
                [ '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s' ], [ '%d' ]
            );
            wp_cache_delete( 'v', self::CACHE_GROUP );
            return (int) $existing_id;
        }

        $inserted = $wpdb->insert(
            self::table(), $row,
            [ '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s' ]
        );

        wp_cache_delete( 'v', self::CACHE_GROUP );
        return $inserted ? (int) $wpdb->insert_id : false;
    }

    public static function delete( int $id ): bool {
        global $wpdb;
        $deleted = (bool) $wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
        if ( $deleted ) {
            wp_cache_delete( 'v', self::CACHE_GROUP );
        }
        return $deleted;
    }

    /**
     * Return every fee record for a given calendar month, indexed by member_id —
     * used to check payment status for all members at once (e.g. on the Members list).
     *
     * @return array<int, array{id:int, member_id:int, season:string, month:int, year:int, amount:string, paid_date:?string, status:string, reference:string}>
     */
    public static function get_for_month( int $year, int $month ): array {
        global $wpdb;

        $cache_key = "get_for_month_{$year}_{$month}_v" . self::cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_membership_fees is a custom table with no WP_Query equivalent; result is cached below.
        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT * FROM %i WHERE year = %d AND month = %d',
            self::table(), $year, $month
        ), ARRAY_A );

        $indexed = [];
        foreach ( $rows as $row ) {
            $row['id']        = (int) $row['id'];
            $row['member_id'] = (int) $row['member_id'];
            $row['month']     = (int) $row['month'];
            $row['year']      = (int) $row['year'];
            $indexed[ $row['member_id'] ] = $row;
        }

        wp_cache_set( $cache_key, $indexed, self::CACHE_GROUP );
        return $indexed;
    }
}
