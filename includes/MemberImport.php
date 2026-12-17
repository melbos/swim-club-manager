<?php
/**
 * Turns the rows of a club's own list into members.
 *
 * Nothing is saved until run(); preview() shows what would happen. Members who
 * are already in the plugin are never changed, so importing the same file
 * twice does no harm.
 *
 * @package SwimClub
 */

namespace SwimClub;

use SwimClub\PostTypes\Member;

defined( 'ABSPATH' ) || exit;

class MemberImport {

    /** When the member was imported. Such a member can be saved without an OIB until it is entered. */
    const META_DATE = '_swimclma_imported_at';

    /** Seconds one request may spend on saving; the rest waits for another click. */
    const TIME_LIMIT = 15;

    /** A person in a list without columns: "12. ANA HORVAT, 2015." */
    private const PERSON = '/^(?:\d{1,3}\s*[.)]?\s*)?(\p{L}[\p{L}\'’.-]*(?:\s+\p{L}[\p{L}\'’.-]*)+)\s*(?:,|\()\s*((?:19|20)\d{2}|\d{2})\s*\.?\s*\)?\s*\.?$/u';

    /** Headings that mean a field, in lower case and without accents. */
    private const HEADINGS = [
        'full_name'      => [ 'ime i prezime', 'ime prezime', 'ime i prezime clana', 'ime i prezime djeteta', 'ime i prezime plivaca', 'full name', 'first and last name', 'name', 'member', 'swimmer', 'clan', 'plivac', 'dijete', 'naziv' ],
        'full_name_last' => [ 'prezime i ime', 'prezime ime', 'prezime i ime clana', 'prezime i ime djeteta', 'prezime i ime plivaca', 'last and first name', 'last name first name' ],
        'first_name'     => [ 'ime', 'ime clana', 'ime djeteta', 'ime plivaca', 'first name', 'given name' ],
        'last_name'      => [ 'prezime', 'prezime clana', 'prezime djeteta', 'prezime plivaca', 'last name', 'surname', 'family name' ],
        'oib'            => [ 'oib', 'osobni identifikacijski broj' ],
        'date_of_birth'  => [ 'datum rodenja', 'datum rodjenja', 'datum rod', 'rodenje', 'rodendan', 'roden', 'rodena', 'dat rodenja', 'date of birth', 'birth date', 'birthdate', 'birthday', 'dob', 'born' ],
        'birth_year'     => [ 'godina rodenja', 'godina rodjenja', 'godiste', 'god rodenja', 'god', 'godina', 'year of birth', 'birth year', 'year' ],
        'guardian_name'  => [ 'roditelj', 'skrbnik', 'roditelj skrbnik', 'roditelj ili skrbnik', 'parent', 'guardian', 'parent guardian', 'parent or guardian' ],
        'email'          => [ 'email', 'e mail', 'mail', 'e posta', 'eposta', 'email adresa', 'e mail adresa', 'adresa e poste', 'email address' ],
        'phone'          => [ 'telefon', 'mobitel', 'tel', 'mob', 'gsm', 'kontakt', 'broj telefona', 'broj mobitela', 'phone', 'mobile', 'phone number' ],
        'street'         => [ 'ulica', 'adresa', 'ulica i broj', 'ulica i kucni broj', 'adresa stanovanja', 'street', 'address', 'street address' ],
        'city'           => [ 'grad', 'mjesto', 'mjesto stanovanja', 'postanski broj i mjesto', 'city', 'town' ],
        'group'          => [ 'grupa', 'skupina', 'grupa za trening', 'group', 'training group' ],
        'status'         => [ 'status', 'aktivan', 'aktivna', 'aktivno', 'active' ],
        'is_contestant'  => [ 'natjecatelj', 'natjecateljica', 'natjecatelj ica', 'contestant', 'competitor' ],
        'notes'          => [ 'napomena', 'napomene', 'biljeska', 'biljeske', 'notes', 'note' ],
    ];

