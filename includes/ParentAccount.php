<?php
/**
 * The parent account on the public site: [swimclma_parent_account].
 *
 * A parent signs in with their WordPress account (role Parent). Members whose
 * record is linked to that account are their children. The page shows, per
 * child: this month's fee and its payment slip, the next training, attendance
 * this season, competitions the coach proposed (the parent answers "coming" or
 * "not coming"), the consents, and contact details the parent may change.
 *
 * Everything is read from and written to Swim Club Manager's own records.
 *
 * @package SwimClub
 */

namespace SwimClub;

use SwimClub\DB\Attendance;
use SwimClub\DB\CompetitionEntries;
use SwimClub\DB\Fees;
use SwimClub\PostTypes\Member;

defined( 'ABSPATH' ) || exit;

class ParentAccount {

    public const TAG = 'swimclma_parent_account';

    /** Competition entry consent values: 0 not answered yet, 1 coming, 2 not coming. */
    public const CONSENT_DECLINED = 2;

    /** Days before a competition by which the parent should answer. */
    public const ANSWER_DAYS = 7;

    public function register(): void {
        add_shortcode( self::TAG, [ $this, 'render' ] );
        add_action( 'admin_post_swimclma_entry_answer', [ $this, 'answer_entry' ] );
        add_action( 'admin_post_swimclma_parent_details', [ $this, 'save_details' ] );
        add_filter( 'login_redirect', [ $this, 'login_redirect' ], 10, 3 );
        add_filter( 'show_admin_bar', [ $this, 'show_admin_bar' ] );
        add_action( 'save_post_page', static function (): void {
            delete_transient( 'swimclma_page_' . self::TAG );
            delete_transient( 'swimclma_page_swimclma_equipment_catalog' );
        } );
    }

    // ── Pages ─────────────────────────────────────────────────────────────────

    /**
     * URL of the first published page that contains the shortcode, or ''.
     * Used to send parents to their account and to link the catalogue.
     */
    public static function page_with( string $tag ): string {
        $key   = 'swimclma_page_' . $tag;
        $found = get_transient( $key );
        if ( false === $found ) {
            $found = 0;
            foreach ( get_posts( [
                'post_type'      => 'page',
                'post_status'    => 'publish',
                's'              => '[' . $tag,
                'posts_per_page' => 5,
                'fields'         => 'ids',
            ] ) as $page_id ) {
                if ( has_shortcode( (string) get_post_field( 'post_content', $page_id ), $tag ) ) {
                    $found = $page_id;
                    break;
                }
            }
            set_transient( $key, $found, HOUR_IN_SECONDS );
        }
        return $found ? (string) get_permalink( (int) $found ) : '';
    }

    public static function is_parent( ?\WP_User $user = null ): bool {
        $user = $user ?: wp_get_current_user();
        return $user && in_array( Capabilities::ROLE_PARENT, (array) $user->roles, true );
    }

    /** Parents go to their account after signing in, not to the dashboard. */
    public function login_redirect( string $redirect_to, string $requested, $user ): string {
        if ( ! $user instanceof \WP_User || ! self::is_parent( $user ) ) {
            return $redirect_to;
        }
        $account = self::page_with( self::TAG );
        if ( ! $account ) {
            return $redirect_to;
        }
        if ( '' === $requested || 0 === strpos( $requested, admin_url() ) ) {
            return $account;
        }
        return $redirect_to;
    }

    public function show_admin_bar( bool $show ): bool {
        return self::is_parent() ? false : $show;
    }

    // ── Rendering ─────────────────────────────────────────────────────────────

