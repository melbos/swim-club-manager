<?php
/**
 * Database helpers for the swimclma_attendance table.
 *
 * @package SwimClub\DB
 */

namespace SwimClub\DB;

defined( 'ABSPATH' ) || exit;

class Attendance {

    const CACHE_GROUP = 'swimclma_attendance';

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'swimclma_attendance';
    }

    /**
     * Whether any attendance has ever been logged — used by the dashboard's
     * setup checklist, not scoped to a member/group so it uses the table-wide
     * cache version.
     */
    public static function has_any(): bool {
        global $wpdb;

        $cache_key = 'has_any_v' . self::global_cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return (bool) $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached below.
        $result = (bool) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i LIMIT 1', self::table() ) );

        wp_cache_set( $cache_key, $result, self::CACHE_GROUP );
        return $result;
    }

    /**
     * Cache-busting version token for a member's attendance records. save()
     * calls wp_cache_delete() on it inline (must be literal in the write
     * method itself, not delegated through a wrapper — that's the only
     * pattern WordPress.DB.DirectDatabaseQuery.NoCaching recognizes for
     * non-SELECT queries); the next read regenerates a fresh, never-repeating
     * UUID, so old cache keys (Member::attendance_rate*(), get_for_member())
     * are permanently orphaned rather than an incrementing counter risking a
     * wrap-around collision with a previously-issued version.
     */
    public static function cache_version( int $member_id ): string {
        $version = wp_cache_get( $member_id, self::CACHE_GROUP );
        if ( false === $version ) {
            $version = wp_generate_uuid4();
            wp_cache_set( $member_id, $version, self::CACHE_GROUP );
        }
        return $version;
    }

    /**
     * Same as cache_version( $member_id ) above, but table-wide for this
     * class's own read methods (get(), recent_dates(), session_summary(),
     * has_any()) that aren't scoped to a single member.
     */
    private static function global_cache_version(): string {
        $version = wp_cache_get( 'global', self::CACHE_GROUP );
        if ( false === $version ) {
            $version = wp_generate_uuid4();
            wp_cache_set( 'global', $version, self::CACHE_GROUP );
        }
        return $version;
    }

    /**
     * Return attendance records for a group on a date, indexed by member_id.
     *
     * @return array<int, array{status: string, note: string}>
     */
    public static function get( int $group_id, string $date ): array {
        global $wpdb;

        $cache_key = "get_{$group_id}_{$date}_v" . self::global_cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached below.
        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT member_id, status, note FROM %i WHERE group_id = %d AND session_date = %s',
            self::table(), $group_id, $date
        ), ARRAY_A );

        $indexed = [];
        foreach ( $rows as $row ) {
            $indexed[ (int) $row['member_id'] ] = [
                'status' => $row['status'],
                'note'   => $row['note'],
            ];
        }

        wp_cache_set( $cache_key, $indexed, self::CACHE_GROUP );
        return $indexed;
    }

    /**
     * Upsert attendance records for a group session.
     *
     * @param array<int, array{status: string, note: string}> $entries
     */
    public static function save( int $group_id, string $date, array $entries, int $user_id ): void {
        global $wpdb;
        $table   = self::table();
        $allowed = [ 'present', 'absent', 'excused' ];

        foreach ( $entries as $member_id => $data ) {
            $status = in_array( $data['status'], $allowed, true ) ? $data['status'] : 'present';

            $wpdb->replace( $table, [
                'member_id'    => (int) $member_id,
                'group_id'     => $group_id,
                'session_date' => $date,
                'status'       => $status,
                'note'         => sanitize_text_field( $data['note'] ?? '' ),
                'created_by'   => $user_id,
            ], [ '%d', '%d', '%s', '%s', '%s', '%d' ] );

            wp_cache_delete( (int) $member_id, self::CACHE_GROUP );
        }

        wp_cache_delete( 'global', self::CACHE_GROUP );
    }

    /**
     * Return every attendance record for a member across all groups, newest
     * session first, joined with the group's title.
     *
     * @return array<int, array{session_date:string, status:string, note:string, group_id:int, group_name:?string}>
     */
    public static function get_for_member( int $member_id ): array {
        global $wpdb;

        $cache_key = "get_for_member_{$member_id}_v" . self::cache_version( $member_id );
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached below.
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT a.session_date, a.status, a.note, a.group_id, g.post_title AS group_name
             FROM %i a
             LEFT JOIN {$wpdb->posts} g ON g.ID = a.group_id
             WHERE a.member_id = %d
             ORDER BY a.session_date DESC",
            self::table(), $member_id
        ), ARRAY_A );

        $result = array_map( static function ( $row ) {
            $row['group_id'] = (int) $row['group_id'];
            return $row;
        }, $rows );

        wp_cache_set( $cache_key, $result, self::CACHE_GROUP );
        return $result;
    }

    /**
     * Return the most recent distinct session dates for a group.
     *
     * @return string[]
     */
    public static function recent_dates( int $group_id, int $limit = 10 ): array {
        global $wpdb;

        $cache_key = "recent_dates_{$group_id}_{$limit}_v" . self::global_cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached below.
        $result = $wpdb->get_col( $wpdb->prepare(
            'SELECT DISTINCT session_date FROM %i WHERE group_id = %d ORDER BY session_date DESC LIMIT %d',
            self::table(), $group_id, $limit
        ) );

        wp_cache_set( $cache_key, $result, self::CACHE_GROUP );
        return $result;
    }

    /**
     * Return a summary (totals per status) for a session.
     *
     * @return array{present: int, absent: int, excused: int}
     */
    public static function session_summary( int $group_id, string $date ): array {
        global $wpdb;

        $cache_key = "session_summary_{$group_id}_{$date}_v" . self::global_cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached below.
        $rows = $wpdb->get_results( $wpdb->prepare(
            'SELECT status, COUNT(*) AS cnt FROM %i WHERE group_id = %d AND session_date = %s GROUP BY status',
            self::table(), $group_id, $date
        ), ARRAY_A );

        $summary = [ 'present' => 0, 'absent' => 0, 'excused' => 0 ];
        foreach ( $rows as $row ) {
            if ( isset( $summary[ $row['status'] ] ) ) {
                $summary[ $row['status'] ] = (int) $row['cnt'];
            }
        }

        wp_cache_set( $cache_key, $summary, self::CACHE_GROUP );
        return $summary;
    }
}