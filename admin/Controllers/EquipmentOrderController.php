<?php
/**
 * Equipment order CRUD (admin_post_swimclma_save_equipment_order,
 * admin_post_swimclma_delete_equipment_order, admin_post_swimclma_update_order_status).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

class EquipmentOrderController extends Controller {

    public function save(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_equipment_order_nonce'] ?? '' ), 'swimclma_save_equipment_order' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );

        $member_id    = absint( $_POST['member_id'] ?? 0 );
        $equipment_id = absint( $_POST['equipment_id'] ?? 0 );

        if ( ! $member_id || ! get_post( $member_id ) ) {
            wp_die( esc_html__( 'Invalid member.', 'swim-club-manager' ) );
        }
        if ( ! $equipment_id || 'swimclma_equipment' !== get_post_type( $equipment_id ) ) {
            wp_die( esc_html__( 'Please choose a club equipment item.', 'swim-club-manager' ) );
        }

        \SwimClub\DB\EquipmentOrders::save( [
            'member_id'      => $member_id,
            'equipment_id'   => $equipment_id,
            'quantity'       => max( 1, absint( $_POST['quantity'] ?? 1 ) ),
            'purchase_date'  => sanitize_text_field( wp_unslash( $_POST['purchase_date'] ?? '' ) ),
            'price'          => sanitize_text_field( wp_unslash( $_POST['price'] ?? '' ) ),
            'notes'          => sanitize_text_field( wp_unslash( $_POST['notes'] ?? '' ) ),
            'created_by'     => get_current_user_id(),
        ] );

        wp_safe_redirect( admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&order_saved=1" ) );
        exit;
    }

    public function delete(): void {
        $order_id  = absint( $_REQUEST['id'] ?? 0 );
        $member_id = absint( $_REQUEST['member_id'] ?? 0 );
        $back_to   = sanitize_key( $_REQUEST['back'] ?? '' );

        if ( ! $order_id ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        if ( ! wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ?? '' ), 'swimclma_delete_equipment_order_' . $order_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }

        if ( ! current_user_can( 'manage_swimclma_members' ) && ! current_user_can( 'manage_swimclma_equipment' ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'swim-club-manager' ) );
        }

        \SwimClub\DB\EquipmentOrders::delete( $order_id );

        if ( 'orders' === $back_to ) {
            wp_safe_redirect( admin_url( 'admin.php?page=swimclma-orders&order_deleted=1' ) );
        } else {
            wp_safe_redirect( admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&order_deleted=1" ) );
        }
        exit;
    }

    public function update_status(): void {
        $order_id = absint( $_POST['order_id'] ?? 0 );

        if ( ! $order_id ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_order_status_nonce'] ?? '' ), 'swimclma_update_order_status_' . $order_id ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_equipment' );

        $status = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );

        if ( ! in_array( $status, \SwimClub\DB\EquipmentOrders::STATUSES, true ) ) {
            wp_die( esc_html__( 'Invalid status.', 'swim-club-manager' ) );
        }

        \SwimClub\DB\EquipmentOrders::update_status( $order_id, $status );

        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-orders&status_updated=1' ) );
        exit;
    }
}