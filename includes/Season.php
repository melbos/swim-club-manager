<?php
/**
 * Season rules: which season a date belongs to, which one is active, and the
 * one-time repair of records from before 1.3.0.
 *
 * Deliberately a new file rather than methods on the existing Taxonomies\Season
 * or Activator classes: right after an update, OPcache may still serve the old
 * copy of an existing file, and calling a method it lacks would be fatal.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Season {

    /** Option holding the season choice: self::AUTO, or a fixed slug such as '2025-26'. */
    const OPTION = 'swimclma_active_season';
    const AUTO   = 'auto';

    /** First calendar month of a season — seasons run 1 September to 31 August. */
    const START_MONTH = 9;

    /** Oldest season offered in the dropdowns. */
    const FIRST_YEAR = 2001;

    /**
     * Season slug for the season starting in a given year, e.g. 2026 → '2026-27'.
     */
    public static function slug( int $start_year ): string {
        return sprintf( '%d-%02d', $start_year, ( $start_year + 1 ) % 100 );
    }

    /**
     * Season a calendar month belongs to, e.g. October 2026 → '2026-27'.
     */
    public static function for_month( int $year, int $month ): string {
        return self::slug( $month >= self::START_MONTH ? $year : $year - 1 );
    }

    /**
     * Season we are in today, in the site's timezone.
     */
    public static function current(): string {
        return self::for_month( (int) wp_date( 'Y' ), (int) wp_date( 'n' ) );
    }

    /**
     * Season the plugin works with: the one fixed in Settings, otherwise today's.
     */
    public static function active(): string {
        $season = (string) get_option( self::OPTION, self::AUTO );
        return self::is_valid( $season ) ? $season : self::current();
    }

    /**
     * Season before the given one, e.g. '2026-27' → '2025-26'.
     */
    public static function previous( string $season ): string {
        return self::slug( (int) substr( $season, 0, 4 ) - 1 );
    }

    /**
     * True for a well-formed slug whose second year follows the first.
     */
    public static function is_valid( string $season ): bool {
        return preg_match( '/^(\d{4})-\d{2}$/', $season, $m ) && self::slug( (int) $m[1] ) === $season;
    }

    /**
     * Every season from FIRST_YEAR up to and including the next one, so a club
     * can prepare groups before September.
     *
     * @return array<string, string> slug => name, e.g. '2026-27' => '2026/27'.
     */
    public static function all(): array {
        $seasons = [];
        $last    = (int) substr( self::current(), 0, 4 ) + 1;
        for ( $year = self::FIRST_YEAR; $year <= $last; $year++ ) {
            $slug             = self::slug( $year );
            $seasons[ $slug ] = str_replace( '-', '/', $slug );
        }
        return $seasons;
    }

    /**
     * One-time upgrade to 1.3.0. Up to 1.2.0 the active season was stuck on
     * 2025-26, so later records were filed under the wrong season. The correct
     * one follows from each record's own date, so nothing is lost or guessed.
     */
    public static function repair_records(): void {
        global $wpdb;

        $stuck = '2025-26';

        // There was no way to choose a season in Settings, so the old default means "not chosen".
        if ( get_option( self::OPTION, $stuck ) === $stuck ) {
            update_option( self::OPTION, self::AUTO );
        }

        // Membership fees: derive the season from each fee's own year and month.
        $table   = $wpdb->prefix . 'swimclma_membership_fees';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- one-time upgrade of a custom table; its cache is cleared below.
        $periods = $wpdb->get_results( $wpdb->prepare( 'SELECT DISTINCT year, month FROM %i', $table ) );
        foreach ( $periods as $period ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- see above.
            $wpdb->update(
                $table,
                [ 'season' => self::for_month( (int) $period->year, (int) $period->month ) ],
                [ 'year' => (int) $period->year, 'month' => (int) $period->month ],
                [ '%s' ],
                [ '%d', '%d' ]
            );
        }
        wp_cache_delete( 'v', DB\Fees::CACHE_GROUP );

        // Competitions: move only those filed under the stuck season that start after it ended.
        $competition_ids = get_posts( [
            'post_type'      => 'swimclma_competition',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'tax_query'      => [ [
                'taxonomy' => Taxonomies\Season::TAXONOMY,
                'field'    => 'slug',
                'terms'    => $stuck,
            ] ],
            'meta_query'     => [ [
                'key'     => '_swimclma_date_start',
                'value'   => '2026-09-01',
                'compare' => '>=',
                'type'    => 'DATE',
            ] ],
        ] );
        foreach ( $competition_ids as $competition_id ) {
            $date   = (string) get_post_meta( $competition_id, '_swimclma_date_start', true );
            $season = self::for_month( (int) substr( $date, 0, 4 ), (int) substr( $date, 5, 2 ) );
            $term   = get_term_by( 'slug', $season, Taxonomies\Season::TAXONOMY );
            if ( $term ) {
                wp_set_object_terms( $competition_id, [ $term->term_id ], Taxonomies\Season::TAXONOMY );
            }
        }
    }
}
