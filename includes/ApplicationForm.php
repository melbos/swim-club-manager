<?php
/**
 * The membership application form ("pristupnica") as an A4 PDF, filled in
 * from the member's record, for the parent to print, sign and bring to the
 * club. Staff can then upload the signed scan on the member's Club Details.
 *
 * The declaration text comes from Settings (swimclma_application_text), so the
 * club can use the wording of its own statute; a general text is used if it
 * is empty.
 *
 * @package SwimClub
 */

namespace SwimClub;


defined( 'ABSPATH' ) || exit;

class ApplicationForm extends PdfCanvas {

    public const OPTION_TEXT = 'swimclma_application_text';

    private const INK   = '0.07 0.16 0.27';
    private const MUTED = '0.38 0.43 0.5';
    private const LINE  = '0.72 0.76 0.81';
    private const BAND  = '0.05 0.33 0.55';
    private const TINT  = '0.93 0.96 0.99';

    private const LEFT  = 18.0;
    private const RIGHT = 192.0;

    public function __construct() {
        parent::__construct( 210.0, 297.0, self::LINE );
    }

    public static function pdf( int $member_id ): string {
        return ( new self() )->render( self::data( $member_id ) );
    }

    public static function file_name( int $member_id ): string {
        /* translators: %s: member name */
        return sanitize_file_name( remove_accents( sprintf( __( 'Membership application %s', 'swim-club-manager' ), get_the_title( $member_id ) ) ) ) . '.pdf';
    }

    public static function default_text(): string {
        return __( 'With my signature I apply for membership of the club and confirm that the details above are correct. I accept the club\'s statute and rules, and I will pay the membership fee on time. I confirm that the member is fit to take part in swimming training and will bring a doctor\'s certificate when the club asks for it. I agree that the club keeps and uses these details for membership, training, competitions and payments, and passes them to the swimming federation when registering the member for competitions.', 'swim-club-manager' );
    }

    public static function declaration(): string {
        $text = trim( (string) get_option( self::OPTION_TEXT, '' ) );
        return '' !== $text ? $text : self::default_text();
    }

    /** @return array<string,string> */
    public static function data( int $member_id ): array {
        $meta   = static fn( string $key ): string => trim( (string) get_post_meta( $member_id, $key, true ) );
        $option = static fn( string $key ): string => trim( wp_specialchars_decode( (string) get_option( $key, '' ), ENT_QUOTES ) );
        $birth  = $meta( '_swimclma_date_of_birth' );
        $group  = (int) $meta( '_swimclma_group_id' );
        $terms  = wp_get_object_terms( $member_id, Taxonomies\Program::TAXONOMY, [ 'fields' => 'names' ] );
        $sent   = $meta( Registration::META_DATE );

        return [
            'club'        => $option( 'swimclma_club_name' ) ?: wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
            'club_line'   => implode( ', ', array_filter( [ $option( 'swimclma_club_street' ), $option( 'swimclma_club_city' ) ] ) ),
            'club_email'  => $option( 'swimclma_club_email' ),
            'name'        => trim( $meta( '_swimclma_first_name' ) . ' ' . $meta( '_swimclma_last_name' ) ) ?: get_the_title( $member_id ),
            'birth'       => $birth ? wp_date( 'd.m.Y.', strtotime( $birth . ' 12:00' ) ) : '',
            'adult'       => $birth && strtotime( $birth ) <= strtotime( '-18 years' ) ? '1' : '',
            'oib'         => $meta( '_swimclma_oib' ),
            'street'      => $meta( '_swimclma_street' ),
            'city'        => $meta( '_swimclma_city' ),
            'programme'   => is_array( $terms ) ? implode( ', ', $terms ) : '',
            'group'       => $group ? get_the_title( $group ) : '',
            'guardian'    => $meta( '_swimclma_guardian_name' ),
            'phone'       => $meta( '_swimclma_phone' ),
            'email'       => $meta( '_swimclma_email' ),
            'photos'      => $meta( '_swimclma_photo_consent' ) ? '1' : '',
            'public'      => $meta( '_swimclma_hide_public' ) ? '' : '1',
            'submitted'   => $sent ? wp_date( 'd.m.Y.', strtotime( $sent ) ) : '',
            'text'        => self::declaration(),
        ];
    }

