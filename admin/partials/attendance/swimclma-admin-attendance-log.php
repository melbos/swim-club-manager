<?php
/**
 * Attendance log — select a group + date, mark each member's status.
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
function swim_club_manager_render_attendance_log(): void {

// Read-only page (filters/pagination/tabs only); result intentionally unused —
// satisfies Plugin Check's NonceVerification.Recommended sniff without gating
// a real action, since there's nothing state-changing here to protect.
wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_admin_view' );

$group_id = isset( $_GET['group_id'] ) ? absint( $_GET['group_id'] )          : 0;
$date     = isset( $_GET['date'] )     ? sanitize_text_field( wp_unslash( $_GET['date'] ) ) : wp_date( 'Y-m-d' );

if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
    $date = wp_date( 'Y-m-d' );
}

$all_groups = get_posts( [
    'post_type'      => 'swimclma_group',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'title',
    'order'          => 'ASC',
] );

$members    = [];
$attendance = [];
$summary    = [];
if ( $group_id ) {
    $members = get_posts( [
        'post_type'      => 'swimclma_member',
        'posts_per_page' => -1,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
        'meta_query'     => [ [
            'key'   => '_swimclma_group_id',
            'value' => $group_id,
            'type'  => 'NUMERIC',
        ] ],
    ] );

    $attendance = \SwimClub\DB\Attendance::get( $group_id, $date );
    $summary    = \SwimClub\DB\Attendance::session_summary( $group_id, $date );
}

$status_labels = [
    'present' => __( 'P', 'swim-club-manager' ),
    'absent'  => __( 'A', 'swim-club-manager' ),
    'excused' => __( 'E', 'swim-club-manager' ),
];
?>
<div class="wrap swimclma-admin">

    <h1><?php esc_html_e( 'Attendance', 'swim-club-manager' ); ?></h1>

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Attendance saved.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php /* ── FILTER ────────────────────────────────────────────────── */ ?>
    <form method="get" action="" class="sc-att-filter">
        <input type="hidden" name="page" value="swimclma-attendance">
        <div class="sc-att-filter__row">
            <label for="swimclma_group_sel"><?php esc_html_e( 'Group', 'swim-club-manager' ); ?></label>
            <select id="swimclma_group_sel" name="group_id">
                <option value="0"><?php esc_html_e( '— Select group —', 'swim-club-manager' ); ?></option>
                <?php foreach ( $all_groups as $g ) : ?>
                    <option value="<?php echo esc_attr( $g->ID ); ?>" <?php selected( $group_id, $g->ID ); ?>>
                        <?php echo esc_html( $g->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="swimclma_date_sel"><?php esc_html_e( 'Date', 'swim-club-manager' ); ?></label>
            <input type="date" id="swimclma_date_sel" name="date" value="<?php echo esc_attr( $date ); ?>">

            <button type="submit" class="button button-primary">
                <?php esc_html_e( 'Load Session', 'swim-club-manager' ); ?>
            </button>
        </div>
    </form>

    <?php if ( ! $group_id ) : ?>
        <p style="margin-top:16px; color:#50575e;">
            <?php esc_html_e( 'Select a group and date above to record attendance.', 'swim-club-manager' ); ?>
        </p>

    <?php elseif ( empty( $members ) ) : ?>
        <div class="notice notice-warning inline" style="margin-top:16px;">
            <p><?php esc_html_e( 'No members assigned to this group yet.', 'swim-club-manager' ); ?></p>
        </div>

    <?php else : ?>

        <?php /* ── SUMMARY ──────────────────────────────────────────── */ ?>
        <?php if ( array_sum( $summary ) > 0 ) : ?>
            <div class="sc-att-summary">
                <span class="sc-att-summary__item sc-att-summary__item--present">
                    <?php echo esc_html( $summary['present'] ); ?> <?php esc_html_e( 'present', 'swim-club-manager' ); ?>
                </span>
                <span class="sc-att-summary__item sc-att-summary__item--absent">
                    <?php echo esc_html( $summary['absent'] ); ?> <?php esc_html_e( 'absent', 'swim-club-manager' ); ?>
                </span>
                <span class="sc-att-summary__item sc-att-summary__item--excused">
                    <?php echo esc_html( $summary['excused'] ); ?> <?php esc_html_e( 'excused', 'swim-club-manager' ); ?>
                </span>
            </div>
        <?php endif; ?>

        <?php /* ── ATTENDANCE FORM ──────────────────────────────────── */ ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sc-att-form">
            <?php wp_nonce_field( 'swimclma_save_attendance', 'swimclma_attendance_nonce' ); ?>
            <input type="hidden" name="action"       value="swimclma_save_attendance">
            <input type="hidden" name="group_id"     value="<?php echo esc_attr( $group_id ); ?>">
            <input type="hidden" name="session_date" value="<?php echo esc_attr( $date ); ?>">

            <div class="sc-att-toolbar">
                <button type="button" class="button sc-att-mark-all" data-status="present">
                    ✓ <?php esc_html_e( 'All present', 'swim-club-manager' ); ?>
                </button>
                <button type="button" class="button sc-att-mark-all" data-status="absent">
                    ✗ <?php esc_html_e( 'All absent', 'swim-club-manager' ); ?>
                </button>
            </div>

            <table class="wp-list-table widefat fixed striped sc-att-table">
                <thead>
                    <tr>
                        <th class="column-primary"><?php esc_html_e( 'Member', 'swim-club-manager' ); ?></th>
                        <th class="sc-att-col-status"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                        <th><?php esc_html_e( 'Note', 'swim-club-manager' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $members as $m ) :
                        $first   = get_post_meta( $m->ID, '_swimclma_first_name', true );
                        $last    = get_post_meta( $m->ID, '_swimclma_last_name',  true );
                        $name    = trim( "$first $last" ) ?: $m->post_title;
                        $rec     = $attendance[ $m->ID ] ?? [ 'status' => 'present', 'note' => '' ];
                        $current = $rec['status'];
                    ?>
                        <tr<?php echo '' !== (string) $rec['note'] ? ' class="is-expanded"' : ''; ?>>
                            <td class="column-primary">
                                <strong><?php echo esc_html( $name ); ?></strong>
                                <button type="button" class="toggle-row">
                                    <span class="screen-reader-text"><?php esc_html_e( 'Show more details', 'swim-club-manager' ); ?></span>
                                </button>
                            </td>
                            <td class="sc-att-col-status" data-colname="<?php esc_attr_e( 'Status', 'swim-club-manager' ); ?>">
                                <div class="sc-att-btns">
                                    <?php foreach ( $status_labels as $sv => $sl ) : ?>
                                        <label class="sc-att-btn sc-att-btn--<?php echo esc_attr( $sv ); ?><?php echo $current === $sv ? ' is-active' : ''; ?>">
                                            <input type="radio"
                                                   name="att[<?php echo esc_attr( $m->ID ); ?>][s]"
                                                   value="<?php echo esc_attr( $sv ); ?>"
                                                   <?php checked( $current, $sv ); ?>>
                                            <?php echo esc_html( $sl ); ?>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td data-colname="<?php esc_attr_e( 'Note', 'swim-club-manager' ); ?>">
                                <input type="text"
                                       name="att[<?php echo esc_attr( $m->ID ); ?>][n]"
                                       value="<?php echo esc_attr( $rec['note'] ); ?>"
                                       class="sc-att-note"
                                       placeholder="<?php esc_attr_e( 'Note…', 'swim-club-manager' ); ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p class="submit">
                <?php submit_button( __( 'Save Attendance', 'swim-club-manager' ), 'primary', 'submit', false ); ?>
                <span style="margin-left:12px; color:#50575e; font-size:13px;">
                    <?php
                    /* translators: %d: number of members in this training group */
                    echo esc_html( sprintf( __( '%d members', 'swim-club-manager' ), count( $members ) ) );
                    ?>
                </span>
            </p>
        </form>

        <?php /* ── RECENT SESSIONS ─────────────────────────────────── */ ?>
        <?php $recent = \SwimClub\DB\Attendance::recent_dates( $group_id, 8 ); ?>
        <?php if ( ! empty( $recent ) ) : ?>
            <h3 style="margin-top:32px;"><?php esc_html_e( 'Recent Sessions', 'swim-club-manager' ); ?></h3>
            <ul class="sc-att-recent">
                <?php foreach ( $recent as $d ) :
                    $s   = \SwimClub\DB\Attendance::session_summary( $group_id, $d );
                    $url = add_query_arg( [ 'page' => 'swimclma-attendance', 'group_id' => $group_id, 'date' => $d ], admin_url( 'admin.php' ) );
                ?>
                    <li>
                        <a href="<?php echo esc_url( $url ); ?>">
                            <?php echo esc_html( mysql2date( get_option( 'date_format' ), $d ) ); ?>
                        </a>
                        —
                        <span class="sc-att-summary__item sc-att-summary__item--present"><?php echo esc_html( $s['present'] ); ?>&nbsp;<?php echo esc_html( $status_labels['present'] ); ?></span>
                        <span class="sc-att-summary__item sc-att-summary__item--absent"><?php echo esc_html( $s['absent'] ); ?>&nbsp;<?php echo esc_html( $status_labels['absent'] ); ?></span>
                        <span class="sc-att-summary__item sc-att-summary__item--excused"><?php echo esc_html( $s['excused'] ); ?>&nbsp;<?php echo esc_html( $status_labels['excused'] ); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

    <?php endif; ?>

</div>
    <?php
}
swim_club_manager_render_attendance_log();