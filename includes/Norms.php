<?php
/**
 * Qualifying times ("norme") the club enters, for example for the national
 * championships of each age category. They change every season, so the club
 * pastes them in Settings, one per line:
 *
 *   name; gender; born from; born to; pool; event; time
 *   DP kadeti; Ž; 2011; 2012; 50; 100 leđno; 1:12.50
 *
 * Gender is M or Ž/F (or "-" for both). The event can be written as
 * "100 leđno", "100m backstroke" or "100m_back". Lines that can't be read
 * are reported back and left out.
 *
 * A points standard, as the federation sets for cadets, is one line for all
 * events: "sve" (or "all") as the event and the points as the time:
 *
 *   DP kadeti; Ž; 2012; 2013; 25; sve; 450 bodova
 *
 * The time for each event then follows from the World Aquatics base times
 * (data/wa-base-times.php): time = base × (1000 / points)^(1/3).
 *
 * The member's profile and the parent account then show, next to each
 * personal best, how far it is from the nearest norm not yet met, or that
 * a norm is met.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Norms {

    public const OPTION = 'swimclma_norms';

    /** Words for each stroke, in Croatian and English. */
    private const STROKE_WORDS = [
        'free'   => [ 'slobodno', 'slob', 'free', 'freestyle', 'kraul' ],
        'back'   => [ 'leđno', 'ledno', 'leđa', 'back', 'backstroke' ],
        'breast' => [ 'prsno', 'prsa', 'breast', 'breaststroke' ],
        'fly'    => [ 'leptir', 'delfin', 'fly', 'butterfly' ],
        'medley' => [ 'mješovito', 'mjesovito', 'mješ', 'medley', 'im', 'individual medley' ],
    ];

    /** @return array<int, array{name:string, gender:string, from:int, to:int, pool:string, event:string, seconds:float, time:string}> */
    public static function all(): array {
        $norms = get_option( self::OPTION, [] );
        return is_array( $norms ) ? $norms : [];
    }

    /**
     * Read pasted lines. Accepts ; or tab as separator, and a header line.
     *
     * @return array{norms: array<int, array<string,mixed>>, errors: string[]}
     */
    public static function parse( string $text ): array {
        $norms  = [];
        $errors = [];
        foreach ( preg_split( '/\R/', $text ) as $n => $line ) {
            $line = trim( $line );
            if ( '' === $line || str_starts_with( $line, '#' ) ) {
                continue;
            }
            $cells = array_map( 'trim', preg_split( '/\s*[;\t]\s*/', $line ) );
            if ( count( $cells ) < 7 ) {
                if ( 0 !== $n ) { // The first line may be a header.
                    /* translators: %d: line number */
                    $errors[] = sprintf( __( 'Line %d: seven columns are needed.', 'swim-club-manager' ), $n + 1 );
                }
                continue;
            }
            [ $name, $gender, $from, $to, $pool, $event, $time ] = $cells;
            $gender  = self::gender( $gender );
            $pool    = (string) (int) $pool;
            $points  = 0;
            if ( in_array( mb_strtolower( $event ), [ 'sve', 'svi', 'all', '*' ], true ) && preg_match( '/^(\d{2,4})\s*\p{L}*\.?$/u', $time, $pm ) ) {
                $points  = (int) $pm[1];
                $event   = '*';
                $seconds = 0.0;
                $time    = $points . ' ' . __( 'points', 'swim-club-manager' );
            } else {
                $event   = self::event( $event );
                $seconds = DB\CompetitionEntries::time_to_seconds( $time );
            }
            if ( 0 === $n && null === $seconds ) {
                continue; // Header.
            }
            if ( '' === $name || null === $gender || ! in_array( $pool, [ '25', '50' ], true ) || '' === $event || null === $seconds || ! is_numeric( $from ) || ! is_numeric( $to ) || ( $points && ( $points < 1 || $points > 1200 ) ) ) {
                /* translators: %d: line number */
                $errors[] = sprintf( __( 'Line %d could not be read.', 'swim-club-manager' ), $n + 1 );
                continue;
            }
            $norms[] = [
                'name'    => sanitize_text_field( $name ),
                'gender'  => $gender,
                'from'    => min( (int) $from, (int) $to ),
                'to'      => max( (int) $from, (int) $to ),
                'pool'    => $pool,
                'event'   => $event,
                'seconds' => $seconds,
                'time'    => sanitize_text_field( str_replace( ',', '.', $time ) ),
                'points'  => $points,
            ];
        }
        return [ 'norms' => $norms, 'errors' => $errors ];
    }

    /** The norms as lines to edit again in Settings. */
    public static function as_text(): string {
        $labels = [ 'm' => 'M', 'f' => 'Ž', '' => '-' ];
        $lines  = [];
        foreach ( self::all() as $norm ) {
            $points  = (int) ( $norm['points'] ?? 0 );
            $lines[] = implode( '; ', [ $norm['name'], $labels[ $norm['gender'] ] ?? '-', $norm['from'], $norm['to'], $norm['pool'], $points ? 'sve' : $norm['event'], $points ? $points . ' bodova' : $norm['time'] ] );
        }
        return implode( "\n", $lines );
    }

    /** m, f, '' for both, or null. */
    private static function gender( string $value ): ?string {
        $value = mb_strtolower( trim( $value ) );
        return match ( true ) {
            in_array( $value, [ 'm', 'muški', 'muski', 'male', 'boys', 'men' ], true )                  => 'm',
            in_array( $value, [ 'ž', 'z', 'f', 'w', 'ženski', 'zenski', 'female', 'girls', 'women' ], true ) => 'f',
            in_array( $value, [ '-', '', 'svi', 'all', 'both' ], true )                                    => '',
            default                                                                                     => null,
        };
    }

    /** A discipline key from "100 leđno", "100m Backstroke" or "100m_back"; '' if unknown. */
    public static function event( string $value ): string {
        $value = mb_strtolower( trim( $value ) );
        if ( isset( Disciplines::all()[ $value ] ) ) {
            return $value;
        }
        // The "m" for metres is optional, and must not eat the first letter of "mješovito" or "medley".
        if ( ! preg_match( '/^(\d+)\s*(?:m(?!j|ed))?\s*(.+)$/u', $value, $m ) ) {
            return '';
        }
        $words = trim( $m[2] );
        foreach ( self::STROKE_WORDS as $stroke => $names ) {
            foreach ( $names as $name ) {
                if ( $words === $name || str_starts_with( $words, $name . ' ' ) ) {
                    $slug = $m[1] . 'm_' . $stroke;
                    return isset( Disciplines::all()[ $slug ] ) ? $slug : '';
                }
            }
        }
        return '';
    }

    /**
     * The norms for this member and event: same gender (or both), born in the
     * range, same pool.
     *
     * @return array<int, array<string,mixed>>
     */
    public static function for_member( int $member_id, string $event, string $pool ): array {
        $born   = (int) substr( (string) get_post_meta( $member_id, '_swimclma_date_of_birth', true ), 0, 4 );
        $gender = (string) get_post_meta( $member_id, '_swimclma_gender', true );
        $found  = [];
        foreach ( self::all() as $n ) {
            if ( $n['pool'] !== $pool || $born < $n['from'] || $born > $n['to'] || ( '' !== $n['gender'] && $n['gender'] !== $gender ) ) {
                continue;
            }
            if ( ! empty( $n['points'] ) ) {
                // A points standard: the time for this event, from the base time for the member's gender.
                $seconds = '' !== $gender ? self::time_for_points( (int) $n['points'], $event, $pool, $gender ) : null;
                if ( null === $seconds ) {
                    continue;
                }
                $n['event']   = $event;
                $n['seconds'] = $seconds;
                $n['time']    = self::clock( $seconds ) . ' (' . $n['points'] . ')';
            } elseif ( $n['event'] !== $event ) {
                continue;
            }
            $found[] = $n;
        }
        return $found;
    }

    /** Whether a norm exists for this event, but can't be picked because the member's gender is not entered. */
    public static function needs_gender( int $member_id, string $event, string $pool ): bool {
        if ( '' !== (string) get_post_meta( $member_id, '_swimclma_gender', true ) ) {
            return false;
        }
        $born = (int) substr( (string) get_post_meta( $member_id, '_swimclma_date_of_birth', true ), 0, 4 );
        foreach ( self::all() as $n ) {
            if ( $n['pool'] !== $pool || $born < $n['from'] || $born > $n['to'] ) {
                continue;
            }
            if ( empty( $n['points'] ) ? $n['event'] === $event : isset( self::base_times()[ $pool ]['f'][ $event ] ) ) {
                return true;
            }
        }
        return false;
    }

    /** @return array<string, array<string, array<string,float>>> */
    public static function base_times(): array {
        static $base = null;
        return $base ??= require __DIR__ . '/data/wa-base-times.php';
    }

    /** World Aquatics points for a time, or null without a base time. */
    public static function points( float $seconds, string $event, string $pool, string $gender ): ?int {
        $base = self::base_times()[ $pool ][ $gender ][ $event ] ?? null;
        return $base && $seconds > 0 ? (int) floor( 1000 * ( $base / $seconds ) ** 3 ) : null;
    }

    /** The time that scores the given points, rounded down to hundredths (a faster time scores more). */
    public static function time_for_points( int $points, string $event, string $pool, string $gender ): ?float {
        $base = self::base_times()[ $pool ][ $gender ][ $event ] ?? null;
        return $base && $points > 0 ? floor( 100 * $base * ( 1000 / $points ) ** ( 1 / 3 ) ) / 100 : null;
    }

    /** 72.5 => "1:12.50". */
    public static function clock( float $seconds ): string {
        $minutes = (int) floor( $seconds / 60 );
        $rest    = number_format( $seconds - 60 * $minutes, 2, '.', '' );
        return $minutes ? $minutes . ':' . str_pad( $rest, 5, '0', STR_PAD_LEFT ) : $rest;
    }

    /**
     * Where a personal best stands: the nearest norm still to reach, or the
     * hardest norm already met.
     *
     * @return array{met:bool, name:string, time:string, gap:float}|null
     */
    public static function status( int $member_id, string $event, string $pool, float $seconds ): ?array {
        $norms = self::for_member( $member_id, $event, $pool );
        if ( ! $norms ) {
            return null;
        }
        $open = array_filter( $norms, static fn( $n ) => $seconds > $n['seconds'] );
        if ( $open ) {
            usort( $open, static fn( $a, $b ) => $b['seconds'] <=> $a['seconds'] ); // Nearest first.
            $n = $open[0];
            return [ 'met' => false, 'name' => $n['name'], 'time' => $n['time'], 'gap' => round( $seconds - $n['seconds'], 2 ) ];
        }
        usort( $norms, static fn( $a, $b ) => $a['seconds'] <=> $b['seconds'] ); // Hardest first.
        return [ 'met' => true, 'name' => $norms[0]['name'], 'time' => $norms[0]['time'], 'gap' => 0.0 ];
    }

    /** "1,32 s" or "1:02,10" in the site's number format. */
    public static function format_gap( float $gap ): string {
        return $gap >= 60
            ? sprintf( '%d:%s', (int) floor( $gap / 60 ), str_pad( number_format_i18n( fmod( $gap, 60 ), 2 ), 5, '0', STR_PAD_LEFT ) )
            : number_format_i18n( $gap, 2 ) . ' s';
    }
}
