<?php
/**
 * The competition calendar of the Croatian Swimming Federation (HPS), from its
 * public page croswim.org/kalendar/<year>.
 *
 * Nothing is requested until a staff member presses the button in Competitions
 * → Federation calendar. The club then picks the meets it enters; each becomes
 * an ordinary competition that staff can edit.
 *
 * The federation publishes no API. The page carries its data as JSON, and
 * everything in it is checked here before use.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class FederationCalendar {

    const SITE  = 'https://www.croswim.org/kalendar/';
    const FILES = 'https://croswimspace.org/Sadrzaj/';

    /** The federation's number of the meet, on competitions added from its calendar. */
    const META_ID = '_swimclma_federation_id';

    /** Fetched calendar: [ 'fetched' => int, 'meets' => array ]. */
    const TRANSIENT = 'swimclma_federation_calendar';

    /** Kinds of competition the federation marks => our types. An ordinary meet has none. */
    private const TYPES = [
        'TRg' => 'regional',
        'THR' => 'national',
        'TW'  => 'international',
    ];

    /** The federation's age group codes, in lower case => our category slugs. */
    private const CATEGORIES = [
        'poc' => 'pocetnici',
        'poč' => 'pocetnici',
        'mlk' => 'mladji-kadeti',
        'kad' => 'kadeti',
        'mlj' => 'mladji-juniori',
        'jun' => 'juniori',
        'mls' => 'mladji-seniori',
        'sen' => 'seniori',
        'vet' => 'veterani',
    ];

    /** The calendar is Croatian, so it is offered on Croatian sites only. */
    public static function is_offered(): bool {
        return str_starts_with( get_locale(), 'hr' );
    }

    /** @return array{fetched:int, meets:array}|null What was fetched in the last day. */
    public static function stored(): ?array {
        $data = get_transient( self::TRANSIENT );
        return is_array( $data ) && isset( $data['meets'], $data['fetched'] ) ? $data : null;
    }

    /**
     * Fetch this year and the next. A failure leaves the stored calendar as it was.
     *
     * @return int|\WP_Error Number of meets.
     */
    public static function fetch(): int|\WP_Error {
        $year  = (int) wp_date( 'Y' );
        $meets = self::fetch_year( $year );
        if ( is_wp_error( $meets ) ) {
            return $meets;
        }
        $next = self::fetch_year( $year + 1 );
        if ( is_wp_error( $next ) ) {
            return $next;
        }
        $meets += $next;
        uasort( $meets, static fn( $a, $b ) => [ $a['start'], $a['name'] ] <=> [ $b['start'], $b['name'] ] );
        set_transient( self::TRANSIENT, [ 'fetched' => time(), 'meets' => $meets ], DAY_IN_SECONDS );
        return count( $meets );
    }

    /** @return array<int, array>|\WP_Error Meets by the federation's number. */
    private static function fetch_year( int $year ): array|\WP_Error {
        $response = wp_safe_remote_get( self::SITE . $year, [
            'timeout'             => 15,
            'limit_response_size' => 5 * MB_IN_BYTES,
            // WordPress would otherwise send this site's address.
            'user-agent'          => 'Swim Club Manager (WordPress plugin)',
        ] );
        if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
            return new \WP_Error( 'unavailable', __( 'croswim.org did not answer. Please try again later.', 'swim-club-manager' ) );
        }
        return self::parse( wp_remote_retrieve_body( $response ) );
    }

    /**
     * @return array<int, array{id:int, name:string, start:string, end:string, pool:string, type:string, categories:string[], groups:string, rules:string}>|\WP_Error
     */
    public static function parse( string $html ): array|\WP_Error {
        $data = preg_match( '~<script id="__NEXT_DATA__"[^>]*>(.*?)</script>~s', $html, $m ) ? json_decode( $m[1], true ) : null;
        $rows = is_array( $data ) ? ( $data['props']['pageProps']['calendar'] ?? null ) : null;
        if ( ! is_array( $rows ) ) {
            return self::unreadable();
        }

        $meets = [];
        foreach ( $rows as $row ) {
            $meet = is_array( $row ) ? self::meet( $row ) : null;
            if ( $meet ) {
                $meets[ $meet['id'] ] = $meet;
            }
        }
        // Rows were there but none could be read: say so, instead of showing an empty calendar.
        return $rows && ! $meets ? self::unreadable() : $meets;
    }

    /** One row, or null when it has no number, name or date. */
    private static function meet( array $row ): ?array {
        $text  = static fn( string $key ): string => is_scalar( $row[ $key ] ?? null ) ? sanitize_text_field( (string) $row[ $key ] ) : '';
        $id    = absint( $text( 'id' ) );
        $name  = $text( 'name' );
        $start = self::date( $text( 'dateFrom' ) );
        if ( ! $id || '' === $name || '' === $start ) {
            return null;
        }
        $end = self::date( $text( 'dateTo' ) );

        $codes = array_filter( array_map( $text, [ 'ageGroup1', 'ageGroup2', 'ageGroup3', 'ageGroup4' ] ), 'strlen' );
        $slugs = array_map( static fn( $code ) => self::CATEGORIES[ mb_strtolower( $code ) ] ?? '', $codes );
        // "Svi" or a code we don't know: no restriction, so that nobody is left out by mistake.
        $slugs = in_array( '', $slugs, true ) ? [] : array_values( array_unique( $slugs ) );

        $pool = $text( 'poolLength' );
        $file = $text( 'postLinksUrl' );

        return [
            'id'         => $id,
            'name'       => $name,
            'start'      => $start,
            'end'        => $end > $start ? $end : $start,
            'pool'       => in_array( $pool, [ '25', '50' ], true ) ? $pool : '',
            'type'       => self::TYPES[ $text( 'competitionType' ) ] ?? '',
            'categories' => $slugs,
            'groups'     => $text( 'ageGroupText' ),
            'rules'      => preg_match( '~^Rezultati/[^/?#\\\\]+\.pdf$~i', $file ) ? self::FILES . 'Rezultati/' . rawurlencode( substr( $file, 10 ) ) : '',
        ];
    }

    private static function date( string $value ): string {
        return preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $value, $m ) && checkdate( (int) $m[2], (int) $m[3], (int) $m[1] ) ? $m[0] : '';
    }

    private static function unreadable(): \WP_Error {
        return new \WP_Error( 'unreadable', __( 'The federation\'s calendar could not be read, so nothing was changed. Its page may have changed.', 'swim-club-manager' ) );
    }

    /** @return array<int, int> The federation's number => our competition. */
    public static function added(): array {
        $added = [];
        foreach ( get_posts( [
            'post_type'      => PostTypes\Competition::POST_TYPE,
            'post_status'    => [ 'publish', 'draft', 'pending', 'private', 'future' ],
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_key'       => self::META_ID, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a club has a few dozen competitions.
        ] ) as $post_id ) {
            $added[ (int) get_post_meta( $post_id, self::META_ID, true ) ] = $post_id;
        }
        return $added;
    }

    /**
     * Add a fetched meet to the club's calendar. Adding it again returns the
     * competition that is already there, unchanged.
     *
     * @return int|\WP_Error Competition ID.
     */
    public static function add( int $federation_id ): int|\WP_Error {
        $added = self::added();
        if ( isset( $added[ $federation_id ] ) ) {
            return $added[ $federation_id ];
        }
        $meet = self::stored()['meets'][ $federation_id ] ?? null;
        if ( ! $meet ) {
            return new \WP_Error( 'missing', __( 'This competition is no longer in the fetched calendar. Fetch the calendar again.', 'swim-club-manager' ) );
        }

        $notes = [];
        if ( '' !== $meet['groups'] ) {
            $notes[] = $meet['groups'];
        }
        if ( '' !== $meet['rules'] ) {
            /* translators: %s: web address of the PDF with the rules of a competition */
            $notes[] = sprintf( __( 'Rules: %s', 'swim-club-manager' ), $meet['rules'] );
        }

        $post_id = wp_insert_post( [
            'post_type'   => PostTypes\Competition::POST_TYPE,
            'post_title'  => wp_slash( $meet['name'] ),
            'post_status' => 'publish',
            'meta_input'  => wp_slash( [
                self::META_ID           => $meet['id'],
                '_swimclma_date_start'  => $meet['start'],
                '_swimclma_date_end'    => $meet['end'],
                '_swimclma_type'        => $meet['type'],
                '_swimclma_pool_length' => $meet['pool'],
                '_swimclma_obligation'  => 'none',
                '_swimclma_notes'       => implode( "\n", $notes ),
            ] ),
        ], true );
        if ( is_wp_error( $post_id ) ) {
            return $post_id;
        }

        $season = Season::for_month( (int) substr( $meet['start'], 0, 4 ), (int) substr( $meet['start'], 5, 2 ) );
        wp_set_object_terms( $post_id, self::term_ids( [ $season ], 'swimclma_season' ), 'swimclma_season' );
        wp_set_object_terms( $post_id, self::term_ids( $meet['categories'], 'swimclma_age_category' ), 'swimclma_age_category' );
        return $post_id;
    }

    /** @return int[] Only terms that exist, so a wrong slug never makes a new one. */
    private static function term_ids( array $slugs, string $taxonomy ): array {
        $ids = [];
        foreach ( $slugs as $slug ) {
            $term = get_term_by( 'slug', $slug, $taxonomy );
            if ( $term ) {
                $ids[] = (int) $term->term_id;
            }
        }
        return $ids;
    }
}
