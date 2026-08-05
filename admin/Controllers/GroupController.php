<?php
/**
 * Group CRUD (admin_post_sc_save_group / admin_post_sc_delete_group).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class GroupController extends Controller {

    public function save(): void {
        $this->die_unless_verified( wp_verify_nonce( sanitize_key( $_POST['sc_group_nonce'] ?? '' ), 'sc_save_group' ) );
        $this->require_cap_or_die( 'manage_sc_groups' );

        $group_id = absint( $_POST['group_id'] ?? 0 );
        $name     = sanitize_text_field( wp_unslash( $_POST['sc_name'] ?? '' ) );

        if ( ! $name ) {
            wp_die( esc_html__( 'Group name is required.', 'swim-club-manager' ) );
        }

        $group_id = $this->upsert_post( $group_id, [
            'post_type'   => 'sc_group',
            'post_title'  => $name,
            'post_status' => 'publish',
        ], __( 'Failed to save group.', 'swim-club-manager' ) );

        // Checkbox arrays — join to comma strings.
        $days    = isset( $_POST['_sc_days'] ) && is_array( $_POST['_sc_days'] )
            ? implode( ',', array_map( 'sanitize_key', $_POST['_sc_days'] ) )
            : '';
        $days_am = isset( $_POST['_sc_days_am'] ) && is_array( $_POST['_sc_days_am'] )
            ? implode( ',', array_map( 'sanitize_key', $_POST['_sc_days_am'] ) )
            : '';

        // _sc_has_morning is a single checkbox — absent from POST when unchecked.
        $has_morning = isset( $_POST['_sc_has_morning'] ) ? 1 : 0;

        $this->save_meta_fields(
            'sc_group_nonce',
            'sc_save_group',
            $group_id,
            \SwimClub\PostTypes\Group::META_FIELDS,
            null,
            [
                '_sc_days'        => $days,
                '_sc_days_am'     => $days_am,
                '_sc_has_morning' => $has_morning,
            ],
            true
        );

        // Taxonomy assignment. Programme is no longer editable here — leave existing terms untouched.
        $season_id = absint( $_POST['sc_season'] ?? 0 );
        wp_set_post_terms( $group_id, $season_id ? [ $season_id ] : [], 'sc_season' );

        wp_safe_redirect( admin_url( 'admin.php?page=sc-groups&saved=1' ) );
        exit;
    }

    public function delete(): void {
        $this->delete_post_and_redirect(
            'sc_delete_group_',
            'manage_sc_groups',
            admin_url( 'admin.php?page=sc-groups&deleted=1' )
        );
    }
}