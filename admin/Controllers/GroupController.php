<?php
/**
 * Group CRUD (admin_post_swimclma_save_group / admin_post_swimclma_delete_group).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class GroupController extends Controller {

    public function save(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_group_nonce'] ?? '' ), 'swimclma_save_group' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_groups' );

        $group_id = absint( $_POST['group_id'] ?? 0 );
        $name     = sanitize_text_field( wp_unslash( $_POST['swimclma_name'] ?? '' ) );

        if ( ! $name ) {
            wp_die( esc_html__( 'Group name is required.', 'swim-club-manager' ) );
        }

        $group_id = $this->upsert_post( $group_id, [
            'post_type'   => 'swimclma_group',
            'post_title'  => $name,
            'post_status' => 'publish',
        ], __( 'Failed to save group.', 'swim-club-manager' ) );

        // Checkbox arrays — join to comma strings.
        $days    = isset( $_POST['_swimclma_days'] ) && is_array( $_POST['_swimclma_days'] )
            ? implode( ',', array_map( 'sanitize_key', $_POST['_swimclma_days'] ) )
            : '';
        $days_am = isset( $_POST['_swimclma_days_am'] ) && is_array( $_POST['_swimclma_days_am'] )
            ? implode( ',', array_map( 'sanitize_key', $_POST['_swimclma_days_am'] ) )
            : '';

        // _swimclma_has_morning is a single checkbox — absent from POST when unchecked.
        $has_morning = isset( $_POST['_swimclma_has_morning'] ) ? 1 : 0;

        $this->save_meta_fields(
            'swimclma_group_nonce',
            'swimclma_save_group',
            $group_id,
            \SwimClub\PostTypes\Group::META_FIELDS,
            null,
            [
                '_swimclma_days'        => $days,
                '_swimclma_days_am'     => $days_am,
                '_swimclma_has_morning' => $has_morning,
            ],
            true
        );

        // Taxonomy assignment. Programme is no longer editable here — leave existing terms untouched.
        $season_id = absint( $_POST['swimclma_season'] ?? 0 );
        wp_set_post_terms( $group_id, $season_id ? [ $season_id ] : [], 'swimclma_season' );

        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-groups&saved=1' ) );
        exit;
    }

    public function delete(): void {
        $this->delete_post_and_redirect(
            'swimclma_delete_group_',
            'manage_swimclma_groups',
            admin_url( 'admin.php?page=swimclma-groups&deleted=1' )
        );
    }
}