<?php
/**
 * Custom roles & capabilities for Swim Club Manager.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class Capabilities {

    // ── Role slugs ────────────────────────────────────────────────────────────

    public const ROLE_ADMIN   = 'swimclma_admin';
    public const ROLE_TRAINER = 'swimclma_trainer';
    public const ROLE_PARENT  = 'swimclma_parent';

    // ── Capability slugs ──────────────────────────────────────────────────────

    public const CAP_MANAGE_MEMBERS      = 'manage_swimclma_members';
    public const CAP_VIEW_MEMBERS        = 'view_swimclma_members';
    public const CAP_MANAGE_ATTENDANCE   = 'manage_swimclma_attendance';
    public const CAP_MANAGE_GROUPS       = 'manage_swimclma_groups';
    public const CAP_MANAGE_COMPETITIONS = 'manage_swimclma_competitions';
    public const CAP_MANAGE_EQUIPMENT    = 'manage_swimclma_equipment';
    public const CAP_VIEW_REPORTS        = 'view_swimclma_reports';
    public const CAP_MANAGE_SETTINGS     = 'manage_swimclma_settings';

    /**
     * All custom capabilities (used for cleanup).
     *
     * @return string[]
     */
    public static function all_caps(): array {
        return [
            self::CAP_MANAGE_MEMBERS,
            self::CAP_VIEW_MEMBERS,
            self::CAP_MANAGE_ATTENDANCE,
            self::CAP_MANAGE_GROUPS,
            self::CAP_MANAGE_COMPETITIONS,
            self::CAP_MANAGE_EQUIPMENT,
            self::CAP_VIEW_REPORTS,
            self::CAP_MANAGE_SETTINGS,
        ];
    }

    /**
     * Custom roles + their capabilities.
     *
     * @return array<string, array{label: string, caps: array<string, bool>}>
     */
    public static function role_definitions(): array {
        return [
            self::ROLE_ADMIN => [
                'label' => __( 'Swim Club Admin', 'swim-club-manager' ),
                'caps'  => [
                    'read'                          => true,
                    self::CAP_MANAGE_MEMBERS        => true,
                    self::CAP_VIEW_MEMBERS          => true,
                    self::CAP_MANAGE_ATTENDANCE     => true,
                    self::CAP_MANAGE_GROUPS         => true,
                    self::CAP_MANAGE_COMPETITIONS   => true,
                    self::CAP_MANAGE_EQUIPMENT      => true,
                    self::CAP_VIEW_REPORTS          => true,
                    self::CAP_MANAGE_SETTINGS       => true,
                ],
            ],
            self::ROLE_TRAINER => [
                'label' => __( 'Trainer', 'swim-club-manager' ),
                'caps'  => [
                    'read'                          => true,
                    self::CAP_MANAGE_MEMBERS        => true,
                    self::CAP_VIEW_MEMBERS          => true,
                    self::CAP_MANAGE_ATTENDANCE     => true,
                    self::CAP_MANAGE_GROUPS         => true,
                    self::CAP_VIEW_REPORTS          => true,
                ],
            ],
            self::ROLE_PARENT => [
                'label' => __( 'Parent', 'swim-club-manager' ),
                'caps'  => [
                    'read'                 => true,
                    self::CAP_VIEW_MEMBERS => true,
                    // Read-only access to their own linked child's member record;
                    // no manage_swimclma_* caps, so no other Swim Club menus and no
                    // core wp-admin menus (Posts, Media, Plugins, etc.) show up.
                ],
            ],
        ];
    }

    // ── Install / Uninstall ───────────────────────────────────────────────────

    /**
     * Run on plugin activation. Adds custom roles and grants capabilities
     * to the administrator role.
     */
    public static function install(): void {
        // Custom roles
        foreach ( self::role_definitions() as $slug => $def ) {
            // remove first to ensure caps reflect latest definition on re-activation
            remove_role( $slug );
            add_role( $slug, $def['label'], $def['caps'] );
        }

        // Mirror all sc capabilities onto the WP administrator
        $admin = get_role( 'administrator' );
        if ( $admin ) {
            foreach ( self::all_caps() as $cap ) {
                $admin->add_cap( $cap );
            }
        }
    }

    /**
     * Run on plugin uninstall. Removes custom roles and strips
     * sc capabilities from the administrator role.
     */
    public static function uninstall(): void {
        foreach ( array_keys( self::role_definitions() ) as $slug ) {
            remove_role( $slug );
        }

        $admin = get_role( 'administrator' );
        if ( $admin ) {
            foreach ( self::all_caps() as $cap ) {
                $admin->remove_cap( $cap );
            }
        }
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public static function user_can_manage_members( ?int $user_id = null ): bool {
        return user_can( $user_id ?? get_current_user_id(), self::CAP_MANAGE_MEMBERS );
    }

    public static function user_can_view_members( ?int $user_id = null ): bool {
        return user_can( $user_id ?? get_current_user_id(), self::CAP_VIEW_MEMBERS );
    }

    public static function user_can_manage_attendance( ?int $user_id = null ): bool {
        return user_can( $user_id ?? get_current_user_id(), self::CAP_MANAGE_ATTENDANCE );
    }
}