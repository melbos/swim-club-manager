<?php
/**
 * Payment slip for one month's membership fee: the data, the text behind the
 * 2D barcode, and a PDF in the layout of the Croatian HUB 3A form.
 *
 * Barcode rules: "Uputa o upotrebi PDF417 2D bar koda", HUB, version 6, 2022.
 * Everything is made on this website; nothing is sent to another service.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class PaymentSlip extends PdfCanvas {

    public const MODEL = 'HR00';

    private const MODULE      = 0.254; // Width of the narrowest bar; a row is three times as high.

    private const LINE   = '0.91 0.31 0.11';
    private const BAND   = '0.96 0.68 0.53';
    private const SHADE  = '0.98 0.87 0.81';
    private const GROUND = '0.99 0.94 0.91';

    public function __construct() {
        parent::__construct( 210.0, 102.0, self::LINE );
    }

    // ── Club details ──────────────────────────────────────────────────────────

    /** A Croatian IBAN without spaces, or an empty string if it isn't valid. */
    public static function sanitize_iban( string $iban ): string {
        $iban = strtoupper( (string) preg_replace( '/\s+/', '', $iban ) );
        if ( ! preg_match( '/^HR\d{19}$/', $iban ) ) {
            return '';
        }
        $remainder = 0;
        // "HR" moves to the end as 1727, followed by the two check digits.
        foreach ( str_split( substr( $iban, 4 ) . '1727' . substr( $iban, 2, 2 ) ) as $digit ) {
            $remainder = ( $remainder * 10 + (int) $digit ) % 97;
        }
        return 1 === $remainder ? $iban : '';
    }

    public static function is_ready(): bool {
        return '' !== self::sanitize_iban( (string) get_option( 'swimclma_club_iban', '' ) )
            && '' !== trim( (string) get_option( 'swimclma_club_name', '' ) );
    }

    // ── Data ──────────────────────────────────────────────────────────────────

    public static function reference( int $member_id, int $year, int $month ): string {
        return sprintf( '%d-%02d-%d', $member_id, $month, $year );
    }

    /**
     * @param array{member_id:int, year:int, month:int, amount:string} $fee
     * @return array<string,string>
     */
    public static function data( array $fee ): array {
        $member_id = (int) $fee['member_id'];
        $period    = sprintf( '%02d.%d.', $fee['month'], $fee['year'] );
        return self::make(
            $member_id,
            (string) $fee['amount'],
            self::reference( $member_id, (int) $fee['year'], (int) $fee['month'] ),
            // The month comes first: the barcode keeps only 35 characters.
            /* translators: 1: month and year, 2: member name */
            sprintf( __( 'Membership fee %1$s %2$s', 'swim-club-manager' ), $period, get_post_field( 'post_title', $member_id, 'raw' ) ),
            self::due_date( (int) $fee['year'], (int) $fee['month'] ),
            $period
        );
    }

    /**
     * The entry fee for a competition. Reference: member-entry-00, so it never
     * looks like a monthly fee (member-month-year).
     *
     * @param array{id:int, member_id:int, fee_amount:mixed, competition_title:string, competition_date:?string} $entry
     * @return array<string,string>
     */
    public static function competition( array $entry ): array {
        $member_id = (int) $entry['member_id'];
        $date      = $entry['competition_date'] ? strtotime( $entry['competition_date'] ) : 0;
        return self::make(
            $member_id,
            (string) $entry['fee_amount'],
            sprintf( '%d-%d-00', $member_id, (int) $entry['id'] ),
            /* translators: 1: competition name, 2: member name */
            sprintf( __( 'Entry fee %1$s %2$s', 'swim-club-manager' ), $entry['competition_title'], get_post_field( 'post_title', $member_id, 'raw' ) ),
            // Paid before the team leaves.
            $date ? gmdate( 'd.m.Y.', $date - DAY_IN_SECONDS ) : '',
            $entry['competition_title']
        );
    }

    /**
     * The enrolment fee for a season ("2026-27"). Reference: member-year.
     *
     * @return array<string,string>
     */
    public static function enrolment( int $member_id, string $season, string $amount ): array {
        $label = str_replace( '-', '/', $season );
        $start = (int) substr( $season, 0, 4 );
        return self::make(
            $member_id,
            $amount,
            sprintf( '%d-%d', $member_id, $start ),
            /* translators: 1: season, 2: member name */
            sprintf( __( 'Enrolment fee %1$s %2$s', 'swim-club-manager' ), $label, get_post_field( 'post_title', $member_id, 'raw' ) ),
            // Two weeks from today.
            wp_date( 'd.m.Y.', time() + 14 * DAY_IN_SECONDS ),
            $label
        );
    }

    /** @return array<string,string> */
    private static function make( int $member_id, string $amount, string $reference, string $description, string $due, string $period ): array {
        $name   = get_post_field( 'post_title', $member_id, 'raw' );
        $meta   = static fn( string $key ): string => trim( (string) get_post_meta( $member_id, $key, true ) );
        $option = static fn( string $key ): string => trim( wp_specialchars_decode( (string) get_option( $key, '' ), ENT_QUOTES ) );

        return [
            'amount'       => number_format( (float) $amount, 2, '.', '' ),
            'payer'        => $meta( '_swimclma_guardian_name' ) ?: $name,
            'payer_street' => $meta( '_swimclma_street' ),
            'payer_city'   => $meta( '_swimclma_city' ),
            'club'         => $option( 'swimclma_club_name' ),
            'club_street'  => $option( 'swimclma_club_street' ),
            'club_city'    => $option( 'swimclma_club_city' ),
            'iban'         => self::sanitize_iban( $option( 'swimclma_club_iban' ) ),
            'reference'    => $reference,
            'description'  => $description,
            'due'          => $due,
            'member'       => $name,
            'period'       => $period,
        ];
    }

    public static function due_date( int $year, int $month ): string {
        $day = min( 28, max( 1, (int) get_option( 'swimclma_slip_due_day', 15 ) ) );
        return sprintf( '%02d.%02d.%d.', $day, $month, $year );
    }

    /** @param array<string,string> $slip */
    public static function barcode_text( array $slip ): string {
        $fields = [
            [ 'HRVHUB30', 8 ],
            [ 'EUR', 3 ],
            [ str_pad( (string) (int) round( (float) $slip['amount'] * 100 ), 15, '0', STR_PAD_LEFT ), 15 ],
            [ $slip['payer'], 30 ],
            [ $slip['payer_street'], 27 ],
            [ $slip['payer_city'], 27 ],
            [ $slip['club'], 25 ],
            [ $slip['club_street'], 25 ],
            [ $slip['club_city'], 27 ],
            [ $slip['iban'], 21 ],
            [ self::MODEL, 4 ],
            [ $slip['reference'], 22 ],
            [ '', 4 ], // Purpose code.
            [ $slip['description'], 35 ],
        ];

        $text = '';
        foreach ( $fields as [ $value, $length ] ) {
            $text .= trim( mb_substr( self::allowed( $value ), 0, $length ) ) . "\n";
        }
        return $text;
    }

    /** Only the characters the HUB rules allow: "José & Co" becomes "Jose Co". */
    private static function allowed( string $value ): string {
        $value = (string) preg_replace_callback(
            '/[^0-9A-Za-zČčĆćĐđŠšŽž ,.:\-+?\'\/()]/u',
            static fn( $m ) => preg_replace( '/[^0-9A-Za-z\-\']/', ' ', remove_accents( $m[0] ) ),
            $value
        );
        return trim( (string) preg_replace( '/\s+/', ' ', $value ) );
    }

    // ── PDF ───────────────────────────────────────────────────────────────────

    /** @param array<string,string> $slip */
    public static function pdf( array $slip ): string {
        return ( new self() )->render( $slip );
    }

    /** @param array<string,string> $s */
    private function render( array $s ): string {
        $iban         = $s['iban'];
        $amount       = '=' . number_format( (float) $s['amount'], 2, ',', '' );

        // The form: the slip on the left, the payer's receipt on the right.
        $this->box( 4, 8, 143, 89, self::GROUND, 0.5 );
        $this->box( 4, 8, 143, 7, self::BAND, 0.5 );
        $this->box( 4, 8, 44, 23, '1 1 1', 0.5 );
        $this->box( 4, 38, 44, 29, '1 1 1', 0.5 );
        $this->box( 4, 67, 143, 30, '1 1 1', 0.5 );
        $this->line( 63, 67, 63, 97 );
        $this->line( 106, 67, 106, 97 );
        foreach ( [ 15, 22, 31, 38, 47 ] as $y ) {
            $this->line( 48, $y, 147, $y );
        }
        $this->line( 4, 31, 147, 31, 0.5 );
        $this->line( 4, 38, 147, 38, 0.5 );
        $this->line( 48, 8, 48, 67, 0.5 );
        $this->box( 151, 8, 55, 89, self::GROUND, 0.5 );
        $this->box( 151, 8, 55, 7, self::BAND, 0.5 );
        $this->box( 151, 67, 55, 30, '1 1 1', 0.5 );
        $this->out .= self::LINE . " RG 0.2 w [1 1] 0 d\n";
        $this->out .= $this->path( 149, 4, 149, 98 ) . " S [] 0 d\n";

        $this->label( 147, 6, 'NALOG ZA NACIONALNA PLAĆANJA', 11, 'right' );
        $this->label( 5, 11, 'PLATITELJ (naziv/ime i adresa):' );
        $this->label( 5, 41, 'PRIMATELJ (naziv/ime i adresa):' );
        $this->label( 51, 12.2, 'Hitno:' );
        $this->box( 58, 9.5, 4, 4, '1 1 1' );
        $this->label( 64.5, 11, 'Valuta' );
        $this->label( 64.5, 13.6, 'plaćanja:' );
        $this->label( 87, 12.2, 'Iznos:' );
        $this->label( 51, 18, 'IBAN ili broj računa' );
        $this->label( 51, 20.6, 'platitelja:' );
        $this->label( 51, 24.2, 'Model:' );
        $this->label( 71, 24.2, 'Poziv na broj platitelja:' );
        $this->label( 51, 34, 'IBAN ili broj računa' );
        $this->label( 51, 36.6, 'primatelja:' );
        $this->label( 51, 40.2, 'Model:' );
        $this->label( 71, 40.2, 'Poziv na broj primatelja:' );
        $this->label( 51, 50, 'Šifra namjene:' );
        $this->label( 51, 58.6, 'Datum izvršenja:' );
        $this->label( 71, 50, 'Opis' );
        $this->label( 71, 52.6, 'plaćanja:' );
        $this->label( 64, 70, 'Pečat korisnika PU' );
        $this->label( 107, 70, 'Potpis korisnika PU' );
        $this->label( 152.5, 70, 'Ovjera' );

        $this->cells( 75, 9.2, 3, 4.8, 'EUR' );
        $this->cells( 95, 9.2, 15, 4.8 );
        $this->text( 144.6, 13, $amount, 10, 48, 'right' );
        $this->cells( 75, 16, 21, 5 );
        $this->cells( 51, 25, 4, 5 );
        $this->cells( 71, 25, 22, 5 );
        $this->cells( 75, 32, 21, 5, $iban );
        $this->cells( 51, 41, 4, 5, self::MODEL );
        $this->cells( 71, 41, 22, 5, $s['reference'] );
        $this->cells( 51, 51.5, 4, 4.5 );
        $this->cells( 51, 60, 8, 4.5 );
        $this->box( 85, 48.5, 61, 17, '1 1 1' );

        foreach ( [ $s['payer'], $s['payer_street'], $s['payer_city'] ] as $i => $value ) {
            $this->text( 5.5, 16.5 + $i * 4.6, $value, 10, 41 );
        }
        foreach ( [ $s['club'], $s['club_street'], $s['club_city'] ] as $i => $value ) {
            $this->text( 5.5, 46.5 + $i * 4.6, $value, 10, 41 );
        }
        /* translators: %s: date */
        $due = '' === $s['due'] ? '' : sprintf( __( 'Due: %s', 'swim-club-manager' ), $s['due'] );
        $this->text( 86.5, 54, $s['description'], 10, 58 );
        $this->text( 86.5, 60, $due, 10, 58 );

        foreach ( [
            [ 9.2, 'Valuta i iznos:', $amount . ' EUR' ],
            [ 16, 'IBAN (račun) platitelja ili platitelj:', $s['payer'] ],
            [ 25, 'Model i poziv na broj platitelja:', '' ],
            [ 34, 'IBAN (račun) primatelja:', $iban ],
            [ 43, 'Model i poziv na broj primatelja:', self::MODEL . ' ' . $s['reference'] ],
        ] as $i => [ $y, $label, $value ] ) {
            $this->box( 152, $y, 53, 0 === $i ? 5 : 8, '1 1 1' );
            $this->label( 153, $y + 2.4, $label, 5.5 );
            $this->text( 204, $y + ( 0 === $i ? 4.2 : 6.8 ), $value, 10, 0 === $i ? 34 : 50, 'right' );
        }
        $this->box( 152, 52, 53, 14, '1 1 1' );
        $this->label( 153, 54.4, 'Opis plaćanja:', 5.5 );
        $this->text( 153, 59.5, $s['description'], 9, 51 );
        $this->text( 153, 64, $due, 9, 51 );

        $this->barcode( 5.5, 68.5, self::barcode_text( $s ) );

        return $this->document( $s['description'] );
    }

    /** A row of one-character cells, $w mm wide in total where 22 cells take 75 mm. */
    private function cells( float $x, float $y, int $count, float $h, string $value = '' ): void {
        $w = 75 / 22;
        $this->box( $x, $y, $w * $count, $h, '1 1 1' );
        if ( 21 === $count ) { // The IBAN field is shaded in groups of four.
            foreach ( [ 4, 12, 20 ] as $start ) {
                $this->out .= self::SHADE . ' rg ' . self::n( $x + $start * $w, $this->y( $y + $h ) + 0.12, min( 4, $count - $start ) * $w, $h - 0.24 ) . " re f\n";
            }
        }
        for ( $i = 1; $i < $count; $i++ ) {
            $this->line( $x + $i * $w, $y + $h * 0.6, $x + $i * $w, $y + $h, 0.15 );
        }
        foreach ( mb_str_split( $value ) as $i => $character ) {
            $this->text( $x + ( $i + 0.5 ) * $w, $y + $h - 1.1, $character, 10, $w, 'center' );
        }
    }

    private function label( float $x, float $y, string $text, float $size = 6.5, string $align = 'left' ): void {
        $this->text( $x, $y, $text, $size, 200, $align, self::LINE );
    }

    private function barcode( float $x, float $y, string $text ): void {
        $this->out .= "0 0 0 rg\n";
        foreach ( Pdf417::rows( $text ) as $r => $bits ) {
            $top = $this->y( $y + ( $r + 1 ) * 3 * self::MODULE );
            preg_match_all( '/1+/', $bits, $bars, PREG_OFFSET_CAPTURE );
            foreach ( $bars[0] as [ $bar, $at ] ) {
                $this->out .= self::n( $x + $at * self::MODULE, $top, strlen( $bar ) * self::MODULE, 3 * self::MODULE ) . " re\n";
            }
        }
        $this->out .= "f\n";
    }

}
