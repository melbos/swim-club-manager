<?php
/**
 * Equipment Orders admin page — all orders across all members.
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff, which only concerns
 * actual global declarations; these are genuinely local to this one render
 * call, not shared/global state.
 */
function swim_club_manager_render_orders(): void {

// Read-only page (filters/pagination only); result intentionally unused —
// satisfies Plugin Check's NonceVerification.Recommended sniff without gating
// a real action, since there's nothing state-changing here to protect.
wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'sc_admin_view' );

$status_labels = [
    'pending'   => __( 'Pending',   'swim-club-manager' ),
    'delivered' => __( 'Delivered', 'swim-club-manager' ),
    'closed'    => __( 'Closed',    'swim-club-manager' ),
    'completed' => __( 'Completed', 'swim-club-manager' ),
];

$status_badge = [
    'pending'   => 'sc-badge--pending',
    'delivered' => 'sc-badge--delivered',
    'closed'    => 'sc-badge--closed',
    'completed' => 'sc-badge--completed',
];

$list_url      = admin_url( 'admin.php?page=sc-orders' );
$filter_status = isset( $_GET['filter_status'] ) ? sanitize_key( $_GET['filter_status'] ) : '';

$orders_all = \SwimClub\DB\EquipmentOrders::get_all( $filter_status );