    /**
     * @param array|string $atts heading: tag for the greeting, p (default) or h1 when it is the page title.
     */
    public function render( $atts = [] ): string {
        $atts = shortcode_atts( [ 'heading' => 'p' ], (array) $atts, self::TAG );
        if ( ! is_user_logged_in() ) {
            $login = wp_login_url( (string) get_permalink() );
            return '<div class="swimclma-account swimclma-account--guest"><p>'
                . esc_html__( 'Sign in with the account the club opened for you to see fees, training and competitions.', 'swim-club-manager' )
                . '</p><p><a class="button wp-element-button" href="' . esc_url( $login ) . '">'
                . esc_html__( 'Sign in', 'swim-club-manager' ) . '</a></p></div>';
        }

        $ids = Member::linked_member_ids( get_current_user_id() );
        if ( ! $ids ) {
            return '<div class="swimclma-account swimclma-account--empty"><p>'
                . esc_html__( 'No member is linked to this account yet. The club links your child when the registration is approved; if it has been more than a few days, write to the club.', 'swim-club-manager' )
                . '</p></div>';
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks which of the user's own children to show.
        $chosen    = absint( $_GET['member'] ?? 0 );
        $member_id = in_array( $chosen, $ids, true ) ? $chosen : (int) $ids[0];

        $view = [
            'user'        => wp_get_current_user(),
            'children'    => array_map( [ self::class, 'child' ], $ids ),
            'member_id'   => $member_id,
            'fees'        => array_slice( Fees::get_for_member( $member_id ), 0, 12 ),
            'next'        => self::next_session( $member_id ),
            'attendance'  => self::attendance( $member_id ),
            'entries'     => self::upcoming_entries( $member_id ),
            'show_public' => ! get_post_meta( $member_id, '_swimclma_hide_public', true ),
            'photos'      => (bool) get_post_meta( $member_id, '_swimclma_photo_consent', true ),
            'phone'       => (string) get_post_meta( $member_id, '_swimclma_phone', true ),
            'street'      => (string) get_post_meta( $member_id, '_swimclma_street', true ),
            'city'        => (string) get_post_meta( $member_id, '_swimclma_city', true ),
            'catalogue'   => self::page_with( 'swimclma_equipment_catalog' ),
            'slips'       => PaymentSlip::is_ready(),
            'results'     => SwimmerProfile::data( $member_id ),
            'profile_url' => SwimmerProfile::url( $member_id ),
            'enrolment'   => ClubFees::enrolment_due( $member_id, Season::active() ) ? [ 'season' => Season::active(), 'amount' => ClubFees::enrolment_amount() ] : null,
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a flag set by our own redirect.
            'saved'       => isset( $_GET['swimclma_saved'] ),
            'heading'     => in_array( $atts['heading'], [ 'p', 'h1', 'h2' ], true ) ? $atts['heading'] : 'p',
        ];

        ob_start();
        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-parent-account.php';
        swim_club_manager_render_parent_account( $view );
        return (string) ob_get_clean();
    }

    /** @return array{id:int, name:string, group:string} */
    public static function child( int $member_id ): array {
        $first    = (string) get_post_meta( $member_id, '_swimclma_first_name', true );
        $group_id = (int) get_post_meta( $member_id, '_swimclma_group_id', true );
        return [
            'id'    => $member_id,
            'name'  => $first ?: get_the_title( $member_id ),
            'group' => $group_id ? get_the_title( $group_id ) : '',
        ];
    }

    /**
     * The next training of the member's group, from the group's weekly days and times.
     *
     * @return array{time:int, group:string, location:string, trainer:string}|null
     */
    public static function next_session( int $member_id, ?int $now = null ): ?array {
        $group_id = (int) get_post_meta( $member_id, '_swimclma_group_id', true );
        if ( ! $group_id ) {
            return null;
        }
        $meta     = static fn( string $key ): string => (string) get_post_meta( $group_id, '_swimclma_' . $key, true );
        $sessions = PostTypes\Group::sessions( $group_id );
        $today    = ( new \DateTimeImmutable( '@' . ( $now ?? time() ) ) )->setTimezone( wp_timezone() );

        for ( $i = 0; $i < 8; $i++ ) {
            $day = $today->modify( "+{$i} days" );
            foreach ( $sessions[ strtolower( $day->format( 'D' ) ) ] ?? [] as [ $start ] ) {
                if ( ! preg_match( '/^(\d{1,2}):(\d{2})$/', $start, $m ) ) {
                    continue;
                }
                $at = $day->setTime( (int) $m[1], (int) $m[2] );
                if ( $at > $today ) {
                    return [
                        'time'     => $at->getTimestamp(),
                        'group'    => get_the_title( $group_id ),
                        'location' => $meta( 'location' ),
                        'trainer'  => $meta( 'trainer' ),
                    ];
                }
            }
        }
        return null;
    }

    /**
     * Attendance in the active season: totals and a share per month, oldest month first.
     *
     * @return array{present:int, total:int, months:array<string,int>}
     */
    public static function attendance( int $member_id ): array {
        $from   = substr( Season::active(), 0, 4 ) . '-09-01';
        $months = [];
        $totals = [ 'present' => 0, 'total' => 0 ];
        foreach ( array_reverse( Attendance::get_for_member( $member_id ) ) as $row ) {
            if ( $row['session_date'] < $from ) {
                continue;
            }
            $month = substr( $row['session_date'], 0, 7 );
            $months[ $month ] ??= [ 0, 0 ];
            ++$months[ $month ][1];
            ++$totals['total'];
            if ( 'present' === $row['status'] ) {
                ++$months[ $month ][0];
                ++$totals['present'];
            }
        }
        return $totals + [
            'months' => array_map( static fn( array $m ): int => (int) round( 100 * $m[0] / max( 1, $m[1] ) ), $months ),
        ];
    }

    /** Entries for competitions that have not started yet, soonest first. */
    public static function upcoming_entries( int $member_id ): array {
        $today   = wp_date( 'Y-m-d' );
        $entries = array_filter(
            CompetitionEntries::get_for_member( $member_id ),
            static fn( array $e ): bool => ! empty( $e['competition_date'] ) && $e['competition_date'] >= $today
        );
        usort( $entries, static fn( array $a, array $b ): int => strcmp( $a['competition_date'], $b['competition_date'] ) );
        return array_values( $entries );
    }

    public static function answer_by( string $competition_date ): string {
        return wp_date( 'j. n.', strtotime( $competition_date . ' -' . self::ANSWER_DAYS . ' days' ) );
    }

    // ── Form handlers ─────────────────────────────────────────────────────────

    /**
     * The member the form is about, if it belongs to the signed-in user; dies otherwise.
     * The handlers check the nonce first, so the form fields they read are covered.
     */
    private static function own_member( int $member_id ): int {
        if ( ! is_user_logged_in() || ! in_array( $member_id, Member::linked_member_ids( get_current_user_id() ), true ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ), '', [ 'response' => 403, 'back_link' => true ] );
        }
        return $member_id;
    }