    /** What a column can be, in the order of the dropdown. */
    public static function fields(): array {
        return [
            'first_name'     => __( 'First Name', 'swim-club-manager' ),
            'last_name'      => __( 'Last Name', 'swim-club-manager' ),
            'full_name'      => __( 'First and last name', 'swim-club-manager' ),
            'full_name_last' => __( 'Last and first name', 'swim-club-manager' ),
            'date_of_birth'  => __( 'Date of Birth', 'swim-club-manager' ),
            'birth_year'     => __( 'Year of birth', 'swim-club-manager' ),
            'oib'            => __( 'OIB', 'swim-club-manager' ),
            'guardian_name'  => __( 'Parent / Guardian', 'swim-club-manager' ),
            'email'          => __( 'Email', 'swim-club-manager' ),
            'phone'          => __( 'Phone', 'swim-club-manager' ),
            'street'         => __( 'Street', 'swim-club-manager' ),
            'city'           => __( 'City', 'swim-club-manager' ),
            'group'          => __( 'Group', 'swim-club-manager' ),
            'status'         => __( 'Status', 'swim-club-manager' ),
            'is_contestant'  => __( 'Contestant', 'swim-club-manager' ),
            'notes'          => __( 'Notes', 'swim-club-manager' ),
        ];
    }

    // ── Reading the headings ──────────────────────────────────────────────────

