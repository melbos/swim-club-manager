<?php
/**
 * Fees besides the monthly membership fee: the enrolment fee each season, and
 * the entry fee for a competition. Both get a HUB 3A payment slip like the
 * membership fee (see PaymentSlip).
 *
 * The enrolment fee is kept on the member, per season, in _swimclma_enrolment:
 * [ '2026-27' => [ 'status' => 'pending'|'paid'|'waived', 'paid_date' => 'Y-m-d' ] ].
 * A season without a record is pending as long as a fee is set.
 *
 * @package SwimClub
 */

namespace SwimClub;

use SwimClub\DB\CompetitionEntries;

defined( 'ABSPATH' ) || exit;

class ClubFees {

    /** Enrolment fee in euro; empty or 0 means the club has none. */
    public const OPTION_ENROLMENT = 'swimclma_enrolment_fee';

    public const META_ENROLMENT = '_swimclma_enrolment';

    public const STATUSES = [ 'pending', 'paid', 'waived' ];

    // ── Enrolment ─────────────────────────────────────────────────────────────

    public static function enrolment_amount(): float {
        return max( 0.0, (float) str_replace( ',', '.', (string) get_option( self::OPTION_ENROLMENT, '' ) ) );
    }

    /** @return array{status:string, paid_date:string} */
    public static function enrolment( int $member_id, string $season ): array {
        $all    = get_post_meta( $member_id, self::META_ENROLMENT, true );
        $record = is_array( $all ) && isset( $all[ $season ] ) && is_array( $all[ $season ] ) ? $all[ $season ] : [];
        return [
            'status'    => in_array( $record['status'] ?? '', self::STATUSES, true ) ? $record['status'] : 'pending',
            'paid_date' => (string) ( $record['paid_date'] ?? '' ),
        ];
    }

    public static function set_enrolment( int $member_id, string $season, string $status ): void {
        if ( ! Season::is_valid( $season ) || ! in_array( $status, self::STATUSES, true ) ) {
            return;
        }
        $all              = get_post_meta( $member_id, self::META_ENROLMENT, true );
        $all              = is_array( $all ) ? $all : [];
        $all[ $season ]   = [ 'status' => $status, 'paid_date' => 'paid' === $status ? wp_date( 'Y-m-d' ) : '' ];
        update_post_meta( $member_id, self::META_ENROLMENT, $all );
    }

    /** True when the member owes the enrolment fee for the season and a slip can be made. */
    public static function enrolment_due( int $member_id, string $season ): bool {
        return self::enrolment_amount() > 0 && PaymentSlip::is_ready()
            && 'pending' === self::enrolment( $member_id, $season )['status'];
    }

    /** @return array<string,string> */
    public static function enrolment_slip( int $member_id, string $season ): array {
        return PaymentSlip::enrolment( $member_id, $season, (string) self::enrolment_amount() );
    }

    /** @return string Empty if sent, otherwise the problem. */
    public static function send_enrolment( int $member_id, string $season, string $intro = '' ): string {
        if ( ! self::enrolment_due( $member_id, $season ) ) {
            return __( 'no enrolment fee is due', 'swim-club-manager' );
        }
        $slip = self::enrolment_slip( $member_id, $season );
        return SlipMailer::mail_slip(
            $member_id,
            $slip,
            /* translators: 1: season, 2: club name */
            sprintf( __( 'Enrolment fee %1$s – %2$s', 'swim-club-manager' ), $slip['period'], $slip['club'] ),
            $intro ?: sprintf(
                /* translators: 1: season, 2: member name */
                __( 'Attached is the payment slip for the enrolment fee for the %1$s season (%2$s).', 'swim-club-manager' ),
                $slip['period'],
                $slip['member']
            )
        );
    }

    /**
     * Email the enrolment slip to every active member who has not paid it.
     *
     * @return array{sent:int, problems:string[]}
     */
    public static function send_enrolment_to_all( string $season ): array {
        $result = [ 'sent' => 0, 'problems' => [] ];
        $ids    = get_posts( [
            'post_type'   => 'swimclma_member',
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields'      => 'ids',
            'meta_key'    => '_swimclma_status', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- staff action, run rarely.
            'meta_value'  => 'active', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        ] );
        foreach ( $ids as $member_id ) {
            if ( ! self::enrolment_due( (int) $member_id, $season ) ) {
                continue;
            }
            $problem = self::send_enrolment( (int) $member_id, $season );
            if ( '' === $problem ) {
                ++$result['sent'];
            } else {
                $result['problems'][] = get_the_title( $member_id ) . ': ' . $problem;
            }
        }
        return $result;
    }

