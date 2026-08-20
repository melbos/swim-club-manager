<?php
/**
 * Runs on plugin activation.
 * Creates custom tables, seeds default taxonomy terms, and assigns capabilities.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Activator {

    public static function activate(): void {
        self::create_tables();
        self::seed_taxonomies();
        self::seed_groups();
        self::set_default_options();
        self::schedule_cron_events();
        Capabilities::install();
        flush_rewrite_rules();
    }

    // ── Cron ──────────────────────────────────────────────────────────────────

    public static function schedule_cron_events(): void {
        if ( ! wp_next_scheduled( 'swimclma_close_overdue_orders' ) ) {
            wp_schedule_event( time(), 'daily', 'swimclma_close_overdue_orders' );
        }
    }

    // ── DB Tables ─────────────────────────────────────────────────────────────

    public static function create_tables(): void {
        global $wpdb;

        $cc = $wpdb->get_charset_collate();

        $sql = [];

        // Attendance log
        $sql[] = "CREATE TABLE {$wpdb->prefix}swimclma_attendance (
			id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			member_id    BIGINT UNSIGNED NOT NULL,
			group_id     BIGINT UNSIGNED NOT NULL,
			session_date DATE NOT NULL,
			status       ENUM('present','absent','excused') NOT NULL DEFAULT 'present',
			note         TEXT,
			created_by   BIGINT UNSIGNED NOT NULL,
			created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY   unique_session (member_id, session_date),
			KEY          idx_group_date (group_id, session_date),
			KEY          idx_member (member_id)
		) $cc;";

        // Monthly membership fees
        $sql[] = "CREATE TABLE {$wpdb->prefix}swimclma_membership_fees (
			id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			member_id  BIGINT UNSIGNED NOT NULL,
			season     VARCHAR(10) NOT NULL,
			month      TINYINT UNSIGNED NOT NULL,
			year       SMALLINT UNSIGNED NOT NULL,
			amount     DECIMAL(8,2) NOT NULL DEFAULT 0.00,
			paid_date  DATE DEFAULT NULL,
			status     ENUM('pending','paid','waived') NOT NULL DEFAULT 'pending',
			reference  VARCHAR(255) DEFAULT NULL,
			created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY   unique_fee (member_id, year, month),
			KEY          idx_member (member_id),
			KEY          idx_season (season)
		) $cc;";

        // Equipment orders — which equipment each member has ordered/received, and when.
        $sql[] = "CREATE TABLE {$wpdb->prefix}swimclma_equipment_orders (
			id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			member_id      BIGINT UNSIGNED NOT NULL,
			equipment_id   BIGINT UNSIGNED NOT NULL,
			quantity       INT UNSIGNED NOT NULL DEFAULT 1,
			purchase_date  DATE DEFAULT NULL,
			price          DECIMAL(8,2) DEFAULT NULL,
			notes          TEXT,
			status         ENUM('pending','delivered','closed','completed') NOT NULL DEFAULT 'pending',
			created_by     BIGINT UNSIGNED NOT NULL,
			created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY          idx_member (member_id),
			KEY          idx_equipment (equipment_id),
			KEY          idx_status (status)
		) $cc;";

        // Competition entries — a member's consent to compete, entry fee, disciplines entered, and results.
        $sql[] = "CREATE TABLE {$wpdb->prefix}swimclma_competition_entries (
			id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			member_id      BIGINT UNSIGNED NOT NULL,
			competition_id BIGINT UNSIGNED NOT NULL,
			pool_length    ENUM('25','50') DEFAULT NULL,
			consent        TINYINT UNSIGNED NOT NULL DEFAULT 0,
			consent_date   DATE DEFAULT NULL,
			disciplines    TEXT,
			results        TEXT,
			fee_amount     DECIMAL(8,2) DEFAULT NULL,
			fee_status     ENUM('pending','paid','waived') NOT NULL DEFAULT 'pending',
			payment_date   DATE DEFAULT NULL,
			notes          TEXT,
			created_by     BIGINT UNSIGNED NOT NULL,
			created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY   unique_entry (member_id, competition_id),
			KEY          idx_member (member_id),
			KEY          idx_competition (competition_id)
		) $cc;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        foreach ( $sql as $query ) {
            dbDelta( $query );
        }

        update_option( 'swimclma_db_version', SWIM_CLUB_MANAGER_DB_VERSION );
    }

    // ── Seed taxonomy terms ───────────────────────────────────────────────────

    private static function seed_taxonomies(): void {
        $programs = [
            'beginner'         => __( 'Beginners',          'swim-club-manager' ),
            'swimming-school'  => __( 'Swimming School',    'swim-club-manager' ),
            'advanced'         => __( 'Advanced',           'swim-club-manager' ),
            'advanced-adults'  => __( 'Advanced – Adults',  'swim-club-manager' ),
            'competitive'      => __( 'Competitive',        'swim-club-manager' ),
        ];

        foreach ( $programs as $slug => $name ) {
            if ( ! term_exists( $slug, 'swimclma_program' ) ) {
                wp_insert_term( $name, 'swimclma_program', [ 'slug' => $slug ] );
            }
        }

        foreach ( self::seasons() as $slug => $name ) {
            if ( ! term_exists( $slug, 'swimclma_season' ) ) {
                wp_insert_term( $name, 'swimclma_season', [ 'slug' => $slug ] );
            }
        }

        foreach ( Taxonomies\Age_Category::CATEGORIES as $slug => $data ) {
            if ( ! term_exists( $slug, 'swimclma_age_category' ) ) {
                wp_insert_term( $data[0], 'swimclma_age_category', [ 'slug' => $slug ] );
            }
        }
    }

    // ── Seed default groups ───────────────────────────────────────────────────

    private static function seed_groups(): void {
        foreach ( PostTypes\Group::DEFAULT_GROUPS as $slug => $name ) {
            $existing = get_posts( [
                'post_type'      => PostTypes\Group::POST_TYPE,
                'name'           => $slug,
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'fields'         => 'ids',
            ] );

            if ( empty( $existing ) ) {
                wp_insert_post( [
                    'post_type'   => PostTypes\Group::POST_TYPE,
                    'post_title'  => $name,
                    'post_name'   => $slug,
                    'post_status' => 'publish',
                ] );
            }
        }
    }

    // ── Season list ───────────────────────────────────────────────────────────

    public static function seasons(): array {
        return [
            '2019-20' => '2019/20',
            '2020-21' => '2020/21',
            '2021-22' => '2021/22',
            '2022-23' => '2022/23',
            '2023-24' => '2023/24',
            '2024-25' => '2024/25',
            '2025-26' => '2025/26',
        ];
    }

    // ── Default options ───────────────────────────────────────────────────────

    private static function set_default_options(): void {
        add_option( 'swimclma_active_season',    '2025-26' );
        add_option( 'swimclma_club_name',        '' );
        add_option( 'swimclma_club_email',       '' );
        add_option( 'swimclma_currency',         'EUR' );
        add_option( 'swimclma_version',          SWIM_CLUB_MANAGER_VERSION );
        add_option( 'swimclma_membership_fee',            '' );
        add_option( 'swimclma_membership_fee_2nd_child',  '' );
        add_option( 'swimclma_membership_fee_3rd_child',  '' );
    }
}