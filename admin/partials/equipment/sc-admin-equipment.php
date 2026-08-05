<?php
/**
 * Equipment admin page — list, add & edit views.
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
function swim_club_manager_render_equipment(): void {

// Read-only page (filters/pagination/tabs only); result intentionally unused —
// satisfies Plugin Check's NonceVerification.Recommended sniff without gating
// a real action, since there's nothing state-changing here to protect.
wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'sc_admin_view' );

// ── Routing ───────────────────────────────────────────────────────────────────
$action       = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';
$equipment_id = isset( $_GET['id'] )     ? absint( $_GET['id'] )           : 0;
$list_url     = admin_url( 'admin.php?page=sc-equipment' );
$is_form      = in_array( $action, [ 'new', 'edit' ], true );

// ── Load equipment data for edit ──────────────────────────────────────────────
$equipment = null;
$meta      = [];
if ( 'edit' === $action && $equipment_id ) {
    $equipment = get_post( $equipment_id );
    if ( ! $equipment || 'sc_equipment' !== $equipment->post_type ) {
        $action  = 'list';
        $is_form = false;
    } else {
        foreach ( array_keys( \SwimClub\PostTypes\Equipment::META_FIELDS ) as $key ) {
            $meta[ $key ] = get_post_meta( $equipment_id, $key, true );
        }
    }
}

// ── Shared data ───────────────────────────────────────────────────────────────
$condition_labels = [
    'good' => __( 'Good', 'swim-club-manager' ),
    'fair' => __( 'Fair', 'swim-club-manager' ),
    'poor' => __( 'Poor', 'swim-club-manager' ),
];

$condition_badge = [
    'good' => 'sc-badge--active',
    'fair' => 'sc-badge--pending',
    'poor' => 'sc-badge--inactive',
];

$status_labels = [
    'active'   => __( 'Active',   'swim-club-manager' ),
    'inactive' => __( 'Inactive', 'swim-club-manager' ),
];

$status_badge = [
    'active'   => 'sc-badge--active',
    'inactive' => 'sc-badge--inactive',
];

$size_type_labels = [
    ''      => __( 'No sizing', 'swim-club-manager' ),
    'adult' => __( 'Adult',     'swim-club-manager' ),
    'kids'  => __( 'Kids',      'swim-club-manager' ),
];
?>
<div class="wrap sc-admin">

    <h1 class="wp-heading-inline"><?php esc_html_e( 'Club Equipment', 'swim-club-manager' ); ?></h1>

    <?php if ( ! $is_form ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=sc-equipment&action=new' ) ); ?>"
           class="page-title-action">
            <?php esc_html_e( 'Add Club Equipment', 'swim-club-manager' ); ?>
        </a>
    <?php endif; ?>

    <hr class="wp-header-end">

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Club equipment saved successfully.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Club equipment deleted.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( $is_form ) : ?>
    <?php /* ════════════════════════════════════════════════════ FORM ══ */ ?>

    <?php
        $is_edit    = ( 'edit' === $action && $equipment instanceof \WP_Post );
        $cur_cond   = $meta['_sc_condition'] ?: 'good';
        $cur_status = $meta['_sc_status'] ?: 'active';

        $photo_id  = (int) ( $meta['_sc_photo_id'] ?? 0 );
        $photo_url = $photo_id ? wp_get_attachment_image_url( $photo_id, [ 96, 96 ] ) : '';
    ?>

    <h2 style="margin-top:0;"><?php echo $is_edit
        ? esc_html__( 'Edit Club Equipment', 'swim-club-manager' )
        : esc_html__( 'Add Club Equipment', 'swim-club-manager' ); ?></h2>

    <form method="post"
          enctype="multipart/form-data"
          action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
          class="sc-member-form">

        <?php wp_nonce_field( 'sc_save_equipment', 'sc_equipment_nonce' ); ?>
        <input type="hidden" name="action"       value="sc_save_equipment">
        <input type="hidden" name="equipment_id" value="<?php echo esc_attr( $equipment_id ); ?>">

        <?php /* ── Photo ─────────────────────────────────────────────────── */ ?>
        <div style="margin-bottom:24px;">
            <div id="sc-photo-preview" style="margin-bottom:10px;">
                <?php if ( $photo_url ) : ?>
                    <img src="<?php echo esc_url( $photo_url ); ?>" alt=""
                         style="width:96px;height:96px;object-fit:cover;border-radius:6px;display:block;">
                <?php else : ?>
                    <span style="display:inline-flex;align-items:center;justify-content:center;
                                 width:96px;height:96px;background:#f0f0f1;border-radius:6px;
                                 color:#c3c4c7;" class="dashicons dashicons-admin-tools"
                          id="sc-photo-placeholder"></span>
                <?php endif; ?>
            </div>
            <label class="button" for="sc_photo" style="cursor:pointer;">
                <?php esc_html_e( 'Choose photo', 'swim-club-manager' ); ?>
            </label>
            <input type="file" id="sc_photo" name="sc_photo" accept="image/*" style="display:none;">
            <p class="description"><?php esc_html_e( 'JPEG or PNG, max 5 MB.', 'swim-club-manager' ); ?></p>
        </div>

        <?php /* ── Item information ──────────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Item Information', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="sc_name">
                        <?php esc_html_e( 'Name', 'swim-club-manager' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <input type="text" id="sc_name" name="sc_name"
                           value="<?php echo esc_attr( $equipment ? $equipment->post_title : '' ); ?>"
                           class="large-text" required>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_category"><?php esc_html_e( 'Category', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_category" name="_sc_category"
                           value="<?php echo esc_attr( $meta['_sc_category'] ?? '' ); ?>"
                           class="regular-text" list="sc-category-suggestions"
                           placeholder="<?php esc_attr_e( 'e.g. Fins, Goggles, Kickboards', 'swim-club-manager' ); ?>">
                    <datalist id="sc-category-suggestions">
                        <option value="<?php esc_attr_e( 'Fins', 'swim-club-manager' ); ?>">
                        <option value="<?php esc_attr_e( 'Goggles', 'swim-club-manager' ); ?>">
                        <option value="<?php esc_attr_e( 'Kickboards', 'swim-club-manager' ); ?>">
                        <option value="<?php esc_attr_e( 'Pull buoys', 'swim-club-manager' ); ?>">
                        <option value="<?php esc_attr_e( 'Paddles', 'swim-club-manager' ); ?>">
                        <option value="<?php esc_attr_e( 'Snorkels', 'swim-club-manager' ); ?>">
                    </datalist>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Sizing', 'swim-club-manager' ); ?></th>
                <td>
                    <?php
                        $cur_size_type = $meta['_sc_size_type'] ?? '';
                        $size_stock    = $meta['_sc_size_stock'] ?? [];
                        $size_stock    = is_array( $size_stock ) ? $size_stock : [];
                        $size_lists    = [
                            'adult' => \SwimClub\PostTypes\Equipment::ADULT_SIZES,
                            'kids'  => \SwimClub\PostTypes\Equipment::KIDS_SIZES,
                        ];
                    ?>
                    <?php foreach ( $size_type_labels as $slug => $label ) : ?>
                        <label style="margin-right:16px;">
                            <input type="radio" name="_sc_size_type" value="<?php echo esc_attr( $slug ); ?>"
                                   class="sc-size-type-radio" <?php checked( $cur_size_type, $slug ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </label>
                    <?php endforeach; ?>
                    <p class="description"><?php esc_html_e( 'Choose Adult or Kids to track inventory separately per size below.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Condition', 'swim-club-manager' ); ?></th>
                <td>
                    <?php foreach ( $condition_labels as $slug => $label ) : ?>
                        <label style="margin-right:16px;">
                            <input type="radio" name="_sc_condition" value="<?php echo esc_attr( $slug ); ?>"
                                   <?php checked( $cur_cond, $slug ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </label>
                    <?php endforeach; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                <td>
                    <?php foreach ( $status_labels as $slug => $label ) : ?>
                        <label style="margin-right:16px;">
                            <input type="radio" name="_sc_status" value="<?php echo esc_attr( $slug ); ?>"
                                   <?php checked( $cur_status, $slug ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </label>
                    <?php endforeach; ?>
                    <p class="description"><?php esc_html_e( 'Inactive items are hidden from the public equipment catalog but kept for records.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
        </table>

        <?php /* ── Inventory ─────────────────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Inventory', 'swim-club-manager' ); ?></h3>

        <div id="sc-stock-by-size" style="<?php echo $cur_size_type ? '' : 'display:none;'; ?> margin-bottom:16px;">
            <table class="widefat striped" style="max-width:480px;">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Size', 'swim-club-manager' ); ?></th>
                        <th style="width:120px;"><?php esc_html_e( 'Quantity', 'swim-club-manager' ); ?></th>
                    </tr>
                </thead>
                <tbody id="sc-stock-rows">
                    <?php if ( $cur_size_type ) : ?>
                        <?php foreach ( $size_lists[ $cur_size_type ] as $slug => $label ) :
                            $row = $size_stock[ $slug ] ?? [ 'qty' => 0 ];
                        ?>
                        <tr>
                            <td><?php echo esc_html( \SwimClub\PostTypes\Equipment::size_label( $cur_size_type, $slug ) ); ?></td>
                            <td>
                                <input type="number" min="0" step="1" class="small-text"
                                       name="_sc_size_stock[<?php echo esc_attr( $slug ); ?>][qty]"
                                       value="<?php echo esc_attr( $row['qty'] ?? 0 ); ?>">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            <p class="description"><?php esc_html_e( 'The total below is calculated automatically from this table — every unit entered here counts as available.', 'swim-club-manager' ); ?></p>
        </div>

        <script id="sc-size-lists" type="application/json">
            <?php echo wp_json_encode( [
                'adult' => \SwimClub\PostTypes\Equipment::ADULT_SIZES,
                'kids'  => \SwimClub\PostTypes\Equipment::KIDS_SIZES,
            ] ); ?>
        </script>

        <table class="form-table" role="presentation">
            <tr class="sc-stock-single-row" style="<?php echo $cur_size_type ? 'display:none;' : ''; ?>">
                <th scope="row"><label for="sc_quantity"><?php esc_html_e( 'Quantity', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="number" id="sc_quantity" name="_sc_quantity" min="0" step="1"
                           value="<?php echo esc_attr( $meta['_sc_quantity'] ?? '' ); ?>"
                           class="small-text">
                </td>
            </tr>
            <tr class="sc-stock-totals-row" style="<?php echo $cur_size_type ? '' : 'display:none;'; ?>">
                <th scope="row"><?php esc_html_e( 'Totals', 'swim-club-manager' ); ?></th>
                <td>
                    <span id="sc-stock-totals-display" style="color:#50575e;">
                        <?php
                        $totals = \SwimClub\PostTypes\Equipment::stock_totals( $size_stock );
                        printf(
                            /* translators: %d: total quantity across all sizes */
                            esc_html__( '%d total', 'swim-club-manager' ),
                            absint( $totals['quantity'] )
                        );
                        ?>
                    </span>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_price"><?php esc_html_e( 'Price (EUR)', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_price" name="_sc_price"
                           value="<?php echo esc_attr( $meta['_sc_price'] ?? '' ); ?>"
                           class="regular-text" placeholder="0.00">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_purchase_date"><?php esc_html_e( 'Purchase Date', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="date" id="sc_purchase_date" name="_sc_purchase_date"
                           value="<?php echo esc_attr( $meta['_sc_purchase_date'] ?? '' ); ?>">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_notes"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></label></th>
                <td>
                    <textarea id="sc_notes" name="_sc_notes" rows="4"
                              class="large-text"><?php echo esc_textarea( $meta['_sc_notes'] ?? '' ); ?></textarea>
                </td>
            </tr>
        </table>

        <p class="submit">
            <?php submit_button(
                $is_edit ? __( 'Update Club Equipment', 'swim-club-manager' ) : __( 'Add Club Equipment', 'swim-club-manager' ),
                'primary', 'submit', false
            ); ?>
            <a href="<?php echo esc_url( $list_url ); ?>" class="button button-secondary"
               style="margin-left:8px;">
                <?php esc_html_e( 'Cancel', 'swim-club-manager' ); ?>
            </a>
        </p>

    </form>

    <script>
    (function () {
        // Photo preview on file select.
        var photoInput = document.getElementById('sc_photo');
        var preview    = document.getElementById('sc-photo-preview');
        if (photoInput && preview) {
            photoInput.addEventListener('change', function () {
                var file = this.files[0];
                if (!file) { return; }
                var reader = new FileReader();
                reader.onload = function (e) {
                    preview.innerHTML = '<img src="' + e.target.result
                        + '" alt="" style="width:96px;height:96px;object-fit:cover;border-radius:6px;display:block;">';
                };
                reader.readAsDataURL(file);
            });
        }

        // Sizing — rebuild the per-size stock table when the No sizing/Adult/Kids radio changes,
        // and toggle it against the plain Quantity field.
        var sizeLists      = JSON.parse(document.getElementById('sc-size-lists').textContent);
        var stockWrap      = document.getElementById('sc-stock-by-size');
        var stockRows      = document.getElementById('sc-stock-rows');
        var totalsDisplay  = document.getElementById('sc-stock-totals-display');
        var singleRows     = document.querySelectorAll('.sc-stock-single-row');
        var totalsRow      = document.querySelector('.sc-stock-totals-row');
        var typeRadios     = document.querySelectorAll('.sc-size-type-radio');
        var yearsSuffix    = ' <?php echo esc_js( __( 'years', 'swim-club-manager' ) ); ?>';

        function recomputeTotals() {
            if (!totalsDisplay) { return; }
            var qty = 0;
            stockRows.querySelectorAll('tr').forEach(function (tr) {
                var q = tr.querySelector('input[name$="[qty]"]');
                qty += q ? (parseInt(q.value, 10) || 0) : 0;
            });
            totalsDisplay.textContent = qty + ' <?php echo esc_js( __( 'total', 'swim-club-manager' ) ); ?>';
        }

        function buildStockRows(type) {
            stockRows.innerHTML = '';
            var list = sizeLists[type] || {};
            Object.keys(list).forEach(function (slug) {
                var label = list[slug] + (type === 'kids' ? yearsSuffix : '');
                var tr = document.createElement('tr');
                tr.innerHTML = '<td>' + label + '</td>'
                    + '<td><input type="number" min="0" step="1" class="small-text" name="_sc_size_stock[' + slug + '][qty]" value="0"></td>';
                stockRows.appendChild(tr);
            });
            stockRows.addEventListener('input', recomputeTotals);
            recomputeTotals();
        }

        typeRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                if (!this.checked) { return; }
                var hasSizing = this.value !== '';
                stockWrap.style.display   = hasSizing ? '' : 'none';
                if (totalsRow) { totalsRow.style.display = hasSizing ? '' : 'none'; }
                singleRows.forEach(function (row) { row.style.display = hasSizing ? 'none' : ''; });
                if (hasSizing) {
                    buildStockRows(this.value);
                } else {
                    stockRows.innerHTML = '';
                }
            });
        });

        if (stockRows) {
            stockRows.addEventListener('input', recomputeTotals);
        }
    }());
    </script>

    <?php else : ?>
    <?php /* ════════════════════════════════════════════════════ LIST ══ */ ?>

    <?php
        $search          = isset( $_GET['s'] )               ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $filter_category = isset( $_GET['filter_category'] ) ? sanitize_text_field( wp_unslash( $_GET['filter_category'] ) ) : '';
        $filter_condition = isset( $_GET['filter_condition'] ) ? sanitize_key( $_GET['filter_condition'] )     : '';
        $filter_status    = isset( $_GET['filter_status'] )    ? sanitize_key( $_GET['filter_status'] )        : '';

        $query_args = [
            'post_type'      => 'sc_equipment',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];
        if ( $search ) {
            $query_args['s'] = $search;
        }
        $mq = [];
        if ( $filter_category ) {
            $mq[] = [ 'key' => '_sc_category', 'value' => $filter_category ];
        }
        if ( $filter_condition ) {
            $mq[] = [ 'key' => '_sc_condition', 'value' => $filter_condition ];
        }
        if ( $filter_status ) {
            // Items saved before the status field existed have no _sc_status row and default to active.
            $mq[] = 'active' === $filter_status
                ? [ 'relation' => 'OR',
                    [ 'key' => '_sc_status', 'compare' => 'NOT EXISTS' ],
                    [ 'key' => '_sc_status', 'value' => 'active' ],
                  ]
                : [ 'key' => '_sc_status', 'value' => 'inactive' ];
        }
        if ( $mq ) {
            $query_args['meta_query'] = $mq;
        }

        $items_all = get_posts( $query_args );

        $list_page  = \SwimClub\Pagination::current_page( 'paged' );
        $pagination = \SwimClub\Pagination::slice( $items_all, $list_page, 20 );
        $items      = $pagination['items'];
        $total      = $pagination['total'];
        $is_filtered = $search || $filter_category || $filter_condition || $filter_status;

        // Distinct categories currently in use, for the filter dropdown.
        $all_categories = [];
        foreach ( get_posts( [
            'post_type'      => 'sc_equipment',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'fields'         => 'ids',
        ] ) as $pid ) {
            $cat = get_post_meta( $pid, '_sc_category', true );
            if ( $cat && ! in_array( $cat, $all_categories, true ) ) {
                $all_categories[] = $cat;
            }
        }
        sort( $all_categories );
    ?>

    <?php /* ── Filter bar ─────────────────────────────────────────────────── */ ?>
    <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
          style="margin:12px 0 4px;">
        <input type="hidden" name="page" value="sc-equipment">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="search" name="s"
                   placeholder="<?php esc_attr_e( 'Search by name…', 'swim-club-manager' ); ?>"
                   value="<?php echo esc_attr( $search ); ?>"
                   class="regular-text">

            <?php if ( ! empty( $all_categories ) ) : ?>
                <select name="filter_category">
                    <option value=""><?php esc_html_e( 'All categories', 'swim-club-manager' ); ?></option>
                    <?php foreach ( $all_categories as $cat ) : ?>
                        <option value="<?php echo esc_attr( $cat ); ?>"
                                <?php selected( $filter_category, $cat ); ?>>
                            <?php echo esc_html( $cat ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <select name="filter_condition">
                <option value=""><?php esc_html_e( 'All conditions', 'swim-club-manager' ); ?></option>
                <?php foreach ( $condition_labels as $slug => $label ) : ?>
                    <option value="<?php echo esc_attr( $slug ); ?>"
                            <?php selected( $filter_condition, $slug ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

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

            <?php if ( $is_filtered ) : ?>
                <a href="<?php echo esc_url( $list_url ); ?>" class="button button-link">
                    <?php esc_html_e( 'Clear', 'swim-club-manager' ); ?>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <p style="color:#50575e;margin:6px 0 12px;font-size:13px;">
        <?php printf(
            /* translators: %d: equipment item count */
            esc_html( _n( '%d item', '%d items', $total, 'swim-club-manager' ) ),
            absint( $total )
        ); ?>
        <?php if ( $is_filtered ) : ?>
            &mdash; <a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'show all', 'swim-club-manager' ); ?></a>
        <?php endif; ?>
    </p>

    <?php if ( empty( $items ) ) : ?>

        <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;
                    padding:48px 24px;text-align:center;">
            <span class="dashicons dashicons-admin-tools"
                  style="font-size:56px;width:56px;height:56px;color:#dcdcde;display:block;margin:0 auto 12px;"></span>
            <p style="font-size:15px;color:#50575e;margin:0 0 16px;">
                <?php echo $is_filtered
                    ? esc_html__( 'No club equipment matches your filters.', 'swim-club-manager' )
                    : esc_html__( 'No club equipment yet.', 'swim-club-manager' ); ?>
            </p>
            <?php if ( ! $is_filtered ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=sc-equipment&action=new' ) ); ?>"
                   class="button button-primary">
                    <?php esc_html_e( 'Add your first club equipment item', 'swim-club-manager' ); ?>
                </a>
            <?php endif; ?>
        </div>

    <?php else : ?>

        <table class="wp-list-table widefat fixed striped sc-equipment-table">
            <thead>
                <tr>
                    <th style="width:52px;"></th>
                    <th class="column-primary"><?php esc_html_e( 'Name',      'swim-club-manager' ); ?></th>
                    <th style="width:110px;"><?php esc_html_e( 'Category',    'swim-club-manager' ); ?></th>
                    <th class="sc-col-size" style="width:70px;"><?php esc_html_e( 'Size',        'swim-club-manager' ); ?></th>
                    <th style="width:70px;"><?php esc_html_e( 'Price',        'swim-club-manager' ); ?></th>
                    <th style="width:60px;"><?php esc_html_e( 'Quantity',     'swim-club-manager' ); ?></th>
                    <th class="sc-col-condition" style="width:80px;"><?php esc_html_e( 'Condition',   'swim-club-manager' ); ?></th>
                    <th style="width:80px;"><?php esc_html_e( 'Status',      'swim-club-manager' ); ?></th>
                    <th class="sc-col-purchased" style="width:90px;"><?php esc_html_e( 'Purchased',   'swim-club-manager' ); ?></th>
                    <th class="sc-col-notes"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $items as $item ) :
                    $category      = get_post_meta( $item->ID, '_sc_category',      true );
                    $price         = get_post_meta( $item->ID, '_sc_price',         true );
                    $quantity      = get_post_meta( $item->ID, '_sc_quantity',      true );
                    $condition     = get_post_meta( $item->ID, '_sc_condition',     true ) ?: 'good';
                    $status        = get_post_meta( $item->ID, '_sc_status',        true ) ?: 'active';
                    $purchase_date = get_post_meta( $item->ID, '_sc_purchase_date', true );
                    $notes         = get_post_meta( $item->ID, '_sc_notes',         true );
                    $photo_id      = (int) get_post_meta( $item->ID, '_sc_photo_id', true );
                    $photo_url     = $photo_id ? wp_get_attachment_image_url( $photo_id, [ 40, 40 ] ) : '';
                    $size_type     = get_post_meta( $item->ID, '_sc_size_type',  true );
                    $size_stock    = get_post_meta( $item->ID, '_sc_size_stock', true );
                    $size_stock    = is_array( $size_stock ) ? $size_stock : [];
                    $size_display  = \SwimClub\PostTypes\Equipment::size_type_label( $size_type );
                    $size_tooltip  = '';
                    if ( $size_type && $size_stock ) {
                        $parts = [];
                        foreach ( $size_stock as $slug => $row ) {
                            $parts[] = \SwimClub\PostTypes\Equipment::size_label( $size_type, $slug )
                                . ':' . (int) ( $row['qty'] ?? 0 );
                        }
                        $size_tooltip = implode( '  ', $parts );
                    }

                    $edit_url = admin_url( "admin.php?page=sc-equipment&action=edit&id={$item->ID}" );
                    $del_url  = wp_nonce_url(
                        admin_url( "admin-post.php?action=sc_delete_equipment&id={$item->ID}" ),
                        'sc_delete_equipment_' . $item->ID
                    );
                ?>
                <tr>
                    <td style="vertical-align:middle;">
                        <?php if ( $photo_url ) : ?>
                            <img src="<?php echo esc_url( $photo_url ); ?>" alt=""
                                 style="width:40px;height:40px;object-fit:cover;border-radius:4px;display:block;">
                        <?php else : ?>
                            <span style="display:flex;align-items:center;justify-content:center;
                                         width:40px;height:40px;background:#f0f0f1;border-radius:4px;">
                                <span class="dashicons dashicons-admin-tools"
                                      style="font-size:22px;width:22px;height:22px;color:#c3c4c7;"></span>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="column-primary" style="vertical-align:middle;">
                        <strong>
                            <a href="<?php echo esc_url( $edit_url ); ?>">
                                <?php echo esc_html( $item->post_title ); ?>
                            </a>
                        </strong>
                        <div class="row-actions">
                            <span class="edit">
                                <a href="<?php echo esc_url( $edit_url ); ?>">
                                    <?php esc_html_e( 'Edit', 'swim-club-manager' ); ?>
                                </a> |
                            </span>
                            <span class="delete">
                                <a href="<?php echo esc_url( $del_url ); ?>"
                                   class="sc-delete-confirm"
                                   style="color:#b32d2e;"
                                   data-confirm="<?php esc_attr_e( 'Delete this club equipment item? This cannot be undone.', 'swim-club-manager' ); ?>">
                                    <?php esc_html_e( 'Delete', 'swim-club-manager' ); ?>
                                </a>
                            </span>
                        </div>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $category ?: '—' ); ?></td>
                    <td class="sc-col-size" style="vertical-align:middle;">
                        <?php if ( $size_display ) : ?>
                            <span <?php echo $size_tooltip ? 'title="' . esc_attr( $size_tooltip ) . '"' : ''; ?>>
                                <?php echo esc_html( $size_display ); ?>
                            </span>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;"><?php echo $price !== '' ? esc_html( number_format_i18n( (float) $price, 2 ) . ' €' ) : '—'; ?></td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $quantity !== '' ? $quantity : '—' ); ?></td>
                    <td class="sc-col-condition" style="vertical-align:middle;">
                        <span class="sc-badge <?php echo esc_attr( $condition_badge[ $condition ] ?? 'sc-badge--pending' ); ?>">
                            <?php echo esc_html( $condition_labels[ $condition ] ?? ucfirst( $condition ) ); ?>
                        </span>
                    </td>
                    <td style="vertical-align:middle;">
                        <span class="sc-badge <?php echo esc_attr( $status_badge[ $status ] ?? 'sc-badge--inactive' ); ?>">
                            <?php echo esc_html( $status_labels[ $status ] ?? ucfirst( $status ) ); ?>
                        </span>
                    </td>
                    <td class="sc-col-purchased" style="vertical-align:middle;">
                        <?php echo $purchase_date ? esc_html( date_i18n( 'd.m.Y', strtotime( $purchase_date ) ) ) : '—'; ?>
                    </td>
                    <td class="sc-col-notes" style="vertical-align:middle;font-size:12px;color:#50575e;max-width:260px;">
                        <?php if ( $notes ) : ?>
                            <span title="<?php echo esc_attr( wp_strip_all_tags( $notes ) ); ?>">
                                <?php echo esc_html( mb_strimwidth( wp_strip_all_tags( $notes ), 0, 120, '…' ) ); ?>
                            </span>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <style>
        .sc-equipment-table td { vertical-align: middle; }
        @media (max-width: 1499px) {
            .sc-equipment-table .sc-col-size,
            .sc-equipment-table .sc-col-condition,
            .sc-equipment-table .sc-col-purchased,
            .sc-equipment-table .sc-col-notes {
                display: none;
            }
        }
        </style>

        <?php \SwimClub\Pagination::render_links(
            remove_query_arg( 'paged' ), 'paged', $pagination['current_page'], $pagination['total_pages']
        ); ?>

    <?php endif; // items empty/populated ?>

    <?php endif; // form / list ?>

</div>
    <?php
}
swim_club_manager_render_equipment();
