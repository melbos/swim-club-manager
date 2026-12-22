<?php
/**
 * Emails payment slips: one by one when staff ask for it, and, if switched on
 * in Settings, to every active member at the start of the month.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class SlipMailer {

    public const HOOK = 'swimclma_send_slips';

    /** 'Y-m' of the first month to send; empty when switched off. */
    public const OPTION_FROM   = 'swimclma_slips_from';
    public const OPTION_MONTHS = 'swimclma_slip_months';
    public const OPTION_RUN    = 'swimclma_slips_run';

    /** Many hosts limit emails per hour, so a big club is served in several hourly runs. */
    private const BATCH = 40;

    /** Slips go out from 8 in the morning on the 1st. If the site was down, it catches up until the 7th. */
    private const HOUR     = 8;
    private const LAST_DAY = 7;

    public static function is_on(): bool {
        return '' !== (string) get_option( self::OPTION_FROM, '' );
    }

    /** @return int[] Months in which the club charges the fee. */
    public static function months(): array {
        return array_map( 'intval', (array) get_option( self::OPTION_MONTHS, range( 1, 12 ) ) );
    }

    /** Switching it on never mails anyone straight away: it starts with the next month. */
    public static function switch_to( bool $on ): void {
        if ( ! $on ) {
            update_option( self::OPTION_FROM, '' );
        } elseif ( ! self::is_on() ) {
            update_option( self::OPTION_FROM, current_datetime()->modify( 'first day of next month' )->format( 'Y-m' ) );
        }
        self::sync_schedule();
    }

    /** Keeps the hourly check in step with the setting. */
    public static function sync_schedule(): void {
        $next = wp_next_scheduled( self::HOOK );
        if ( self::is_on() && ! $next ) {
            wp_schedule_event( time() + 60, 'hourly', self::HOOK );
        } elseif ( ! self::is_on() && $next ) {
            wp_clear_scheduled_hook( self::HOOK );
        }
    }

    /** The hourly check. $now is there for the tests. */
    public static function run( ?\DateTimeImmutable $now = null ): void {
        $now   = $now instanceof \DateTimeImmutable ? $now : current_datetime();
        $month = $now->format( 'Y-m' );

        if ( ! self::is_on() || $month < get_option( self::OPTION_FROM ) || ! PaymentSlip::is_ready()
            || (int) $now->format( 'j' ) > self::LAST_DAY || (int) $now->format( 'G' ) < self::HOUR
            || ! in_array( (int) $now->format( 'n' ), self::months(), true ) ) {
            return;
        }

        $run = get_option( self::OPTION_RUN );
        if ( ! is_array( $run ) || $run['month'] !== $month ) {
            $run = [ 'month' => $month, 'after' => 0, 'sent' => 0, 'problems' => [], 'done' => false ];
        }
        if ( $run['done'] ) {
            return;
        }

        $waiting = array_filter( self::active_members(), static fn( $id ) => $id > $run['after'] );
        foreach ( array_slice( $waiting, 0, self::BATCH ) as $member_id ) {
            // Saved before sending: if the server stops halfway, nobody gets the same slip twice.
            $run['after'] = $member_id;
            update_option( self::OPTION_RUN, $run, false );

            $problem = self::bill( $member_id, (int) $now->format( 'Y' ), (int) $now->format( 'n' ) );
            if ( null === $problem ) {
                continue;
            }
            if ( '' === $problem ) {
                ++$run['sent'];
            } else {
                $run['problems'][] = get_post_field( 'post_title', $member_id, 'raw' ) . ' – ' . $problem;
            }
        }

        $run['done'] = count( $waiting ) <= self::BATCH;
        update_option( self::OPTION_RUN, $run, false );

        if ( $run['done'] && ( $run['sent'] || $run['problems'] ) ) {
            self::report( $run );
        }
    }

    /** @return int[] In ascending order, so a run can continue where the last one stopped. */
    private static function active_members(): array {
        $ids = get_posts( [
            'post_type'      => 'swimclma_member',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'orderby'        => 'ID',
            'order'          => 'ASC',
        ] );
        // An empty status counts as active everywhere in the plugin.
        return array_values( array_filter( $ids, static fn( $id ) => 'active' === ( get_post_meta( $id, '_swimclma_status', true ) ?: 'active' ) ) );
    }

    /**
     * Records the month's fee as pending, unless there is a record already, and emails the slip.
     *
     * @return string|null Null if there is nothing to pay, an empty string if sent, otherwise the problem.
     */
    private static function bill( int $member_id, int $year, int $month ): ?string {
        $fee = DB\Fees::get_for_month( $year, $month )[ $member_id ] ?? null;

        if ( ! $fee ) {
            $tier   = (string) get_post_meta( $member_id, '_swimclma_fee_tier', true );
            $amount = str_replace( ',', '.', PostTypes\Member::expected_fee_for_tier( $tier ) );
            if ( (float) $amount <= 0 ) {
                return __( 'no monthly fee is set', 'swim-club-manager' );
            }
            $fee = [
                'member_id' => $member_id,
                'month'     => $month,
                'year'      => $year,
                'amount'    => number_format( (float) $amount, 2, '.', '' ),
                'paid_date' => '',
                'status'    => 'pending',
                'reference' => PaymentSlip::MODEL . ' ' . PaymentSlip::reference( $member_id, $year, $month ),
            ];
            if ( ! DB\Fees::save( $fee ) ) {
                return __( 'the fee could not be saved', 'swim-club-manager' );
            }
        }

        if ( 'pending' !== $fee['status'] || (float) $fee['amount'] <= 0 ) {
            return null;
        }
        return self::send( $fee );
    }

    /** The member's email, or the one on the linked parent account. */
    public static function recipient( int $member_id ): string {
        $email = (string) get_post_meta( $member_id, '_swimclma_email', true );
        if ( ! is_email( $email ) ) {
            $user  = get_userdata( (int) get_post_meta( $member_id, '_swimclma_linked_user_id', true ) );
            $email = $user ? $user->user_email : '';
        }
        return is_email( $email ) ? $email : '';
    }

    /**
     * @param array{member_id:int, year:int, month:int, amount:string} $fee
     * @return string Empty if sent, otherwise the problem.
     */
    public static function send( array $fee ): string {
        $slip = PaymentSlip::data( $fee );
        return self::mail_slip(
            (int) $fee['member_id'],
            $slip,
            /* translators: 1: month and year, 2: club name */
            sprintf( __( 'Membership fee %1$s – %2$s', 'swim-club-manager' ), $slip['period'], $slip['club'] ),
            /* translators: 1: month and year, 2: member name */
            sprintf( __( 'Attached is the payment slip for the membership fee for %1$s (%2$s).', 'swim-club-manager' ), $slip['period'], $slip['member'] )
        );
    }

    /**
     * Email a payment slip as a PDF to the member's address.
     *
     * @param array<string,string> $slip  From PaymentSlip::data(), ::competition() or ::enrolment().
     * @param string               $intro First line: what the slip is for.
     * @return string Empty if sent, otherwise the problem.
     */
    public static function mail_slip( int $member_id, array $slip, string $subject, string $intro ): string {
        $to = self::recipient( $member_id );
        if ( '' === $to ) {
            return __( 'no email address', 'swim-club-manager' );
        }

        $body = [
            __( 'Hello,', 'swim-club-manager' ),
            '',
            $intro,
            __( 'The easiest way to pay is to scan the barcode on the slip with your banking app.', 'swim-club-manager' ),
            '',
            /* translators: %s: amount */
            sprintf( __( 'Amount: %s EUR', 'swim-club-manager' ), number_format_i18n( (float) $slip['amount'], 2 ) ),
        ];
        if ( '' !== $slip['due'] ) {
            /* translators: %s: date */
            $body[] = sprintf( __( 'Due: %s', 'swim-club-manager' ), $slip['due'] );
        }
        $body = array_merge( $body, [
            /* translators: %s: club name and address */
            sprintf( __( 'Recipient: %s', 'swim-club-manager' ), implode( ', ', array_filter( [ $slip['club'], $slip['club_street'], $slip['club_city'] ] ) ) ),
            'IBAN: ' . $slip['iban'],
            /* translators: %s: payment model and reference number */
            sprintf( __( 'Model and reference number: %s', 'swim-club-manager' ), PaymentSlip::MODEL . ' ' . $slip['reference'] ),
            /* translators: %s: payment description */
            sprintf( __( 'Description: %s', 'swim-club-manager' ), $slip['description'] ),
            '',
            __( 'If you enter the details yourself, please copy the reference number exactly. The club uses it to recognise your payment.', 'swim-club-manager' ),
            __( 'If you have already paid, you can ignore this message.', 'swim-club-manager' ),
            '',
            $slip['club'],
        ] );

        return self::mail_with_pdf( $to, $subject, implode( "\n", $body ), [ self::file_name( $slip ) => PaymentSlip::pdf( $slip ) ] );
    }

    /**
     * Send an email with PDF attachments.
     *
     * @param array<string,string> $pdfs File name => PDF contents.
     * @return string Empty if sent, otherwise the problem.
     */
    public static function mail_with_pdf( string $to, string $subject, string $body, array $pdfs ): string {
        // wp_mail() attaches files only, so each PDF spends a moment in the temporary folder.
        require_once ABSPATH . 'wp-admin/includes/file.php';
        $files = [];
        foreach ( $pdfs as $name => $pdf ) {
            $file = wp_tempnam( 'swimclma' );
            if ( ! $file || false === file_put_contents( $file, $pdf ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- temporary file, deleted below.
                array_map( 'wp_delete_file', $files );
                return __( 'the slip could not be made', 'swim-club-manager' );
            }
            $files[ $name ] = $file;
        }

        $sent = wp_mail( $to, $subject, $body, [ 'Reply-To: ' . self::club_email() ], $files );
        array_map( 'wp_delete_file', $files );

        return $sent ? '' : __( 'the email could not be sent', 'swim-club-manager' );
    }

    /** @param array<string,string> $slip */
    public static function file_name( array $slip ): string {
        return sanitize_file_name( remove_accents( $slip['description'] ) ) . '.pdf';
    }

    public static function club_email(): string {
        return (string) ( get_option( 'swimclma_club_email' ) ?: get_option( 'admin_email' ) );
    }

    /** Tells the club how it went, above all who did not get a slip. @param array{month:string, sent:int, problems:string[]} $run */
    private static function report( array $run ): void {
        $period = substr( $run['month'], 5 ) . '.' . substr( $run['month'], 0, 4 ) . '.';
        $body   = [
            /* translators: 1: month and year, 2: number of slips */
            sprintf( __( 'Payment slips sent for %1$s: %2$d', 'swim-club-manager' ), $period, $run['sent'] ),
        ];
        if ( $run['problems'] ) {
            $body = array_merge( $body, [ '', __( 'These members did not get one:', 'swim-club-manager' ) ], $run['problems'] );
            $body = array_merge( $body, [ '', __( 'You can send a slip from the member\'s Membership Fee Payments tab.', 'swim-club-manager' ) ] );
        }
        wp_mail(
            self::club_email(),
            /* translators: %s: month and year */
            sprintf( __( 'Payment slips for %s', 'swim-club-manager' ), $period ),
            implode( "\n", $body )
        );
    }
}
