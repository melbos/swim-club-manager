<?php
/**
 * Custom Post Type: swimclma_member
 *
 * @package SwimClub\PostTypes
 */

namespace SwimClub\PostTypes;

defined( 'ABSPATH' ) || exit;

class Member {

    const POST_TYPE = 'swimclma_member';

    /** Meta fields → sanitization callback */
    const META_FIELDS = [
        '_swimclma_photo_id'        => 'absint',
        '_swimclma_first_name'      => 'sanitize_text_field',
        '_swimclma_last_name'       => 'sanitize_text_field',
        '_swimclma_oib'             => 'SwimClub\PostTypes\Member::sanitize_oib', // 11-digit Croatian personal ID number
        '_swimclma_date_of_birth'   => 'sanitize_text_field',  // Y-m-d
        '_swimclma_gender'          => 'SwimClub\\PostTypes\\Member::sanitize_gender', // f | m | ''
        '_swimclma_email'           => 'sanitize_email',
        '_swimclma_street'          => 'sanitize_text_field',
        '_swimclma_city'            => 'sanitize_text_field',
        '_swimclma_guardian_name'   => 'sanitize_text_field',
        '_swimclma_phone'           => 'sanitize_text_field',
        '_swimclma_group_id'        => 'absint',               // swimclma_group post ID
        '_swimclma_status'          => 'sanitize_key',         // active | inactive | pending
        '_swimclma_is_contestant'   => 'absint',               // 0 | 1
        '_swimclma_hide_public'     => 'absint',               // 0 | 1 — keep this member off the public website
        '_swimclma_photo_consent'   => 'absint',               // 0 | 1 — photos from competitions may be published (set by the parent)
        '_swimclma_pristupnica_id'  => 'absint',               // attachment ID — HPS membership PDF
        '_swimclma_notes'           => 'wp_kses_post',
        '_swimclma_fee_tier'        => 'sanitize_key',         // standard | second_child | third_child
        '_swimclma_linked_user_id'  => 'absint',               // WP user ID of the linked Parent account
    ];

    // Membership fee tiers — 2nd/3rd child in the same family get a discounted monthly rate.
    const FEE_TIERS = [ 'standard', 'second_child', 'third_child' ];

    // Meta fields a view-only (Parent) account is allowed to update — everything
    // else (group, status, contestant flag, fee tier, pristupnica, notes, the
    // linked-user field itself) is staff-only ("Club Details").
    const PERSONAL_FIELDS = [
        '_swimclma_photo_id',
        '_swimclma_first_name',
        '_swimclma_last_name',
        '_swimclma_oib',
        '_swimclma_date_of_birth',
        '_swimclma_gender',
        '_swimclma_email',
        '_swimclma_street',
        '_swimclma_city',
        '_swimclma_guardian_name',
        '_swimclma_phone',
    ];

    public function register(): void {
        register_post_type( self::POST_TYPE, [
            'labels'       => $this->labels(),
            'public'       => false,
            'show_ui'      => true,
            'show_in_menu' => false, // added manually under top-level SC menu
            'show_in_rest' => false, // would list every member's name to anyone at /wp-json/wp/v2/
            'supports'     => [ 'title', 'revisions' ],
            'rewrite'      => false,
            'capabilities' => [
                'edit_posts'             => 'manage_swimclma_members',
                'edit_others_posts'      => 'manage_swimclma_members',
                'publish_posts'          => 'manage_swimclma_members',
                'read_private_posts'     => 'manage_swimclma_members',
                'delete_posts'           => 'manage_swimclma_members',
                'delete_private_posts'   => 'manage_swimclma_members',
                'delete_published_posts' => 'manage_swimclma_members',
                'delete_others_posts'    => 'manage_swimclma_members',
                'edit_private_posts'     => 'manage_swimclma_members',
                'edit_published_posts'   => 'manage_swimclma_members',
                'create_posts'           => 'manage_swimclma_members',
            ],
            'map_meta_cap' => true,
        ] );

        $this->register_meta();
    }

    private function register_meta(): void {
        foreach ( self::META_FIELDS as $key => $cb ) {
            register_post_meta( self::POST_TYPE, $key, [
                'single'            => true,
                'type'              => 'string',
                'show_in_rest'      => false, // sensitive — keep out of REST
                'sanitize_callback' => $cb,
                'auth_callback'     => fn() => current_user_can( 'manage_swimclma_members' ),
            ] );
        }
    }

    private function labels(): array {
        return [
            'name'               => __( 'Members',              'swim-club-manager' ),
            'singular_name'      => __( 'Member',               'swim-club-manager' ),
            'add_new'            => __( 'Add Member',           'swim-club-manager' ),
            'add_new_item'       => __( 'Add New Member',       'swim-club-manager' ),
            'edit_item'          => __( 'Edit Member',          'swim-club-manager' ),
            'new_item'           => __( 'New Member',           'swim-club-manager' ),
            'view_item'          => __( 'View Member',          'swim-club-manager' ),
            'search_items'       => __( 'Search Members',       'swim-club-manager' ),
            'not_found'          => __( 'No members found.',    'swim-club-manager' ),
            'not_found_in_trash' => __( 'No members in trash.', 'swim-club-manager' ),
        ];
    }