    /** The member id a form is about. It is part of the form's nonce action, so it is read before the nonce check. */
    private static function form_member_id(): int {
        return isset( $_POST['member_id'] ) ? absint( $_POST['member_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked by the caller's check_admin_referer().
    }

    /** Back to the account page the form was on ($back: the form's "back" field). */
    private static function back( int $member_id, string $back ): void {
        $back = wp_validate_redirect( esc_url_raw( $back ), home_url( '/' ) );
        wp_safe_redirect( add_query_arg( [ 'member' => $member_id, 'swimclma_saved' => 1 ], $back ) . '#swimclma-account' );
        exit;
    }

    /** "Coming" or "not coming" to a competition the coach proposed. */
    public function answer_entry(): void {
        check_admin_referer( 'swimclma_entry_answer_' . self::form_member_id() );
        $member_id = self::own_member( absint( $_POST['member_id'] ?? 0 ) );
        $entry_id  = absint( $_POST['entry_id'] ?? 0 );
        $coming    = 'yes' === sanitize_key( wp_unslash( $_POST['answer'] ?? '' ) );

        foreach ( self::upcoming_entries( $member_id ) as $entry ) {
            if ( (int) $entry['id'] === $entry_id ) {
                CompetitionEntries::set_consent( $entry_id, $coming ? 1 : self::CONSENT_DECLINED );
                self::back( $member_id, sanitize_url( wp_unslash( $_POST['back'] ?? '' ) ) );
            }
        }
        wp_die( esc_html__( 'This competition can no longer be answered here. Please write to the club.', 'swim-club-manager' ), '', [ 'back_link' => true ] );
    }

    /** Consents and contact details the parent may change. */
    public function save_details(): void {
        check_admin_referer( 'swimclma_parent_details_' . self::form_member_id() );
        $member_id = self::own_member( absint( $_POST['member_id'] ?? 0 ) );

        update_post_meta( $member_id, '_swimclma_hide_public', empty( $_POST['show_public'] ) ? 1 : 0 );
        update_post_meta( $member_id, '_swimclma_photo_consent', empty( $_POST['photos'] ) ? 0 : 1 );
        foreach ( [ 'phone', 'street', 'city' ] as $field ) {
            if ( isset( $_POST[ $field ] ) ) {
                update_post_meta( $member_id, '_swimclma_' . $field, mb_substr( sanitize_text_field( wp_unslash( $_POST[ $field ] ) ), 0, 120 ) );
            }
        }
        self::back( $member_id, sanitize_url( wp_unslash( $_POST['back'] ?? '' ) ) );
    }
}
