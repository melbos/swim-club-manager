    <?php defined( 'ABSPATH' ) || exit; ?>
    <?php /* ════════════════════════════════════════════════ EQUIPMENT ORDERS ══ */ ?>

    <h2 style="margin-top:0;"><?php esc_html_e( 'Club Equipment Orders', 'sc-plugin' ); ?></h2>

    <?php if ( isset( $_GET['order_saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Club equipment order added.', 'sc-plugin' ); ?></p>
        </div>
    <?php endif; ?>
    <?php if ( isset( $_GET['order_deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Club equipment order removed.', 'sc-plugin' ); ?></p>
        </div>
    <?php endif; ?>

    <?php
        $order_status_labels = [
            'pending'   => __( 'Pending',   'sc-plugin' ),
            'delivered' => __( 'Delivered', 'sc-plugin' ),
            'closed'    => __( 'Closed',    'sc-plugin' ),
            'completed' => __( 'Completed', 'sc-plugin' ),
        ];
        $order_status_badge = [
            'pending'   => 'sc-badge--pending',
            'delivered' => 'sc-badge--delivered',
            'closed'    => 'sc-badge--closed',
            'completed' => 'sc-badge--completed',
        ];

        $equipment_orders_all = \SwimClub\DB\EquipmentOrders::get_for_member( $member_id );

        $equip_page       = \SwimClub\Pagination::current_page( 'equip_page' );
        $equip_pagination = \SwimClub\Pagination::slice( $equipment_orders_all, $equip_page );
        $equipment_orders = $equip_pagination['items'];
        $equip_base_url   = admin_url( "admin.php?page=sc-members&action=edit&id={$member_id}&tab=equipment" );

        $all_equipment    = get_posts( [
            'post_type'      => 'sc_equipment',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ] );
    ?>

    <?php if ( $equipment_orders ) : ?>
        <table class="wp-list-table widefat fixed striped" style="max-width:800px;">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Item',     'sc-plugin' ); ?></th>
                    <th style="width:70px;"><?php esc_html_e( 'Qty',    'sc-plugin' ); ?></th>
                    <th style="width:110px;"><?php esc_html_e( 'Date',   'sc-plugin' ); ?></th>
                    <th style="width:90px;"><?php esc_html_e( 'Price',  'sc-plugin' ); ?></th>
                    <th><?php esc_html_e( 'Notes',   'sc-plugin' ); ?></th>
                    <th style="width:110px;"><?php esc_html_e( 'Status', 'sc-plugin' ); ?></th>
                    <?php if ( $can_manage_members ) : ?>
                        <th style="width:70px;"></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $equipment_orders as $o ) :
                    $order_status = in_array( $o['status'] ?? '', array_keys( $order_status_labels ), true ) ? $o['status'] : 'pending';
                    $del_order_url = wp_nonce_url(

          admin_url( "admin-post.php?action=sc_delete_equipment_order&id={$o['id']}&member_id={$member_id}" ),
                        'sc_delete_equipment_order_' . $o['id']
                    );
                ?>
                <tr>
                    <td style="vertical-align:middle;">
                        <?php echo esc_html( $o['equipment_title'] ?: __( '(deleted item)', 'sc-plugin' ) ); ?>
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
                    <td style="vertical-align:middle;font-size:12px;color:#50575e;"><?php echo esc_html( $o['notes'] ?: '—' ); ?></td>
                    <td style="vertical-align:middle;">
                        <span class="sc-badge <?php echo esc_attr( $order_status_badge[ $order_status ] ); ?>">
                            <?php echo esc_html( $order_status_labels[ $order_status ] ); ?>
                        </span>
                    </td>
                    <?php if ( $can_manage_members ) : ?>
                        <td style="vertical-align:middle;">
                            <a href="<?php echo esc_url( $del_order_url ); ?>"
                               class="sc-delete-confirm" style="color:#b32d2e;"
                               data-confirm="<?php esc_attr_e( 'Remove this order record?', 'sc-plugin' ); ?>">
                                <?php esc_html_e( 'Remove', 'sc-plugin' ); ?>
                            </a>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php \SwimClub\Pagination::render_links(
            $equip_base_url, 'equip_page', $equip_pagination['current_page'], $equip_pagination['total_pages']
        ); ?>
    <?php else : ?>
        <p class="description"><?php esc_html_e( 'No club equipment ordered yet.', 'sc-plugin' ); ?></p>
    <?php endif; ?>

    <?php if ( $can_manage_members ) : ?>

    <h3 style="margin-top:20px;"><?php esc_html_e( 'Add Club Equipment Order', 'sc-plugin' ); ?></h3>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:600px;">
        <?php wp_nonce_field( 'sc_save_equipment_order', 'sc_equipment_order_nonce' ); ?>
        <input type="hidden" name="action"    value="sc_save_equipment_order">
        <input type="hidden" name="member_id" value="<?php echo esc_attr( $member_id ); ?>">

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="sc_order_equipment_id">
                        <?php esc_html_e( 'Club Equipment', 'sc-plugin' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <select id="sc_order_equipment_id" name="equipment_id" required>
                        <option value=""><?php esc_html_e( '— Select —', 'sc-plugin' ); ?></option>
                        <?php foreach ( $all_equipment as $e ) : ?>
                            <option value="<?php echo esc_attr( $e->ID ); ?>">
                                <?php echo esc_html( $e->post_title ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_order_qty"><?php esc_html_e( 'Quantity', 'sc-plugin' ); ?></label></th>
                <td>
                    <input type="number" id="sc_order_qty" name="quantity" min="1" step="1" value="1" class="small-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_order_date"><?php esc_html_e( 'Purchase Date', 'sc-plugin' ); ?></label></th>
                <td>
                    <input type="date" id="sc_order_date" name="purchase_date"
                           value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_order_price"><?php esc_html_e( 'Price (EUR)', 'sc-plugin' ); ?></label></th>
                <td>
                    <input type="text" id="sc_order_price" name="price" class="regular-text" placeholder="0.00">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_order_notes"><?php esc_html_e( 'Notes', 'sc-plugin' ); ?></label></th>
                <td>
                    <input type="text" id="sc_order_notes" name="notes" class="regular-text">
                </td>
            </tr>
        </table>

        <?php submit_button( __( 'Add Order', 'sc-plugin' ), 'secondary', 'submit', false ); ?>
    </form>

    <?php endif; ?>
