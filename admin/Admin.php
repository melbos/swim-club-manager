<?php
/**
 * Admin-area functionality.
 *
 * @package SwimClub\Admin
 */

namespace SwimClub\Admin;

defined( 'ABSPATH' ) || exit;

class Admin {

    private const MENU_SLUG = 'swimclma-dashboard';

    // ── Enqueue ───────────────────────────────────────────────────────────────

    public function enqueue_styles( string $hook ): void {
        if ( ! $this->is_plugin_page( $hook ) ) {
            return;
        }
        wp_enqueue_style(
            'swimclma-admin',
            SWIM_CLUB_MANAGER_PLUGIN_URL . 'admin/css/swimclma-admin.css',
            [],
            SWIM_CLUB_MANAGER_VERSION
        );
        foreach ( [ 'members', 'dashboard', 'attendance' ] as $component ) {
            wp_enqueue_style(
                "swimclma-admin-{$component}",
                SWIM_CLUB_MANAGER_PLUGIN_URL . "admin/css/swimclma-admin-{$component}.css",
                [ 'swimclma-admin' ],
                SWIM_CLUB_MANAGER_VERSION
            );
        }
    }

    public function enqueue_scripts( string $hook ): void {
        if ( ! $this->is_plugin_page( $hook ) ) {
            return;
        }
        wp_enqueue_script(
            'swimclma-admin',
            SWIM_CLUB_MANAGER_PLUGIN_URL . 'admin/js/swimclma-admin.js',
            [ 'jquery', 'wp-i18n' ],
            SWIM_CLUB_MANAGER_VERSION,
            true
        );
        wp_set_script_translations( 'swimclma-admin', 'swim-club-manager' );
        wp_localize_script( 'swimclma-admin', 'swimclmaData', [
            'ajaxUrl'  => admin_url( 'admin-ajax.php' ),
            'restUrl'  => rest_url( 'swimclma/v1/' ),
            'nonce'    => wp_create_nonce( 'swimclma_admin_nonce' ),
            'season'   => get_option( 'swimclma_active_season', '2025-26' ),
            'equipmentSizes' => [
                'adult' => \SwimClub\PostTypes\Equipment::ADULT_SIZES,
                'kids'  => \SwimClub\PostTypes\Equipment::KIDS_SIZES,
            ],
            'i18n'     => [
                'confirmDelete' => __( 'Are you sure you want to delete this?', 'swim-club-manager' ),
                'saved'         => __( 'Changes saved.',                        'swim-club-manager' ),
                'error'         => __( 'An error occurred. Please try again.',  'swim-club-manager' ),
                'weekdayTime'   => __( 'Weekday time',                          'swim-club-manager' ),
                'time'          => __( 'Time',                                  'swim-club-manager' ),
                'yearsOld'      => __( 'years old',                             'swim-club-manager' ),
                'years'         => __( 'years',                                 'swim-club-manager' ),
                'total'         => __( 'total',                                 'swim-club-manager' ),
            ],
        ] );
    }

    // ── Menus ─────────────────────────────────────────────────────────────────

