<?php
/**
 * Online membership registration: [swimclma_registration].
 *
 * A submission becomes a member with status "pending" and no group, so nothing
 * is public until club staff review it. The form posts back to its own page:
 * errors are shown next to what the visitor already typed, and a successful
 * submission redirects so a page refresh can't send it twice.
 *
 * @package SwimClub
 */

namespace SwimClub;

use SwimClub\PostTypes\Member;

defined( 'ABSPATH' ) || exit;

class Registration {

    const TAG    = 'swimclma_registration';
    const ACTION = 'swimclma_register_member';

    /** When the registration arrived (site time). Present only on members who registered online. */
    const META_DATE = '_swimclma_registered_at';

    /** ID of an existing member with the same OIB. Shown to staff only, never to the visitor. */
    const META_SAME_OIB = '_swimclma_registered_same_oib';

    /** Accepted registrations per visitor address per hour. */
    const HOURLY_LIMIT = 10;

    const MAX_LENGTH       = 200;
    const MAX_NOTES_LENGTH = 1000;

    /** @var string[] Error messages for the current request. */
    private array $errors = [];

    /** @var array<string,string> Submitted values, to refill the form after an error. */
    private array $values = [];

    public function register(): void {
        add_shortcode( self::TAG, [ $this, 'render' ] );
        add_action( 'template_redirect', [ $this, 'handle' ], 5 );
    }

    // ── Form ──────────────────────────────────────────────────────────────────

    public function render(): string {
        // Only chooses which message to show; nothing is changed here.
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $sent   = isset( $_GET['swimclma_registered'] );
        $errors = $this->errors;
        $values = $this->values;

        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-registration.php';

        ob_start();
        swim_club_manager_render_registration( $sent, $errors, $values );
        return ob_get_clean();
    }

    // ── Submission ────────────────────────────────────────────────────────────

    public function handle(): void {
        if ( ! isset( $_POST['swimclma_registration_nonce'] ) ) {
            return;
        }

        nocache_headers();

        $verified = wp_verify_nonce( sanitize_key( $_POST['swimclma_registration_nonce'] ), self::ACTION );

        $this->values = [
            'first_name'    => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_first_name'] ?? '' ) ) ),
            'last_name'     => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_last_name'] ?? '' ) ) ),
            'date_of_birth' => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_date_of_birth'] ?? '' ) ) ),
            'oib'           => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_oib'] ?? '' ) ) ),
            'street'        => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_street'] ?? '' ) ) ),
            'city'          => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_city'] ?? '' ) ) ),
            'guardian_name' => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_guardian_name'] ?? '' ) ) ),
            'email'         => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_email'] ?? '' ) ) ),
            'phone'         => self::limit( sanitize_text_field( wp_unslash( $_POST['swimclma_phone'] ?? '' ) ) ),
            'notes'         => self::limit( sanitize_textarea_field( wp_unslash( $_POST['swimclma_notes'] ?? '' ) ), self::MAX_NOTES_LENGTH ),
            'show_public'   => isset( $_POST['swimclma_show_public'] ) ? '1' : '',
            'consent'       => isset( $_POST['swimclma_consent'] ) ? '1' : '',
            'swim_level'    => array_key_exists( sanitize_key( $_POST['swimclma_swim_level'] ?? '' ), self::swim_levels() ) ? sanitize_key( $_POST['swimclma_swim_level'] ) : '',
            'program'       => (string) absint( $_POST['swimclma_program'] ?? 0 ),
        ];

        // A page cache can serve a form older than its nonce, so this is not
        // necessarily an attack: keep what was typed and ask to send it again.
        if ( ! $verified ) {
            $this->errors = [ __( 'The form had expired. Please check your details and send it again.', 'swim-club-manager' ) ];
            return;
        }

        // Honeypot: people never see this field. Answer as if it worked.
        if ( ! empty( $_POST['swimclma_website'] ) ) {
            $this->redirect_sent();
        }

        $this->errors = self::validate( $this->values );
        if ( $this->errors ) {
            return;
        }

        $limit_key = self::limit_key();
        $count     = (int) get_transient( $limit_key );
        if ( $count >= self::HOURLY_LIMIT ) {
            $this->errors = [ __( 'Too many registrations were sent from your connection. Please try again in an hour or contact the club.', 'swim-club-manager' ) ];
            return;
        }

        // The same form sent twice: nothing new to save, nothing to reveal.
        if ( ! self::already_pending( $this->values ) ) {
            $member_id = self::create_member( $this->values );
            if ( ! $member_id ) {
                $this->errors = [ __( 'The registration could not be saved. Please try again or contact the club.', 'swim-club-manager' ) ];
                return;
            }
            set_transient( $limit_key, $count + 1, HOUR_IN_SECONDS );
            self::send_emails( $member_id, $this->values );
        }

        $this->redirect_sent();
    }

