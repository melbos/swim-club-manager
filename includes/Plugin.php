<?php
/**
 * Core plugin class — wires together all components.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

final class Plugin {

    private static ?Plugin $instance = null;

    private function __construct() {
        $this->define_admin_hooks();
        $this->define_public_hooks();
        $this->register_post_types();
        $this->register_taxonomies();
        $this->register_shortcodes();
        $this->register_rest_routes();
       // $this->loader->run();
    }

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // ── Admin hooks ───────────────────────────────────────────────────────────

    private function define_admin_hooks(): void {
        $admin               = new Admin\Admin();
        $members             = new Admin\Controllers\MemberController();
        $groups              = new Admin\Controllers\GroupController();
        $attendance          = new Admin\Controllers\AttendanceController();
        $competitions        = new Admin\Controllers\CompetitionController();
        $equipment           = new Admin\Controllers\EquipmentController();
        $equipment_orders    = new Admin\Controllers\EquipmentOrderController();
        $membership_fees     = new Admin\Controllers\MembershipFeeController();
        $competition_entries = new Admin\Controllers\CompetitionEntryController();
        $settings            = new Admin\Controllers\SettingsController();
        $croswim             = new Admin\Controllers\CroswimController();
        $results_import      = new Admin\Controllers\ResultsImportController();
        $member_import       = new Admin\Controllers\MemberImportController();
        $payment_slips       = new Admin\Controllers\PaymentSlipController();
        $club_fees           = new Admin\Controllers\ClubFeeController();
        $federation          = new Admin\Controllers\FederationCalendarController();

        add_action( 'admin_init', static function () {
            $role         = get_role( 'administrator' );
            $caps_missing = ! $role || ! $role->has_cap( 'manage_swimclma_members' );
            if ( $caps_missing || get_option( 'swimclma_caps_version' ) !== SWIM_CLUB_MANAGER_VERSION ) {
                Capabilities::install();
                update_option( 'swimclma_caps_version', SWIM_CLUB_MANAGER_VERSION );
                if ( $caps_missing ) {
                    // The current user object was loaded before install ran.
                    // Redirect so the next request picks up the new caps.
                    wp_safe_redirect( add_query_arg( [] ) );
                    exit;
                }
            }

            // Create/upgrade custom tables (dbDelta is idempotent).
            if ( get_option( 'swimclma_db_version' ) !== SWIM_CLUB_MANAGER_DB_VERSION ) {
                Activator::create_tables();
            }

            // Make sure the overdue-orders cron is scheduled, even on installs
            // that were already active before this feature existed.
            Activator::schedule_cron_events();
            SlipMailer::sync_schedule();
            CroswimSync::sync_schedule();

            // Seed any missing season terms (idempotent).
            foreach ( Activator::seasons() as $slug => $name ) {
                if ( ! term_exists( $slug, 'swimclma_season' ) ) {
                    wp_insert_term( $name, 'swimclma_season', [ 'slug' => $slug ] );
                }
            }

            // One-time repair of records filed under the season that was stuck before 1.3.0.
            if ( ! get_option( 'swimclma_seasons_synced' ) ) {
                Season::repair_records();
                update_option( 'swimclma_seasons_synced', 1 );
            }

            // Seed any missing age-category terms (idempotent).
            foreach ( Taxonomies\Age_Category::CATEGORIES as $slug => $data ) {
                if ( ! term_exists( $slug, 'swimclma_age_category' ) ) {
                    wp_insert_term( $data[0], 'swimclma_age_category', [ 'slug' => $slug ] );
                }
            }

            // One-time backfill: equipment saved before "available" was dropped in
            // favour of always mirroring quantity may still have a stale, lower
            // (often 0) available count stored — which silently shows an in-stock
            // item as sold out on the public catalog. Bring old records in line
            // with the new invariant (run once, tracked via an option).
            if ( get_option( 'swimclma_equipment_stock_synced' ) !== 2 ) {
                foreach ( get_posts( [
                    'post_type'      => 'swimclma_equipment',
                    'post_status'    => 'any',
                    'posts_per_page' => -1,
                    'fields'         => 'ids',
                ] ) as $equipment_id ) {
                    $stock = get_post_meta( $equipment_id, '_swimclma_size_stock', true );
                    if ( is_array( $stock ) && $stock ) {
                        $stock  = PostTypes\Equipment::sanitize_size_stock( $stock );
                        update_post_meta( $equipment_id, '_swimclma_size_stock', $stock );
                        $totals = PostTypes\Equipment::stock_totals( $stock );
                        update_post_meta( $equipment_id, '_swimclma_quantity', $totals['quantity'] );
                    }
                    update_post_meta( $equipment_id, '_swimclma_available', (int) get_post_meta( $equipment_id, '_swimclma_quantity', true ) );
                }
                update_option( 'swimclma_equipment_stock_synced', 2 );
            }
        } );
        add_action( 'admin_enqueue_scripts',        [ $admin, 'enqueue_styles' ] );
        add_action( 'admin_enqueue_scripts',        [ $admin, 'enqueue_scripts' ] );
        add_action( 'admin_menu',                   [ $admin, 'register_menus' ] );
        add_action( 'admin_post_swimclma_save_member',    [ $members, 'save' ] );
        add_action( 'admin_post_swimclma_delete_member',  [ $members, 'delete' ] );
        add_action( 'admin_post_swimclma_import_read',      [ $member_import, 'read' ] );
        add_action( 'admin_post_swimclma_import_run',       [ $member_import, 'run' ] );
        add_action( 'admin_post_swimclma_import_template',  [ $member_import, 'template' ] );
        add_action( 'admin_post_swimclma_save_group',       [ $groups, 'save' ] );
        add_action( 'admin_post_swimclma_delete_group',   [ $groups, 'delete' ] );
        add_action( 'admin_post_swimclma_save_attendance',   [ $attendance, 'save' ] );
        add_action( 'admin_post_swimclma_save_competition',  [ $competitions, 'save' ] );
        add_action( 'admin_post_swimclma_delete_competition',[ $competitions, 'delete' ] );
        add_action( 'admin_post_swimclma_save_equipment',    [ $equipment, 'save' ] );
        add_action( 'admin_post_swimclma_delete_equipment',  [ $equipment, 'delete' ] );
        add_action( 'admin_post_swimclma_save_equipment_order',   [ $equipment_orders, 'save' ] );
        add_action( 'admin_post_swimclma_delete_equipment_order', [ $equipment_orders, 'delete' ] );
        add_action( 'admin_post_swimclma_update_order_status',    [ $equipment_orders, 'update_status' ] );
        add_action( 'admin_post_swimclma_save_membership_fee',    [ $membership_fees, 'save' ] );
        add_action( 'admin_post_swimclma_delete_membership_fee',  [ $membership_fees, 'delete' ] );
        add_action( 'admin_post_swimclma_save_competition_entry',   [ $competition_entries, 'save' ] );
        add_action( 'admin_post_swimclma_delete_competition_entry', [ $competition_entries, 'delete' ] );
        add_action( 'admin_post_swimclma_croswim_fetch',          [ $croswim, 'fetch' ] );
        add_action( 'admin_post_swimclma_croswim_forget',         [ $croswim, 'forget' ] );
        add_action( 'admin_post_swimclma_federation_fetch',       [ $federation, 'fetch' ] );
        add_action( 'admin_post_swimclma_federation_add',         [ $federation, 'add' ] );
        add_action( 'admin_post_swimclma_results_read',           [ $results_import, 'read' ] );
        add_action( 'admin_post_swimclma_results_run',            [ $results_import, 'run' ] );
        add_action( 'admin_post_swimclma_results_cancel',         [ $results_import, 'cancel' ] );
        add_action( 'admin_post_swimclma_results_forget',         [ $results_import, 'forget' ] );
        add_action( 'admin_post_swimclma_save_settings',          [ $settings, 'save' ] );
        add_filter( 'plugin_action_links_' . SWIM_CLUB_MANAGER_PLUGIN_BASE, [ $admin, 'add_action_links' ] );

        add_action( 'admin_post_swimclma_slip_pdf',               [ $payment_slips, 'pdf' ] );
        add_action( 'admin_post_swimclma_slip_send',              [ $payment_slips, 'send' ] );
        add_action( 'admin_post_swimclma_application_pdf',        [ $club_fees, 'application_pdf' ] );
        add_action( 'admin_post_swimclma_application_send',       [ $club_fees, 'application_send' ] );
        add_action( 'admin_post_swimclma_enrolment_pdf',          [ $club_fees, 'enrolment_pdf' ] );
        add_action( 'admin_post_swimclma_enrolment_send',         [ $club_fees, 'enrolment_send' ] );
        add_action( 'admin_post_swimclma_enrolment_status',       [ $club_fees, 'enrolment_status' ] );
        add_action( 'admin_post_swimclma_enrolment_send_all',     [ $club_fees, 'enrolment_send_all' ] );
        add_action( 'admin_post_swimclma_entry_slip_pdf',         [ $club_fees, 'entry_pdf' ] );
        add_action( 'admin_post_swimclma_entry_slip_send',        [ $club_fees, 'entry_send' ] );
        add_action( 'admin_post_swimclma_competition_slips_send', [ $club_fees, 'competition_send' ] );
        add_action( SlipMailer::HOOK, static function () { SlipMailer::run(); } );
        add_action( CroswimSync::HOOK, static function () { CroswimSync::run(); } );
        add_action( 'swimclma_close_overdue_orders', [ 'SwimClub\\DB\\EquipmentOrders', 'close_overdue_pending' ] );

        // Auto-link a Parent account to any member with a matching email,
        // whether the account is created after the member's email was
        // already entered, or gains the Parent role later.
        add_action( 'user_register', [ 'SwimClub\\PostTypes\\Member', 'maybe_auto_link_parent_user' ] );
        add_action( 'set_user_role', [ 'SwimClub\\PostTypes\\Member', 'maybe_auto_link_parent_user' ] );
    }

    // ── Public hooks ──────────────────────────────────────────────────────────

    private function define_public_hooks(): void {
        $public_assets = new Public\PublicAssets();
        add_action( 'wp_enqueue_scripts', [ $public_assets, 'enqueue_styles' ] );
        add_action( 'wp_enqueue_scripts', [ $public_assets, 'enqueue_scripts' ] );
    }

    // ── Post Types ────────────────────────────────────────────────────────────

    private function register_post_types(): void {
        add_action( 'init', [ new PostTypes\Member(),      'register' ] );
        add_action( 'init', [ new PostTypes\Group(),       'register' ] );
        add_action( 'init', [ new PostTypes\Competition(), 'register' ] );
        add_action( 'init', [ new PostTypes\Equipment(),   'register' ] );
    }

    // ── Taxonomies ────────────────────────────────────────────────────────────

    private function register_taxonomies(): void {
        add_action( 'init', [ new Taxonomies\Program(),      'register' ] );
        add_action( 'init', [ new Taxonomies\Season(),       'register' ] );
        add_action( 'init', [ new Taxonomies\Age_Category(), 'register' ] );
    }

    // ── Shortcodes ────────────────────────────────────────────────────────────

    private function register_shortcodes(): void {
        $sc = new Shortcodes();
        add_action( 'init', [ $sc, 'register' ] );
        add_action( 'init', [ new Registration(), 'register' ] );
        add_action( 'init', [ new ParentAccount(), 'register' ] );
        add_action( 'init', [ new ContactForm(), 'register' ] );
        add_action( 'init', [ new CalendarFeed(), 'register' ] );
        add_action( 'init', [ new SwimmerProfile(), 'register' ] );
    }

    // ── REST API ──────────────────────────────────────────────────────────────

    private function register_rest_routes(): void {
        // Implement REST\Controller classes per endpoint
        // $this->loader->add_action( 'rest_api_init', new REST\Members_Controller(), 'register_routes' );
    }
}