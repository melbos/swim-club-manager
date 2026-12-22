<?php
/**
 * Database helpers for the swimclma_competition_entries table — a member's consent to
 * compete, entry fee, disciplines entered, and results.
 *
 * @package SwimClub\DB
 */

namespace SwimClub\DB;

defined( 'ABSPATH' ) || exit;

class CompetitionEntries {

    const FEE_STATUSES  = [ 'pending', 'paid', 'waived' ];
    const POOL_LENGTHS  = [ '25', '50' ];
    const CACHE_GROUP   = 'swimclma_competition_entries';

    private static function table(): string {
        global $wpdb;
        return $wpdb->prefix . 'swimclma_competition_entries';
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
     * Return all competition entries for a member, newest competition first,
     * joined with the competition's title and date.
     *
     * @return array<int, array{id:int, member_id:int, competition_id:int, competition_title:string, competition_date:?string, pool_length:?string, consent:int, consent_date:?string, disciplines:array, results:array, fee_amount:string, fee_status:string, payment_date:?string, notes:string}>
     */
    public static function get_for_member( int $member_id ): array {
        global $wpdb;

        $cache_key = "get_for_member_{$member_id}_v" . self::cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_competition_entries is a custom table with no WP_Query equivalent; result is cached below.
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT e.*, p.post_title AS competition_title, pm.meta_value AS competition_date
             FROM %i e
             LEFT JOIN {$wpdb->posts} p ON p.ID = e.competition_id
             LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = e.competition_id AND pm.meta_key = '_swimclma_date_start'
             WHERE e.member_id = %d
             ORDER BY pm.meta_value DESC, e.id DESC",
            self::table(), $member_id
        ), ARRAY_A );

        $result = array_map( [ self::class, 'hydrate' ], $rows );

