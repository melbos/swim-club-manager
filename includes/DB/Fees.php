<?php
/**
 * Database helpers for the sc_membership_fees table.
 *
 * @package SwimClub\DB
 */

namespace SwimClub\DB;

defined( 'ABSPATH' ) || exit;

class Fees {

    const STATUSES = [ 'pending', 'paid', 'waived' ];

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'sc_membership_fees';
    }

    /**
     * Return all fee/payment records for a member, newest first.
     *
     * @return array<int, array{id:int, member_id:int, season:string, month:int, year:int, amount:string, paid_date:?string, status:string, reference:string}>
     */
    public static function get_for_member( int $member_id ): array {
        global $wpdb;

        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT * FROM %i WHERE member_id = %d ORDER BY year DESC, month DESC',
            self::table(), $member_id
        ), ARRAY_A );

        return array_map( static function ( $row ) {
            $row['id']        = (int) $row['id'];
            $row['member_id'] = (int) $row['member_id'];
            $row['month']     = (int) $row['month'];
            $row['year']      = (int) $row['year'];
            return $row;
        }, $rows );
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
            'season'    => get_option( 'sc_active_season', '' ),
            'month'     => $month,
            'year'      => $year,
            'amount'    => '' !== $data['amount'] ? $data['amount'] : '0.00',
            'paid_date' => $data['paid_date'] ?: null,
            'status'    => $status,
            'reference' => $data['reference'] ?? '',
        ];

        $existing_id = $wpdb->get_var( $wpdb->prepare(
            'SELECT id FROM %i WHERE member_id = %d AND year = %d AND month = %d',
            self::table(), $member_id, $year, $month
        ) );

        if ( $existing_id ) {
            $wpdb->update(
                self::table(), $row, [ 'id' => (int) $existing_id ],
                [ '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s' ], [ '%d' ]
            );
            return (int) $existing_id;
        }

        $inserted = $wpdb->insert(
            self::table(), $row,
            [ '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s' ]
        );

        return $inserted ? (int) $wpdb->insert_id : false;
    }

    public static function delete( int $id ): bool {
        global $wpdb;
        return (bool) $wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
    }

    /**
     * Return every fee record for a given calendar month, indexed by member_id —
     * used to check payment status for all members at once (e.g. on the Members list).
     *
     * @return array<int, array{id:int, member_id:int, season:string, month:int, year:int, amount:string, paid_date:?string, status:string, reference:string}>
     */
    public static function get_for_month( int $year, int $month ): array {
        global $wpdb;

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
        return $indexed;
    }
}
