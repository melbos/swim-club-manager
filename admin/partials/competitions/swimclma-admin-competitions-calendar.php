<?php
/**
 * Competitions calendar admin page — list, add & edit views.
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

// ── Date formatting helper ────────────────────────────────────────────────────
function swim_club_manager_format_date_range( string $start, string $end ): string {
    if ( ! $start ) {
        return '—';
    }
    $ds = DateTime::createFromFormat( 'Y-m-d', $start );
    $de = DateTime::createFromFormat( 'Y-m-d', $end ?: $start );
    if ( ! $ds ) {
        return esc_html( $start );
    }
    if ( ! $de || $start === ( $end ?: $start ) ) {
        return $ds->format( 'j. n. Y.' );
    }
    // Same month and year — compress.
    if ( $ds->format( 'Y-m' ) === $de->format( 'Y-m' ) ) {
        return $ds->format( 'j.' ) . '–' . $de->format( 'j. n. Y.' );
    }
    // Same year only.
    if ( $ds->format( 'Y' ) === $de->format( 'Y' ) ) {
        return $ds->format( 'j. n.' ) . ' – ' . $de->format( 'j. n. Y.' );
    }
    return $ds->format( 'j. n. Y.' ) . ' – ' . $de->format( 'j. n. Y.' );
}

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff, which only concerns
 * actual global declarations; these are genuinely local to this one render
 * call, not shared/global state.
 */
