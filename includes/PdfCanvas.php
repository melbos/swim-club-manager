<?php
/**
 * A one-page PDF drawn in millimetres from the top left, with the letters
 * carried inside the file (Manrope outlines, data/slip-font.php), so č, ć, đ,
 * š and ž look the same on every phone. Used by the payment slip and the
 * membership application form. Nothing is sent to another service.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

abstract class PdfCanvas {

    protected string $out = '';

    /** @var array<string,array{0:int,1:string}> */
    protected array $glyphs = [];

    /** @var array<string,int> Character => code in the PDF font. */
    protected array $used = [];

    /**
     * @param float  $width  Page width in mm.
     * @param float  $height Page height in mm.
     * @param string $stroke Line colour as "r g b", 0–1.
     */
    public function __construct(
        protected float $width,
        protected float $height,
        protected string $stroke = '0 0 0'
    ) {
        $this->glyphs = require __DIR__ . '/data/slip-font.php';
    }

    protected function y( float $y ): float {
        return $this->height - $y;
    }

    /** Numbers in a PDF always use a decimal point, whatever the site's locale. */
    protected static function n( float ...$numbers ): string {
        return implode( ' ', array_map( static fn( $n ) => rtrim( rtrim( number_format( $n, 3, '.', '' ), '0' ), '.' ), $numbers ) );
    }

    protected function path( float $x1, float $y1, float $x2, float $y2 ): string {
        return self::n( $x1, $this->y( $y1 ) ) . ' m ' . self::n( $x2, $this->y( $y2 ) ) . ' l';
    }

    protected function line( float $x1, float $y1, float $x2, float $y2, float $width = 0.25 ): void {
        $this->out .= $this->stroke . ' RG ' . self::n( $width ) . ' w ' . $this->path( $x1, $y1, $x2, $y2 ) . " S\n";
    }

    protected function box( float $x, float $y, float $w, float $h, string $fill, float $border = 0.25 ): void {
        $this->out .= $fill . ' rg ' . $this->stroke . ' RG ' . self::n( $border ) . ' w ' . self::n( $x, $this->y( $y + $h ), $w, $h ) . " re B\n";
    }

    /** A filled rectangle without a border. */
    protected function fill( float $x, float $y, float $w, float $h, string $fill ): void {
        $this->out .= $fill . ' rg ' . self::n( $x, $this->y( $y + $h ), $w, $h ) . " re f\n";
    }

    /** Width of a text in mm at a size in points. */
    protected function measure( string $text, float $size ): float {
        $units = 0;
        foreach ( mb_str_split( $text ) as $character ) {
            $units += $this->glyphs[ $this->glyph( $character ) ][0];
        }
        return $units / 1000 * $size * 25.4 / 72;
    }

    /** A character the font has: an accented letter it lacks loses its accent, anything else becomes a space. */
    private function glyph( string $character ): string {
        if ( isset( $this->glyphs[ $character ] ) ) {
            return $character;
        }
        $character = substr( remove_accents( $character ), 0, 1 );
        return isset( $this->glyphs[ $character ] ) ? $character : ' ';
    }

    /** Text shrinks to fit $max mm. $y is the baseline. */
    protected function text( float $x, float $y, string $text, float $size, float $max, string $align = 'left', string $color = '0 0 0' ): void {
        if ( '' === $text ) {
            return;
        }
        $hex = '';
        foreach ( mb_str_split( $text ) as $character ) {
            $character             = $this->glyph( $character );
            $this->used[ $character ] ??= count( $this->used ) + 1;
            $hex                  .= sprintf( '%02X', $this->used[ $character ] );
        }
        $em    = $size * 25.4 / 72; // Points to millimetres.
        $width = $this->measure( $text, $size );
        if ( $width > $max ) {
            $em   *= $max / $width;
            $width = $max;
        }
        $x -= 'right' === $align ? $width : ( 'center' === $align ? $width / 2 : 0 );

        $this->out .= $color . ' rg BT /F1 ' . self::n( $em ) . ' Tf ' . self::n( $x, $this->y( $y ) ) . ' Td <' . $hex . "> Tj ET\n";
    }

    /**
     * A paragraph broken into lines no wider than $max mm.
     *
     * @return float The baseline after the last line, for what comes next.
     */
    protected function paragraph( float $x, float $y, string $text, float $size, float $max, float $leading = 1.45, string $color = '0 0 0' ): float {
        $step = $size * 25.4 / 72 * $leading;
        $line = '';
        foreach ( preg_split( '/\s+/', trim( $text ) ) as $word ) {
            $try = '' === $line ? $word : "$line $word";
            if ( '' !== $line && $this->measure( $try, $size ) > $max ) {
                $this->text( $x, $y, $line, $size, $max, 'left', $color );
                $y   += $step;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        $this->text( $x, $y, $line, $size, $max, 'left', $color );
        return $y + $step;
    }

    protected function document( string $title ): string {
        $scale   = 72 / 25.4;
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::n( $this->width * $scale, $this->height * $scale ) . '] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            4 => self::stream( self::n( $scale, 0, 0, $scale, 0, 0 ) . " cm\n" . $this->out ),
        ];

        $count  = count( $this->used );
        $procs  = '';
        $names  = '';
        $widths = [];
        $map    = '';
        $next   = 8;
        foreach ( $this->used as $character => $code ) {
            $character        = (string) $character;
            [ $width, $path ] = $this->glyphs[ $character ];
            $objects[ $next ] = self::stream( "$width 0 -200 -400 1400 1200 d1\n" . ( '' === $path ? '' : "$path f" ) );
            $procs           .= "/g$code $next 0 R ";
            $names           .= "/g$code ";
            $widths[]         = $width;
            $map             .= sprintf( "<%02X> <%s>\n", $code, strtoupper( bin2hex( mb_convert_encoding( $character, 'UTF-16BE', 'UTF-8' ) ) ) );
            ++$next;
        }
        $objects[5] = '<< /Type /Font /Subtype /Type3 /FontBBox [-200 -400 1400 1200] /FontMatrix [0.001 0 0 0.001 0 0] /Resources << >>'
            . " /FirstChar 1 /LastChar $count /Widths [" . implode( ' ', $widths ) . "] /CharProcs << $procs>> /Encoding << /Type /Encoding /Differences [1 $names] >> /ToUnicode 6 0 R >>";

        $blocks = '';
        foreach ( array_chunk( explode( "\n", trim( $map ) ), 100 ) as $lines ) {
            $blocks .= count( $lines ) . " beginbfchar\n" . implode( "\n", $lines ) . "\nendbfchar\n";
        }
        $objects[6] = self::stream( "/CIDInit /ProcSet findresource begin 12 dict begin begincmap /CMapName /SC def /CMapType 2 def\n1 begincodespacerange <00> <FF> endcodespacerange\n{$blocks}endcmap end end" );
        $objects[7] = '<< /Title <FEFF' . strtoupper( bin2hex( mb_convert_encoding( $title, 'UTF-16BE', 'UTF-8' ) ) ) . '> >>';
        ksort( $objects );

        $pdf     = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = '';
        foreach ( $objects as $number => $body ) {
            $offsets .= sprintf( "%010d 00000 n \n", strlen( $pdf ) );
            $pdf     .= "$number 0 obj\n$body\nendobj\n";
        }
        $size = count( $objects ) + 1;

        return $pdf . "xref\n0 $size\n0000000000 65535 f \n$offsets" . "trailer\n<< /Size $size /Root 1 0 R /Info 7 0 R >>\nstartxref\n" . strlen( $pdf ) . "\n%%EOF\n";
    }

    protected static function stream( string $body ): string {
        $packed = function_exists( 'gzcompress' ) ? gzcompress( $body ) : false;
        return false === $packed
            ? '<< /Length ' . strlen( $body ) . " >>\nstream\n$body\nendstream"
            : '<< /Filter /FlateDecode /Length ' . strlen( $packed ) . " >>\nstream\n$packed\nendstream";
    }
}