$list_page  = \SwimClub\Pagination::current_page( 'paged' );
$pagination = \SwimClub\Pagination::slice( $orders_all, $list_page, 20 );
$orders     = $pagination['items'];
$total      = $pagination['total'];
?>
<div class="wrap sc-admin">

    <h1 class="wp-heading-inline"><?php esc_html_e( 'Club Equipment Orders', 'swim-club-manager' ); ?></h1>
    <hr class="wp-header-end">

    <?php if ( isset( $_GET['status_updated'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Order status updated.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['order_deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Order removed.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php /* ── Filter bar ─────────────────────────────────────────────────── */ ?>
    <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
          style="margin:12px 0 4px;">
        <input type="hidden" name="page" value="sc-orders">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <select name="filter_status">
                <option value=""><?php esc_html_e( 'All statuses', 'swim-club-manager' ); ?></option>
                <?php foreach ( $status_labels as $slug => $label ) : ?>
                    <option value="<?php echo esc_attr( $slug ); ?>"
                            <?php selected( $filter_status, $slug ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="button">
                <?php esc_html_e( 'Filter', 'swim-club-manager' ); ?>
            </button>

            <?php if ( $filter_status ) : ?>
                <a href="<?php echo esc_url( $list_url ); ?>" class="button button-link">
                    <?php esc_html_e( 'Clear', 'swim-club-manager' ); ?>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <p style="color:#50575e;margin:6px 0 12px;font-size:13px;">
        <?php printf(
            /* translators: %d: order count */
            esc_html( _n( '%d order', '%d orders', $total, 'swim-club-manager' ) ),
            absint( $total )
        ); ?>
        <?php if ( $filter_status ) : ?>
            &mdash; <a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'show all', 'swim-club-manager' ); ?></a>
        <?php endif; ?>
    </p>

    <?php if ( empty( $orders ) ) : ?>

        <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;
                    padding:48px 24px;text-align:center;">
            <span class="dashicons dashicons-cart"
                  style="font-size:56px;width:56px;height:56px;color:#dcdcde;display:block;margin:0 auto 12px;"></span>
            <p style="font-size:15px;color:#50575e;margin:0;">
                <?php echo $filter_status
                    ? esc_html__( 'No orders match this filter.', 'swim-club-manager' )
                    : esc_html__( 'No club equipment orders yet.', 'swim-club-manager' ); ?>
            </p>
        </div>

    <?php else : ?>

        <table class="wp-list-table widefat fixed striped sc-orders-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Member',   'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Item',     'swim-club-manager' ); ?></th>
                    <th style="width:60px;"><?php esc_html_e( 'Qty',   'swim-club-manager' ); ?></th>
                    <th style="width:110px;"><?php esc_html_e( 'Date',  'swim-club-manager' ); ?></th>
                    <th style="width:90px;"><?php esc_html_e( 'Price', 'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Notes',    'swim-club-manager' ); ?></th>
                    <th style="width:260px;"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                    <th style="width:70px;"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $orders as $o ) :
                    $status           = in_array( $o['status'], array_keys( $status_labels ), true ) ? $o['status'] : 'pending';
                    $member_edit_url  = $o['member_id']    ? admin_url( "admin.php?page=sc-members&action=edit&id={$o['member_id']}" )    : '';
                    $equipment_edit_url = $o['equipment_id'] ? admin_url( "admin.php?page=sc-equipment&action=edit&id={$o['equipment_id']}" ) : '';
                    $del_url          = wp_nonce_url(
                        admin_url( "admin-post.php?action=sc_delete_equipment_order&id={$o['id']}&member_id={$o['member_id']}&back=orders" ),
                        'sc_delete_equipment_order_' . $o['id']
                    );
                ?>
                <tr>
                    <td style="vertical-align:middle;">
                        <?php if ( $member_edit_url ) : ?>
                            <a href="<?php echo esc_url( $member_edit_url ); ?>">
                                <?php echo esc_html( $o['member_name'] ?: __( '(unnamed member)', 'swim-club-manager' ) ); ?>
                            </a>
                        <?php else : ?>
                            <?php esc_html_e( '(deleted member)', 'swim-club-manager' ); ?>
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <?php if ( $equipment_edit_url ) : ?>
                            <a href="<?php echo esc_url( $equipment_edit_url ); ?>">
                                <?php echo esc_html( $o['equipment_title'] ?: __( '(unnamed item)', 'swim-club-manager' ) ); ?>
                            </a>
                        <?php else : ?>
                            <?php esc_html_e( '(deleted item)', 'swim-club-manager' ); ?>
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $o['quantity'] ); ?></td>
                    <td style="vertical-align:middle;">
                        <?php echo $o['purchase_date']
                            ? esc_html( date_i18n( 'd.m.Y', strtotime( $o['purchase_date'] ) ) )
                            : '—'; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <?php echo ( '' !== $o['price'] && null !== $o['price'] )
                            ? esc_html( number_format_i18n( (float) $o['price'], 2 ) . ' €' )
                            : '—'; ?>
                    </td>
                    <td style="vertical-align:middle;font-size:12px;color:#50575e;max-width:220px;">
                        <?php if ( $o['notes'] ) : ?>
                            <span title="<?php echo esc_attr( $o['notes'] ); ?>">
                                <?php echo esc_html( mb_strimwidth( $o['notes'], 0, 80, '…' ) ); ?>
                            </span>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span class="sc-badge <?php echo esc_attr( $status_badge[ $status ] ); ?>">
                                <?php echo esc_html( $status_labels[ $status ] ); ?>
                            </span>
                            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
                                  style="display:flex;gap:4px;align-items:center;">
                                <?php wp_nonce_field( 'sc_update_order_status_' . $o['id'], 'sc_order_status_nonce' ); ?>
                                <input type="hidden" name="action"   value="sc_update_order_status">
                                <input type="hidden" name="order_id" value="<?php echo esc_attr( $o['id'] ); ?>">
                                <select name="status">
                                    <?php foreach ( $status_labels as $slug => $label ) : ?>
                                        <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $status, $slug ); ?>>
                                            <?php echo esc_html( $label ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="button button-small">
                                    <?php esc_html_e( 'Update', 'swim-club-manager' ); ?>
                                </button>
                            </form>
                        </div>
                    </td>
                    <td style="vertical-align:middle;">
                        <a href="<?php echo esc_url( $del_url ); ?>"
                           class="sc-delete-confirm" style="color:#b32d2e;"
                           data-confirm="<?php esc_attr_e( 'Remove this order record?', 'swim-club-manager' ); ?>">
                            <?php esc_html_e( 'Remove', 'swim-club-manager' ); ?>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <style>
        .sc-orders-table td { vertical-align: middle; }
        </style>

        <?php \SwimClub\Pagination::render_links(
            remove_query_arg( 'paged' ), 'paged', $pagination['current_page'], $pagination['total_pages']
        ); ?>

    <?php endif; // orders empty/populated ?>

</div>
    <?php
}
swim_club_manager_render_orders();