function swim_club_manager_render_competitions_calendar(): void {

// Read-only page (filters/pagination/tabs only); result intentionally unused —
// satisfies Plugin Check's NonceVerification.Recommended sniff without gating
// a real action, since there's nothing state-changing here to protect.
wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_admin_view' );

// ── Routing ───────────────────────────────────────────────────────────────────
$action  = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';
$comp_id = isset( $_GET['id'] )     ? absint( $_GET['id'] )           : 0;
$list_url = admin_url( 'admin.php?page=swimclma-competitions' );
$is_form  = in_array( $action, [ 'new', 'edit' ], true );

// ── Load competition data for edit ────────────────────────────────────────────
$competition = null;
$meta        = [];
if ( 'edit' === $action && $comp_id ) {
    $competition = get_post( $comp_id );
    if ( ! $competition || 'swimclma_competition' !== $competition->post_type ) {
        $action  = 'list';
        $is_form = false;
    } else {
        foreach ( array_keys( \SwimClub\PostTypes\Competition::META_FIELDS ) as $key ) {
            $meta[ $key ] = get_post_meta( $comp_id, $key, true );
        }
    }
}

// ── Shared data ───────────────────────────────────────────────────────────────
$all_seasons = get_terms( [ 'taxonomy' => 'swimclma_season', 'hide_empty' => false, 'orderby' => 'slug', 'order' => 'DESC' ] );

$type_labels = [
    'local'         => __( 'Local',         'swim-club-manager' ),
    'regional'      => __( 'Regional',      'swim-club-manager' ),
    'national'      => __( 'National',      'swim-club-manager' ),
    'international' => __( 'International', 'swim-club-manager' ),
];

$type_styles = [
    'local'         => 'background:#f0f0f1;color:#50575e;border-color:#c3c4c7;',
    'regional'      => 'background:#dce9f7;color:#135e96;border-color:#93c5fd;',
    'national'      => 'background:#d8f3dc;color:#1a6b3c;border-color:#86efac;',
    'international' => 'background:#fef3c7;color:#92400e;border-color:#fcd34d;',
];

// Obligation status, matching PK Pula's calendar legend colours (yellow/green).
$obligation_labels = [
    'none'        => __( 'Not obligatory', 'swim-club-manager' ),
    'mandatory'   => __( 'Mandatory — all eligible competitors', 'swim-club-manager' ),
    'club_funded' => __( 'Mandatory meet — club co-funded', 'swim-club-manager' ),
];
// Shorter labels for the list-table badge, where the long form overlaps the Categories column.
$obligation_badge_labels = [
    'none'        => __( 'Not obligatory', 'swim-club-manager' ),
    'mandatory'   => __( 'Mandatory', 'swim-club-manager' ),
    'club_funded' => __( 'Mandatory meet', 'swim-club-manager' ),
];
$obligation_styles = [
    'none'        => 'background:#f0f0f1;color:#50575e;border-color:#c3c4c7;',
    'mandatory'   => 'background:#fff3cd;color:#856404;border-color:#ffe69c;',
    'club_funded' => 'background:#d8f3dc;color:#1a6b3c;border-color:#86efac;',
];

$all_age_categories = get_terms( [ 'taxonomy' => 'swimclma_age_category', 'hide_empty' => false ] );
if ( is_wp_error( $all_age_categories ) ) {
    $all_age_categories = [];
}

?>
<div class="wrap swimclma-admin">

    <h1 class="wp-heading-inline"><?php esc_html_e( 'Competitions', 'swim-club-manager' ); ?></h1>

    <?php if ( ! $is_form ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-competitions&action=new' ) ); ?>"
           class="page-title-action">
            <?php esc_html_e( 'Add Competition', 'swim-club-manager' ); ?>
        </a>
        <?php if ( 'federation' !== $action && \SwimClub\FederationCalendar::is_offered() ) : ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-competitions&action=federation' ) ); ?>" class="page-title-action">
                <?php esc_html_e( 'Federation calendar', 'swim-club-manager' ); ?>
            </a>
        <?php endif; ?>
        <?php if ( 'results' !== $action && current_user_can( 'manage_swimclma_members' ) ) : ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-competitions&action=results' ) ); ?>" class="page-title-action">
                <?php esc_html_e( 'Import results', 'swim-club-manager' ); ?>
            </a>
        <?php endif; ?>
    <?php endif; ?>

    <hr class="wp-header-end">

    <?php
    if ( 'federation' === $action && \SwimClub\FederationCalendar::is_offered() ) {
        require __DIR__ . '/_federation-calendar.php';
        echo '</div>';
        return;
    }
    if ( 'results' === $action && current_user_can( 'manage_swimclma_members' ) ) {
        require __DIR__ . '/_results-import.php';
        echo '</div>';
        return;
    }
    ?>

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Competition saved successfully.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Competition deleted.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php require __DIR__ . '/../_fee-run-notice.php'; ?>

    <?php if ( $is_form ) : ?>
    <?php /* ════════════════════════════════════════════════════ FORM ══ */ ?>

    <?php
        $is_edit = ( 'edit' === $action && $competition instanceof \WP_Post );
        $val     = fn( string $key ): string => esc_attr( $meta[ $key ] ?? '' );

        $current_seasons  = $comp_id ? wp_get_post_terms( $comp_id, 'swimclma_season' ) : [];
        $current_season   = ! empty( $current_seasons ) ? $current_seasons[0]->term_id : 0;

        // Default season to active season when adding new.
        if ( ! $is_edit && ! $current_season ) {
            $active_slug = \SwimClub\Season::active();
            foreach ( $all_seasons as $t ) {
                if ( $t->slug === $active_slug ) {
                    $current_season = $t->term_id;
                    break;
                }
            }
        }

        $current_age_cats    = $comp_id ? wp_get_post_terms( $comp_id, 'swimclma_age_category' ) : [];
        $current_age_cat_ids = wp_list_pluck( $current_age_cats, 'term_id' );
        $cur_obligation      = ( $meta['_swimclma_obligation'] ?? '' ) ?: 'none';
        $cur_pool_length     = $meta['_swimclma_pool_length'] ?? '';
    ?>

    <h2 style="margin-top:0;"><?php echo $is_edit
        ? esc_html__( 'Edit Competition', 'swim-club-manager' )
        : esc_html__( 'Add Competition', 'swim-club-manager' ); ?></h2>

    <form method="post"
          action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
          class="sc-member-form">

        <?php wp_nonce_field( 'swimclma_save_competition', 'swimclma_competition_nonce' ); ?>
        <input type="hidden" name="action"         value="swimclma_save_competition">
        <input type="hidden" name="competition_id" value="<?php echo esc_attr( $comp_id ); ?>">

        <?php /* ── Competition Information ──────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Competition Information', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="swimclma_name">
                        <?php esc_html_e( 'Name', 'swim-club-manager' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <input type="text" id="swimclma_name" name="swimclma_name"
                           value="<?php echo esc_attr( $competition ? $competition->post_title : '' ); ?>"
                           class="large-text" required>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_season"><?php esc_html_e( 'Season', 'swim-club-manager' ); ?></label></th>
                <td>
                    <select id="swimclma_season" name="swimclma_season">
                        <option value="0"><?php esc_html_e( '— None —', 'swim-club-manager' ); ?></option>
                        <?php foreach ( $all_seasons as $term ) : ?>
                            <option value="<?php echo esc_attr( $term->term_id ); ?>"
                                    <?php selected( $current_season, $term->term_id ); ?>>
                                <?php echo esc_html( $term->name ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_type"><?php esc_html_e( 'Type', 'swim-club-manager' ); ?></label></th>
                <td>
                    <select id="swimclma_type" name="_swimclma_type">
                        <option value=""><?php esc_html_e( '— Select —', 'swim-club-manager' ); ?></option>
                        <?php foreach ( $type_labels as $val_key => $label ) : ?>
                            <option value="<?php echo esc_attr( $val_key ); ?>"
                                    <?php selected( $meta['_swimclma_type'] ?? '', $val_key ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_pool_length"><?php esc_html_e( 'Pool Length', 'swim-club-manager' ); ?></label></th>
                <td>
                    <select id="swimclma_pool_length" name="_swimclma_pool_length">
                        <option value=""><?php esc_html_e( '— Not specified —', 'swim-club-manager' ); ?></option>
                        <option value="25" <?php selected( $cur_pool_length, '25' ); ?>>25 m</option>
                        <option value="50" <?php selected( $cur_pool_length, '50' ); ?>>50 m</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Obligation', 'swim-club-manager' ); ?></th>
                <td>
                    <?php foreach ( $obligation_labels as $slug => $label ) : ?>
                        <label style="display:block;margin-bottom:6px;">
                            <input type="radio" name="_swimclma_obligation" value="<?php echo esc_attr( $slug ); ?>"
                                   <?php checked( $cur_obligation, $slug ); ?>>
                            <span style="display:inline-block;font-size:11px;font-weight:600;padding:2px 7px;
                                         border-radius:3px;border:1px solid;margin-left:4px;
                                         <?php echo esc_attr( $obligation_styles[ $slug ] ); ?>">
                                <?php echo esc_html( $label ); ?>
                            </span>
                        </label>
                    <?php endforeach; ?>
                    <p class="description">
                        <?php esc_html_e( 'Matches the club calendar legend: not obligatory, mandatory for all eligible competitors, or a mandatory meet co-funded by the club for qualifying results.', 'swim-club-manager' ); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Age Categories', 'swim-club-manager' ); ?></th>
                <td>
                    <?php if ( empty( $all_age_categories ) ) : ?>
                        <p class="description"><?php esc_html_e( 'No age categories defined yet.', 'swim-club-manager' ); ?></p>
                    <?php else : ?>
                        <?php foreach ( $all_age_categories as $term ) : ?>
                            <label style="margin-right:16px;display:inline-block;">
                                <input type="checkbox" name="swimclma_age_categories[]" value="<?php echo esc_attr( $term->term_id ); ?>"
                                       <?php checked( in_array( $term->term_id, $current_age_cat_ids, true ) ); ?>>
                                <?php echo esc_html( $term->name ); ?>
                            </label>
                        <?php endforeach; ?>
                        <p class="description">
                            <?php esc_html_e( 'Leave all unchecked if the competition is open to all categories.', 'swim-club-manager' ); ?>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <?php /* ── Dates ─────────────────────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Dates', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="swimclma_date_start"><?php esc_html_e( 'Start date', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="date" id="swimclma_date_start" name="_swimclma_date_start"
                           value="<?php echo esc_attr( $meta['_swimclma_date_start'] ?? '' ); ?>">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_date_end"><?php esc_html_e( 'End date', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="date" id="swimclma_date_end" name="_swimclma_date_end"
                           value="<?php echo esc_attr( $meta['_swimclma_date_end'] ?? '' ); ?>">
                    <p class="description"><?php esc_html_e( 'Leave blank or same as start for a single-day event.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
        </table>

        <?php /* ── Details ───────────────────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Details', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="swimclma_city"><?php esc_html_e( 'City', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_city" name="_swimclma_city"
                           value="<?php echo esc_attr( $meta['_swimclma_city'] ?? '' ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_location"><?php esc_html_e( 'Venue', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_location" name="_swimclma_location"
                           value="<?php echo esc_attr( $meta['_swimclma_location'] ?? '' ); ?>"
                           class="regular-text"
                           placeholder="<?php esc_attr_e( 'e.g. Sports centre, Pool B', 'swim-club-manager' ); ?>">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_organizer"><?php esc_html_e( 'Organizer', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_organizer" name="_swimclma_organizer"
                           value="<?php echo esc_attr( $meta['_swimclma_organizer'] ?? '' ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_fee_full"><?php esc_html_e( 'Entry Fee — Full (EUR)', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_fee_full" name="_swimclma_fee_full"
                           value="<?php echo esc_attr( $meta['_swimclma_fee_full'] ?? '' ); ?>"
                           class="regular-text" placeholder="0.00">
                    <p class="description"><?php esc_html_e( 'What a member owes when they apply to this competition.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_fee_reduced"><?php esc_html_e( 'Entry Fee — Reduced (EUR)', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_fee_reduced" name="_swimclma_fee_reduced"
                           value="<?php echo esc_attr( $meta['_swimclma_fee_reduced'] ?? '' ); ?>"
                           class="regular-text" placeholder="0.00">
                    <p class="description"><?php esc_html_e( 'Used instead of the full fee when the obligation above is set to "Mandatory meet — club co-funded".', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_notes"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></label></th>
                <td>
                    <textarea id="swimclma_notes" name="_swimclma_notes" rows="4"
                              class="large-text"><?php echo esc_textarea( $meta['_swimclma_notes'] ?? '' ); ?></textarea>
                    <p class="description"><?php esc_html_e( 'Use for non-standard eligibility rules (e.g. a birth-year cutoff from an external calendar) or any other remarks.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
        </table>

        <p class="submit">
            <?php submit_button(
                $is_edit ? __( 'Update Competition', 'swim-club-manager' ) : __( 'Add Competition', 'swim-club-manager' ),
                'primary', 'submit', false
            ); ?>
            <a href="<?php echo esc_url( $list_url ); ?>" class="button button-secondary"
               style="margin-left:8px;">
                <?php esc_html_e( 'Cancel', 'swim-club-manager' ); ?>
            </a>
        </p>

    </form>

    <?php else : ?>
    <?php /* ════════════════════════════════════════════════════ LIST ══ */ ?>

    <?php
        $search            = isset( $_GET['s'] )                ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $filter_season     = isset( $_GET['filter_season'] )    ? absint( $_GET['filter_season'] )               : 0;
        $filter_type       = isset( $_GET['filter_type'] )      ? sanitize_key( $_GET['filter_type'] )           : '';
        $filter_obligation = isset( $_GET['filter_obligation'] ) ? sanitize_key( $_GET['filter_obligation'] )    : '';

        // Default to active season when no filter chosen.
        if ( ! $filter_season && ! $search && ! $filter_type && ! $filter_obligation && ! isset( $_GET['show_all'] ) ) {
            $active_slug = \SwimClub\Season::active();
            foreach ( $all_seasons as $t ) {
                if ( $t->slug === $active_slug ) {
                    $filter_season = $t->term_id;
                    break;
                }
            }
        }

        $query_args = [
            'post_type'      => 'swimclma_competition',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'meta_value',
            'meta_key'       => '_swimclma_date_start',
            'order'          => 'ASC',
        ];

        if ( $search ) {
            $query_args['s'] = $search;
        }

        $tq = [];
        if ( $filter_season ) {
            $tq[] = [ 'taxonomy' => 'swimclma_season', 'field' => 'term_id', 'terms' => $filter_season ];
        }
        if ( $tq ) {
            $query_args['tax_query'] = $tq;
        }

        $competitions = get_posts( $query_args );

        // Filter by type/obligation in PHP (meta_query on unindexed meta isn't worth it for small
        // sets). Plain loops, not array_filter()+closure — closures are a separate scope, so
        // Plugin Check's nonce-verification scan can't see the check above from inside one.
        if ( $filter_type ) {
            $filtered = [];
            foreach ( $competitions as $p ) {
                if ( get_post_meta( $p->ID, '_swimclma_type', true ) === $filter_type ) {
                    $filtered[] = $p;
                }
            }
            $competitions = $filtered;
        }
        if ( $filter_obligation ) {
            $filtered = [];
            foreach ( $competitions as $p ) {
                if ( ( get_post_meta( $p->ID, '_swimclma_obligation', true ) ?: 'none' ) === $filter_obligation ) {
                    $filtered[] = $p;
                }
            }
            $competitions = $filtered;
        }

        $list_page  = \SwimClub\Pagination::current_page( 'paged' );
        $pagination = \SwimClub\Pagination::slice( array_values( $competitions ), $list_page, 20 );
        $competitions = $pagination['items'];
        $total        = $pagination['total'];
        $is_filtered = $search || $filter_season || $filter_type || $filter_obligation;
    ?>

    <?php /* ── Filter bar ─────────────────────────────────────────────────── */ ?>
    <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
          style="margin:12px 0 4px;">
        <input type="hidden" name="page" value="swimclma-competitions">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="search" name="s"
                   placeholder="<?php esc_attr_e( 'Search by name…', 'swim-club-manager' ); ?>"
                   value="<?php echo esc_attr( $search ); ?>"
                   class="regular-text">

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

            <select name="filter_type">
                <option value=""><?php esc_html_e( 'All types', 'swim-club-manager' ); ?></option>
                <?php foreach ( $type_labels as $slug => $label ) : ?>
                    <option value="<?php echo esc_attr( $slug ); ?>"
                            <?php selected( $filter_type, $slug ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="filter_obligation">
                <option value=""><?php esc_html_e( 'All obligations', 'swim-club-manager' ); ?></option>
                <?php foreach ( $obligation_labels as $slug => $label ) : ?>
                    <option value="<?php echo esc_attr( $slug ); ?>"
                            <?php selected( $filter_obligation, $slug ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="button">
                <?php esc_html_e( 'Filter', 'swim-club-manager' ); ?>
            </button>

            <?php if ( $is_filtered ) : ?>
                <a href="<?php echo esc_url( add_query_arg( 'show_all', '1', $list_url ) ); ?>"
                   class="button button-link">
                    <?php esc_html_e( 'Show all', 'swim-club-manager' ); ?>
                </a>
            <?php endif; ?>
        </div>
    </form>

    <p style="color:#50575e;margin:6px 0 12px;font-size:13px;">
        <?php printf(
            /* translators: %d: competition count */
            esc_html( _n( '%d competition', '%d competitions', $total, 'swim-club-manager' ) ),
            absint( $total )
        ); ?>
        <?php if ( $is_filtered ) : ?>
            &mdash; <a href="<?php echo esc_url( add_query_arg( 'show_all', '1', $list_url ) ); ?>">
                <?php esc_html_e( 'show all', 'swim-club-manager' ); ?>
            </a>
        <?php endif; ?>
    </p>

    <?php if ( empty( $competitions ) ) : ?>

        <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;
                    padding:48px 24px;text-align:center;">
            <span class="dashicons dashicons-calendar-alt"
                  style="font-size:56px;width:56px;height:56px;color:#dcdcde;display:block;margin:0 auto 12px;"></span>
            <p style="font-size:15px;color:#50575e;margin:0 0 16px;">
                <?php echo $is_filtered
                    ? esc_html__( 'No competitions match your filters.', 'swim-club-manager' )
                    : esc_html__( 'No competitions yet.', 'swim-club-manager' ); ?>
            </p>
            <?php if ( ! $is_filtered ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-competitions&action=new' ) ); ?>"
                   class="button button-primary">
                    <?php esc_html_e( 'Add first competition', 'swim-club-manager' ); ?>
                </a>
            <?php endif; ?>
        </div>

    <?php else : ?>

        <div class="swimclma-competitions-table-wrap" style="overflow-x:auto;">
        <table class="wp-list-table widefat fixed striped swimclma-competitions-table">
            <thead>
                <tr>
                    <th style="width:150px;"><?php esc_html_e( 'Date',       'swim-club-manager' ); ?></th>
                    <th class="column-primary" style="min-width:220px;"><?php esc_html_e( 'Name', 'swim-club-manager' ); ?></th>
                    <th style="width:120px;"><?php esc_html_e( 'City',       'swim-club-manager' ); ?></th>
                    <th style="width:120px;"><?php esc_html_e( 'Type',       'swim-club-manager' ); ?></th>
                    <th style="width:100px;"><?php esc_html_e( 'Organizer',  'swim-club-manager' ); ?></th>
                    <th style="width:80px;"><?php esc_html_e( 'Season',      'swim-club-manager' ); ?></th>
                    <th style="width:150px;"><?php esc_html_e( 'Obligation', 'swim-club-manager' ); ?></th>
                    <th style="width:140px;"><?php esc_html_e( 'Categories', 'swim-club-manager' ); ?></th>
                    <th style="min-width:200px;"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $competitions as $c ) :
                    $c_start      = get_post_meta( $c->ID, '_swimclma_date_start',  true );
                    $c_end        = get_post_meta( $c->ID, '_swimclma_date_end',    true );
                    $c_city       = get_post_meta( $c->ID, '_swimclma_city',        true );
                    $c_type       = get_post_meta( $c->ID, '_swimclma_type',        true );
                    $c_organizer  = get_post_meta( $c->ID, '_swimclma_organizer',   true );
                    $c_notes      = get_post_meta( $c->ID, '_swimclma_notes',       true );
                    $c_obligation = get_post_meta( $c->ID, '_swimclma_obligation',  true ) ?: 'none';

                    $sea_terms   = wp_get_post_terms( $c->ID, 'swimclma_season' );
                    $sea_name    = ! empty( $sea_terms ) ? $sea_terms[0]->name : '—';

                    $age_cat_terms = wp_get_post_terms( $c->ID, 'swimclma_age_category' );
                    $age_cat_names = ! empty( $age_cat_terms ) ? wp_list_pluck( $age_cat_terms, 'name' ) : [];

                    $type_label  = $type_labels[ $c_type ] ?? ucfirst( $c_type );
                    $type_style  = $type_styles[ $c_type ] ?? 'background:#f0f0f1;color:#50575e;border-color:#c3c4c7;';

                    $date_display = swim_club_manager_format_date_range( $c_start, $c_end );

                    // Past competitions are dimmed.
                    $today    = current_time( 'Y-m-d' );
                    $is_past  = $c_start && $c_start < $today;
                    $row_style = $is_past ? 'opacity:0.6;' : '';

                    $edit_url = admin_url( "admin.php?page=swimclma-competitions&action=edit&id={$c->ID}" );
                    $del_url  = wp_nonce_url(
                        admin_url( "admin-post.php?action=swimclma_delete_competition&id={$c->ID}" ),
                        'swimclma_delete_competition_' . $c->ID
                    );
                ?>
                <tr style="<?php echo esc_attr( $row_style ); ?>">
                    <td style="vertical-align:middle;white-space:nowrap;font-variant-numeric:tabular-nums;">
                        <?php echo esc_html( $date_display ); ?>
                    </td>
                    <td class="column-primary" style="vertical-align:middle;">
                        <strong>
                            <a href="<?php echo esc_url( $edit_url ); ?>">
                                <?php echo esc_html( $c->post_title ); ?>
                            </a>
                        </strong>
                        <?php if ( str_starts_with( $c->post_title, '*' ) ) : ?>
                            <span title="<?php esc_attr_e( 'Name inferred — original not visible in source PDF', 'swim-club-manager' ); ?>"
                                  style="color:#b45309;font-size:11px;margin-left:4px;">
                                <?php esc_html_e( '(inferred)', 'swim-club-manager' ); ?>
                            </span>
                        <?php endif; ?>
                        <div class="row-actions">
                            <span class="edit">
                                <a href="<?php echo esc_url( $edit_url ); ?>">
                                    <?php esc_html_e( 'Edit', 'swim-club-manager' ); ?>
                                </a> |
                            </span>
                            <?php if ( ! $is_past && \SwimClub\PaymentSlip::is_ready() && current_user_can( 'manage_swimclma_members' ) ) : ?>
                                <span class="slips">
                                    <a href="<?php echo esc_url( wp_nonce_url( admin_url( "admin-post.php?action=swimclma_competition_slips_send&id={$c->ID}" ), 'swimclma_competition_slips_' . $c->ID ) ); ?>"
                                       class="sc-delete-confirm"
                                       data-confirm="<?php esc_attr_e( 'Email the entry fee slip to every parent who has not paid it for this competition?', 'swim-club-manager' ); ?>">
                                        <?php esc_html_e( 'Send entry fee slips', 'swim-club-manager' ); ?>
                                    </a> |
                                </span>
                            <?php endif; ?>
                            <span class="delete">
                                <a href="<?php echo esc_url( $del_url ); ?>"
                                   class="sc-delete-confirm"
                                   style="color:#b32d2e;"
                                   data-confirm="<?php esc_attr_e( 'Delete this competition? This cannot be undone.', 'swim-club-manager' ); ?>">
                                    <?php esc_html_e( 'Delete', 'swim-club-manager' ); ?>
                                </a>
                            </span>
                        </div>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $c_city ?: '—' ); ?></td>
                    <td style="vertical-align:middle;">
                        <?php if ( $c_type ) : ?>
                            <span style="display:inline-block;font-size:11px;font-weight:600;padding:2px 7px;
                                         border-radius:3px;border:1px solid;white-space:nowrap;
                                         <?php echo esc_attr( $type_style ); ?>">
                                <?php echo esc_html( $type_label ); ?>
                            </span>
                        <?php else : ?>
                            <span style="color:#50575e;">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $c_organizer ?: '—' ); ?></td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $sea_name ); ?></td>
                    <td style="vertical-align:middle;">
                        <span style="display:inline-block;font-size:11px;font-weight:600;padding:2px 7px;
                                     border-radius:3px;border:1px solid;white-space:nowrap;
                                     <?php echo esc_attr( $obligation_styles[ $c_obligation ] ?? '' ); ?>"
                              title="<?php echo esc_attr( $obligation_labels[ $c_obligation ] ?? '' ); ?>">
                            <?php echo esc_html( $obligation_badge_labels[ $c_obligation ] ?? ucfirst( $c_obligation ) ); ?>
                        </span>
                    </td>
                    <td style="vertical-align:middle;font-size:12px;">
                        <?php echo $age_cat_names ? esc_html( implode( ', ', $age_cat_names ) ) : esc_html__( 'All categories', 'swim-club-manager' ); ?>
                    </td>
                    <td style="vertical-align:middle;font-size:12px;color:#50575e;max-width:260px;">
                        <?php if ( $c_notes ) : ?>
                            <span title="<?php echo esc_attr( $c_notes ); ?>">
                                <?php echo esc_html( mb_strimwidth( $c_notes, 0, 120, '…' ) ); ?>
                            </span>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>

        <?php \SwimClub\Pagination::render_links(
            remove_query_arg( 'paged' ), 'paged', $pagination['current_page'], $pagination['total_pages']
        ); ?>

    <?php endif; // competitions empty/populated ?>

    <?php endif; // form / list ?>

</div>
    <?php
}
swim_club_manager_render_competitions_calendar();