    /**
     * @param array<string,string> $v Submitted values.
     * @return string[] Error messages; empty when everything is fine.
     */
    public static function validate( array $v ): array {
        $errors = [];

        if ( '' === $v['first_name'] || '' === $v['last_name'] ) {
            $errors[] = __( 'Enter the member\'s first and last name.', 'swim-club-manager' );
        }

        $today = new \DateTimeImmutable( current_time( 'Y-m-d' ) );
        $birth = \DateTimeImmutable::createFromFormat( '!Y-m-d', $v['date_of_birth'] );
        if ( ! $birth || $birth->format( 'Y-m-d' ) !== $v['date_of_birth'] || $birth > $today || $birth < $today->modify( '-110 years' ) ) {
            $errors[] = __( 'Enter a valid date of birth.', 'swim-club-manager' );
        } elseif ( $birth > $today->modify( '-18 years' ) && '' === $v['guardian_name'] ) {
            $errors[] = __( 'Enter the name of a parent or guardian for a member under 18.', 'swim-club-manager' );
        }

        if ( '' !== $v['oib'] && ! Member::is_valid_oib( preg_replace( '/\s+/', '', $v['oib'] ) ) ) {
            $errors[] = __( 'The OIB is not valid. Check the 11 digits or leave the field empty.', 'swim-club-manager' );
        }
        if ( ! is_email( $v['email'] ) ) {
            $errors[] = __( 'Enter a valid email address.', 'swim-club-manager' );
        }
        if ( strlen( preg_replace( '/\D+/', '', $v['phone'] ) ) < 6 ) {
            $errors[] = __( 'Enter a phone number.', 'swim-club-manager' );
        }
        if ( '1' !== $v['consent'] ) {
            $errors[] = __( 'To register, the club needs your consent to use this information.', 'swim-club-manager' );
        }

        return $errors;
    }