    public function register_menus(): void {
        // Swimmer SVG icon (MDI "swim" path, white fill for WP dark sidebar).
        $icon = 'data:image/svg+xml;base64,' . base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -64 640 640">'
            . '<path fill="#ffffff" d="'
            . 'M189.61 310.58c3.54 3.26 15.27 9.42 34.39 9.42s30.86-6.16 34.39-9.42c16.02-14.77 34.5-22.58 53.46-22.58h16.3c18.96 0 37.45 7.81 53.46 22.58 3.54 3.26 15.27 9.42 34.39 9.42s30.86-6.16 34.39-9.42c14.86-13.71 31.88-21.12 49.39-22.16l-112.84-80.6 18-12.86c3.64-2.58 8.28-3.52 12.62-2.61l100.35 21.53c25.91 5.53 51.44-10.97 57-36.88 5.55-25.92-10.95-51.44-36.88-57L437.68 98.47c-30.73-6.58-63.02.12-88.56 18.38l-80.02 57.17c-10.38 7.39-19.36 16.44-26.72 26.94L173.75 299c5.47 3.23 10.82 6.93 15.86 11.58z'
            . 'M624 352h-16c-26.04 0-45.8-8.42-56.09-17.9-8.9-8.21-19.66-14.1-31.77-14.1h-16.3c-12.11 0-22.87 5.89-31.77 14.1C461.8 343.58 442.04 352 416 352s-45.8-8.42-56.09-17.9c-8.9-8.21-19.66-14.1-31.77-14.1h-16.3c-12.11 0-22.87 5.89-31.77 14.1C269.8 343.58 250.04 352 224 352s-45.8-8.42-56.09-17.9c-8.9-8.21-19.66-14.1-31.77-14.1h-16.3c-12.11 0-22.87 5.89-31.77 14.1C77.8 343.58 58.04 352 32 352H16c-8.84 0-16 7.16-16 16v32c0 8.84 7.16 16 16 16h16c38.62 0 72.72-12.19 96-31.84 23.28 19.66 57.38 31.84 96 31.84s72.72-12.19 96-31.84c23.28 19.66 57.38 31.84 96 31.84s72.72-12.19 96-31.84c23.28 19.66 57.38 31.84 96 31.84h16c8.84 0 16-7.16 16-16v-32c0-8.84-7.16-16-16-16z'
            . 'M112 256c44.18 0 80-35.82 80-80s-35.82-80-80-80-80 35.82-80 80 35.82 80 80 80z'
            . '"/></svg>'
        );

        // View-only (Parent) users can't reach the Dashboard (club-wide stats), so
        // point the top-level menu straight at Members for them instead — clicking
        // the top-level "Swim Club" link opens whatever page carries its slug.
        $can_manage = current_user_can( 'manage_swimclma_members' );
        $top_slug   = $can_manage ? self::MENU_SLUG : 'swimclma-members';

        add_menu_page(
            __( 'Swim Club', 'swim-club-manager' ),
            __( 'Swim Club', 'swim-club-manager' ),
            'view_swimclma_members',
            $top_slug,
            [ $this, $can_manage ? 'render_dashboard' : 'render_members' ],
            $icon,
            30
        );

        $submenus = [
            [ self::MENU_SLUG,   __( 'Swim Club',           'swim-club-manager' ), 'manage_swimclma_members',      'render_dashboard' ],
            [ 'swimclma-members',      __( 'Members',             'swim-club-manager' ), 'view_swimclma_members',        'render_members' ],
            [ 'swimclma-attendance',   __( 'Attendance',          'swim-club-manager' ), 'manage_swimclma_attendance',   'render_attendance' ],
            [ 'swimclma-groups',       __( 'Groups & Schedules',  'swim-club-manager' ), 'manage_swimclma_groups',       'render_groups' ],
            [ 'swimclma-competitions', __( 'Competitions',        'swim-club-manager' ), 'manage_swimclma_competitions', 'render_competitions' ],
            [ 'swimclma-equipment',    __( 'Club Equipment',      'swim-club-manager' ), 'manage_swimclma_equipment',    'render_equipment' ],
            [ 'swimclma-orders',       __( 'Orders',              'swim-club-manager' ), 'manage_swimclma_equipment',    'render_orders' ],
            [ 'swimclma-settings',     __( 'Settings',            'swim-club-manager' ), 'manage_options',         'render_settings' ],
        ];