    /** @param array<string,string> $d */
    private function render( array $d ): string {
        $width = self::RIGHT - self::LEFT;

        // Header.
        $this->fill( 0, 0, 210, 6, self::BAND );
        $this->text( self::LEFT, 22, $d['club'], 15, 110, 'left', self::INK );
        $this->text( self::LEFT, 28, $d['club_line'], 9, 110, 'left', self::MUTED );
        $this->text( self::LEFT, 33, $d['club_email'], 9, 110, 'left', self::MUTED );
        $this->text( self::RIGHT, 22, mb_strtoupper( __( 'Membership application', 'swim-club-manager' ) ), 17, 80, 'right', self::BAND );
        if ( $d['submitted'] ) {
            /* translators: %s: date */
            $this->text( self::RIGHT, 28, sprintf( __( 'Submitted online on %s', 'swim-club-manager' ), $d['submitted'] ), 9, 80, 'right', self::MUTED );
        }
        $this->line( self::LEFT, 39, self::RIGHT, 39, 0.4 );

        // Member.
        $y = $this->section( 49, __( 'Member', 'swim-club-manager' ) );
        $y = $this->field( self::LEFT, $y, $width, __( 'First and last name', 'swim-club-manager' ), $d['name'] );
        $this->field( self::LEFT, $y, 84, __( 'Date of birth', 'swim-club-manager' ), $d['birth'] );
        $y = $this->field( 108, $y, 84, __( 'OIB', 'swim-club-manager' ), $d['oib'] );
        $this->field( self::LEFT, $y, 110, __( 'Street and number', 'swim-club-manager' ), $d['street'] );
        $y = $this->field( 134, $y, 58, __( 'City', 'swim-club-manager' ), $d['city'] );
        $this->field( self::LEFT, $y, 84, __( 'Programme', 'swim-club-manager' ), $d['programme'] );
        $y = $this->field( 108, $y, 84, __( 'Group', 'swim-club-manager' ), $d['group'] );

        // Parent or guardian.
        $y = $this->section( $y + 6, __( 'Parent or guardian', 'swim-club-manager' ) );
        $y = $this->field( self::LEFT, $y, $width, __( 'First and last name', 'swim-club-manager' ), $d['guardian'] );
        $this->field( self::LEFT, $y, 70, __( 'Phone', 'swim-club-manager' ), $d['phone'] );
        $y = $this->field( 94, $y, 98, __( 'Email', 'swim-club-manager' ), $d['email'] );

        // Declaration and consents.
        $y = $this->section( $y + 6, __( 'Declaration', 'swim-club-manager' ) );
        $y = $this->paragraph( self::LEFT, $y + 1, $d['text'], 9.5, $width, 1.5, self::INK );
        $y = $this->check( $y + 3, '1' === $d['photos'], __( 'Photos from competitions and club events in which the member appears may be published.', 'swim-club-manager' ) );
        $y = $this->check( $y, '1' === $d['public'], __( 'The member\'s name may be shown on the public group list on the website.', 'swim-club-manager' ) );
        $this->text( self::LEFT, $y + 1, __( 'Consents can be changed at any time in the parent account or by writing to the club.', 'swim-club-manager' ), 8, $width, 'left', self::MUTED );

        // Signatures.
        $y = max( $y + 22, 232.0 );
        $this->line( self::LEFT, $y, 84, $y, 0.35 );
        $this->line( 108, $y, self::RIGHT, $y, 0.35 );
        $this->text( self::LEFT, $y + 4.5, __( 'Place and date', 'swim-club-manager' ), 8.5, 66, 'left', self::MUTED );
        $this->text(
            108,
            $y + 4.5,
            $d['adult'] ? __( 'Signature of the member', 'swim-club-manager' ) : __( 'Signature of the parent or guardian', 'swim-club-manager' ),
            8.5,
            84,
            'left',
            self::MUTED
        );

        // For the club.
        $this->fill( self::LEFT, 256, $width, 22, self::TINT );
        $this->text( self::LEFT + 4, 263, mb_strtoupper( __( 'For the club', 'swim-club-manager' ) ), 8, 60, 'left', self::BAND );
        $this->text( self::LEFT + 4, 273, __( 'Received on', 'swim-club-manager' ), 8.5, 30, 'left', self::MUTED );
        $this->line( self::LEFT + 26, 273.5, 90, 273.5, 0.3 );
        $this->text( 100, 273, __( 'Signature', 'swim-club-manager' ), 8.5, 30, 'left', self::MUTED );
        $this->line( 118, 273.5, self::RIGHT - 4, 273.5, 0.3 );

        $this->text( 105, 289, wp_parse_url( home_url(), PHP_URL_HOST ) . ' · ' . wp_date( 'd.m.Y.' ), 7.5, 150, 'center', self::MUTED );

        /* translators: %s: member name */
        return $this->document( sprintf( __( 'Membership application %s', 'swim-club-manager' ), $d['name'] ) );
    }

    private function section( float $y, string $title ): float {
        $this->text( self::LEFT, $y, mb_strtoupper( $title ), 9, 100, 'left', self::BAND );
        $this->line( self::LEFT, $y + 2, self::RIGHT, $y + 2, 0.3 );
        return $y + 10;
    }

    /** A label above a value on a line; empty values leave room to write by hand. */
    private function field( float $x, float $y, float $w, string $label, string $value ): float {
        $this->text( $x, $y, $label, 7.5, $w, 'left', self::MUTED );
        $this->text( $x, $y + 6, $value, 11, $w, 'left', self::INK );
        $this->line( $x, $y + 7.5, $x + $w, $y + 7.5, 0.3 );
        return $y + 14;
    }

    private function check( float $y, bool $on, string $label ): float {
        $this->box( self::LEFT, $y - 3.2, 3.8, 3.8, '1 1 1', 0.35 );
        if ( $on ) {
            $this->out .= self::BAND . ' RG 0.6 w ' . $this->path( self::LEFT + 0.8, $y - 1.4, self::LEFT + 1.7, $y - 0.2 ) . ' ' . self::n( self::LEFT + 3.1, $this->y( $y - 2.8 ) ) . " l S\n";
        }
        return $this->paragraph( self::LEFT + 6, $y, $label, 9, self::RIGHT - self::LEFT - 6, 1.45, self::INK ) + 1;
    }
}