    /** Number of online registrations still waiting for staff. */
    public static function pending_count(): int {
        return count( get_posts( [
            'post_type'      => Member::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => [
                [ 'key' => self::META_DATE, 'compare' => 'EXISTS' ],
                [ 'key' => '_swimclma_status', 'value' => 'pending' ],
            ],
        ] ) );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /** @param array<string,string> $v */
    private static function already_pending( array $v ): bool {
        return (bool) get_posts( [
            'post_type'      => Member::POST_TYPE,
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [
                [ 'key' => '_swimclma_status',        'value' => 'pending' ],
                [ 'key' => '_swimclma_first_name',    'value' => $v['first_name'] ],
                [ 'key' => '_swimclma_last_name',     'value' => $v['last_name'] ],
                [ 'key' => '_swimclma_date_of_birth', 'value' => $v['date_of_birth'] ],
                [ 'key' => '_swimclma_email',         'value' => sanitize_email( $v['email'] ) ],
            ],
        ] );
    }

    /** @param array<string,string> $v */
    /** Answers to "Can the member swim?", stored at the top of the member's notes. */
    public static function swim_levels(): array {
        return [
            'none'   => __( 'No, cannot swim yet', 'swim-club-manager' ),
            'floats' => __( 'Can stay afloat', 'swim-club-manager' ),
            'stroke' => __( 'Swims at least one stroke', 'swim-club-manager' ),
        ];
    }

    /** Programmes the form offers: the club's Programme terms, in menu order. */
    public static function programs(): array {
        $terms = get_terms( [ 'taxonomy' => Taxonomies\Program::TAXONOMY, 'hide_empty' => false, 'orderby' => 'term_order' ] );
        return is_array( $terms ) ? wp_list_pluck( $terms, 'name', 'term_id' ) : [];
    }

    private static function create_member( array $v ): int {
        $member_id = wp_insert_post( wp_slash( [
            'post_type'   => Member::POST_TYPE,
            'post_status' => 'publish', // internal post type; "pending" below is the club's own status
            'post_title'  => $v['first_name'] . ' ' . $v['last_name'],
        ] ) );
        if ( ! $member_id || is_wp_error( $member_id ) ) {
            return 0;
        }

        $meta = [
            '_swimclma_status'        => 'pending',
            '_swimclma_first_name'    => $v['first_name'],
            '_swimclma_last_name'     => $v['last_name'],
            '_swimclma_date_of_birth' => $v['date_of_birth'],
            '_swimclma_street'        => $v['street'],
            '_swimclma_city'          => $v['city'],
            '_swimclma_guardian_name' => $v['guardian_name'],
            '_swimclma_email'         => $v['email'],
            '_swimclma_phone'         => $v['phone'],
            '_swimclma_notes'         => trim( ( $v['swim_level'] ? __( 'Can swim?', 'swim-club-manager' ) . ' ' . self::swim_levels()[ $v['swim_level'] ] . "\n" : '' ) . $v['notes'] ),
            '_swimclma_hide_public'   => '1' === $v['show_public'] ? 0 : 1,
            self::META_DATE           => current_time( 'mysql' ),
        ];

        // An OIB belongs to one member. If it is already in use, keep it off the
        // new record and point staff to the existing one.
        $oib = Member::sanitize_oib( $v['oib'] );
        if ( '' !== $oib ) {
            $owner = get_posts( [
                'post_type'      => Member::POST_TYPE,
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'meta_key'       => '_swimclma_oib',
                'meta_value'     => $oib,
                'fields'         => 'ids',
            ] );
            if ( $owner ) {
                $meta[ self::META_SAME_OIB ] = (int) $owner[0];
            } else {
                $meta['_swimclma_oib'] = $oib;
            }
        }

        foreach ( $meta as $key => $value ) {
            update_post_meta( $member_id, $key, wp_slash( $value ) );
        }

        $program = (int) $v['program'];
        if ( $program && isset( self::programs()[ $program ] ) ) {
            wp_set_object_terms( $member_id, [ $program ], Taxonomies\Program::TAXONOMY );
        }

        return $member_id;
    }

    /** @param array<string,string> $v */
    private static function send_emails( int $member_id, array $v ): void {
        $club_email = get_option( 'swimclma_club_email' ) ?: get_option( 'admin_email' );
        $club_name  = wp_specialchars_decode( get_option( 'swimclma_club_name' ) ?: get_bloginfo( 'name' ), ENT_QUOTES );
        $parent     = sanitize_email( $v['email'] );

        // Email is not a safe place for an OIB or a child's birth date; staff
        // open the record in wp-admin for the rest.
        $body = [
            __( 'A new membership registration was submitted from the website.', 'swim-club-manager' ),
            '',
            /* translators: %s: member name */
            sprintf( __( 'Member: %s', 'swim-club-manager' ), $v['first_name'] . ' ' . $v['last_name'] ),
            /* translators: %s: parent or guardian name */
            sprintf( __( 'Parent or guardian: %s', 'swim-club-manager' ), $v['guardian_name'] ?: '—' ),
            /* translators: %s: email address */
            sprintf( __( 'Email: %s', 'swim-club-manager' ), $parent ),
            /* translators: %s: phone number */
            sprintf( __( 'Phone: %s', 'swim-club-manager' ), $v['phone'] ),
            /* translators: %s: programme name */
            sprintf( __( 'Programme: %s', 'swim-club-manager' ), self::programs()[ (int) $v['program'] ] ?? '—' ),
            '',
            __( 'Review it, choose a group, and set the status to Active:', 'swim-club-manager' ),
            admin_url( 'admin.php?page=swimclma-members&action=edit&id=' . $member_id ),
        ];
        wp_mail(
            $club_email,
            __( 'New membership registration', 'swim-club-manager' ),
            implode( "\n", $body ),
            [ 'Reply-To: ' . $parent ]
        );

        // Nothing the visitor typed goes into this one, so the form can't be
        // used to send someone else a message of the sender's choosing.
        $confirmation = [
            __( 'Hello,', 'swim-club-manager' ),
            '',
            __( 'We received your membership registration. The club will review it and contact you about the next steps.', 'swim-club-manager' ),
            __( 'When the registration is approved, you will get the membership application form to print and sign.', 'swim-club-manager' ),
            '',
            __( 'If you did not send a registration, reply to this email and we will delete it.', 'swim-club-manager' ),
            '',
            $club_name,
        ];
        wp_mail(
            $parent,
            /* translators: %s: club name */
            sprintf( __( 'Registration received: %s', 'swim-club-manager' ), $club_name ),
            implode( "\n", $confirmation ),
            [ 'Reply-To: ' . $club_email ]
        );
    }

    private static function limit( string $value, int $length = self::MAX_LENGTH ): string {
        return mb_substr( trim( $value ), 0, $length );
    }

    /** The address is stored only as a hash, and only for an hour. */
    private static function limit_key(): string {
        $ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
        return 'swimclma_reg_' . substr( wp_hash( $ip ), 0, 20 );
    }

    private function redirect_sent(): void {
        $page = get_permalink( get_queried_object_id() ) ?: home_url( '/' );
        wp_safe_redirect( add_query_arg( 'swimclma_registered', '1', $page ) . '#swimclma-registration' );
        exit;
    }
}
