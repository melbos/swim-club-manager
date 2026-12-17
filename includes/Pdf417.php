<?php
/**
 * PDF417 barcode, limited to what the Croatian HUB 3A payment slip asks for:
 * byte compaction, 9 data columns, error correction level 4.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Pdf417 {

    private const COLUMNS  = 9;
    private const EC_LEVEL = 4;
    private const EC_WORDS = 32; // 2 ^ ( level + 1 )
    private const START    = '11111111010101000';
    private const STOP     = '111111101000101001';

    /** Modules across one row: start, left indicator, data, right indicator, stop. */
    public const WIDTH = 17 * ( self::COLUMNS + 3 ) + 18;

    /** @return string[] One string of 1 (bar) and 0 (space) per row. */
    public static function rows( string $data ): array {
        $words = self::compact( $data );
        $rows  = max( 3, (int) ceil( ( count( $words ) + 1 + self::EC_WORDS ) / self::COLUMNS ) );
        if ( $rows > 90 ) {
            throw new \LengthException( 'Too much data for one barcode.' );
        }

        // The first codeword says how many there are, itself and the padding included.
        $length = $rows * self::COLUMNS - self::EC_WORDS;
        $words  = array_pad( array_merge( [ $length ], $words ), $length, 900 );
        $words  = array_merge( $words, self::error_correction( $words ) );

        $clusters = require __DIR__ . '/data/pdf417-patterns.php';
        $third    = intdiv( $rows - 1, 3 );
        $level    = self::EC_LEVEL * 3 + ( $rows - 1 ) % 3;
        $result   = [];

        foreach ( array_chunk( $words, self::COLUMNS ) as $r => $row ) {
            $base  = intdiv( $r, 3 ) * 30;
            $left  = [ $third, $level, self::COLUMNS - 1 ][ $r % 3 ];
            $right = [ self::COLUMNS - 1, $third, $level ][ $r % 3 ];
            $bits  = self::START;
            foreach ( array_merge( [ $base + $left ], $row, [ $base + $right ] ) as $word ) {
                $bits .= sprintf( '%017b', hexdec( substr( $clusters[ $r % 3 ], $word * 5, 5 ) ) );
            }
            $result[] = $bits . self::STOP;
        }

        return $result;
    }

    /** Six bytes become five base-900 codewords; the remainder goes one byte each. @return int[] */
    private static function compact( string $data ): array {
        $words = [ 0 === strlen( $data ) % 6 ? 924 : 901 ];
        $full  = strlen( $data ) - strlen( $data ) % 6;

        for ( $i = 0; $i < $full; $i += 6 ) {
            // Long division, so it also works where PHP integers have 32 bits.
            $digits = [ 0, 0, 0, 0, 0 ];
            foreach ( unpack( 'C6', substr( $data, $i, 6 ) ) as $carry ) {
                for ( $d = 4; $d >= 0; $d-- ) {
                    $value        = $digits[ $d ] * 256 + $carry;
                    $digits[ $d ] = $value % 900;
                    $carry        = intdiv( $value, 900 );
                }
            }
            array_push( $words, ...$digits );
        }
        for ( $i = $full; $i < strlen( $data ); $i++ ) {
            $words[] = ord( $data[ $i ] );
        }

        return $words;
    }

    /** Reed-Solomon over the field of 929 elements. @param int[] $words @return int[] */
    private static function error_correction( array $words ): array {
        $generator = [ 1 ];
        $root      = 1;
        for ( $i = 1; $i <= self::EC_WORDS; $i++ ) {
            $root = $root * 3 % 929;
            $next = [];
            for ( $j = 0; $j <= count( $generator ); $j++ ) {
                $next[] = ( ( $generator[ $j ] ?? 0 ) + ( 929 - $root ) * ( $generator[ $j - 1 ] ?? 0 ) ) % 929;
            }
            $generator = $next;
        }

        $remainder = array_fill( 0, self::EC_WORDS, 0 );
        foreach ( $words as $word ) {
            $factor      = ( $word + array_shift( $remainder ) ) % 929;
            $remainder[] = 0;
            foreach ( $remainder as $j => $value ) {
                $remainder[ $j ] = ( $value + ( 929 - $factor ) * $generator[ $j + 1 ] ) % 929;
            }
        }

        return array_map( static fn( $value ) => ( 929 - $value ) % 929, $remainder );
    }
}
