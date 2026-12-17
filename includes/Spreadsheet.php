<?php
/**
 * Reads the rows of an Excel (.xlsx) or CSV file as plain text.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Spreadsheet {

    const MAX_ROWS    = 2000;
    const MAX_COLUMNS = 60;
    const MAX_CELL    = 2000;

    /** Largest unpacked part of an .xlsx file, so that a tiny archive can't fill the memory. */
    const MAX_PART = 30 * MB_IN_BYTES;

    /**
     * @return array|\WP_Error Row number in the file => cells by column number (from 0); empty rows are left out.
     */
    public static function read( string $path ) {
        $content = file_get_contents( $path );
        if ( false === $content || '' === trim( $content ) ) {
            return new \WP_Error( 'empty', __( 'The file is empty.', 'swim-club-manager' ) );
        }
        if ( str_starts_with( $content, "PK\x03\x04" ) ) {
            $rows = self::read_xlsx( $path );
        } elseif ( str_starts_with( $content, "\xD0\xCF\x11\xE0" ) ) {
            return new \WP_Error( 'old_excel', __( 'This is an old or password-protected Excel file. Open it in Excel, choose Save As and the type "Excel Workbook (.xlsx)", without a password.', 'swim-club-manager' ) );
        } else {
            return self::read_text( $content );
        }
        return self::checked( $rows );
    }

    /**
     * Rows of a CSV file, or of a list pasted from Word, Excel or an email.
     *
     * @return array|\WP_Error Same as read().
     */
    public static function read_text( string $content ) {
        // Word puts a tab after the number of each item, which would move the columns of a table.
        $content = preg_replace( '/(^|\t)\d{1,3}[.)]\t/m', '$1', $content ) ?? $content;
        return self::checked( self::read_csv( $content ) );
    }

    /** @param array|\WP_Error $rows */
    private static function checked( $rows ) {
        if ( ! is_wp_error( $rows ) && ! $rows ) {
            return new \WP_Error( 'empty', __( 'The file is empty.', 'swim-club-manager' ) );
        }
        if ( ! is_wp_error( $rows ) && count( $rows ) > self::MAX_ROWS ) {
            /* translators: %d: number of rows */
            return new \WP_Error( 'too_long', sprintf( __( 'The file has too many rows. Split it into files of up to %d rows.', 'swim-club-manager' ), self::MAX_ROWS ) );
        }
        return $rows;
    }

    // ── CSV ───────────────────────────────────────────────────────────────────

    private static function read_csv( string $content ) {
        if ( str_starts_with( $content, "\xFF\xFE" ) || str_starts_with( $content, "\xFE\xFF" ) ) {
            $content = extension_loaded( 'iconv' ) ? iconv( 'UTF-16', 'UTF-8//IGNORE', $content ) : false;
        } elseif ( str_starts_with( $content, "\xEF\xBB\xBF" ) ) {
            $content = substr( $content, 3 );
        } elseif ( ! preg_match( '//u', $content ) ) {
            // Excel on Windows saves plain CSV in the Central European code page.
            $content = extension_loaded( 'iconv' ) ? iconv( 'CP1250', 'UTF-8//IGNORE', $content ) : false;
        }
        if ( ! is_string( $content ) || str_contains( $content, "\0" ) ) {
            return new \WP_Error( 'unreadable', __( 'This file can\'t be read. Save the list as an Excel workbook (.xlsx) and try again.', 'swim-club-manager' ) );
        }

        // Excel may write the separator in the first line.
        $separator = null;
        if ( preg_match( '/^"?sep=(.)"?\R/i', $content, $m ) ) {
            $separator = $m[1];
            $content   = substr( $content, strlen( $m[0] ) );
        }
        if ( null === $separator ) {
            $start  = implode( "\n", array_slice( preg_split( '/\R/', ltrim( $content ), 11 ), 0, 10 ) );
            $counts = [ ';' => substr_count( $start, ';' ), ',' => substr_count( $start, ',' ), "\t" => substr_count( $start, "\t" ) ];
            arsort( $counts );
            $separator = (string) array_key_first( $counts );
            // "Ana Horvat, 2015." is one person, not two columns.
            if ( ',' === $separator && MemberImport::is_list( array_map( static fn( $line ) => [ trim( $line ) ], explode( "\n", $start ) ) ) ) {
                $separator = "\t";
            }
        }

        $file = new \SplTempFileObject();
        $file->fwrite( $content );
        $file->rewind();

        $rows = [];
        $line = 0;
        while ( ! $file->eof() && count( $rows ) <= self::MAX_ROWS ) {
            $cells = $file->fgetcsv( $separator, '"', '' );
            ++$line;
            if ( is_array( $cells ) ) {
                self::add_row( $rows, $line, $cells );
            }
        }
        return $rows;
    }

    // ── XLSX ──────────────────────────────────────────────────────────────────

    private static function read_xlsx( string $path ) {
        if ( ! class_exists( \ZipArchive::class ) || ! class_exists( \XMLReader::class ) ) {
            return new \WP_Error( 'no_zip', __( 'Your hosting can\'t open Excel files. In Excel choose Save As and the type "CSV UTF-8", and upload that file.', 'swim-club-manager' ) );
        }
        $unreadable = new \WP_Error( 'unreadable', __( 'This file can\'t be read. Save the list as an Excel workbook (.xlsx) and try again.', 'swim-club-manager' ) );
        $zip        = new \ZipArchive();
        if ( true !== $zip->open( $path ) ) {
            return $unreadable;
        }

        // Sheets in the order of their tabs, without the hidden ones.
        $sheets    = [];
        $date_1904 = false;
        foreach ( self::elements( self::part( $zip, 'xl/workbook.xml' ), [ 'sheet', 'workbookPr' ] ) as [ $name, $attributes ] ) {
            if ( 'workbookPr' === $name ) {
                $date_1904 = in_array( $attributes['date1904'] ?? '', [ '1', 'true' ], true );
            } elseif ( 'visible' === ( $attributes['state'] ?? 'visible' ) ) {
                $sheets[] = $attributes['id'] ?? '';
            }
        }
        $targets = [];
        foreach ( self::elements( self::part( $zip, 'xl/_rels/workbook.xml.rels' ), [ 'Relationship' ] ) as [ , $attributes ] ) {
            $target                                = $attributes['Target'] ?? '';
            $targets[ $attributes['Id'] ?? '' ] = str_starts_with( $target, '/' ) ? ltrim( $target, '/' ) : 'xl/' . $target;
        }

        $strings = self::shared_strings( self::part( $zip, 'xl/sharedStrings.xml' ) );
        $rows    = [];
        foreach ( $sheets as $id ) {
            $rows = self::sheet_rows( self::part( $zip, $targets[ $id ] ?? '' ), $strings, $date_1904 );
            if ( $rows ) {
                break;
            }
        }
        $zip->close();
        return $sheets ? $rows : $unreadable;
    }

    private static function part( \ZipArchive $zip, string $name ): string {
        $info = '' === $name ? false : $zip->statName( $name );
        if ( ! $info || $info['size'] > self::MAX_PART ) {
            return '';
        }
        return (string) $zip->getFromName( $name, self::MAX_PART );
    }

    private static function reader( string $xml ): ?\XMLReader {
        $reader = '' === $xml ? false : \XMLReader::XML( $xml, null, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING );
        return $reader ?: null;
    }

    /** Name and attributes (without namespace prefixes) of the given elements. */
    private static function elements( string $xml, array $names ): array {
        $found  = [];
        $reader = self::reader( $xml );
        while ( $reader && $reader->read() ) {
            if ( \XMLReader::ELEMENT !== $reader->nodeType || ! in_array( $reader->localName, $names, true ) ) {
                continue;
            }
            $name       = $reader->localName;
            $attributes = [];
            while ( $reader->moveToNextAttribute() ) {
                $attributes[ $reader->localName ] = $reader->value;
            }
            $found[] = [ $name, $attributes ];
        }
        return $found;
    }

    private static function shared_strings( string $xml ): array {
        $strings = [];
        $text    = '';
        $in_text = false;
        $skip    = false;
        $reader  = self::reader( $xml );
        while ( $reader && $reader->read() ) {
            $name = $reader->localName;
            if ( \XMLReader::ELEMENT === $reader->nodeType ) {
                if ( 'si' === $name ) {
                    $text = '';
                    if ( $reader->isEmptyElement ) {
                        $strings[] = '';
                    }
                } elseif ( 'rPh' === $name ) {
                    $skip = ! $reader->isEmptyElement; // pronunciation, not part of the text
                } elseif ( 't' === $name ) {
                    $in_text = ! $reader->isEmptyElement;
                }
            } elseif ( \XMLReader::END_ELEMENT === $reader->nodeType ) {
                if ( 'si' === $name ) {
                    $strings[] = $text;
                } elseif ( 'rPh' === $name ) {
                    $skip = false;
                } elseif ( 't' === $name ) {
                    $in_text = false;
                }
            } elseif ( $in_text && ! $skip ) {
                $text .= $reader->value;
            }
        }
        return $strings;
    }

    private static function sheet_rows( string $xml, array $strings, bool $date_1904 ): array {
        $rows    = [];
        $cells   = [];
        $line    = 0;
        $column  = -1;
        $type    = '';
        $value   = '';
        $in_text = false;
        $reader  = self::reader( $xml );

        while ( $reader && $reader->read() && count( $rows ) <= self::MAX_ROWS ) {
            $name = $reader->localName;
            if ( \XMLReader::ELEMENT === $reader->nodeType ) {
                if ( 'row' === $name ) {
                    $line   = (int) $reader->getAttribute( 'r' ) ?: $line + 1;
                    $cells  = [];
                    $column = -1;
                } elseif ( 'c' === $name ) {
                    $place  = preg_replace( '/[^A-Z]/', '', (string) $reader->getAttribute( 'r' ) );
                    $column = '' === $place ? $column + 1 : self::column_number( $place );
                    $type   = (string) $reader->getAttribute( 't' );
                    $value  = '';
                } elseif ( 'v' === $name || 't' === $name ) {
                    $in_text = ! $reader->isEmptyElement;
                }
            } elseif ( \XMLReader::END_ELEMENT === $reader->nodeType ) {
                if ( 'v' === $name || 't' === $name ) {
                    $in_text = false;
                } elseif ( 'c' === $name ) {
                    if ( 's' === $type ) {
                        $value = $strings[ (int) $value ] ?? '';
                    } elseif ( 'e' === $type ) {
                        $value = ''; // #N/A and other formula errors
                    } elseif ( in_array( $type, [ '', 'n' ], true ) && is_numeric( $value ) ) {
                        // Long numbers can be written as 1.2345678901E10.
                        $number = (float) $value;
                        $value  = floor( $number ) === $number ? number_format( $number, 0, '', '' ) : (string) $number;
                        // Day numbers in old Mac files start four years later.
                        if ( $date_1904 && $number > 1000 && $number < 60000 ) {
                            $value = (string) ( (int) $number + 1462 );
                        }
                    }
                    $cells[ $column ] = $value;
                } elseif ( 'row' === $name ) {
                    self::add_row( $rows, $line, $cells );
                }
            } elseif ( $in_text ) {
                $value .= $reader->value;
            }
        }
        return $rows;
    }

    private static function column_number( string $letters ): int {
        $number = 0;
        foreach ( str_split( $letters ) as $letter ) {
            $number = $number * 26 + ord( $letter ) - 64;
        }
        return $number - 1;
    }

    /** Keep the row if there is any text in it. */
    private static function add_row( array &$rows, int $line, array $cells ): void {
        $clean = [];
        foreach ( $cells as $column => $value ) {
            // \x{A0} is the space that comes along when a list is copied from a website.
            $value = trim( str_replace( "\u{A0}", ' ', (string) $value ) );
            if ( '' !== $value && $column < self::MAX_COLUMNS ) {
                $clean[ $column ] = mb_substr( $value, 0, self::MAX_CELL );
            }
        }
        if ( $clean ) {
            $rows[ $line ] = $clean;
        }
    }
}