        foreach ( $submenus as [ $slug, $label, $cap, $cb ] ) {
            add_submenu_page(
                $top_slug,
                $label,
                $label,
                $cap,
                $slug,
                [ $this, $cb ]
            );
        }
    }

    // ── Page renderers ────────────────────────────────────────────────────────

    public function render_dashboard():    void { $this->render_partial( 'dashboard/swimclma-admin-dashboard' ); }
    public function render_members():      void { $this->render_partial( 'members/swimclma-admin-members-list' ); }
    public function render_attendance():   void { $this->render_partial( 'attendance/swimclma-admin-attendance-log' ); }
    public function render_groups():       void { $this->render_partial( 'groups/swimclma-admin-groups-schedule' ); }
    public function render_competitions(): void { $this->render_partial( 'competitions/swimclma-admin-competitions-calendar' ); }
    public function render_equipment():    void { $this->render_partial( 'equipment/swimclma-admin-equipment' ); }
    public function render_orders():       void { $this->render_partial( 'orders/swimclma-admin-orders' ); }
    public function render_settings():     void { $this->render_partial( 'settings/swimclma-admin-settings' ); }

    // ── Meta boxes ────────────────────────────────────────────────────────────

    public function register_meta_boxes(): void {
        $boxes = [
            [
                'swimclma_member_details',
                __( 'Member Details',      'swim-club-manager' ),
                'Meta_Boxes\\Member',
                'swimclma_member',
            ],
            [
                'swimclma_group_details',
                __( 'Group Details',       'swim-club-manager' ),
                'Meta_Boxes\\Group',
                'swimclma_group',
            ],
            [
                'swimclma_competition_details',
                __( 'Competition Details', 'swim-club-manager' ),
                'Meta_Boxes\\Competition',
                'swimclma_competition',
            ],
            [
                'swimclma_equipment_details',
                __( 'Club Equipment Details', 'swim-club-manager' ),
                'Meta_Boxes\\Equipment',
                'swimclma_equipment',
            ],
        ];

        foreach ( $boxes as [ $id, $title, $class, $screen ] ) {
            $fqcn = "SwimClub\\Admin\\{$class}";
            add_meta_box( $id, $title, [ new $fqcn(), 'render' ], $screen, 'normal', 'high' );
        }
    }

    public function save_meta_boxes( int $post_id, \WP_Post $post ): void {
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE )   return;
        if ( wp_is_post_revision( $post_id ) )                  return;
        if ( ! isset( $_POST['swimclma_meta_nonce'] ) )               return;
        if ( ! wp_verify_nonce(
            sanitize_key( $_POST['swimclma_meta_nonce'] ),
            'swimclma_save_meta_' . $post_id
        ) ) return;

        $map = [
            'swimclma_member'      => 'SwimClub\\Admin\\Meta_Boxes\\Member',
            'swimclma_group'       => 'SwimClub\\Admin\\Meta_Boxes\\Group',
            'swimclma_competition' => 'SwimClub\\Admin\\Meta_Boxes\\Competition',
            'swimclma_equipment'   => 'SwimClub\\Admin\\Meta_Boxes\\Equipment',
        ];

        if ( isset( $map[ $post->post_type ] ) ) {
            ( new $map[ $post->post_type ]() )->save( $post_id );
        }
    }

    // ── Plugin action links ───────────────────────────────────────────────────

    public function add_action_links( array $links ): array {
        return array_merge(
            [
                '<a href="' . esc_url( admin_url( 'admin.php?page=' . self::MENU_SLUG ) ) . '">'
                . esc_html__( 'Dashboard', 'swim-club-manager' ) . '</a>',
                '<a href="' . esc_url( admin_url( 'admin.php?page=swimclma-settings' ) ) . '">'
                . esc_html__( 'Settings', 'swim-club-manager' ) . '</a>',
            ],
            $links
        );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function render_partial( string $template ): void {
        $file = SWIM_CLUB_MANAGER_PLUGIN_DIR . "admin/partials/{$template}.php";
        if ( file_exists( $file ) ) {
            include $file;
        }
    }

    private function is_plugin_page( string $hook ): bool {
        return str_contains( $hook, 'swimclma-' );
    }
}