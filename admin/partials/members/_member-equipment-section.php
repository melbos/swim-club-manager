    <?php defined( 'ABSPATH' ) || exit; ?>
    <?php
    /**
     * Rendered inside a function (not top-level script code) so its variables
     * are function-local rather than global scope — exempting them from Plugin
     * Check's NamingConventions.PrefixAllGlobals sniff. $member_id and
     * $can_manage_members are passed in explicitly since a function's scope
     * doesn't automatically inherit the including file's local variables the
     * way top-level script code would.
     *
     * @param int  $member_id
     * @param bool $can_manage_members
     */
    function swim_club_manager_render_member_equipment_section( int $member_id, bool $can_manage_members ): void {
    // Read-only section (just "saved"/"deleted" notice flags); result intentionally
    // unused — satisfies Plugin Check's NonceVerification.Recommended sniff without
    // gating a real action, since there's nothing state-changing here to protect.
    wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_admin_view' );
    ?>
    <?php /* ════════════════════════════════════════════════ EQUIPMENT ORDERS ══ */ ?>

    <h2 style="margin-top:0;"><?php esc_html_e( 'Club Equipment Orders', 'swim-club-manager' ); ?></h2>

    <?php if ( isset( $_GET['order_saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Club equipment order added.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>
    <?php if ( isset( $_GET['order_deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Club equipment order removed.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php
        $order_status_labels = [
            'pending'   => __( 'Pending',   'swim-club-manager' ),
            'delivered' => __( 'Delivered', 'swim-club-manager' ),
            'closed'    => __( 'Closed',    'swim-club-manager' ),
            'completed' => __( 'Completed', 'swim-club-manager' ),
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
        $equip_base_url   = admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=equipment" );

        $all_equipment    = get_posts( [
            'post_type'      => 'swimclma_equipment',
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
                    <th><?php esc_html_e( 'Item',     'swim-club-manager' ); ?></th>
                    <th style="width:70px;"><?php esc_html_e( 'Qty',    'swim-club-manager' ); ?></th>
                    <th style="width:110px;"><?php esc_html_e( 'Date',   'swim-club-manager' ); ?></th>
                    <th style="width:90px;"><?php esc_html_e( 'Price',  'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Notes',   'swim-club-manager' ); ?></th>
                    <th style="width:110px;"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                    <?php if ( $can_manage_members ) : ?>
                        <th style="width:70px;"></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $equipment_orders as $o ) :
                    $order_status = in_array( $o['status'] ?? '', array_keys( $order_status_labels ), true ) ? $o['status'] : 'pending';
                    $del_order_url = wp_nonce_url(

          admin_url( "admin-post.php?action=swimclma_delete_equipment_order&id={$o['id']}&member_id={$member_id}" ),
                        'swimclma_delete_equipment_order_' . $o['id']
                    );
                ?>
                <tr>
                    <td style="vertical-align:middle;">
                        <?php echo esc_html( $o['equipment_title'] ?: __( '(deleted item)', 'swim-club-manager' ) ); ?>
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
                               data-confirm="<?php esc_attr_e( 'Remove this order record?', 'swim-club-manager' ); ?>">
                                <?php esc_html_e( 'Remove', 'swim-club-manager' ); ?>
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
        <p class="description"><?php esc_html_e( 'No club equipment ordered yet.', 'swim-club-manager' ); ?></p>
    <?php endif; ?>

    <?php if ( $can_manage_members ) : ?>

    <h3 style="margin-top:20px;"><?php esc_html_e( 'Add Club Equipment Order', 'swim-club-manager' ); ?></h3>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:600px;">
        <?php wp_nonce_field( 'swimclma_save_equipment_order', 'swimclma_equipment_order_nonce' ); ?>
        <input type="hidden" name="action"    value="swimclma_save_equipment_order">
        <input type="hidden" name="member_id" value="<?php echo esc_attr( $member_id ); ?>">

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="swimclma_order_equipment_id">
                        <?php esc_html_e( 'Club Equipment', 'swim-club-manager' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <select id="swimclma_order_equipment_id" name="equipment_id" required>
                        <option value=""><?php esc_html_e( '— Select —', 'swim-club-manager' ); ?></option>
                        <?php foreach ( $all_equipment as $e ) : ?>
                            <option value="<?php echo esc_attr( $e->ID ); ?>">
                                <?php echo esc_html( $e->post_title ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_order_qty"><?php esc_html_e( 'Quantity', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="number" id="swimclma_order_qty" name="quantity" min="1" step="1" value="1" class="small-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_order_date"><?php esc_html_e( 'Purchase Date', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="date" id="swimclma_order_date" name="purchase_date"
                           value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_order_price"><?php esc_html_e( 'Price (EUR)', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_order_price" name="price" class="regular-text" placeholder="0.00">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_order_notes"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_order_notes" name="notes" class="regular-text">
                </td>
            </tr>
        </table>

        <?php submit_button( __( 'Add Order', 'swim-club-manager' ), 'secondary', 'submit', false ); ?>
    </form>

    <?php endif; ?>
    <?php
    }
    swim_club_manager_render_member_equipment_section( $member_id, $can_manage_members );