    /** Members who owe the enrolment fee for the season, for the Settings screen. */
    public static function enrolment_unpaid_count( string $season ): int {
        $count = 0;
        foreach ( get_posts( [ 'post_type' => 'swimclma_member', 'post_status' => 'publish', 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_swimclma_status', 'meta_value' => 'active' ] ) as $member_id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
            $count += 'pending' === self::enrolment( (int) $member_id, $season )['status'] ? 1 : 0;
        }
        return $count;
    }

    // ── Competition entry fees ────────────────────────────────────────────────

    /** True when the entry has an unpaid fee, the parent has not declined, and a slip can be made. */
    public static function entry_due( array $entry ): bool {
        return 'pending' === ( $entry['fee_status'] ?? '' ) && (float) ( $entry['fee_amount'] ?? 0 ) > 0
            && 2 !== (int) ( $entry['consent'] ?? 0 ) && PaymentSlip::is_ready();
    }

    /** A member's entry by id, with the competition's title and date; null if it is not theirs. */
    public static function entry( int $member_id, int $entry_id ): ?array {
        foreach ( CompetitionEntries::get_for_member( $member_id ) as $entry ) {
            if ( (int) $entry['id'] === $entry_id ) {
                return $entry;
            }
        }
        return null;
    }

    /** @return string Empty if sent, otherwise the problem. */
    public static function send_entry( array $entry ): string {
        $slip = PaymentSlip::competition( $entry );
        return SlipMailer::mail_slip(
            (int) $entry['member_id'],
            $slip,
            /* translators: 1: competition name, 2: club name */
            sprintf( __( 'Entry fee: %1$s – %2$s', 'swim-club-manager' ), $slip['period'], $slip['club'] ),
            /* translators: 1: competition name, 2: member name */
            sprintf( __( 'Attached is the payment slip for the entry fee for %1$s (%2$s). Please pay it before the team leaves for the competition.', 'swim-club-manager' ), $slip['period'], $slip['member'] )
        );
    }

    /**
     * Email the entry fee slip to everyone entered for a competition who owes it.
     *
     * @return array{sent:int, problems:string[]}
     */
    public static function send_competition( int $competition_id ): array {
        $result = [ 'sent' => 0, 'problems' => [] ];
        foreach ( CompetitionEntries::get_for_competition( $competition_id ) as $entry ) {
            if ( ! self::entry_due( $entry ) ) {
                continue;
            }
            $problem = self::send_entry( $entry );
            if ( '' === $problem ) {
                ++$result['sent'];
            } else {
                $result['problems'][] = get_the_title( (int) $entry['member_id'] ) . ': ' . $problem;
            }
        }
        return $result;
    }

    // ── Approval ──────────────────────────────────────────────────────────────

    /**
     * When staff approve an online registration: email the parent the
     * application form to sign and, if the club charges one, the enrolment
     * fee slip. Like ITsport, the form goes out only after the club has
     * looked at the registration, so the website form can't be used to send
     * documents to a stranger.
     *
     * @return string Empty if sent, otherwise the problem.
     */
    public static function send_approval( int $member_id ): string {
        $to = SlipMailer::recipient( $member_id );
        if ( '' === $to ) {
            return __( 'no email address', 'swim-club-manager' );
        }
        $club  = wp_specialchars_decode( (string) ( get_option( 'swimclma_club_name' ) ?: get_bloginfo( 'name' ) ), ENT_QUOTES );
        $group = (int) get_post_meta( $member_id, '_swimclma_group_id', true );
        $pdfs  = [ ApplicationForm::file_name( $member_id ) => ApplicationForm::pdf( $member_id ) ];

        $body = [
            __( 'Hello,', 'swim-club-manager' ),
            '',
            /* translators: 1: member name, 2: club name */
            sprintf( __( 'The registration of %1$s at %2$s has been approved. Welcome to the club!', 'swim-club-manager' ), get_the_title( $member_id ), $club ),
        ];
        if ( $group ) {
            /* translators: %s: group name */
            $body[] = sprintf( __( 'Group: %s', 'swim-club-manager' ), get_the_title( $group ) );
        }
        $body = array_merge( $body, [
            '',
            __( 'Attached is the membership application form. Please check the details, print it, sign it and bring it to the first training.', 'swim-club-manager' ),
        ] );

        $season = Season::active();
        if ( self::enrolment_due( $member_id, $season ) ) {
            $slip                                   = self::enrolment_slip( $member_id, $season );
            $pdfs[ SlipMailer::file_name( $slip ) ] = PaymentSlip::pdf( $slip );
            /* translators: 1: season, 2: amount */
            $body[] = sprintf( __( 'The payment slip for the enrolment fee for the %1$s season (%2$s EUR) is attached too. The easiest way to pay is to scan its barcode with your banking app.', 'swim-club-manager' ), $slip['period'], number_format_i18n( (float) $slip['amount'], 2 ) );
        }
        $body = array_merge( $body, [ '', $club ] );

        return SlipMailer::mail_with_pdf(
            $to,
            /* translators: %s: club name */
            sprintf( __( 'Registration approved: %s', 'swim-club-manager' ), $club ),
            implode( "\n", $body ),
            $pdfs
        );
    }
}
