<?php
/**
 * Shortcode registration and rendering.
 *
 * Available shortcodes:
 *   [swimclma_groups_schedule group_id="123" season="2025-26"]
 *   [swimclma_competition_calendar season="2025-26"]
 *   [swimclma_equipment_catalog in_stock="1"]
 *   [swimclma_member_list]
 *   [swimclma_attendance_stats member_id="123"]
 *   [swimclma_member_results member_id="123"]
 *   [swimclma_registration] (see Registration.php)
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Shortcodes {

    public function register(): void {
        add_shortcode( 'swimclma_groups_schedule',      [ $this, 'groups_schedule' ] );
        add_shortcode( 'swimclma_competition_calendar', [ $this, 'competition_calendar' ] );
        add_shortcode( 'swimclma_equipment_catalog',    [ $this, 'equipment_catalog' ] );
        add_shortcode( 'swimclma_member_list',          [ $this, 'member_list' ] );
        add_shortcode( 'swimclma_attendance_stats',     [ $this, 'attendance_stats' ] );
        add_shortcode( 'swimclma_member_results',       [ $this, 'member_results' ] );

        // Public-facing "order via email" form submits here — logged-in and logged-out.
        add_action( 'admin_post_swimclma_order_equipment',        [ $this, 'handle_order_equipment' ] );
        add_action( 'admin_post_nopriv_swimclma_order_equipment', [ $this, 'handle_order_equipment' ] );
    }

    // ── Groups schedule ───────────────────────────────────────────────────────

    public function groups_schedule( array $atts ): string {
        $season_requested = isset( $atts['season'] );

        $atts = shortcode_atts( [
            'group_id' => 0,
            'season'   => \SwimClub\Season::active(),
        ], $atts, 'swimclma_groups_schedule' );

        $args = [
            'post_type'      => 'swimclma_group',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
            'tax_query'      => [],
        ];

        $group_id = absint( $atts['group_id'] );
        if ( $group_id ) {
            $args['p'] = $group_id;
        }

        if ( $atts['season'] ) {
            $args['tax_query'][] = [
                'taxonomy' => 'swimclma_season',
                'field'    => 'slug',
                'terms'    => sanitize_key( $atts['season'] ),
            ];
        }

        $groups = get_posts( $args );

        // A new season starts before groups are moved into it. Unless the page asks
        // for a specific season, keep showing last season's schedule until then.
        if ( empty( $groups ) && ! $season_requested ) {
            $args['tax_query'][0]['terms'] = Season::previous( $atts['season'] );
            $groups = get_posts( $args );
        }

        if ( empty( $groups ) ) {
            return '<p>' . esc_html__( 'No training groups available.', 'swim-club-manager' ) . '</p>';
        }

        ob_start();
        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-groups-schedule.php';
        swim_club_manager_render_groups_schedule_public( $groups );
        return ob_get_clean();
    }

    // ── Competition calendar ──────────────────────────────────────────────────

    public function competition_calendar( array $atts ): string {
        $atts = shortcode_atts( [
            'season' => \SwimClub\Season::active(),
        ], $atts, 'swimclma_competition_calendar' );

        $competitions = get_posts( [
            'post_type'      => 'swimclma_competition',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'meta_value',
            'meta_key'       => '_swimclma_date_start',
            'order'          => 'ASC',
            'tax_query'      => [ [
                'taxonomy' => 'swimclma_season',
                'field'    => 'slug',
                'terms'    => sanitize_key( $atts['season'] ),
            ] ],
        ] );

        if ( empty( $competitions ) ) {
            return '<p>' . esc_html__( 'No competitions scheduled.', 'swim-club-manager' ) . '</p>';
        }

        ob_start();
        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-competition-calendar.php';
        swim_club_manager_render_competition_calendar( $competitions );
        return ob_get_clean();
    }

    // ── Equipment catalog ─────────────────────────────────────────────────────

    public function equipment_catalog( array $atts ): string {
        $atts = shortcode_atts( [
            'in_stock' => '',
            'category' => '',
        ], $atts, 'swimclma_equipment_catalog' );

        $args = [
            'post_type'      => 'swimclma_equipment',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];

        // Only show active equipment — inactive items are kept for records but hidden from the public catalog.
        // Items saved before the status field existed have no _swimclma_status row and default to active.
        $mq = [
            [
                'relation' => 'OR',
                [ 'key' => '_swimclma_status', 'compare' => 'NOT EXISTS' ],
                [ 'key' => '_swimclma_status', 'value' => 'active' ],
            ],
        ];
        if ( '1' === $atts['in_stock'] ) {
            $mq[] = [
                'key'     => '_swimclma_available',
                'value'   => 0,
                'compare' => '>',
                'type'    => 'NUMERIC',
            ];
        }
        if ( $atts['category'] ) {
            $mq[] = [
                'key'   => '_swimclma_category',
                'value' => sanitize_text_field( $atts['category'] ),
            ];
        }
        if ( $mq ) {
            $args['meta_query'] = $mq;
        }

        $items = get_posts( $args );

        if ( empty( $items ) ) {
            return '<p>' . esc_html__( 'No club equipment items found.', 'swim-club-manager' ) . '</p>';
        }

        ob_start();
        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-equipment-catalog.php';
        swim_club_manager_render_equipment_catalog( $items );
        return ob_get_clean();
    }

    // ── Equipment order via email ─────────────────────────────────────────────

    public function handle_order_equipment(): void {
        $back = wp_get_referer() ?: home_url( '/' );

        if ( ! isset( $_POST['swimclma_order_nonce'] ) ||
             ! wp_verify_nonce( sanitize_key( $_POST['swimclma_order_nonce'] ), 'swimclma_order_equipment' ) ) {
            wp_safe_redirect( add_query_arg( 'swimclma_order', 'error', $back ) );
            exit;
        }

        // Honeypot — real visitors never fill this hidden field.
        if ( ! empty( $_POST['swimclma_website'] ) ) {
            wp_safe_redirect( add_query_arg( 'swimclma_order', 'sent', $back ) );
            exit;
        }

        $equipment_id = absint( $_POST['equipment_id'] ?? 0 );
        $equipment    = get_post( $equipment_id );

        if ( ! $equipment || 'swimclma_equipment' !== $equipment->post_type || 'publish' !== $equipment->post_status ) {
            wp_safe_redirect( add_query_arg( 'swimclma_order', 'error', $back ) );
            exit;
        }

        $name     = sanitize_text_field( wp_unslash( $_POST['swimclma_name']  ?? '' ) );
        $email    = sanitize_email( wp_unslash( $_POST['swimclma_email'] ?? '' ) );
        $phone    = sanitize_text_field( wp_unslash( $_POST['swimclma_phone'] ?? '' ) );
        $quantity = max( 1, absint( $_POST['swimclma_quantity'] ?? 1 ) );
        $notes    = sanitize_textarea_field( wp_unslash( $_POST['swimclma_notes'] ?? '' ) );
        $size_key = sanitize_key( wp_unslash( $_POST['swimclma_size'] ?? '' ) );

        if ( ! $name || ! is_email( $email ) ) {
            wp_safe_redirect( add_query_arg( 'swimclma_order', 'error', $back ) );
            exit;
        }

        // If the item tracks per-size stock, a valid size must be chosen.
        $size_type  = get_post_meta( $equipment_id, '_swimclma_size_type', true );
        $size_label = '';
        if ( $size_type ) {
            $size_stock = get_post_meta( $equipment_id, '_swimclma_size_stock', true );
            $size_stock = is_array( $size_stock ) ? $size_stock : [];
            if ( ! $size_key || ! isset( $size_stock[ $size_key ] ) ) {
                wp_safe_redirect( add_query_arg( 'swimclma_order', 'error', $back ) );
                exit;
            }
            $size_label = \SwimClub\PostTypes\Equipment::size_label( $size_type, $size_key );
        }

        // Match the requester to an existing member by email so their order shows on
        // the member's admin edit page — email is the identifying key, not a login.
        $member_ids = get_posts( [
            'post_type'      => 'swimclma_member',
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'meta_key'       => '_swimclma_email',
            'meta_value'     => $email,
            'fields'         => 'ids',
        ] );
        $member_id = $member_ids ? (int) $member_ids[0] : 0;

        if ( $member_id ) {
            $order_notes_parts = [];
            if ( $size_label ) {
                $order_notes_parts[] = sprintf(
                    /* translators: %s: size label, e.g. "M" or "10y" */
                    __( 'Size: %s', 'swim-club-manager' ), $size_label
                );
            }
            if ( $phone ) {
                $order_notes_parts[] = sprintf(
                    /* translators: %s: phone number */
                    __( 'Phone: %s', 'swim-club-manager' ), $phone
                );
            }
            if ( $notes ) {
                $order_notes_parts[] = $notes;
            }

            \SwimClub\DB\EquipmentOrders::save( [
                'member_id'     => $member_id,
                'equipment_id'  => $equipment_id,
                'quantity'      => $quantity,
                'purchase_date' => current_time( 'Y-m-d' ),
                'price'         => get_post_meta( $equipment_id, '_swimclma_price', true ),
                'notes'         => implode( ' — ', $order_notes_parts ),
                'created_by'    => 0,
            ] );
        }

        $to = get_option( 'swimclma_club_email' ) ?: get_option( 'admin_email' );

        $subject = sprintf(
            /* translators: %s: equipment item name */
            __( 'Club equipment order request: %s', 'swim-club-manager' ),
            $equipment->post_title
        );

        $body = sprintf(
            "%s\n\n%s: %s\n%s: %s\n%s: %d\n\n%s: %s\n%s: %s\n%s: %s\n%s: %s\n\n%s:\n%s\n",
            __( 'A new club equipment order request was submitted from the website.', 'swim-club-manager' ),
            __( 'Item',     'swim-club-manager' ), $equipment->post_title,
            __( 'Size',     'swim-club-manager' ), $size_label ?: '—',
            __( 'Quantity', 'swim-club-manager' ), $quantity,
            __( 'Name',     'swim-club-manager' ), $name,
            __( 'Email',    'swim-club-manager' ), $email,
            __( 'Phone',    'swim-club-manager' ), $phone ?: '—',
            __( 'Matched member', 'swim-club-manager' ), $member_id ? get_the_title( $member_id ) : __( 'no match — not a registered member', 'swim-club-manager' ),
            __( 'Notes',    'swim-club-manager' ), $notes ?: '—'
        );

        $headers = [ 'Reply-To: ' . $name . ' <' . $email . '>' ];

        $sent = wp_mail( $to, $subject, $body, $headers );

        // Confirm the order with the person who placed it, and let them know the payment
        // deadline — the order auto-closes if unpaid after PAYMENT_WINDOW_DAYS.
        $order_date = current_time( 'Y-m-d' );
        $due_date   = date_i18n( 'd.m.Y', strtotime( $order_date . ' +' . \SwimClub\DB\EquipmentOrders::PAYMENT_WINDOW_DAYS . ' days' ) );
        $club_name  = get_option( 'swimclma_club_name' ) ?: get_bloginfo( 'name' );

        $confirmation_subject = sprintf(
            /* translators: %s: equipment item name */
            __( 'Your order: %s', 'swim-club-manager' ),
            $equipment->post_title
        );

        $payment_notice = sprintf(
            /* translators: 1: number of days to pay, 2: payment due date */
            __( 'Please arrange payment within %1$d days of your order — by %2$s. If payment isn\'t received by then, this order will automatically be closed.', 'swim-club-manager' ),
            \SwimClub\DB\EquipmentOrders::PAYMENT_WINDOW_DAYS,
            $due_date
        );

        $confirmation_body = sprintf(
            "%s %s,\n\n%s\n\n%s: %s\n%s: %s\n%s: %d\n\n%s\n\n%s\n\n%s,\n%s\n",
            __( 'Hi', 'swim-club-manager' ), $name,
            __( 'Thanks for your order — here are the details:', 'swim-club-manager' ),
            __( 'Item',     'swim-club-manager' ), $equipment->post_title,
            __( 'Size',     'swim-club-manager' ), $size_label ?: '—',
            __( 'Quantity', 'swim-club-manager' ), $quantity,
            $payment_notice,
            __( 'If you have any questions, just reply to this email.', 'swim-club-manager' ),
            __( 'Thanks', 'swim-club-manager' ), $club_name
        );

        wp_mail( $email, $confirmation_subject, $confirmation_body, [ 'Reply-To: ' . $to ] );

        wp_safe_redirect( add_query_arg( 'swimclma_order', $sent ? 'sent' : 'error', $back ) );
        exit;
    }

    // ── Member list ───────────────────────────────────────────────────────────

    public function member_list( array $atts ): string {
        if ( ! current_user_can( 'manage_swimclma_members' ) ) {
            return '';
        }

        $atts = shortcode_atts( [
            'season' => \SwimClub\Season::active(),
        ], $atts, 'swimclma_member_list' );

        $args = [
            'post_type'      => 'swimclma_member',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];

        $members_all = get_posts( $args );

        $list_base_url = remove_query_arg( 'member_page' );
        $pagination    = Pagination::slice( $members_all, Pagination::current_page( 'member_page' ), 20 );
        $members       = $pagination['items'];

        ob_start();
        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-member-list.php';
        swim_club_manager_render_member_list( $members, $pagination, $list_base_url );
        return ob_get_clean();
    }

    // ── Attendance stats ──────────────────────────────────────────────────────

    public function attendance_stats( array $atts ): string {
        $atts      = shortcode_atts( [ 'member_id' => 0 ], $atts, 'swimclma_attendance_stats' );
        $member_id = absint( $atts['member_id'] );

        if ( ! $member_id || 'swimclma_member' !== get_post_type( $member_id ) || get_post_meta( $member_id, '_swimclma_hide_public', true ) ) {
            return '';
        }

        $rate = PostTypes\Member::attendance_rate( $member_id );

        ob_start();
        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-attendance-stats.php';
        swim_club_manager_render_attendance_stats( $rate );
        return ob_get_clean();
    }

    // ── Member results ────────────────────────────────────────────────────────

    public function member_results( array $atts ): string {
        $atts      = shortcode_atts( [ 'member_id' => 0 ], $atts, 'swimclma_member_results' );
        $member_id = absint( $atts['member_id'] );

        if ( ! $member_id || 'swimclma_member' !== get_post_type( $member_id ) || get_post_meta( $member_id, '_swimclma_hide_public', true ) ) {
            return '';
        }

        $results          = DB\CompetitionEntries::get_personal_bests( $member_id );
        $results_base_url = remove_query_arg( 'results_page' );

        ob_start();
        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-member-results.php';
        swim_club_manager_render_member_results( $member_id, $results, $results_base_url );
        return ob_get_clean();
    }
}