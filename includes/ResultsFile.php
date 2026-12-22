<?php
/**
 * Results from a meet's result file, in the two formats meet software around
 * the world exports:
 *
 * - LENEX (.lef, or .lxf which is a zipped .lef), used by SPLASH Meet Manager
 *   and most European federations;
 * - SDIF (.sd3, or Hy-Tek's .cl2), used by Hy-Tek Meet Manager and USA Swimming.
 *
 * A staff member uploads the file and chooses which swimmer is which member;
 * nothing is fetched from anywhere. Imported results are stored on the member
 * apart from the club's own competition entries, like the croswimspace.org
 * import, so they never touch consents, fees or the calendar.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class ResultsFile {

	/** Imported meets: [ [ 'key', 'date', 'name', 'pool', 'times' => [ discipline => time ] ] ]. */
	const META_RESULTS = '_swimclma_file_results';

	/** Largest file read, in bytes. A big championship's LENEX file is about 2 MB. */
	const MAX_BYTES = 20 * MB_IN_BYTES;

	const LENEX_STROKES = [
		'FREE'   => 'free',
		'BACK'   => 'back',
		'BREAST' => 'breast',
		'FLY'    => 'fly',
		'MEDLEY' => 'medley',
	];

	const SDIF_STROKES = [
		'1' => 'free',
		'2' => 'back',
		'3' => 'breast',
		'4' => 'fly',
		'5' => 'medley',
	];

	/**
	 * Read a result file.
	 *
	 * @param string $path File on disk (an upload's tmp_name).
	 * @param string $name The file's original name, for its extension.
	 * @return array{format:string, meet:array{name:string, date:string, city:string, pool:string}, swimmers:array, skipped:array{yards:int, other:int}}|\WP_Error
	 *         Each swimmer: [ 'first', 'last', 'born' (Y-m-d or Y), 'club', 'times' => [ [ 'discipline', 'time', 'date' ] ] ].
	 */
	public static function read( string $path, string $name ): array|\WP_Error {
		$size = is_readable( $path ) ? (int) filesize( $path ) : 0;
		if ( $size < 1 || $size > self::MAX_BYTES ) {
			return self::unreadable();
		}
		$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );

		if ( 'lxf' === $ext || 'zip' === $ext ) {
			if ( ! class_exists( '\ZipArchive' ) ) {
				return new \WP_Error( 'zip', __( 'This server cannot open zipped files. Unzip the .lxf file and upload the .lef file inside it.', 'swim-club-manager' ) );
			}
			$zip = new \ZipArchive();
			if ( true !== $zip->open( $path ) ) {
				return self::unreadable();
			}
			$xml = '';
			for ( $i = 0; $i < $zip->numFiles; $i++ ) {
				$entry = (string) $zip->getNameIndex( $i );
				if ( 'lef' === strtolower( pathinfo( $entry, PATHINFO_EXTENSION ) ) && $zip->statIndex( $i )['size'] <= self::MAX_BYTES ) {
					$xml = (string) $zip->getFromIndex( $i );
					break;
				}
			}
			$zip->close();
			return self::lenex( $xml );
		}

		$body = (string) file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local upload.
		if ( 'lef' === $ext || 'xml' === $ext || str_contains( substr( $body, 0, 500 ), '<LENEX' ) ) {
			return self::lenex( $body );
		}
		if ( in_array( $ext, [ 'sd3', 'cl2', 'txt' ], true ) || str_starts_with( $body, 'A0' ) ) {
			return self::sdif( $body );
		}
		return new \WP_Error( 'format', __( 'Choose a LENEX file (.lef or .lxf) or an SDIF file (.sd3 or .cl2), as your meet software exports them.', 'swim-club-manager' ) );
	}

	/** LENEX 3: LENEX > MEETS > MEET > SESSIONS/EVENTS and CLUBS > ATHLETES > RESULTS. */
	public static function lenex( string $xml ): array|\WP_Error {
		if ( '' === trim( $xml ) ) {
			return self::unreadable();
		}
		$previous = libxml_use_internal_errors( true );
		// No network access and no entities: a result file is plain data.
		$doc = simplexml_load_string( $xml, \SimpleXMLElement::class, LIBXML_NONET );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );
		if ( ! $doc || 'LENEX' !== $doc->getName() || ! isset( $doc->MEETS->MEET ) ) {
			return self::unreadable();
		}

		$meet   = $doc->MEETS->MEET[0];
		$course = strtoupper( (string) $meet['course'] );
		$out    = [
			'format'   => 'LENEX',
			'meet'     => [
				'name' => sanitize_text_field( (string) $meet['name'] ),
				'date' => '',
				'city' => sanitize_text_field( (string) $meet['city'] ),
				'pool' => self::pool( $course ),
			],
			'swimmers' => [],
			'skipped'  => [ 'yards' => 0, 'other' => 0 ],
		];

		// Event id => discipline and date. A session may name its own course.
		$events = [];
		foreach ( $meet->SESSIONS->SESSION ?? [] as $session ) {
			$date = self::date( (string) $session['date'] );
			if ( $date && ( '' === $out['meet']['date'] || $date < $out['meet']['date'] ) ) {
				$out['meet']['date'] = $date;
			}
			$session_course = strtoupper( (string) $session['course'] ) ?: $course;
			foreach ( $session->EVENTS->EVENT ?? [] as $event ) {
				$style = $event->SWIMSTYLE;
				$relay = (int) ( $style['relaycount'] ?? 1 );
				$key   = (int) $style['distance'] . 'm_' . ( self::LENEX_STROKES[ strtoupper( (string) $style['stroke'] ) ] ?? '' );
				$events[ (string) $event['eventid'] ] = [
					'discipline' => $relay > 1 ? '' : $key,
					'pool'       => self::pool( $session_course ),
					'yards'      => 'SCY' === $session_course,
					'date'       => $date,
				];
			}
		}

		foreach ( $meet->CLUBS->CLUB ?? [] as $club ) {
			$club_name = sanitize_text_field( (string) $club['name'] );
			foreach ( $club->ATHLETES->ATHLETE ?? [] as $athlete ) {
				$times = [];
				foreach ( $athlete->RESULTS->RESULT ?? [] as $result ) {
					$event = $events[ (string) $result['eventid'] ] ?? null;
					$time  = self::time( (string) $result['swimtime'] );
					if ( ! $event || '' === $time || '' !== (string) $result['status'] ) {
						continue; // Disqualified, did not start, or no time.
					}
					if ( $event['yards'] ) {
						++$out['skipped']['yards'];
						continue;
					}
					$discipline = $event['pool'] ? $event['pool'] . '|' . $event['discipline'] : '';
					if ( ! self::known( $event['discipline'] ) || ! $event['pool'] ) {
						++$out['skipped']['other'];
						continue;
					}
					$times[] = [ 'discipline' => $discipline, 'time' => $time, 'date' => $event['date'] ?: $out['meet']['date'] ];
				}
				if ( $times ) {
					$out['swimmers'][] = [
						'first' => sanitize_text_field( (string) $athlete['firstname'] ),
						'last'  => sanitize_text_field( (string) $athlete['lastname'] ),
						'born'  => self::date( (string) $athlete['birthdate'] ) ?: '',
						'club'  => $club_name,
						'times' => $times,
					];
				}
			}
		}
		return $out['swimmers'] ? $out : new \WP_Error( 'empty', __( 'The file has no individual results with times.', 'swim-club-manager' ) );
	}

	/**
	 * SDIF v3 (fixed-width records): B1 meet, C1 club, D0 individual result.
	 * Columns are counted from 1, as in the SDIF specification.
	 */
	public static function sdif( string $text ): array|\WP_Error {
		$out = [
			'format'   => 'SDIF',
			'meet'     => [ 'name' => '', 'date' => '', 'city' => '', 'pool' => '' ],
			'swimmers' => [],
			'skipped'  => [ 'yards' => 0, 'other' => 0 ],
		];
		$club    = '';
		$by_name = [];
		// Columns are counted in bytes, so a Latin-1 name is converted only after it is cut out.
		$col     = static fn( string $line, int $start, int $length ): string => self::utf8( trim( (string) substr( $line, $start - 1, $length ) ) );

		foreach ( preg_split( '/\r\n|\r|\n/', $text ) as $line ) {
			switch ( substr( $line, 0, 2 ) ) {
				case 'B1':
					$out['meet']['name'] = sanitize_text_field( $col( $line, 12, 30 ) );
					$out['meet']['city'] = sanitize_text_field( $col( $line, 86, 20 ) );
					$out['meet']['date'] = self::mmddyyyy( $col( $line, 122, 8 ) );
					$out['meet']['pool'] = self::pool( $col( $line, 151, 1 ) );
					break;
				case 'C1':
					$club = sanitize_text_field( $col( $line, 18, 30 ) );
					break;
				case 'D0':
					// Finals time if there is one, otherwise the prelim; each carries its own course.
					$time   = self::time( $col( $line, 116, 8 ) );
					$course = $col( $line, 124, 1 );
					if ( '' === $time ) {
						$time   = self::time( $col( $line, 98, 8 ) );
						$course = $col( $line, 106, 1 );
					}
					if ( '' === $time ) {
						break;
					}
					if ( in_array( strtoupper( $course ), [ '2', 'Y' ], true ) ) {
						++$out['skipped']['yards'];
						break;
					}
					$discipline = (int) $col( $line, 68, 4 ) . 'm_' . ( self::SDIF_STROKES[ $col( $line, 72, 1 ) ] ?? '' );
					$pool       = self::pool( $course ) ?: $out['meet']['pool'];
					if ( ! self::known( $discipline ) || ! $pool ) {
						++$out['skipped']['other'];
						break;
					}
					// "Last, First Middle".
					$parts = array_map( 'trim', explode( ',', $col( $line, 12, 28 ), 2 ) );
					$first = sanitize_text_field( $parts[1] ?? '' );
					$last  = sanitize_text_field( $parts[0] );
					$born  = self::mmddyyyy( $col( $line, 56, 8 ) );
					$key   = self::plain( "$first|$last|$born|$club" );
					if ( ! isset( $by_name[ $key ] ) ) {
						$by_name[ $key ]   = count( $out['swimmers'] );
						$out['swimmers'][] = [ 'first' => $first, 'last' => $last, 'born' => $born, 'club' => $club, 'times' => [] ];
					}
					$out['swimmers'][ $by_name[ $key ] ]['times'][] = [
						'discipline' => $pool . '|' . $discipline,
						'time'       => $time,
						'date'       => self::mmddyyyy( $col( $line, 81, 8 ) ) ?: $out['meet']['date'],
					];
					break;
			}
		}
		if ( '' === $out['meet']['name'] && ! $out['swimmers'] ) {
			return self::unreadable();
		}
		return $out['swimmers'] ? $out : new \WP_Error( 'empty', __( 'The file has no individual results with times.', 'swim-club-manager' ) );
	}

	/**
	 * Club members who match a swimmer in the file: same name (accents and
	 * case ignored) and, when both are known, the same year of birth.
	 *
	 * @param array<int, array{first:string,last:string,born:string}> $members member id => name and date of birth.
	 * @return int[] Member ids.
	 */
	public static function matches( array $swimmer, array $members ): array {
		$name = self::plain( $swimmer['first'] . ' ' . $swimmer['last'] );
		$year = substr( $swimmer['born'], 0, 4 );
		$ids  = [];
		foreach ( $members as $id => $member ) {
			$same_name = self::plain( $member['first'] . ' ' . $member['last'] ) === $name
				// A file may carry only the first of several given names.
				|| ( self::plain( $member['last'] ) === self::plain( $swimmer['last'] )
					&& str_starts_with( self::plain( $member['first'] ) . ' ', self::plain( strtok( $swimmer['first'], ' ' ) ?: '' ) . ' ' ) );
			$member_year = substr( $member['born'], 0, 4 );
			if ( $same_name && ( '' === $year || '' === $member_year || $year === $member_year ) ) {
				$ids[] = (int) $id;
			}
		}
		return $ids;
	}

	/** All members, for matching: id => first, last, born. */
	public static function members(): array {
		$members = [];
		$ids     = get_posts( [ 'post_type' => 'swimclma_member', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ] );
		foreach ( $ids as $id ) {
			$members[ $id ] = [
				'first' => (string) get_post_meta( $id, '_swimclma_first_name', true ),
				'last'  => (string) get_post_meta( $id, '_swimclma_last_name', true ),
				'born'  => (string) get_post_meta( $id, '_swimclma_date_of_birth', true ),
			];
		}
		return $members;
	}

	/**
	 * Store one swimmer's times from a meet on a member. Importing the same
	 * meet again replaces what that meet gave before.
	 *
	 * @return int Number of swims stored.
	 */
	public static function store( int $member_id, array $meet, array $times ): int {
		$by_pool = [];
		foreach ( $times as $swim ) {
			[ $pool, $discipline ] = explode( '|', $swim['discipline'], 2 );
			$date = $swim['date'] ?: $meet['date'];
			$slot = $pool . '|' . $date;
			$by_pool[ $slot ] ??= [ 'date' => $date, 'pool' => $pool, 'times' => [] ];
			// The faster of two swims in one day (heats and final).
			$old = $by_pool[ $slot ]['times'][ $discipline ] ?? '';
			if ( '' === $old || (float) Croswim::seconds( $swim['time'] ) < (float) Croswim::seconds( $old ) ) {
				$by_pool[ $slot ]['times'][ $discipline ] = $swim['time'];
			}
		}

		$key    = md5( self::plain( $meet['name'] ) . '|' . $meet['date'] );
		$stored = array_values( array_filter( self::stored( $member_id ), static fn( $m ) => $m['key'] !== $key ) );
		$count  = 0;
		foreach ( $by_pool as $day ) {
			$stored[] = [ 'key' => $key, 'date' => $day['date'], 'name' => $meet['name'], 'pool' => $day['pool'], 'times' => $day['times'] ];
			$count   += count( $day['times'] );
		}
		usort( $stored, static fn( $a, $b ) => strcmp( $b['date'], $a['date'] ) );
		update_post_meta( $member_id, self::META_RESULTS, wp_slash( $stored ) );
		return $count;
	}

	/** @return array<int, array{key:string, date:string, name:string, pool:string, times:array}> */
	public static function stored( int $member_id ): array {
		$data = get_post_meta( $member_id, self::META_RESULTS, true );
		return is_array( $data ) ? $data : [];
	}

	/** Remove every result imported from files. */
	public static function forget( int $member_id ): void {
		delete_post_meta( $member_id, self::META_RESULTS );
	}

	/** Stored results as CompetitionEntries rows, without swims already entered by hand. */
	public static function as_entries( int $member_id, array $entries ): array {
		return Croswim::meets_as_entries( self::stored( $member_id ), $entries );
	}

	// ── Helpers ──────────────────────────────────────────────────────────────

	/** "25" or "50" from a LENEX course (LCM, SCM) or an SDIF course code (1/S, 3/L); "" otherwise. */
	private static function pool( string $course ): string {
		return match ( strtoupper( $course ) ) {
			'LCM', '3', 'L' => '50',
			'SCM', '1', 'S' => '25',
			default => '',
		};
	}

	private static function known( string $discipline ): bool {
		return isset( PostTypes\Competition::DISCIPLINES[ $discipline ] ) && ! str_contains( $discipline, 'relay' );
	}

	/** "00:01:02.34" (LENEX), "1:02.34" or "30.12" (SDIF) => "1:02.34" or "30.12"; "" for NT, DQ and the like. */
	private static function time( string $raw ): string {
		$raw = strtoupper( trim( $raw ) );
		if ( ! preg_match( '/^(?:(\d{1,2}):)?(?:(\d{1,2}):)?(\d{1,2})\.(\d{2})$/', $raw, $m ) ) {
			return '';
		}
		// With two colons the first part is hours.
		[ $h, $min ] = '' !== ( $m[2] ?? '' ) ? [ (int) $m[1], (int) $m[2] ] : [ 0, (int) ( $m[1] ?? 0 ) ];
		$min += 60 * $h;
		$sec  = (int) $m[3];
		if ( 0 === $min && 0 === $sec && '00' === $m[4] ) {
			return '';
		}
		return $min ? sprintf( '%d:%02d.%s', $min, $sec, $m[4] ) : sprintf( '%d.%s', $sec, $m[4] );
	}

	/** "2026-01-11" stays; anything else gives "". */
	private static function date( string $raw ): string {
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';
	}

	/** SDIF dates are MMDDYYYY. */
	private static function mmddyyyy( string $raw ): string {
		return preg_match( '/^(\d{2})(\d{2})(\d{4})$/', $raw, $m ) && checkdate( (int) $m[1], (int) $m[2], (int) $m[3] ) ? "$m[3]-$m[1]-$m[2]" : '';
	}

	/** SDIF files are plain ASCII, but some software writes Latin-1 names. */
	private static function utf8( string $line ): string {
		return mb_check_encoding( $line, 'UTF-8' ) ? $line : mb_convert_encoding( $line, 'UTF-8', 'ISO-8859-1' );
	}

	public static function plain( string $name ): string {
		return strtolower( remove_accents( trim( (string) preg_replace( '/\s+/u', ' ', $name ) ) ) );
	}

	private static function unreadable(): \WP_Error {
		return new \WP_Error( 'unreadable', __( 'The file could not be read, so nothing was changed. Export the results again from your meet software as LENEX or SDIF.', 'swim-club-manager' ) );
	}
}
