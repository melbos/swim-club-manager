<?php
/**
 * Club equipment CRUD (admin_post_swimclma_save_equipment / admin_post_swimclma_delete_equipment).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class EquipmentController extends Controller {

    public function save(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_equipment_nonce'] ?? '' ), 'swimclma_save_equipment' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_equipment' );

        $equipment_id = absint( $_POST['equipment_id'] ?? 0 );
        $name         = sanitize_text_field( wp_unslash( $_POST['swimclma_name'] ?? '' ) );

        if ( ! $name ) {
            wp_die( esc_html__( 'Club equipment name is required.', 'swim-club-manager' ) );
        }

        $equipment_id = $this->upsert_post( $equipment_id, [
            'post_type'   => 'swimclma_equipment',
            'post_title'  => $name,
            'post_status' => 'publish',
        ], __( 'Failed to save club equipment.', 'swim-club-manager' ) );

        // Handle photo upload.
        if ( ! empty( $_FILES['swimclma_photo']['name'] ) ) {
            require_once ABSPATH . 'wp-admin/includes/image.php';
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            $photo_id = media_handle_upload( 'swimclma_photo', $equipment_id );
            if ( ! is_wp_error( $photo_id ) ) {
                update_post_meta( $equipment_id, '_swimclma_photo_id', $photo_id );
            }
        }

        // Save scalar meta fields (photo is handled above).
        $this->save_meta_fields(
            'swimclma_equipment_nonce',
            'swimclma_save_equipment',
            $equipment_id,
            \SwimClub\PostTypes\Equipment::META_FIELDS,
            fn( $key ) => '_swimclma_photo_id' === $key,
            // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized via the per-key callable in Equipment::META_FIELDS inside save_meta_fields(); WPCS can't verify a dynamic callback. No effect on Plugin Check (it ignores ignore comments) — left as documentation.
            [ '_swimclma_size_stock' => wp_unslash( $_POST['_swimclma_size_stock'] ?? [] ) ]
        );

        // When sizing is active, the per-size stock table is the source of truth for quantity.
        $size_type = get_post_meta( $equipment_id, '_swimclma_size_type', true );
        if ( $size_type ) {
            $stock  = get_post_meta( $equipment_id, '_swimclma_size_stock', true );
            $totals = \SwimClub\PostTypes\Equipment::stock_totals( is_array( $stock ) ? $stock : [] );
            update_post_meta( $equipment_id, '_swimclma_quantity', $totals['quantity'] );
        }

        // Available always mirrors quantity — nothing in this plugin tracks checkouts
        // separately, so a manually entered "available" figure just drifts out of sync
        // and silently shows in-stock items as sold out on the public catalog.
        update_post_meta( $equipment_id, '_swimclma_available', (int) get_post_meta( $equipment_id, '_swimclma_quantity', true ) );

        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-equipment&saved=1' ) );
        exit;
    }

    public function delete(): void {
        $this->delete_post_and_redirect(
            'swimclma_delete_equipment_',
            'manage_swimclma_equipment',
            admin_url( 'admin.php?page=swimclma-equipment&deleted=1' )
        );
    }
}