    // ── Static helpers ────────────────────────────────────────────────────────

    /**
     * Sanitize an OIB submission down to its digits, e.g. "12345678901".
     */
    public static function sanitize_gender( $value ): string {
        $value = sanitize_key( (string) $value );
        return in_array( $value, [ 'f', 'm' ], true ) ? $value : '';
    }

    public static function sanitize_oib( $value ): string {
        return substr( preg_replace( '/\D+/', '', (string) $value ), 0, 11 );
    }

    /**
     * Validate an OIB: exactly 11 digits with a correct ISO 7064 MOD 11-10 check digit.
     */
    public static function is_valid_oib( string $oib ): bool {
        if ( ! preg_match( '/^\d{11}$/', $oib ) ) {
            return false;
        }

        $a = 10;
        for ( $i = 0; $i < 10; $i++ ) {
            $a = ( $a + (int) $oib[ $i ] ) % 10;
            if ( 0 === $a ) {
                $a = 10;
            }
            $a = ( $a * 2 ) % 11;
        }

        $control = ( 11 - $a ) % 10;

        return $control === (int) $oib[10];
    }

    /**
     * Get all members assigned to a given group.
     *
     * @param int $group_id swimclma_group post ID.
     * @return \WP_Post[]
     */
    public static function by_group( int $group_id ): array {
        return get_posts( [
            'post_type'      => self::POST_TYPE,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
            'meta_query'     => [ [
                'key'   => '_swimclma_group_id',
                'value' => $group_id,
                'type'  => 'NUMERIC',
            ] ],
        ] );
    }

    /**
     * Active members assigned to a given group, for public rosters — sorted
     * by last name then first name. Members saved before the status field
     * existed have no _swimclma_status row and default to active.
     * Members marked "Do not show on the website" are left out.
     *
     * @param int $group_id swimclma_group post ID.
     * @return \WP_Post[]
     */
    public static function active_by_group( int $group_id ): array {
        $members = get_posts( [
            'post_type'      => self::POST_TYPE,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'meta_query'     => [
                'relation' => 'AND',
                [
                    'key'   => '_swimclma_group_id',
                    'value' => $group_id,
                    'type'  => 'NUMERIC',
                ],
                [
                    'relation' => 'OR',
                    [ 'key' => '_swimclma_status', 'compare' => 'NOT EXISTS' ],
                    [ 'key' => '_swimclma_status', 'value' => 'active' ],
                ],
            ],
        ] );

        $members = array_filter( $members, static fn( $m ) => ! get_post_meta( $m->ID, '_swimclma_hide_public', true ) );

        usort( $members, function ( $a, $b ) {
            $last_cmp = \SwimClub\Names::compare(
                get_post_meta( $a->ID, '_swimclma_last_name', true ),
                get_post_meta( $b->ID, '_swimclma_last_name', true )
            );
            return $last_cmp ?: \SwimClub\Names::compare(
                get_post_meta( $a->ID, '_swimclma_first_name', true ),
                get_post_meta( $b->ID, '_swimclma_first_name', true )
            );
        } );

        return $members;
    }

    /**
     * Return the IDs of every member post linked to a WP user account
     * (a Parent account may be linked to more than one child/sibling).
     *
     * @return int[]
     */
    public static function linked_member_ids( int $user_id ): array {
        if ( ! $user_id ) {
            return [];
        }

        return get_posts( [
            'post_type'      => self::POST_TYPE,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'meta_query'     => [ [
                'key'   => '_swimclma_linked_user_id',
                'value' => $user_id,
                'type'  => 'NUMERIC',
            ] ],
        ] );
    }

    /**
     * Link a member to a Parent account by matching email, if it isn't
     * already linked to something — called after a member's email is saved,
     * in case a matching Parent account already exists.
     *
     * Never overrides an existing link, so a deliberate staff choice in the
     * "Linked Parent Account" dropdown always wins.
     */
    public static function auto_link_member_by_email( int $member_id, string $email ): void {
        if ( ! $email || get_post_meta( $member_id, '_swimclma_linked_user_id', true ) ) {
            return;
        }

        $user = get_user_by( 'email', $email );
        if ( $user && in_array( \SwimClub\Capabilities::ROLE_PARENT, (array) $user->roles, true ) ) {
            update_post_meta( $member_id, '_swimclma_linked_user_id', $user->ID );
        }
    }

    /**
     * Link every member with a matching email — and no link yet — to a Parent
     * account. Called whenever a user is created or gains the Parent role, in
     * case a member with that email was already entered first.
     */
    public static function auto_link_members_to_user( int $user_id, string $email ): void {
        if ( ! $email ) {
            return;
        }

        $member_ids = get_posts( [
            'post_type'      => self::POST_TYPE,
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
            'meta_query'     => [
                'relation' => 'AND',
                [ 'key' => '_swimclma_email', 'value' => $email ],
                [
                    'relation' => 'OR',
                    [ 'key' => '_swimclma_linked_user_id', 'compare' => 'NOT EXISTS' ],
                    [ 'key' => '_swimclma_linked_user_id', 'value' => 0 ],
                ],
            ],
        ] );

        foreach ( $member_ids as $member_id ) {
            update_post_meta( $member_id, '_swimclma_linked_user_id', $user_id );
        }
    }

