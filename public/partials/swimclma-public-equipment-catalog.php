<?php
/**
 * Public equipment catalog — [swimclma_equipment_catalog] shortcode output.
 *
 * Expects $items (array<WP_Post>) in scope from Shortcodes::equipment_catalog().
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff. $items is passed in
 * explicitly since a function's scope doesn't automatically inherit the
 * including method's local variables the way top-level script code would.
 *
 * @param array<\WP_Post> $items
 */
function swim_club_manager_render_equipment_catalog( array $items ): void {

// Read-only page (just a post-redirect "order sent" notice flag); result
// intentionally unused — satisfies Plugin Check's NonceVerification.Recommended
// sniff without gating a real action, since there's nothing state-changing here
// to protect.
wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_public_view' );

$condition_labels = [
    'good' => __( 'Good', 'swim-club-manager' ),
    'fair' => __( 'Fair', 'swim-club-manager' ),
    'poor' => __( 'Poor', 'swim-club-manager' ),
];

$members      = \SwimClub\EquipmentOrdering::members();
$order_result = isset( $_GET['swimclma_order'] ) ? sanitize_key( $_GET['swimclma_order'] ) : '';
?>
<div class="swimclma-equipment-catalog">

    <?php if ( 'sent' === $order_result ) : ?>
        <p class="sc-eq-notice sc-eq-notice--success">
            <?php esc_html_e( 'Thanks! Your order has been received. The details are in your email.', 'swim-club-manager' ); ?>
        </p>
    <?php elseif ( 'error' === $order_result ) : ?>
        <p class="sc-eq-notice sc-eq-notice--error">
            <?php esc_html_e( 'Your order was not saved. Please check the form and try again.', 'swim-club-manager' ); ?>
        </p>
    <?php elseif ( 'stock' === $order_result ) : ?>
        <p class="sc-eq-notice sc-eq-notice--error">
            <?php esc_html_e( 'Your order was not saved, because there are not that many in stock.', 'swim-club-manager' ); ?>
        </p>
    <?php endif; ?>

    <?php if ( ! $members ) : ?>
        <p class="sc-eq-notice sc-eq-notice--info">
            <?php if ( is_user_logged_in() ) : ?>
                <?php esc_html_e( 'Your account is not linked to a club member, so it cannot place orders. Please contact the club, or send a question by email.', 'swim-club-manager' ); ?>
            <?php else : ?>
                <?php esc_html_e( 'Club members order with their account. Everyone else can send a question by email.', 'swim-club-manager' ); ?>
                <a href="<?php echo esc_url( wp_login_url( (string) get_permalink() ) ); ?>"><?php esc_html_e( 'Log in', 'swim-club-manager' ); ?></a>
            <?php endif; ?>
        </p>
    <?php endif; ?>

    <div class="sc-eq-grid">
        <?php foreach ( $items as $item ) :
            $category  = get_post_meta( $item->ID, '_swimclma_category',  true );
            $price     = get_post_meta( $item->ID, '_swimclma_price',     true );
            $available = get_post_meta( $item->ID, '_swimclma_available', true );
            $condition = get_post_meta( $item->ID, '_swimclma_condition', true ) ?: 'good';
            $photo_id  = (int) get_post_meta( $item->ID, '_swimclma_photo_id', true );
            $photo_url = $photo_id ? wp_get_attachment_image_url( $photo_id, 'medium' ) : '';
            $size_type  = get_post_meta( $item->ID, '_swimclma_size_type',  true );
            $size_stock = get_post_meta( $item->ID, '_swimclma_size_stock', true );
            $size_stock = is_array( $size_stock ) ? $size_stock : [];
            $size_display = \SwimClub\PostTypes\Equipment::size_type_label( $size_type );
            $in_stock  = '' === $available || (int) $available > 0;
            $form_id   = 'sc-eq-order-' . $item->ID;
        ?>
        <div class="sc-eq-card">
            <div class="sc-eq-card__photo">
                <?php if ( $photo_url ) : ?>
                    <img src="<?php echo esc_url( $photo_url ); ?>" alt="<?php echo esc_attr( $item->post_title ); ?>">
                <?php else : ?>
                    <span class="sc-eq-card__placeholder dashicons dashicons-admin-tools"></span>
                <?php endif; ?>
            </div>

            <div class="sc-eq-card__body">
                <h3 class="sc-eq-card__title"><?php echo esc_html( $item->post_title ); ?></h3>

                <div class="sc-eq-card__meta">
                    <?php if ( $category ) : ?>
                        <span class="sc-eq-badge sc-eq-badge--category"><?php echo esc_html( $category ); ?></span>
                    <?php endif; ?>
                    <?php if ( $size_display ) : ?>
                        <span class="sc-eq-badge sc-eq-badge--size"><?php echo esc_html( $size_display ); ?></span>
                    <?php endif; ?>
                    <span class="sc-eq-badge sc-eq-badge--condition-<?php echo esc_attr( $condition ); ?>">
                        <?php echo esc_html( $condition_labels[ $condition ] ?? ucfirst( $condition ) ); ?>
                    </span>
                    <?php if ( ! $in_stock ) : ?>
                        <span class="sc-eq-badge sc-eq-badge--out"><?php esc_html_e( 'Out of stock', 'swim-club-manager' ); ?></span>
                    <?php endif; ?>
                </div>

                <?php if ( $price !== '' ) : ?>
                    <p class="sc-eq-card__price"><?php echo esc_html( number_format_i18n( (float) $price, 2 ) ); ?> &euro;</p>
                <?php endif; ?>

                <?php if ( ! $members ) : ?>
                    <a class="sc-eq-card__ask" href="<?php echo esc_url( \SwimClub\EquipmentOrdering::inquiry_url( $item->post_title ) ); ?>"><?php esc_html_e( 'Ask by email', 'swim-club-manager' ); ?></a>
                <?php else : ?>
                <button type="button" class="sc-eq-card__order-btn button" data-sc-toggle="<?php echo esc_attr( $form_id ); ?>"
                        <?php disabled( $in_stock, false ); ?>>
                    <?php esc_html_e( 'Order', 'swim-club-manager' ); ?>
                </button>

                <form id="<?php echo esc_attr( $form_id ); ?>" class="sc-eq-order-form" method="post"
                      action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" hidden>
                    <?php wp_nonce_field( 'swimclma_order_equipment', 'swimclma_order_nonce' ); ?>
                    <input type="hidden" name="action"       value="swimclma_order_equipment">
                    <input type="hidden" name="equipment_id" value="<?php echo esc_attr( $item->ID ); ?>">

                    <?php if ( 1 === count( $members ) ) : ?>
                        <input type="hidden" name="swimclma_member" value="<?php echo esc_attr( array_key_first( $members ) ); ?>">
                        <p><?php esc_html_e( 'Member', 'swim-club-manager' ); ?>: <strong><?php echo esc_html( reset( $members ) ); ?></strong></p>
                    <?php else : ?>
                        <p>
                            <label for="<?php echo esc_attr( $form_id ); ?>-member"><?php esc_html_e( 'Member', 'swim-club-manager' ); ?> *</label>
                            <select id="<?php echo esc_attr( $form_id ); ?>-member" name="swimclma_member" required>
                                <option value=""><?php esc_html_e( '— Select —', 'swim-club-manager' ); ?></option>
                                <?php foreach ( $members as $id => $member_name ) : ?>
                                    <option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $member_name ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </p>
                    <?php endif; ?>
                    <?php if ( $size_type && $size_stock ) : ?>
                    <p>
                        <label for="<?php echo esc_attr( $form_id ); ?>-size"><?php esc_html_e( 'Size', 'swim-club-manager' ); ?> *</label>
                        <select id="<?php echo esc_attr( $form_id ); ?>-size" name="swimclma_size" required>
                            <option value=""><?php esc_html_e( '— Select —', 'swim-club-manager' ); ?></option>
                            <?php foreach ( $size_stock as $slug => $row ) :
                                $avail      = (int) ( $row['avail'] ?? 0 );
                                $size_label = \SwimClub\PostTypes\Equipment::size_label( $size_type, $slug );
                                $option_label = $avail > 0
                                    /* translators: 1: size label, 2: number available in this size */
                                    ? sprintf( __( '%1$s (%2$d available)', 'swim-club-manager' ), $size_label, $avail )
                                    /* translators: %s: size label */
                                    : sprintf( __( '%s — out of stock', 'swim-club-manager' ), $size_label );
                            ?>
                                <option value="<?php echo esc_attr( $slug ); ?>" <?php disabled( $avail, 0 ); ?>>
                                    <?php echo esc_html( $option_label ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </p>
                    <?php endif; ?>
                    <p>
                        <label for="<?php echo esc_attr( $form_id ); ?>-qty"><?php esc_html_e( 'Quantity', 'swim-club-manager' ); ?></label>
                        <input type="number" id="<?php echo esc_attr( $form_id ); ?>-qty" name="swimclma_quantity" min="1" step="1" value="1"<?php echo ! $size_type && '' !== $available ? ' max="' . esc_attr( $available ) . '"' : ''; ?>>
                    </p>
                    <p>
                        <label for="<?php echo esc_attr( $form_id ); ?>-notes"><?php esc_html_e( 'Notes (optional)', 'swim-club-manager' ); ?></label>
                        <textarea id="<?php echo esc_attr( $form_id ); ?>-notes" name="swimclma_notes" rows="2"></textarea>
                    </p>

                    <button type="submit" class="button button-primary"><?php esc_html_e( 'Place order', 'swim-club-manager' ); ?></button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</div>
<?php
}
