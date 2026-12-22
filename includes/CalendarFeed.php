<?php
/**
 * The competition calendar as an iCalendar feed, so parents can add it to the
 * calendar on their phone: https://example.com/?swimclma_ical=2026-27
 *
 * Only what the public calendar already shows goes in: name, dates and place.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class CalendarFeed {

    public const QUERY = 'swimclma_ical';

    public function register(): void {
        add_action( 'template_redirect', [ $this, 'serve' ], 1 );
    }

    public static function url( string $season = '' ): string {
        return add_query_arg( self::QUERY, $season ?: Season::active(), home_url( '/' ) );
    }

    public function serve(): void {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a public, read-only feed.
        if ( ! isset( $_GET[ self::QUERY ] ) ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $season = sanitize_key( wp_unslash( $_GET[ self::QUERY ] ) );
        if ( ! Season::is_valid( $season ) ) {
            $season = Season::active();
        }

        $club  = wp_specialchars_decode( get_option( 'swimclma_club_name' ) ?: get_bloginfo( 'name' ), ENT_QUOTES );
        $host  = (string) wp_parse_url( home_url(), PHP_URL_HOST );
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Swim Club Manager//' . $host . '//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:' . self::text( $club ),
        ];
        foreach ( get_posts( [
            'post_type'      => 'swimclma_competition',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'tax_query'      => [ [ 'taxonomy' => 'swimclma_season', 'field' => 'slug', 'terms' => $season ] ],
        ] ) as $comp ) {
            $start = (string) get_post_meta( $comp->ID, '_swimclma_date_start', true );
            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $start ) ) {
                continue;
            }
            $end   = (string) get_post_meta( $comp->ID, '_swimclma_date_end', true ) ?: $start;
            $place = array_filter( [ get_post_meta( $comp->ID, '_swimclma_location', true ), get_post_meta( $comp->ID, '_swimclma_city', true ) ] );
            $lines = array_merge( $lines, [
                'BEGIN:VEVENT',
                'UID:competition-' . $comp->ID . '@' . $host,
                'DTSTAMP:' . gmdate( 'Ymd\THis\Z', strtotime( $comp->post_modified_gmt . ' UTC' ) ),
                'DTSTART;VALUE=DATE:' . str_replace( '-', '', $start ),
                // An all-day event ends on the day after.
                'DTEND;VALUE=DATE:' . gmdate( 'Ymd', strtotime( max( $start, $end ) . ' +1 day' ) ),
                'SUMMARY:' . self::text( get_the_title( $comp ) ),
                $place ? 'LOCATION:' . self::text( implode( ', ', $place ) ) : '',
                'END:VEVENT',
            ] );
        }
        $lines[] = 'END:VCALENDAR';

        nocache_headers();
        header( 'Content-Type: text/calendar; charset=utf-8' );
        header( 'Content-Disposition: inline; filename="' . sanitize_file_name( $club . '-' . $season ) . '.ics"' );
        echo implode( "\r\n", array_map( [ self::class, 'fold' ], array_filter( $lines ) ) ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- text/calendar, escaped by text().
        exit;
    }

    private static function text( string $value ): string {
        $value = wp_strip_all_tags( wp_specialchars_decode( $value, ENT_QUOTES ) );
        return str_replace( [ '\\', ';', ',', "\r\n", "\n" ], [ '\\\\', '\\;', '\\,', '\\n', '\\n' ], $value );
    }

    /** Lines longer than 75 bytes continue on the next line after a space (RFC 5545). */
    private static function fold( string $line ): string {
        $out = '';
        while ( strlen( $line ) > 75 ) {
            $cut = 75;
            while ( $cut > 0 && ( ord( $line[ $cut ] ) & 0xC0 ) === 0x80 ) {
                --$cut; // Never split a UTF-8 character.
            }
            $out .= substr( $line, 0, $cut ) . "\r\n ";
            $line = substr( $line, $cut );
        }
        return $out . $line;
    }
}