    /**
     * Hook target for `user_register` / `set_user_role` — auto-links any
     * matching members whenever a user has (or gains) the Parent role.
     */
    public static function maybe_auto_link_parent_user( int $user_id ): void {
        $user = get_userdata( $user_id );
        if ( ! $user || ! in_array( \SwimClub\Capabilities::ROLE_PARENT, (array) $user->roles, true ) ) {
            return;
        }
        self::auto_link_members_to_user( $user_id, $user->user_email );
    }

    /**
     * Calculate attendance rate for a member over a season.
     *
     * @param int    $member_id swimclma_member post ID.
     * @param string $season    Season slug, e.g. '2025-26'. Defaults to active season.
     * @return float Percentage 0–100.
     */
    public static function attendance_rate( int $member_id, string $season = '' ): float {
        global $wpdb;

        if ( ! $season ) {
            $season = \SwimClub\Season::active();
        }

        [ $y1 ] = explode( '-', $season );
        $start = ( (int) $y1 ) . '-09-01';
        $end   = ( (int) $y1 + 1 ) . '-08-31';

        $version   = \SwimClub\DB\Attendance::cache_version( $member_id );
        $cache_key = "rate_{$member_id}_v{$version}_{$start}_{$end}";
        $cached    = wp_cache_get( $cache_key, \SwimClub\DB\Attendance::CACHE_GROUP );
        if ( false !== $cached ) {
            return (float) $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached above.
        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}swimclma_attendance
			 WHERE member_id = %d AND session_date BETWEEN %s AND %s",
            $member_id, $start, $end
        ) );

        if ( ! $total ) {
            wp_cache_set( $cache_key, 0.0, \SwimClub\DB\Attendance::CACHE_GROUP );
            return 0.0;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached above.
        $present = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}swimclma_attendance
			 WHERE member_id = %d AND session_date BETWEEN %s AND %s AND status = 'present'",
            $member_id, $start, $end
        ) );

        $rate = round( ( $present / $total ) * 100, 1 );
        wp_cache_set( $cache_key, $rate, \SwimClub\DB\Attendance::CACHE_GROUP );

        return $rate;
    }

    /**
     * Y-m key for the calendar month before the current one, relative to
     * the site's configured timezone.
     */
    public static function last_month_key(): string {
        return gmdate( 'Y-m', strtotime( current_time( 'Y-m-d' ) . ' first day of last month' ) );
    }

    /**
     * Calculate attendance rate for a member over a single calendar month.
     *
     * @param int    $member_id swimclma_member post ID.
     * @param string $month     Y-m, e.g. '2026-07'. Defaults to last calendar month.
     * @return float Percentage 0–100.
     */
    public static function attendance_rate_for_month( int $member_id, string $month = '' ): float {
        global $wpdb;

        if ( ! preg_match( '/^\d{4}-\d{2}$/', $month ) ) {
            $month = self::last_month_key();
        }

        $start = $month . '-01';
        $end   = gmdate( 'Y-m-t', strtotime( $start ) );

        $version   = \SwimClub\DB\Attendance::cache_version( $member_id );
        $cache_key = "rate_{$member_id}_v{$version}_{$start}_{$end}";
        $cached    = wp_cache_get( $cache_key, \SwimClub\DB\Attendance::CACHE_GROUP );
        if ( false !== $cached ) {
            return (float) $cached;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached above.
        $total = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}swimclma_attendance
				 WHERE member_id = %d AND session_date BETWEEN %s AND %s",
            $member_id, $start, $end
        ) );

        if ( ! $total ) {
            wp_cache_set( $cache_key, 0.0, \SwimClub\DB\Attendance::CACHE_GROUP );
            return 0.0;
        }

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery -- swimclma_attendance is a custom table with no WP_Query equivalent; result is cached above.
        $present = (int) $wpdb->get_var( $wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}swimclma_attendance
				 WHERE member_id = %d AND session_date BETWEEN %s AND %s AND status = 'present'",
            $member_id, $start, $end
        ) );

        $rate = round( ( $present / $total ) * 100, 1 );
        wp_cache_set( $cache_key, $rate, \SwimClub\DB\Attendance::CACHE_GROUP );

        return $rate;
    }

    /**
     * Expected monthly membership fee for a fee tier, as configured on the Settings page.
     */
    public static function expected_fee_for_tier( string $tier ): string {
        return match ( $tier ) {
            'second_child' => get_option( 'swimclma_membership_fee_2nd_child', '' ),
            'third_child'  => get_option( 'swimclma_membership_fee_3rd_child', '' ),
            default        => get_option( 'swimclma_membership_fee', '' ),
        };
    }
}