        wp_cache_set( $cache_key, $result, self::CACHE_GROUP );
        return $result;
    }

    /**
     * Return everyone entered for one competition, joined with its title and date.
     *
     * @return array<int, array<string,mixed>> Same shape as get_for_member().
     */
    public static function get_for_competition( int $competition_id ): array {
        global $wpdb;

        $cache_key = "get_for_competition_{$competition_id}_v" . self::cache_version();
        $cached    = wp_cache_get( $cache_key, self::CACHE_GROUP );
        if ( false !== $cached ) {
            return $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_competition_entries is a custom table with no WP_Query equivalent; result is cached below.
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT e.*, p.post_title AS competition_title, pm.meta_value AS competition_date
             FROM %i e
             LEFT JOIN {$wpdb->posts} p ON p.ID = e.competition_id
             LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = e.competition_id AND pm.meta_key = '_swimclma_date_start'
             WHERE e.competition_id = %d
             ORDER BY e.id",
            self::table(), $competition_id
        ), ARRAY_A );

        $result = array_map( [ self::class, 'hydrate' ], $rows );

        wp_cache_set( $cache_key, $result, self::CACHE_GROUP );
        return $result;
    }

    /**
     * Every competition the member swam, from all sources: the club's own
     * entries, croswimspace.org and imported results files, without doubles.
     *
     * @return array<int, array<string,mixed>> Same shape as get_for_member().
     */
    public static function swims( int $member_id ): array {
        $entries = self::get_for_member( $member_id );
        $entries = array_merge( $entries, \SwimClub\Croswim::as_entries( $member_id, $entries ) );
        return array_merge( $entries, \SwimClub\ResultsFile::as_entries( $member_id, $entries ) );
    }

    /**
     * Build a personal-bests matrix for a member: the best time per
     * (pool length, year, discipline), an all-time-best per pool length,
     * and a flat list of relay swims — a relay time belongs to the whole
     * team, not just this member's leg, so it doesn't fit the per-discipline
     * grid and is listed separately instead.
     *
     * @return array{
     *     pool_lengths: array<string, array{
     *         years: array<int, array{bests: array<string, array{time:string, seconds:?float, date:?string, competition:string, starts:int}>}>,
     *         all_time: array<string, array{time:string, seconds:?float, date:?string, competition:string, starts:int}>
     *     }>,
     *     relays: array<int, array{competition:string, date:?string, pool_length:?string, discipline:string, leg:string, stroke:string, time:string}>
     * }
     */
    public static function get_personal_bests( int $member_id ): array {
        $entries = self::swims( $member_id );

        $pool_lengths = [];
        foreach ( self::POOL_LENGTHS as $pl ) {
            $pool_lengths[ $pl ] = [ 'years' => [], 'all_time' => [] ];
        }

        $relays = [];

        foreach ( $entries as $entry ) {
            $pool_length = $entry['pool_length'];
            if ( ! in_array( $pool_length, self::POOL_LENGTHS, true ) ) {
                continue; // No pool length recorded for this entry — can't place it in either matrix.
            }

            $date = $entry['competition_date'];
            $year = $date ? (int) substr( $date, 0, 4 ) : 0;

            foreach ( $entry['disciplines'] as $slug ) {
                $result = $entry['results'][ $slug ] ?? null;

                if ( str_contains( $slug, '_relay' ) ) {
                    $time   = is_array( $result ) ? ( $result['time'] ?? '' )   : (string) ( $result ?? '' );
                    $leg    = is_array( $result ) ? ( $result['leg'] ?? '' )    : '';
                    $stroke = is_array( $result ) ? ( $result['stroke'] ?? '' ) : '';

                    if ( '' === $time ) {
                        continue;
                    }

                    $relays[] = [
                        'competition' => $entry['competition_title'],
                        'date'        => $date,
                        'pool_length' => $pool_length,
                        'discipline'  => $slug,
                        'leg'         => $leg,
                        'stroke'      => $stroke,
                        'time'        => $time,
                    ];
                    continue;
                }

                $time = is_array( $result ) ? ( $result['time'] ?? '' ) : (string) ( $result ?? '' );
                if ( '' === $time ) {
                    continue;
                }

                $candidate = [
                    'time'        => $time,
                    'seconds'     => self::time_to_seconds( $time ),
                    'date'        => $date,
                    'competition' => $entry['competition_title'],
                ];

                if ( $year ) {
                    if ( ! isset( $pool_lengths[ $pool_length ]['years'][ $year ]['bests'][ $slug ] ) ) {
                        $pool_lengths[ $pool_length ]['years'][ $year ]['bests'][ $slug ] = array_merge( $candidate, [ 'starts' => 0 ] );
                    }
                    ++$pool_lengths[ $pool_length ]['years'][ $year ]['bests'][ $slug ]['starts'];
                    self::keep_if_better( $pool_lengths[ $pool_length ]['years'][ $year ]['bests'][ $slug ], $candidate );
                }

                if ( ! isset( $pool_lengths[ $pool_length ]['all_time'][ $slug ] ) ) {
                    $pool_lengths[ $pool_length ]['all_time'][ $slug ] = array_merge( $candidate, [ 'starts' => 0 ] );
                }
                ++$pool_lengths[ $pool_length ]['all_time'][ $slug ]['starts'];
                self::keep_if_better( $pool_lengths[ $pool_length ]['all_time'][ $slug ], $candidate );
            }
        }

        foreach ( $pool_lengths as &$pl_data ) {
            krsort( $pl_data['years'] ); // Most recent year first.
        }
        unset( $pl_data );

        usort( $relays, fn( $a, $b ) => strcmp( (string) $b['date'], (string) $a['date'] ) );

        return [ 'pool_lengths' => $pool_lengths, 'relays' => $relays ];
    }

    /**
     * Replace $best with $candidate in place if the candidate is faster —
     * preferring any parseable time over one that couldn't be parsed, and
     * among unparseable times keeping the most recent.
     */
    private static function keep_if_better( array &$best, array $candidate ): void {
        $best_parses = null !== $best['seconds'];
        $cand_parses = null !== $candidate['seconds'];

        $replace = false;
        if ( $cand_parses && ( ! $best_parses || $candidate['seconds'] < $best['seconds'] ) ) {
            $replace = true;
        } elseif ( ! $cand_parses && ! $best_parses ) {
            $replace = strcmp( (string) $candidate['date'], (string) $best['date'] ) > 0;
        }

        if ( $replace ) {
            $starts           = $best['starts'];
            $best             = $candidate;
            $best['starts']   = $starts;
        }
    }

    /**
     * Parse a free-text result time ("1:02.34", "62.34", "1:02,3", …) into
     * seconds for ranking. Returns null if the text doesn't match a
     * recognisable time format — such entries are still displayed, just not
     * compared against others.
     */
    public static function time_to_seconds( string $time ): ?float {
        $time = trim( str_replace( ',', '.', $time ) );
        if ( '' === $time || ! preg_match( '/^(?:(\d+):)?(\d{1,2}(?:\.\d+)?)$/', $time, $m ) ) {
            return null;
        }
        $minutes = ( isset( $m[1] ) && '' !== $m[1] ) ? (float) $m[1] : 0.0;
        return $minutes * 60 + (float) $m[2];
    }

    /**
     * Insert or update (by member_id + competition_id) a competition entry.
     *
     * @param array{member_id:int, competition_id:int, pool_length:string, consent:int, consent_date:string, disciplines:array, results:array, fee_amount:string, fee_status:string, payment_date:string, notes:string} $data
     */
    public static function save( array $data ): int|false {
        global $wpdb;

        $member_id      = (int) $data['member_id'];
        $competition_id = (int) $data['competition_id'];
        $fee_status     = in_array( $data['fee_status'], self::FEE_STATUSES, true ) ? $data['fee_status'] : 'pending';
        $pool_length    = in_array( $data['pool_length'] ?? '', self::POOL_LENGTHS, true ) ? $data['pool_length'] : null;

        $row = [
            'member_id'      => $member_id,
            'competition_id' => $competition_id,
            'pool_length'    => $pool_length,
            // 1 = coming, 2 = the parent said "not coming" (ParentAccount), 0 = no answer.
            'consent'        => in_array( (int) ( $data['consent'] ?? 0 ), [ 0, 1, 2 ], true ) ? (int) $data['consent'] : 0,
            'consent_date'   => $data['consent_date'] ?: null,
            'disciplines'    => wp_json_encode( array_values( $data['disciplines'] ?? [] ) ),
            'results'        => wp_json_encode( (object) ( $data['results'] ?? [] ) ),
            'fee_amount'     => '' !== $data['fee_amount'] ? $data['fee_amount'] : null,
            'fee_status'     => $fee_status,
            'payment_date'   => $data['payment_date'] ?: null,
            'notes'          => $data['notes'] ?? '',
        ];

        $existing_id_cache_key = "existing_id_{$member_id}_{$competition_id}_v" . self::cache_version();
        $existing_id           = wp_cache_get( $existing_id_cache_key, self::CACHE_GROUP );
        if ( false === $existing_id ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_competition_entries is a custom table with no WP_Query equivalent; result is cached below.
            $existing_id = $wpdb->get_var( $wpdb->prepare(
                'SELECT id FROM %i WHERE member_id = %d AND competition_id = %d',
                self::table(), $member_id, $competition_id
            ) );
            wp_cache_set( $existing_id_cache_key, $existing_id, self::CACHE_GROUP );
        }

        $formats = [ '%d', '%d', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ];

        if ( $existing_id ) {
            $wpdb->update( self::table(), $row, [ 'id' => (int) $existing_id ], $formats, [ '%d' ] );
            wp_cache_delete( 'v', self::CACHE_GROUP );
            return (int) $existing_id;
        }

        $row['created_by'] = (int) ( $data['created_by'] ?? 0 );
        $formats[]         = '%d';

        $inserted = $wpdb->insert( self::table(), $row, $formats );

        wp_cache_delete( 'v', self::CACHE_GROUP );
        return $inserted ? (int) $wpdb->insert_id : false;
    }

    /**
     * Record a parent's answer: 1 coming, 2 not coming. Dated today.
     */
    public static function set_consent( int $id, int $consent ): bool {
        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- custom table; the cache version is bumped below.
        $updated = false !== $wpdb->update(
            self::table(),
            [ 'consent' => in_array( $consent, [ 1, 2 ], true ) ? $consent : 0, 'consent_date' => wp_date( 'Y-m-d' ) ],
            [ 'id' => $id ],
            [ '%d', '%s' ],
            [ '%d' ]
        );
        wp_cache_delete( 'v', self::CACHE_GROUP );
        return $updated;
    }

    public static function delete( int $id ): bool {
        global $wpdb;
        $deleted = (bool) $wpdb->delete( self::table(), [ 'id' => $id ], [ '%d' ] );
        if ( $deleted ) {
            wp_cache_delete( 'v', self::CACHE_GROUP );
        }
        return $deleted;
    }

    private static function hydrate( array $row ): array {
        $row['id']             = (int) $row['id'];
        $row['member_id']      = (int) $row['member_id'];
        $row['competition_id'] = (int) $row['competition_id'];
        $row['consent']        = (int) $row['consent'];
        $row['disciplines']    = json_decode( (string) $row['disciplines'], true ) ?: [];
        $row['results']        = json_decode( (string) $row['results'], true ) ?: [];
        return $row;
    }
}
