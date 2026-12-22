<?php
/**
 * Results from croswimspace.org, the public results database of the Croatian
 * Swimming Federation (HPS).
 *
 * Nothing is requested until a staff member presses the button on a member's
 * Results tab. Imported results are kept apart from the club's own competition
 * entries, so they never touch consents, fees or the club calendar.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Croswim {

    const SITE = 'https://croswimspace.org/';

    /** Swimmer code on croswimspace.org. */
    const META_ID = '_swimclma_croswim_id';

    /** Imported results: [ 'name', 'clubs', 'fetched', 'meets' => [ [ 'date', 'name', 'pool', 'times' ] ] ]. */
    const META_RESULTS = '_swimclma_croswim_results';

    /** Column headings on croswimspace.org => our stroke keys. */
    const STROKES = [
        'SLOBODNO'  => 'free',
        'LEĐNO'     => 'back',
        'PRSNO'     => 'breast',
        'LEPTIR'    => 'fly',
        'MJEŠOVITO' => 'medley',
    ];

    public static function is_id( string $id ): bool {
        return 1 === preg_match( '/^[0-9A-Z]{10,20}$/', $id );
    }

    /** Public page of a swimmer. */
    public static function profile_url( string $id ): string {
        return self::SITE . 'plivac/?id=&plivac=' . rawurlencode( $id ) . '&prvi=t';
    }

    /**
     * Swimmers with the member's name who were born in the same year.
     *
     * @return array<int, array{id:string, name:string, born:string}>|\WP_Error
     */
    public static function find( int $member_id ): array|\WP_Error {
        $first = trim( (string) get_post_meta( $member_id, '_swimclma_first_name', true ) );
        $last  = trim( (string) get_post_meta( $member_id, '_swimclma_last_name', true ) );
        $born  = (string) get_post_meta( $member_id, '_swimclma_date_of_birth', true );

        if ( '' === $first || '' === $last || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $born ) ) {
            return new \WP_Error( 'incomplete', __( 'Enter the member\'s first name, last name and date of birth first.', 'swim-club-manager' ) );
        }

        $body = self::get( self::SITE . 'newassets/SearchPlivac.php?term=' . rawurlencode( "$first $last" ) );
        if ( is_wp_error( $body ) ) {
            return $body;
        }
        $rows = json_decode( $body, true );
        if ( ! is_array( $rows ) ) {
            return self::unreadable();
        }

        $found = [];
        foreach ( $rows as $row ) {
            $id        = is_array( $row ) ? (string) ( $row['sifra'] ?? '' ) : '';
            $row_born  = is_array( $row ) ? (string) ( $row['roden'] ?? '' ) : '';
            $row_first = is_array( $row ) ? (string) ( $row['ime'] ?? '' ) : '';
            $row_last  = is_array( $row ) ? (string) ( $row['prezime'] ?? '' ) : '';

            // The federation stores some birthdays as 1 January, so the year has to be enough to offer a swimmer.
            if ( self::is_id( $id ) && substr( $row_born, 0, 4 ) === substr( $born, 0, 4 )
                && self::plain( "$row_first $row_last" ) === self::plain( "$first $last" ) ) {
                $found[] = [
                    'id'   => $id,
                    'name' => sanitize_text_field( "$row_first $row_last" ),
                    'born' => sanitize_text_field( $row_born ),
                ];
            }
        }
        return $found;
    }

    /**
     * Download a swimmer's results and store them on the member. A failed
     * request or an unreadable page leaves the stored results untouched.
     *
     * @return int|\WP_Error Number of competitions stored.
     */
    public static function import( int $member_id, string $id ): int|\WP_Error {
        if ( ! self::is_id( $id ) ) {
            return self::unreadable();
        }
        $body = self::get( self::profile_url( $id ) );
        if ( is_wp_error( $body ) ) {
            return $body;
        }
        $data = self::parse( $body );
        if ( is_wp_error( $data ) ) {
            return $data;
        }

        $data['fetched'] = time();
        update_post_meta( $member_id, self::META_ID, $id );
        update_post_meta( $member_id, self::META_RESULTS, wp_slash( $data ) );
        return count( $data['meets'] );
    }

    /** Unlink the swimmer and delete the imported results. */
    public static function forget( int $member_id ): void {
        delete_post_meta( $member_id, self::META_ID );
        delete_post_meta( $member_id, self::META_RESULTS );
    }

    /** @return array{clubs:string[], fetched:int, meets:array}|null Stored results, null when nothing was imported. */
    public static function stored( int $member_id ): ?array {
        $data = get_post_meta( $member_id, self::META_RESULTS, true );
        return is_array( $data ) && isset( $data['meets'] ) ? $data : null;
    }

    /**
     * Stored results in the shape of DB\CompetitionEntries rows, without the
     * swims the club has already entered by hand.
     *
     * @param array $entries The member's own entries, from CompetitionEntries::get_for_member().
     */
    public static function as_entries( int $member_id, array $entries ): array {
        $data = self::stored( $member_id );
        return $data ? self::meets_as_entries( $data['meets'], $entries ) : [];
    }

    /**
     * Imported meets ([ 'date', 'name', 'pool', 'times' ]) as CompetitionEntries
     * rows, leaving out swims that are already among $entries. Also used for
     * results from files (ResultsFile).
     */
    public static function meets_as_entries( array $meets, array $entries ): array {
        $own = [];
        foreach ( $entries as $entry ) {
            foreach ( $entry['results'] as $slug => $time ) {
                if ( is_string( $time ) && $entry['competition_date'] ) {
                    $own[ $entry['pool_length'] . $slug . self::seconds( $time ) ][] = strtotime( $entry['competition_date'] );
                }
            }
        }

        $imported = [];
        foreach ( $meets as $meet ) {
            $day   = strtotime( $meet['date'] );
            $times = array_filter( $meet['times'], static function ( $time, $slug ) use ( $own, $meet, $day ) {
                foreach ( $own[ $meet['pool'] . $slug . self::seconds( $time ) ] ?? [] as $own_day ) {
                    // A meet can last several days, and the two sources may date it differently.
                    if ( abs( $own_day - $day ) <= 4 * DAY_IN_SECONDS ) {
                        return false;
                    }
                }
                return true;
            }, ARRAY_FILTER_USE_BOTH );

            if ( $times ) {
                $imported[] = [
                    'pool_length'       => $meet['pool'],
                    'competition_date'  => $meet['date'],
                    'competition_title' => $meet['name'],
                    'disciplines'       => array_keys( $times ),
                    'results'           => $times,
                ];
            }
        }
        return $imported;
    }

    /**
     * Read a swimmer's page. Columns are matched by their headings, so a
     * reordered table still lands in the right discipline and an unknown one
     * is an error rather than a wrong result.
     *
     * @return array{clubs:string[], meets:array}|\WP_Error
     */
    public static function parse( string $html ): array|\WP_Error {
        $doc      = new \DOMDocument();
        $previous = libxml_use_internal_errors( true );
        $loaded   = '' !== $html && $doc->loadHTML( '<?xml encoding="UTF-8">' . $html );
        libxml_clear_errors();
        libxml_use_internal_errors( $previous );
        if ( ! $loaded ) {
            return self::unreadable();
        }
        $xpath = new \DOMXPath( $doc );

        // "Name, CLUB" beside each checkbox. An unknown code gives the same page without any.
        $clubs = [];
        foreach ( $xpath->query( '//input[starts-with(@name,"ChB")]' ) as $box ) {
            $label = self::text( $box->nextSibling );
            $comma = strrpos( $label, ',' );
            if ( false !== $comma ) {
                $clubs[] = sanitize_text_field( substr( $label, $comma + 1 ) );
            }
        }
        if ( ! $clubs ) {
            return self::unreadable();
        }

        $meets = [];
        foreach ( [ '50', '25' ] as $pool ) {
            $table = $xpath->query( "//table[@id='{$pool}m']" )->item( 0 );
            if ( ! $table ) {
                return self::unreadable();
            }
            $columns = self::columns( $xpath, $table );
            if ( ! $columns ) {
                return self::unreadable();
            }

            foreach ( $xpath->query( './/tr[td[@colspan]/strong/em]', $table ) as $heading ) {
                $date_node = $xpath->query( './td/strong/em', $heading )->item( 0 );
                $date      = \DateTime::createFromFormat( '!d.m.Y.', self::text( $date_node ) );
                $row       = $xpath->query( 'following-sibling::tr[1]', $heading )->item( 0 );
                if ( ! $date || ! $row ) {
                    return self::unreadable();
                }

                $times = [];
                foreach ( $xpath->query( './td', $row ) as $i => $cell ) {
                    $time = self::text( $cell );
                    if ( isset( $columns[ $i ] ) && preg_match( '/^(\d+:)?\d{1,2}\.\d{2}$/', $time ) ) {
                        $times[ $columns[ $i ] ] = $time;
                    }
                }
                if ( $times ) {
                    $title   = self::text( $xpath->query( './td/strong', $heading )->item( 0 ) );
                    $meets[] = [
                        'date'  => $date->format( 'Y-m-d' ),
                        'name'  => sanitize_text_field( trim( substr( $title, strlen( self::text( $date_node ) ) ) ) ),
                        'pool'  => $pool,
                        'times' => $times,
                    ];
                }
            }
        }
        return [ 'clubs' => array_values( array_unique( $clubs ) ), 'meets' => $meets ];
    }

    /** @return array<int,string> Cell position => discipline key; empty when the headings are not the expected ones. */
    private static function columns( \DOMXPath $xpath, \DOMElement $table ): array {
        $rows    = $xpath->query( './thead/tr', $table );
        $strokes = [];
        if ( $rows->length < 2 ) {
            return [];
        }
        foreach ( $xpath->query( './th', $rows->item( 0 ) ) as $th ) {
            $name = self::text( $th );
            if ( '' !== $name && ! isset( self::STROKES[ $name ] ) ) {
                return [];
            }
            $span    = max( 1, (int) $th->getAttribute( 'colspan' ) );
            $strokes = array_merge( $strokes, array_fill( 0, $span, self::STROKES[ $name ] ?? '' ) );
        }

        $columns = [];
        foreach ( $xpath->query( './th', $rows->item( 1 ) ) as $i => $th ) {
            $slug = self::text( $th ) . 'm_' . ( $strokes[ $i ] ?? '' );
            if ( isset( PostTypes\Competition::DISCIPLINES[ $slug ] ) ) {
                $columns[ $i ] = $slug;
            }
        }
        return $columns;
    }

    /** @return string|\WP_Error Response body. */
    private static function get( string $url ): string|\WP_Error {
        $response = wp_safe_remote_get( $url, [
            'timeout'             => 15,
            'limit_response_size' => 5 * MB_IN_BYTES,
            // WordPress would otherwise send this site's address.
            'user-agent'          => 'Swim Club Manager (WordPress plugin)',
        ] );
        if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
            return new \WP_Error( 'unavailable', __( 'croswimspace.org did not answer. Please try again later.', 'swim-club-manager' ) );
        }
        return wp_remote_retrieve_body( $response );
    }

    private static function unreadable(): \WP_Error {
        return new \WP_Error( 'unreadable', __( 'The answer from croswimspace.org could not be read, so nothing was changed. The site may have changed.', 'swim-club-manager' ) );
    }

    private static function text( ?\DOMNode $node ): string {
        return $node ? trim( (string) preg_replace( '/[\s\x{00A0}]+/u', ' ', $node->textContent ) ) : '';
    }

    private static function plain( string $name ): string {
        return strtolower( remove_accents( trim( (string) preg_replace( '/\s+/u', ' ', $name ) ) ) );
    }

    /** "1:02,34" and "01:02.34" are the same swim. */
    public static function seconds( string $time ): string {
        $parts = explode( ':', str_replace( ',', '.', trim( $time ) ) );
        $last  = (float) array_pop( $parts );
        return number_format( 60 * (int) ( $parts ? end( $parts ) : 0 ) + $last, 2, '.', '' );
    }
}