    /** Lower case, no accents, single spaces: "Datum rođenja:" → "datum rodenja". */
    public static function plain( string $text ): string {
        $text = remove_accents( strtr( $text, [ 'đ' => 'd', 'Đ' => 'D' ] ) );
        return trim( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( $text ) ) );
    }

    /** Row number of the headings: the one with the most known headings near the top. */
    public static function heading_row( array $rows ): int {
        $best  = (int) array_key_first( $rows );
        $known = 0;
        foreach ( array_slice( $rows, 0, 15, true ) as $line => $cells ) {
            $count = count( self::guess( $cells ) );
            if ( $count > $known ) {
                $known = $count;
                $best  = $line;
            }
        }
        return $best;
    }

    /**
     * Which field each column holds, judged by its heading.
     *
     * @return array Column number => field; unknown columns are left out.
     */
    public static function guess( array $headings ): array {
        $plain = array_map( [ self::class, 'plain' ], $headings );
        $map   = [];

        // Exact headings first, then headings that contain a known one ("Kontakt telefon").
        foreach ( [ true, false ] as $exact ) {
            foreach ( $plain as $column => $heading ) {
                if ( isset( $map[ $column ] ) || '' === $heading ) {
                    continue;
                }
                $field = self::field_for( $heading, $exact );
                if ( $field && ! in_array( $field, $map, true ) ) {
                    $map[ $column ] = $field;
                }
            }
        }

        // "Ime" without a column for the last name holds the whole name.
        if ( ! in_array( 'last_name', $map, true ) && ! array_intersect( [ 'full_name', 'full_name_last' ], $map ) ) {
            $column = array_search( 'first_name', $map, true );
            if ( false !== $column ) {
                $map[ $column ] = 'full_name';
            }
        }
        return $map;
    }

    private static function field_for( string $heading, bool $exact ): string {
        if ( $exact ) {
            foreach ( self::HEADINGS as $field => $names ) {
                if ( in_array( $heading, $names, true ) ) {
                    return $field;
                }
            }
            return '';
        }

        $field  = '';
        $length = 0;
        foreach ( self::HEADINGS as $candidate => $names ) {
            foreach ( $names as $name ) {
                if ( strlen( $name ) > $length && str_contains( " $heading ", " $name " ) ) {
                    $field  = $candidate;
                    $length = strlen( $name );
                }
            }
        }

        // A parent's name, OIB or birthday is not the child's.
        if ( preg_match( '/\b(roditelj|skrbni|otac|oca|ocev|majk|majcin|parent|guardian|mother|father)/', $heading ) ) {
            if ( in_array( $field, [ 'first_name', 'full_name', 'full_name_last', 'guardian_name' ], true ) ) {
                return 'guardian_name';
            }
            return in_array( $field, [ 'email', 'phone', 'street', 'city' ], true ) ? $field : '';
        }
        // Place of birth is not where they live; "name" of something else is not a person.
        if ( 'city' === $field && preg_match( '/\b(rod|birth)/', $heading ) ) {
            return '';
        }
        return in_array( $field, [ 'full_name', 'birth_year', 'status' ], true ) ? '' : $field;
    }

    // ── Lists by group ────────────────────────────────────────────────────────

    /** Is this a list of people under (or beside) group names rather than a table with headings? */
    public static function is_list( array $rows ): bool {
        $people = 0;
        foreach ( $rows as $cells ) {
            $people += count( preg_grep( self::PERSON, $cells ) );
        }
        return $people >= 2 && $people * 3 >= count( $rows );
    }

    /**
     * Turn such a list into a table: name, year of birth, group.
     *
     * The group is the last title above the person, in the same column or the nearest one to the left.
     */
    public static function from_list( array $rows ): array {
        $table  = [ 1 => [ 'full_name', 'birth_year', 'group' ] ];
        $titles = [];
        $latest = '';
        foreach ( $rows as $cells ) {
            foreach ( $cells as $column => $text ) {
                if ( preg_match( self::PERSON, $text, $m ) ) {
                    $table[] = [ $m[1], $m[2], self::title_for( $column, $titles ) ?? $latest ];
                } elseif ( preg_match( '/\p{L}{2}/u', $text ) && ! preg_match( '/:|\d{1,2}[.:]\d{2}|@/', $text ) ) {
                    // Training times and contact lines are not group names. A title on its own
                    // in the row belongs to everything below it.
                    $latest = $text;
                    $titles = 1 === count( $cells ) ? [ $column => $text ] : [ $column => $text ] + $titles;
                }
            }
        }
        return $table;
    }

    private static function title_for( int $column, array $titles ): ?string {
        $left = array_filter( array_keys( $titles ), static fn( $title_column ) => $title_column <= $column );
        return $left ? $titles[ max( $left ) ] : null;
    }

    // ── Reading the values ────────────────────────────────────────────────────

    /** Date as Y-m-d; '' when it can't be told for certain. */
    public static function date( string $value ): string {
        $value = trim( $value );
        if ( preg_match( '/^\d{5}(\.\d+)?$/', $value ) ) {
            // Excel keeps dates as the number of days since 30 December 1899.
            $date = gmdate( 'Y-m-d', ( (int) $value - 25569 ) * DAY_IN_SECONDS );
        } elseif ( preg_match( '/^(\d{4})\s*[-.\/]\s*(\d{1,2})\s*[-.\/]\s*(\d{1,2})\.?(\s+[\d:.]+|T.*)?$/', $value, $m ) ) {
            $date = self::checked_date( (int) $m[1], (int) $m[2], (int) $m[3] );
        } elseif ( preg_match( '/^(\d{1,2})\s*[-.\/]\s*(\d{1,2})\s*[-.\/]\s*(\d{4}|\d{2})\.?(\s+[\d:.]+)?$/', $value, $m ) ) {
            $year = (int) $m[3];
            if ( strlen( $m[3] ) === 2 ) {
                $year += $year > (int) wp_date( 'y' ) ? 1900 : 2000;
            }
            $date = self::checked_date( $year, (int) $m[2], (int) $m[1] );
        } else {
            return '';
        }
        return $date >= '1900-01-01' && $date <= wp_date( 'Y-m-d' ) ? $date : '';
    }

    private static function checked_date( int $year, int $month, int $day ): string {
        return checkdate( $month, $day, $year ) ? sprintf( '%04d-%02d-%02d', $year, $month, $day ) : '';
    }

    /** Four-digit year of birth from "2015", "2015." or "15"; '' when it isn't one. */
    private static function year( string $value ): string {
        if ( ! preg_match( '/^(\d{4}|\d{2})\.?$/', trim( $value ), $m ) ) {
            return '';
        }
        $year = (int) $m[1];
        if ( strlen( $m[1] ) === 2 ) {
            $year += $year > (int) wp_date( 'y' ) ? 1900 : 2000;
        }
        return $year >= 1900 && $year <= (int) wp_date( 'Y' ) ? (string) $year : '';
    }

    /** OIB with the leading zero Excel drops put back; '' when it isn't valid. */
    public static function oib( string $value ): string {
        $oib = str_pad( preg_replace( '/\D+/', '', $value ), 11, '0', STR_PAD_LEFT );
        return Member::is_valid_oib( $oib ) && '00000000000' !== $oib ? $oib : '';
    }

    private static function phone( string $value ): string {
        // 912345678 is a mobile number whose leading zero Excel dropped.
        return preg_match( '/^9[1-9]\d{6,7}$/', $value ) ? '0' . $value : $value;
    }

    private static function is_yes( string $value ): bool {
        return in_array( self::plain( $value ), [ 'da', 'd', 'yes', 'y', '1', 'x', 'true', 'natjecatelj', 'natjecateljica', 'contestant' ], true ) || '✓' === trim( $value );
    }

    private static function status( string $value ): string {
        $given = trim( $value );
        $value = self::plain( $value );
        if ( '' === $given || in_array( $value, [ 'aktivan', 'aktivna', 'aktivno', 'active', 'da', 'yes', '1', 'x' ], true ) ) {
            return 'active';
        }
        if ( in_array( $value, [ 'neaktivan', 'neaktivna', 'neaktivno', 'inactive', 'ne', 'no', '0', 'ispisan', 'ispisana' ], true ) ) {
            return 'inactive';
        }
        return in_array( $value, [ 'na cekanju', 'pending' ], true ) ? 'pending' : '';
    }

    /** @return string[] First name, last name. */
    private static function name( array $row ): array {
        $first = $row['first_name'] ?? '';
        $last  = $row['last_name'] ?? '';
        if ( '' === $first . $last ) {
            $last_first = isset( $row['full_name_last'] ) && '' !== $row['full_name_last'];
            $full       = $last_first ? $row['full_name_last'] : ( $row['full_name'] ?? '' );
            if ( str_contains( $full, ',' ) ) { // "Horvat, Ana"
                [ $last, $first ] = array_map( 'trim', explode( ',', $full, 2 ) );
            } else {
                $parts = preg_split( '/\s+/u', $full, 2 );
                $first = $parts[ $last_first ? 1 : 0 ] ?? '';
                $last  = $parts[ $last_first ? 0 : 1 ] ?? '';
            }
        }
        $name = [ sanitize_text_field( $first ), sanitize_text_field( $last ) ];
        // ANA HORVAT → Ana Horvat
        if ( extension_loaded( 'mbstring' ) && mb_strlen( $name[0] . $name[1] ) > 3 && mb_strtoupper( $name[0] . $name[1] ) === $name[0] . $name[1] ) {
            $name = array_map( static fn( $part ) => mb_convert_case( $part, MB_CASE_TITLE, 'UTF-8' ), $name );
        }
        return $name;
    }

    // ── Preview and import ────────────────────────────────────────────────────

    /**
     * What would happen with each row.
     *
     * @param array $data rows, heading (row number), map (column => field), group (ID for
     *                    rows without one), create_groups (bool), hide (bool), first_january (bool).
     * @return array[] line, first_name, last_name, meta, group (name to create), state (new|exists|error), notes.
     */
    public static function preview( array $data ): array {
        $known  = self::known_members();
        $groups = self::groups();
        $result = [];

        foreach ( $data['rows'] as $line => $cells ) {
            if ( $line <= $data['heading'] ) {
                continue;
            }
            $row = [];
            foreach ( $data['map'] as $column => $field ) {
                $row[ $field ] = $cells[ $column ] ?? '';
            }
            if ( '' === implode( '', $row ) ) {
                continue;
            }
            $result[] = self::prepare( $line, $row, $data, $groups, $known );
        }
        return $result;
    }

    private static function prepare( int $line, array $row, array $data, array $groups, array &$known ): array {
        [ $first, $last ] = self::name( $row );
        $item = [ 'line' => $line, 'first_name' => $first, 'last_name' => $last, 'meta' => [], 'group' => '', 'year' => '', 'state' => 'new', 'notes' => [] ];

        if ( '' === $first || '' === $last ) {
            $item['state']   = 'error';
            $item['notes'][] = __( 'The first or last name is missing.', 'swim-club-manager' );
            return $item;
        }

        $birth = self::date( $row['date_of_birth'] ?? '' );
        $year  = '' === $birth ? ( self::year( $row['birth_year'] ?? '' ) ?: self::year( $row['date_of_birth'] ?? '' ) ) : '';
        $oib   = self::oib( $row['oib'] ?? '' );
        $email = sanitize_email( $row['email'] ?? '' );
        $state = self::status( $row['status'] ?? '' );

        if ( self::is_known( $known, $first . ' ' . $last, $birth ?: $year, $oib ) ) {
            $item['state']   = 'exists';
            $item['notes'][] = __( 'Already in the list of members, or twice in the file. Nothing will be changed.', 'swim-club-manager' );
            return $item;
        }

        if ( '' === ( $row['first_name'] ?? '' ) . ( $row['last_name'] ?? '' ) && preg_match( '/\s/', $first . $last ) ) {
            /* translators: 1: first name, 2: last name */
            $item['notes'][] = sprintf( __( 'Three names: check that "%1$s" is the first name and "%2$s" the last name.', 'swim-club-manager' ), $first, $last );
        }
        if ( '' !== $year ) {
            /* translators: %s: year */
            $only_year = sprintf( __( 'Only the year of birth is known: %s.', 'swim-club-manager' ), $year );
            $row['notes'] = trim( ( $row['notes'] ?? '' ) . "\n" . $only_year );
            if ( $data['first_january'] ) {
                $birth = $year . '-01-01';
            }
        } elseif ( '' === $birth ) {
            $item['notes'][] = '' === ( $row['date_of_birth'] ?? '' )
                ? __( 'No date of birth.', 'swim-club-manager' )
                /* translators: %s: text from the file */
                : sprintf( __( 'The date of birth "%s" is not clear and will be left empty.', 'swim-club-manager' ), $row['date_of_birth'] );
        }
        if ( '' === $oib && '' !== ( $row['oib'] ?? '' ) ) {
            /* translators: %s: text from the file */
            $item['notes'][] = sprintf( __( 'The OIB "%s" is not valid and will be left empty.', 'swim-club-manager' ), $row['oib'] );
        }
        if ( ! is_email( $email ) ) {
            if ( '' !== ( $row['email'] ?? '' ) ) {
                /* translators: %s: text from the file */
                $item['notes'][] = sprintf( __( 'The email "%s" is not valid and will be left empty.', 'swim-club-manager' ), $row['email'] );
            }
            $email = '';
        }
        if ( '' === $state ) {
            /* translators: %s: text from the file */
            $item['notes'][] = sprintf( __( 'The status "%s" is not known; the member will be active.', 'swim-club-manager' ), $row['status'] );
            $state           = 'active';
        }

        $item['year'] = $year;
        $group_id   = (int) $data['group'];
        $group_name = sanitize_text_field( $row['group'] ?? '' );
        if ( '' !== $group_name ) {
            $group_id = $groups[ self::plain( $group_name ) ] ?? 0;
            if ( ! $group_id && $data['create_groups'] ) {
                $item['group'] = $group_name;
            } elseif ( ! $group_id ) {
                /* translators: %s: group name */
                $item['notes'][] = sprintf( __( 'There is no group "%s"; the member will be without a group.', 'swim-club-manager' ), $group_name );
            }
        }

        $values = [
            '_swimclma_first_name'    => $first,
            '_swimclma_last_name'     => $last,
            '_swimclma_oib'           => $oib,
            '_swimclma_date_of_birth' => $birth,
            '_swimclma_email'         => $email,
            '_swimclma_street'        => $row['street'] ?? '',
            '_swimclma_city'          => $row['city'] ?? '',
            '_swimclma_guardian_name' => $row['guardian_name'] ?? '',
            '_swimclma_phone'         => self::phone( $row['phone'] ?? '' ),
            '_swimclma_group_id'      => $group_id,
            '_swimclma_status'        => $state,
            '_swimclma_is_contestant' => self::is_yes( $row['is_contestant'] ?? '' ) ? 1 : 0,
            '_swimclma_hide_public'   => $data['hide'] ? 1 : 0,
            '_swimclma_notes'         => $row['notes'] ?? '',
            '_swimclma_fee_tier'      => 'standard',
        ];
        foreach ( $values as $key => $value ) {
            $item['meta'][ $key ] = call_user_func( Member::META_FIELDS[ $key ], $value );
        }
        return $item;
    }

    /**
     * Save the new members.
     *
     * @return array added (number), left (number not reached in time), failed (file rows).
     */
    public static function run( array $data, int $seconds = self::TIME_LIMIT ): array {
        $start   = microtime( true );
        $result  = [ 'added' => 0, 'left' => 0, 'failed' => [] ];
        $created = [];

        foreach ( self::preview( $data ) as $item ) {
            if ( 'new' !== $item['state'] ) {
                continue;
            }
            if ( $result['added'] && microtime( true ) - $start > $seconds ) {
                ++$result['left'];
                continue;
            }
            if ( '' !== $item['group'] ) {
                $key             = self::plain( $item['group'] );
                $created[ $key ] ??= self::create_group( $item['group'] );
                $item['meta']['_swimclma_group_id'] = $created[ $key ];
            }

            $id = wp_insert_post( wp_slash( [
                'post_type'   => Member::POST_TYPE,
                'post_title'  => $item['first_name'] . ' ' . $item['last_name'],
                'post_status' => 'publish',
                'meta_input'  => $item['meta'] + [ self::META_DATE => current_time( 'mysql' ) ],
            ] ) );
            if ( ! $id || is_wp_error( $id ) ) {
                $result['failed'][] = $item['line'];
                continue;
            }
            Member::auto_link_member_by_email( $id, $item['meta']['_swimclma_email'] );
            ++$result['added'];
        }
        return $result;
    }

    private static function create_group( string $name ): int {
        $id = wp_insert_post( wp_slash( [ 'post_type' => 'swimclma_group', 'post_title' => $name, 'post_status' => 'publish' ] ) );
        if ( ! $id || is_wp_error( $id ) ) {
            return 0;
        }
        $season = get_term_by( 'slug', Season::active(), 'swimclma_season' );
        if ( $season ) {
            wp_set_post_terms( $id, [ $season->term_id ], 'swimclma_season' );
        }
        return $id;
    }

    /** Group names => IDs; of two groups with the same name, the one in the active season. */
    private static function groups(): array {
        $groups = [];
        $active = [];
        foreach ( get_posts( [ 'post_type' => 'swimclma_group', 'post_status' => 'publish', 'posts_per_page' => -1, 'orderby' => 'ID', 'order' => 'ASC' ] ) as $group ) {
            $key            = self::plain( $group->post_title );
            $groups[ $key ] = $group->ID;
            if ( has_term( Season::active(), 'swimclma_season', $group ) ) {
                $active[ $key ] = $group->ID;
            }
        }
        return $active + $groups;
    }

    // ── Who is already a member ───────────────────────────────────────────────

    private static function known_members(): array {
        $known = [ 'oib' => [], 'name' => [] ];
        foreach ( get_posts( [ 'post_type' => Member::POST_TYPE, 'post_status' => 'any', 'posts_per_page' => -1 ] ) as $member ) {
            $name = get_post_meta( $member->ID, '_swimclma_first_name', true ) . ' ' . get_post_meta( $member->ID, '_swimclma_last_name', true );
            self::remember(
                $known,
                '' === trim( $name ) ? $member->post_title : $name,
                (string) get_post_meta( $member->ID, '_swimclma_date_of_birth', true ),
                (string) get_post_meta( $member->ID, '_swimclma_oib', true )
            );
        }
        return $known;
    }

    private static function remember( array &$known, string $name, string $birth, string $oib ): void {
        if ( '' !== $oib ) {
            $known['oib'][ $oib ] = true;
        }
        $known['name'][ self::name_key( $name ) ][] = [ $birth, $oib ];
    }

    /** Same OIB, or the same name with nothing that says it is someone else. Remembers the person when not known. */
    private static function is_known( array &$known, string $name, string $birth, string $oib ): bool {
        if ( '' !== $oib && isset( $known['oib'][ $oib ] ) ) {
            return true;
        }
        foreach ( $known['name'][ self::name_key( $name ) ] ?? [] as [ $other_birth, $other_oib ] ) {
            // Where only the year is known (or 1 January stands for it), compare the years.
            $by_year      = strlen( $birth ) === 4 || strlen( $other_birth ) === 4 || str_ends_with( $birth, '-01-01' ) || str_ends_with( $other_birth, '-01-01' );
            $length       = $by_year ? 4 : 10;
            $other_person = ( '' !== $birth && '' !== $other_birth && substr( $birth, 0, $length ) !== substr( $other_birth, 0, $length ) )
                || ( '' !== $oib && '' !== $other_oib && $oib !== $other_oib );
            if ( ! $other_person ) {
                return true;
            }
        }
        self::remember( $known, $name, $birth, $oib );
        return false;
    }

    /** The order of the names doesn't matter. */
    private static function name_key( string $name ): string {
        $parts = explode( ' ', self::plain( $name ) );
        sort( $parts );
        return implode( ' ', $parts );
    }
}
