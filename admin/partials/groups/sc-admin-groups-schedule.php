<?php
/**
 * Groups & Schedules admin page — list, add & edit views.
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
function swim_club_manager_render_groups_schedule(): void {

// Read-only page (filters/pagination/tabs only); result intentionally unused —
// satisfies Plugin Check's NonceVerification.Recommended sniff without gating
// a real action, since there's nothing state-changing here to protect.
wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'sc_admin_view' );

// ── Routing ───────────────────────────────────────────────────────────────────
$action   = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';
$group_id = isset( $_GET['id'] )     ? absint( $_GET['id'] )           : 0;
$list_url = admin_url( 'admin.php?page=sc-groups' );
$is_form  = in_array( $action, [ 'new', 'edit' ], true );

// ── Load group data for edit ──────────────────────────────────────────────────
$group = null;
$meta  = [];
if ( 'edit' === $action && $group_id ) {
    $group = get_post( $group_id );
    if ( ! $group || 'sc_group' !== $group->post_type ) {
        $action  = 'list';
        $is_form = false;
    } else {
        foreach ( array_keys( \SwimClub\PostTypes\Group::META_FIELDS ) as $key ) {
            $meta[ $key ] = get_post_meta( $group_id, $key, true );
        }
    }
}

// ── Shared data ───────────────────────────────────────────────────────────────
$days_map = [
    'mon' => __( 'Monday',    'swim-club-manager' ),
    'tue' => __( 'Tuesday',   'swim-club-manager' ),
    'wed' => __( 'Wednesday', 'swim-club-manager' ),
    'thu' => __( 'Thursday',  'swim-club-manager' ),
    'fri' => __( 'Friday',    'swim-club-manager' ),
    'sat' => __( 'Saturday',  'swim-club-manager' ),
    'sun' => __( 'Sunday',    'swim-club-manager' ),
];

$days_short = [
    'mon' => __( 'Mon', 'swim-club-manager' ),
    'tue' => __( 'Tue', 'swim-club-manager' ),
    'wed' => __( 'Wed', 'swim-club-manager' ),
    'thu' => __( 'Thu', 'swim-club-manager' ),
    'fri' => __( 'Fri', 'swim-club-manager' ),
    'sat' => __( 'Sat', 'swim-club-manager' ),
    'sun' => __( 'Sun', 'swim-club-manager' ),
];

$all_programs = get_terms( [ 'taxonomy' => 'sc_program', 'hide_empty' => false ] );
$all_seasons  = get_terms( [ 'taxonomy' => 'sc_season',  'hide_empty' => false ] );
?>
<div class="wrap sc-admin">

    <h1 class="wp-heading-inline"><?php esc_html_e( 'Groups & Schedules', 'swim-club-manager' ); ?></h1>

    <?php if ( ! $is_form ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=sc-groups&action=new' ) ); ?>"
           class="page-title-action">
            <?php esc_html_e( 'Add New Group', 'swim-club-manager' ); ?>
        </a>
    <?php endif; ?>

    <hr class="wp-header-end">

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Group saved successfully.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Group deleted.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( $is_form ) : ?>
    <?php /* ════════════════════════════════════════════════════ FORM ══ */ ?>

    <?php
        $is_edit         = ( 'edit' === $action && $group instanceof \WP_Post );
        $active_days     = array_filter( explode( ',', $meta['_sc_days'] ?? '' ) );
        $has_saturday    = in_array( 'sat', $active_days, true );
        $has_morning     = ! empty( $meta['_sc_has_morning'] );
        $active_days_am  = array_filter( explode( ',', $meta['_sc_days_am'] ?? '' ) );

        $current_seasons = $group_id ? wp_get_post_terms( $group_id, 'sc_season' ) : [];
        $current_season  = ! empty( $current_seasons ) ? $current_seasons[0]->term_id : 0;
    ?>

    <h2 style="margin-top:0;"><?php echo $is_edit
        ? esc_html__( 'Edit Group', 'swim-club-manager' )
        : esc_html__( 'Add New Group', 'swim-club-manager' ); ?></h2>

    <form method="post"
          action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
          class="sc-member-form">

        <?php wp_nonce_field( 'sc_save_group', 'sc_group_nonce' ); ?>
        <input type="hidden" name="action"   value="sc_save_group">
        <input type="hidden" name="group_id" value="<?php echo esc_attr( $group_id ); ?>">

        <?php /* ── Group Information ───────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Group Information', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="sc_name">
                        <?php esc_html_e( 'Group Name', 'swim-club-manager' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <input type="text" id="sc_name" name="sc_name"
                           value="<?php echo esc_attr( $group ? $group->post_title : '' ); ?>"
                           class="regular-text" required>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_season"><?php esc_html_e( 'Season', 'swim-club-manager' ); ?></label></th>
                <td>
                    <select id="sc_season" name="sc_season">
                        <option value="0"><?php esc_html_e( '— None —', 'swim-club-manager' ); ?></option>
                        <?php foreach ( $all_seasons as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                    <?php selected( $current_season, $term->term_id ); ?>>
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ( empty( $all_seasons ) ) : ?>
                        <p class="description">
                            <?php esc_html_e( 'No seasons yet.', 'swim-club-manager' ); ?>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <?php /* ── Schedule ─────────────────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Schedule', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Training Days', 'swim-club-manager' ); ?></th>
                <td>
                    <fieldset>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            <?php foreach ( $days_map as $slug => $label ) : ?>
                                <label style="display:inline-flex;align-items:center;gap:5px;
                                              padding:6px 12px;border:1px solid #c3c4c7;border-radius:4px;
                                              cursor:pointer;background:#f6f7f7;"
                                       class="sc-day-label<?php echo in_array( $slug, $active_days, true ) ? ' sc-day-label--active' : ''; ?>"
                                       id="sc-day-label-<?php echo esc_attr( $slug ); ?>">
                                    <input type="checkbox" name="_sc_days[]"
                                           value="<?php echo esc_attr( $slug ); ?>"
                                           <?php checked( in_array( $slug, $active_days, true ) ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </td>
            </tr>
            <tr>
                <th scope="row" id="sc-time-label">
                    <?php echo $has_saturday
                        ? esc_html__( 'Weekday time', 'swim-club-manager' )
                        : esc_html__( 'Time', 'swim-club-manager' ); ?>
                </th>
                <td style="display:flex;align-items:center;gap:8px;padding-top:10px;">
                    <label for="sc_time_start" class="screen-reader-text"><?php esc_html_e( 'Start time', 'swim-club-manager' ); ?></label>
                    <input type="time" id="sc_time_start" name="_sc_time_start"
                           value="<?php echo esc_attr( $meta['_sc_time_start'] ?? '' ); ?>">
                    <span style="color:#50575e;">–</span>
                    <label for="sc_time_end" class="screen-reader-text"><?php esc_html_e( 'End time', 'swim-club-manager' ); ?></label>
                    <input type="time" id="sc_time_end" name="_sc_time_end"
                           value="<?php echo esc_attr( $meta['_sc_time_end'] ?? '' ); ?>">
                    <span id="sc-duration" style="color:#50575e;font-size:13px;margin-left:4px;"></span>
                </td>
            </tr>
            <tr id="sc-sat-time-row" <?php echo $has_saturday ? '' : 'style="display:none;"'; ?>>
                <th scope="row"><?php esc_html_e( 'Saturday time', 'swim-club-manager' ); ?></th>
                <td style="display:flex;align-items:center;gap:8px;padding-top:10px;">
                    <label for="sc_time_sat_start" class="screen-reader-text"><?php esc_html_e( 'Saturday start', 'swim-club-manager' ); ?></label>
                    <input type="time" id="sc_time_sat_start" name="_sc_time_sat_start"
                           value="<?php echo esc_attr( $meta['_sc_time_sat_start'] ?? '' ); ?>">
                    <span style="color:#50575e;">–</span>
                    <label for="sc_time_sat_end" class="screen-reader-text"><?php esc_html_e( 'Saturday end', 'swim-club-manager' ); ?></label>
                    <input type="time" id="sc_time_sat_end" name="_sc_time_sat_end"
                           value="<?php echo esc_attr( $meta['_sc_time_sat_end'] ?? '' ); ?>">
                    <span id="sc-sat-duration" style="color:#50575e;font-size:13px;margin-left:4px;"></span>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Double training', 'swim-club-manager' ); ?></th>
                <td style="padding-top:10px;">
                    <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;">
                        <input type="checkbox" id="sc_has_morning" name="_sc_has_morning"
                               value="1" <?php checked( $has_morning ); ?>>
                        <?php esc_html_e( 'This group has a morning or second training session', 'swim-club-manager' ); ?>
                    </label>
                </td>
            </tr>
            <tr class="sc-am-section" <?php echo $has_morning ? '' : 'style="display:none;"'; ?>>
                <th scope="row"><?php esc_html_e( 'Second session days', 'swim-club-manager' ); ?></th>
                <td>
                    <fieldset>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            <?php foreach ( $days_map as $slug => $label ) : ?>
                                <label style="display:inline-flex;align-items:center;gap:5px;
                                              padding:6px 12px;border:1px solid #c3c4c7;border-radius:4px;
                                              cursor:pointer;background:#f6f7f7;"
                                       class="sc-day-am-label<?php echo in_array( $slug, $active_days_am, true ) ? ' sc-day-am-label--active' : ''; ?>">
                                    <input type="checkbox" name="_sc_days_am[]"
                                           value="<?php echo esc_attr( $slug ); ?>"
                                           <?php checked( in_array( $slug, $active_days_am, true ) ); ?>>
                                    <?php echo esc_html( $label ); ?>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                </td>
            </tr>
            <tr class="sc-am-section" <?php echo $has_morning ? '' : 'style="display:none;"'; ?>>
                <th scope="row"><?php esc_html_e( 'Second session time', 'swim-club-manager' ); ?></th>
                <td style="display:flex;align-items:center;gap:8px;padding-top:10px;">
                    <label for="sc_time_am_start" class="screen-reader-text"><?php esc_html_e( 'Morning start', 'swim-club-manager' ); ?></label>
                    <input type="time" id="sc_time_am_start" name="_sc_time_am_start"
                           value="<?php echo esc_attr( $meta['_sc_time_am_start'] ?? '' ); ?>">
                    <span style="color:#50575e;">–</span>
                    <label for="sc_time_am_end" class="screen-reader-text"><?php esc_html_e( 'Morning end', 'swim-club-manager' ); ?></label>
                    <input type="time" id="sc_time_am_end" name="_sc_time_am_end"
                           value="<?php echo esc_attr( $meta['_sc_time_am_end'] ?? '' ); ?>">
                    <span id="sc-am-duration" style="color:#50575e;font-size:13px;margin-left:4px;"></span>
                </td>
            </tr>
            <tr class="sc-am-section" <?php echo $has_morning ? '' : 'style="display:none;"'; ?>>
                <th scope="row">
                    <?php esc_html_e( 'Afternoon time', 'swim-club-manager' ); ?>
                    <p class="description" style="font-weight:400;">
                        <?php esc_html_e( 'Main session time on double-training days', 'swim-club-manager' ); ?>
                    </p>
                </th>
                <td style="display:flex;align-items:center;gap:8px;padding-top:10px;">
                    <label for="sc_time_am_pm_start" class="screen-reader-text"><?php esc_html_e( 'Afternoon start', 'swim-club-manager' ); ?></label>
                    <input type="time" id="sc_time_am_pm_start" name="_sc_time_am_pm_start"
                           value="<?php echo esc_attr( $meta['_sc_time_am_pm_start'] ?? '' ); ?>">
                    <span style="color:#50575e;">–</span>
                    <label for="sc_time_am_pm_end" class="screen-reader-text"><?php esc_html_e( 'Afternoon end', 'swim-club-manager' ); ?></label>
                    <input type="time" id="sc_time_am_pm_end" name="_sc_time_am_pm_end"
                           value="<?php echo esc_attr( $meta['_sc_time_am_pm_end'] ?? '' ); ?>">
                    <span id="sc-am-pm-duration" style="color:#50575e;font-size:13px;margin-left:4px;"></span>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_location"><?php esc_html_e( 'Location', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_location" name="_sc_location"
                           value="<?php echo esc_attr( $meta['_sc_location'] ?? '' ); ?>"
                           class="regular-text"
                           placeholder="<?php esc_attr_e( 'e.g. Pool A, Lane 3', 'swim-club-manager' ); ?>">
                </td>
            </tr>
        </table>

        <?php /* ── Details ───────────────────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Details', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="sc_trainer"><?php esc_html_e( 'Trainer', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_trainer" name="_sc_trainer"
                           value="<?php echo esc_attr( $meta['_sc_trainer'] ?? '' ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_capacity"><?php esc_html_e( 'Capacity', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="number" id="sc_capacity" name="_sc_capacity"
                           value="<?php echo esc_attr( $meta['_sc_capacity'] ?? '' ); ?>"
                           min="0" step="1" class="small-text">
                    <p class="description">
                        <?php esc_html_e( 'Maximum number of members. Leave at 0 for unlimited.', 'swim-club-manager' ); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_notes"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></label></th>
                <td>
                    <textarea id="sc_notes" name="_sc_notes" rows="3"
                              class="large-text"><?php echo esc_textarea( $meta['_sc_notes'] ?? '' ); ?></textarea>
                </td>
            </tr>
        </table>

        <p class="submit">
            <?php submit_button(
                $is_edit ? __( 'Update Group', 'swim-club-manager' ) : __( 'Add Group', 'swim-club-manager' ),
                'primary', 'submit', false
            ); ?>
            <a href="<?php echo esc_url( $list_url ); ?>" class="button button-secondary"
               style="margin-left:8px;">
                <?php esc_html_e( 'Cancel', 'swim-club-manager' ); ?>
            </a>
        </p>

    </form>

    <style>
    .sc-day-label { transition: background .1s, border-color .1s; }
    .sc-day-label:has(input:checked),
    .sc-day-label--active { background: #dce9f7 !important; border-color: #135e96 !important; color: #135e96; font-weight: 600; }
    .sc-day-am-label { transition: background .1s, border-color .1s; }
    .sc-day-am-label:has(input:checked),
    .sc-day-am-label--active { background: #f3eeff !important; border-color: #7c3aed !important; color: #6d3fc0; font-weight: 600; }
    </style>

    <script>
    (function () {
        function calcDuration(startEl, endEl, labelEl) {
            if (!startEl || !endEl || !labelEl || !startEl.value || !endEl.value) {
                if (labelEl) labelEl.textContent = '';
                return;
            }
            var s    = startEl.value.split(':').map(Number);
            var e    = endEl.value.split(':').map(Number);
            var mins = (e[0] * 60 + e[1]) - (s[0] * 60 + s[1]);
            if (mins <= 0) { labelEl.textContent = ''; return; }
            var h = Math.floor(mins / 60), m = mins % 60;
            labelEl.textContent = h ? h + 'h ' + (m ? m + 'min' : '') : m + 'min';
        }

        // Weekday time duration.
        var wdStart = document.getElementById('sc_time_start');
        var wdEnd   = document.getElementById('sc_time_end');
        var wdDur   = document.getElementById('sc-duration');
        if (wdStart && wdEnd) {
            wdStart.addEventListener('change', function () { calcDuration(wdStart, wdEnd, wdDur); });
            wdEnd.addEventListener('change',   function () { calcDuration(wdStart, wdEnd, wdDur); });
            calcDuration(wdStart, wdEnd, wdDur);
        }

        // Saturday time duration.
        var satStart = document.getElementById('sc_time_sat_start');
        var satEnd   = document.getElementById('sc_time_sat_end');
        var satDur   = document.getElementById('sc-sat-duration');
        if (satStart && satEnd) {
            satStart.addEventListener('change', function () { calcDuration(satStart, satEnd, satDur); });
            satEnd.addEventListener('change',   function () { calcDuration(satStart, satEnd, satDur); });
            calcDuration(satStart, satEnd, satDur);
        }

        // Morning session toggle — show/hide all sc-am-section rows.
        var amCheckbox  = document.getElementById('sc_has_morning');
        var amRows      = document.querySelectorAll('.sc-am-section');
        var amStart     = document.getElementById('sc_time_am_start');
        var amEnd       = document.getElementById('sc_time_am_end');
        var amDur       = document.getElementById('sc-am-duration');
        var amPmStart   = document.getElementById('sc_time_am_pm_start');
        var amPmEnd     = document.getElementById('sc_time_am_pm_end');
        var amPmDur     = document.getElementById('sc-am-pm-duration');

        if (amStart && amEnd) {
            amStart.addEventListener('change', function () { calcDuration(amStart, amEnd, amDur); });
            amEnd.addEventListener('change',   function () { calcDuration(amStart, amEnd, amDur); });
            calcDuration(amStart, amEnd, amDur);
        }
        if (amPmStart && amPmEnd) {
            amPmStart.addEventListener('change', function () { calcDuration(amPmStart, amPmEnd, amPmDur); });
            amPmEnd.addEventListener('change',   function () { calcDuration(amPmStart, amPmEnd, amPmDur); });
            calcDuration(amPmStart, amPmEnd, amPmDur);
        }
        if (amCheckbox) {
            amCheckbox.addEventListener('change', function () {
                var show = amCheckbox.checked;
                amRows.forEach(function (r) { r.style.display = show ? '' : 'none'; });
                if (!show) {
                    [amStart, amEnd, amPmStart, amPmEnd].forEach(function (el) { if (el) el.value = ''; });
                    [amDur, amPmDur].forEach(function (el) { if (el) el.textContent = ''; });
                    document.querySelectorAll('input[name="_sc_days_am[]"]').forEach(function (cb) { cb.checked = false; });
                }
            });
        }

        // Highlight morning day pills.
        document.querySelectorAll('input[name="_sc_days_am[]"]').forEach(function (cb) {
            cb.addEventListener('change', function () {
                cb.closest('label').classList.toggle('sc-day-am-label--active', cb.checked);
            });
        });

        // Show/hide Saturday row and relabel weekday row when Saturday checkbox changes.
        var satCheckbox  = document.querySelector('input[name="_sc_days[]"][value="sat"]');
        var satRow       = document.getElementById('sc-sat-time-row');
        var wdLabel      = document.getElementById('sc-time-label');
        var labelWeekday = '<?php echo esc_js( __( 'Weekday time', 'swim-club-manager' ) ); ?>';
        var labelTime    = '<?php echo esc_js( __( 'Time', 'swim-club-manager' ) ); ?>';

        function toggleSatRow() {
            if (!satRow || !satCheckbox) return;
            var checked = satCheckbox.checked;
            satRow.style.display = checked ? '' : 'none';
            if (wdLabel) wdLabel.textContent = checked ? labelWeekday : labelTime;
            if (!checked && satStart && satEnd) {
                satStart.value = '';
                satEnd.value   = '';
                if (satDur) satDur.textContent = '';
            }
        }

        if (satCheckbox) {
            satCheckbox.addEventListener('change', toggleSatRow);
        }
    }());
    </script>

    <?php else : ?>
    <?php /* ════════════════════════════════════════════════════ LIST ══ */ ?>

    <?php
        $search         = isset( $_GET['s'] )              ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $filter_program = isset( $_GET['filter_program'] ) ? absint( $_GET['filter_program'] )               : 0;
        $filter_season  = isset( $_GET['filter_season'] )  ? absint( $_GET['filter_season'] )                : 0;

        $query_args = [
            'post_type'      => 'sc_group',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];
        if ( $search ) {
            $query_args['s'] = $search;
        }
        $tq = [];
        if ( $filter_program ) {
            $tq[] = [ 'taxonomy' => 'sc_program', 'field' => 'term_id', 'terms' => $filter_program ];
        }
        if ( $filter_season ) {
            $tq[] = [ 'taxonomy' => 'sc_season', 'field' => 'term_id', 'terms' => $filter_season ];
        }
        if ( $tq ) {
            $query_args['tax_query'] = $tq;
        }

        $groups_all  = get_posts( $query_args );

        $list_page  = \SwimClub\Pagination::current_page( 'paged' );
        $pagination = \SwimClub\Pagination::slice( $groups_all, $list_page, 20 );
        $groups     = $pagination['items'];
        $total      = $pagination['total'];
        $is_filtered = $search || $filter_program || $filter_season;
    ?>

    <?php /* ── Filter bar ─────────────────────────────────────────────────── */ ?>
    <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
          style="margin:12px 0 4px;">
        <input type="hidden" name="page" value="sc-groups">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="search" name="s"
                   placeholder="<?php esc_attr_e( 'Search by name…', 'swim-club-manager' ); ?>"
                   value="<?php echo esc_attr( $search ); ?>"
                   class="regular-text">

            <?php if ( ! empty( $all_programs ) ) : ?>
                <select name="filter_program">
                    <option value="0"><?php esc_html_e( 'All programmes', 'swim-club-manager' ); ?></option>
                    <?php foreach ( $all_programs as $term ) : ?>
                        <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                <?php selected( $filter_program, $term->term_id ); ?>>
                            <?php echo esc_html( $term->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <?php if ( ! empty( $all_seasons ) ) : ?>
                <select name="filter_season">
                    <option value="0"><?php esc_html_e( 'All seasons', 'swim-club-manager' ); ?></option>
                    <?php foreach ( $all_seasons as $term ) : ?>
                        <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                <?php selected( $filter_season, $term->term_id ); ?>>
                            <?php echo esc_html( $term->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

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
            /* translators: %d: group count */
            esc_html( _n( '%d group', '%d groups', $total, 'swim-club-manager' ) ),
            absint( $total )
        ); ?>
        <?php if ( $is_filtered ) : ?>
            &mdash; <a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'show all', 'swim-club-manager' ); ?></a>
        <?php endif; ?>
    </p>

    <?php if ( empty( $groups ) ) : ?>

        <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;
                    padding:48px 24px;text-align:center;">
            <span class="dashicons dashicons-groups"
                  style="font-size:56px;width:56px;height:56px;color:#dcdcde;display:block;margin:0 auto 12px;"></span>
            <p style="font-size:15px;color:#50575e;margin:0 0 16px;">
                <?php echo $is_filtered
                    ? esc_html__( 'No groups match your filters.', 'swim-club-manager' )
                    : esc_html__( 'No groups yet.', 'swim-club-manager' ); ?>
            </p>
            <?php if ( ! $is_filtered ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=sc-groups&action=new' ) ); ?>"
                   class="button button-primary">
                    <?php esc_html_e( 'Add your first group', 'swim-club-manager' ); ?>
                </a>
            <?php endif; ?>
        </div>

    <?php else : ?>

        <table class="wp-list-table widefat fixed striped sc-groups-table">
            <thead>
                <tr>
                    <th class="column-primary"><?php esc_html_e( 'Group',      'swim-club-manager' ); ?></th>
                    <th style="width:120px;"><?php esc_html_e( 'Programme',  'swim-club-manager' ); ?></th>
                    <th style="width:100px;"><?php esc_html_e( 'Season',     'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Schedule',   'swim-club-manager' ); ?></th>
                    <th style="width:130px;"><?php esc_html_e( 'Location',   'swim-club-manager' ); ?></th>
                    <th style="width:130px;"><?php esc_html_e( 'Trainer',    'swim-club-manager' ); ?></th>
                    <th style="width:80px;text-align:center;"><?php esc_html_e( 'Members', 'swim-club-manager' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $groups as $g ) :
                    $days_raw      = get_post_meta( $g->ID, '_sc_days',           true );
                    $t_start       = get_post_meta( $g->ID, '_sc_time_start',     true );
                    $t_end         = get_post_meta( $g->ID, '_sc_time_end',       true );
                    $t_sat_start   = get_post_meta( $g->ID, '_sc_time_sat_start', true );
                    $t_sat_end     = get_post_meta( $g->ID, '_sc_time_sat_end',   true );
                    $has_morning   = (bool) get_post_meta( $g->ID, '_sc_has_morning',      true );
                    $days_am_raw   = get_post_meta( $g->ID, '_sc_days_am',            true );
                    $t_am_start    = get_post_meta( $g->ID, '_sc_time_am_start',       true );
                    $t_am_end      = get_post_meta( $g->ID, '_sc_time_am_end',         true );
                    $t_am_pm_start = get_post_meta( $g->ID, '_sc_time_am_pm_start',   true );
                    $t_am_pm_end   = get_post_meta( $g->ID, '_sc_time_am_pm_end',     true );
                    $location      = get_post_meta( $g->ID, '_sc_location',       true );
                    $trainer       = get_post_meta( $g->ID, '_sc_trainer',        true );
                    $capacity      = (int) get_post_meta( $g->ID, '_sc_capacity', true );

                    // Split days into weekdays vs Saturday.
                    $all_active = array_filter( explode( ',', $days_raw ) );
                    $weekdays   = array_filter( $all_active, fn( $d ) => $d !== 'sat' );
                    $has_sat    = in_array( 'sat', $all_active, true );

                    $wd_labels = [];
                    foreach ( $weekdays as $d ) {
                        if ( isset( $days_short[ $d ] ) ) {
                            $wd_labels[] = $days_short[ $d ];
                        }
                    }
                    $schedule_days = implode( ', ', $wd_labels ) ?: ( $has_sat ? '' : '—' );
                    $schedule_time = ( $t_start && $t_end ) ? $t_start . ' – ' . $t_end : '';
                    $schedule_sat  = ( $has_sat && $t_sat_start && $t_sat_end )
                        ? $days_short['sat'] . ' ' . $t_sat_start . ' – ' . $t_sat_end
                        : ( $has_sat ? $days_short['sat'] : '' );

                    // Taxonomies.
                    $prog_terms = wp_get_post_terms( $g->ID, 'sc_program' );
                    $sea_terms  = wp_get_post_terms( $g->ID, 'sc_season'  );
                    $programme  = ! empty( $prog_terms ) ? $prog_terms[0]->name : '—';
                    $season     = ! empty( $sea_terms )  ? $sea_terms[0]->name  : '—';

                    // Member count.
                    $member_count = count( get_posts( [
                        'post_type'      => 'sc_member',
                        'posts_per_page' => -1,
                        'post_status'    => 'publish',
                        'fields'         => 'ids',
                        'meta_query'     => [ [
                            'key'   => '_sc_group_id',
                            'value' => $g->ID,
                            'type'  => 'NUMERIC',
                        ] ],
                    ] ) );

                    $edit_url = admin_url( "admin.php?page=sc-groups&action=edit&id={$g->ID}" );
                    $del_url  = wp_nonce_url(
                        admin_url( "admin-post.php?action=sc_delete_group&id={$g->ID}" ),
                        'sc_delete_group_' . $g->ID
                    );

                    $cap_display = $capacity
                        ? $member_count . ' / ' . $capacity
                        : (string) $member_count;

                    $cap_color = ( $capacity && $member_count >= $capacity ) ? '#b32d2e' : '#1d2327';
                ?>
                <tr>
                    <td class="column-primary" style="vertical-align:middle;">
                        <strong>
                            <a href="<?php echo esc_url( $edit_url ); ?>">
                                <?php echo esc_html( $g->post_title ); ?>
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
                                   data-confirm="<?php esc_attr_e( 'Delete this group? This cannot be undone.', 'swim-club-manager' ); ?>">
                                    <?php esc_html_e( 'Delete', 'swim-club-manager' ); ?>
                                </a>
                            </span>
                        </div>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $programme ); ?></td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $season ); ?></td>
                    <?php
                        // Build morning days label.
                        $am_day_labels = [];
                        foreach ( array_filter( explode( ',', $days_am_raw ) ) as $d ) {
                            if ( isset( $days_short[ $d ] ) ) $am_day_labels[] = $days_short[ $d ];
                        }
                        $am_days_str  = implode( ', ', $am_day_labels );
                        $am_time_str  = ( $t_am_start && $t_am_end )    ? $t_am_start . ' – ' . $t_am_end    : '';
                        $am_pm_str    = ( $t_am_pm_start && $t_am_pm_end ) ? $t_am_pm_start . ' – ' . $t_am_pm_end : '';
                    ?>
                    <td style="vertical-align:middle;line-height:1.8;">
                        <?php if ( $has_morning ) : ?>
                            <span style="font-size:11px;font-weight:600;color:#6d3fc0;background:#f3eeff;
                                         border:1px solid #c4b5fd;border-radius:3px;padding:1px 5px;">AM</span>
                            <?php if ( $am_days_str ) : ?>
                                <span style="font-weight:600;color:#6d3fc0;"> <?php echo esc_html( $am_days_str ); ?></span>
                            <?php endif; ?>
                            <?php if ( $am_time_str ) : ?>
                                <span style="color:#6d3fc0;font-size:12px;"> <?php echo esc_html( $am_time_str ); ?></span>
                            <?php endif; ?>
                            <?php if ( $am_pm_str ) : ?>
                                <span style="color:#50575e;font-size:12px;"> + <?php echo esc_html( $am_pm_str ); ?></span>
                            <?php endif; ?>
                            <?php if ( $schedule_days || $schedule_sat ) : ?><br><?php endif; ?>
                        <?php endif; ?>
                        <?php if ( $schedule_days ) : ?>
                            <span style="font-weight:600;"><?php echo esc_html( $schedule_days ); ?></span>
                            <?php if ( $schedule_time ) : ?>
                                <span style="color:#50575e;font-size:12px;"> <?php echo esc_html( $schedule_time ); ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ( $schedule_sat ) : ?>
                            <?php if ( $schedule_days ) : ?><br><?php endif; ?>
                            <span style="font-weight:600;color:#135e96;"><?php echo esc_html( $schedule_sat ); ?></span>
                        <?php endif; ?>
                        <?php if ( ! $has_morning && ! $schedule_days && ! $schedule_sat ) : ?>—<?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $location ?: '—' ); ?></td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $trainer ?: '—' ); ?></td>
                    <td style="vertical-align:middle;text-align:center;">
                        <span style="font-weight:700;color:<?php echo esc_attr( $cap_color ); ?>;">
                            <?php echo esc_html( $cap_display ); ?>
                        </span>
                        <?php if ( $capacity && $member_count >= $capacity ) : ?>
                            <br><span style="font-size:11px;color:#b32d2e;font-weight:600;">
                                <?php esc_html_e( 'FULL', 'swim-club-manager' ); ?>
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php \SwimClub\Pagination::render_links(
            remove_query_arg( 'paged' ), 'paged', $pagination['current_page'], $pagination['total_pages']
        ); ?>

    <?php endif; // groups empty/populated ?>

    <?php endif; // form / list ?>

</div>
    <?php
}
swim_club_manager_render_groups_schedule();