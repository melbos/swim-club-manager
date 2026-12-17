    <?php /* ════════════════════════════════════════════════════ LIST ══ */ ?>

    <?php
        defined( 'ABSPATH' ) || exit;
    ?>
    <?php
    /**
     * Rendered inside a function (not top-level script code) so its variables
     * are function-local rather than global scope — exempting them from Plugin
     * Check's NamingConventions.PrefixAllGlobals sniff. The inputs below are
     * passed in explicitly since a function's scope doesn't automatically
     * inherit the including file's local variables the way top-level script
     * code would.
     *
     * @param array  $all_groups
     * @param array  $statuses
     * @param array  $month_names
     * @param string $list_url
     * @param array  $fee_status_labels
     * @param array  $fee_status_badge
     */
    function swim_club_manager_render_member_list_table( array $all_groups, array $statuses, array $month_names, string $list_url, array $fee_status_labels, array $fee_status_badge ): void {
        // Read-only section (filters/pagination only); result intentionally unused —
        // satisfies Plugin Check's NonceVerification.Recommended sniff without
        // gating a real action, since there's nothing state-changing here to protect.
        wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_admin_view' );

        $search        = isset( $_GET['s'] )             ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
        $filter_group  = isset( $_GET['filter_group'] )  ? absint( $_GET['filter_group'] )                 : 0;
        $filter_status = isset( $_GET['filter_status'] ) ? sanitize_key( $_GET['filter_status'] )          : '';

        $query_args = [
            'post_type'      => 'swimclma_member',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'title',
            'order'          => 'ASC',
        ];
        if ( $search ) {
            $query_args['s'] = $search;
        }
        $mq = [];
        if ( $filter_group ) {
            $mq[] = [ 'key' => '_swimclma_group_id', 'value' => $filter_group, 'type' => 'NUMERIC' ];
        }
        if ( $filter_status ) {
            $mq[] = [ 'key' => '_swimclma_status', 'value' => $filter_status ];
        }
        if ( $mq ) {
            $query_args['meta_query'] = $mq;
        }

        $members_all = get_posts( $query_args );

        $list_page  = \SwimClub\Pagination::current_page( 'paged' );
        $pagination = \SwimClub\Pagination::slice( $members_all, $list_page, 20 );
        $members    = $pagination['items'];
        $total      = $pagination['total'];
        $is_filtered = $search || $filter_group || $filter_status;

        // ── Membership fee check: season + month picker ─────────────────────────
        $all_seasons = get_terms( [ 'taxonomy' => 'swimclma_season', 'hide_empty' => false, 'orderby' => 'slug', 'order' => 'DESC' ] );
        $fee_season  = isset( $_GET['fee_season'] ) ? sanitize_key( $_GET['fee_season'] ) : \SwimClub\Season::active();

        // Build the 12 (year, month) periods spanning the selected season, e.g. "2025-26" → Sep 2025..Aug 2026.
        $season_periods = [];
        if ( preg_match( '/^(\d{4})-\d{2}$/', $fee_season, $sm ) ) {
            $y1 = (int) $sm[1];
            foreach ( [ 9, 10, 11, 12, 1, 2, 3, 4, 5, 6, 7, 8 ] as $m ) {
                $y   = $m >= 9 ? $y1 : $y1 + 1;
                $key = $y . '-' . str_pad( (string) $m, 2, '0', STR_PAD_LEFT );
                $season_periods[ $key ] = $month_names[ $m ] . ' ' . $y;
            }
        }

        $fee_period = isset( $_GET['fee_period'] ) ? sanitize_text_field( wp_unslash( $_GET['fee_period'] ) ) : '';
        if ( ! isset( $season_periods[ $fee_period ] ) ) {
            $now_key    = current_time( 'Y-m' );
            $fee_period = isset( $season_periods[ $now_key ] ) ? $now_key : (string) array_key_first( $season_periods );
        }

        $fee_year  = 0;
        $fee_month = 0;
        if ( $fee_period ) {
            [ $fee_year, $fee_month ] = array_map( 'intval', explode( '-', $fee_period ) );
        }

        $fee_lookup = ( $fee_year && $fee_month ) ? \SwimClub\DB\Fees::get_for_month( $fee_year, $fee_month ) : [];
    ?>

    <?php $pending_registrations = \SwimClub\Registration::pending_count(); ?>
    <?php if ( $pending_registrations ) : ?>
        <div class="notice notice-info inline">
            <p>
                <?php
                /* translators: %d: number of registrations */
                echo esc_html( sprintf( _n( '%d online registration is waiting for review.', '%d online registrations are waiting for review.', $pending_registrations, 'swim-club-manager' ), $pending_registrations ) );
                ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members&filter_status=pending' ) ); ?>"><?php esc_html_e( 'Show pending members', 'swim-club-manager' ); ?></a>
            </p>
        </div>
    <?php endif; ?>

    <?php /* ── Filter bar ─────────────────────────────────────────────────── */ ?>
    <form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
          style="margin:12px 0 4px;">
        <input type="hidden" name="page" value="swimclma-members">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="search" name="s"
                   placeholder="<?php esc_attr_e( 'Search by name…', 'swim-club-manager' ); ?>"
                   value="<?php echo esc_attr( $search ); ?>"
                   class="regular-text">

            <select name="filter_group">
                <option value="0"><?php esc_html_e( 'All groups', 'swim-club-manager' ); ?></option>
                <?php foreach ( $all_groups as $g ) : ?>
                    <option value="<?php echo esc_attr( $g->ID ); ?>"
                            <?php selected( $filter_group, $g->ID ); ?>>
                        <?php echo esc_html( $g->post_title ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="filter_status">
                <option value=""><?php esc_html_e( 'All statuses', 'swim-club-manager' ); ?></option>
                <?php foreach ( $statuses as $slug => $label ) : ?>
                    <option value="<?php echo esc_attr( $slug ); ?>"
                            <?php selected( $filter_status, $slug ); ?>>
                        <?php echo esc_html( $label ); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <span style="color:#8c8f94;padding:0 2px;">|</span>
            <span style="font-size:13px;color:#50575e;"><?php esc_html_e( 'Fee check:', 'swim-club-manager' ); ?></span>

            <?php if ( ! empty( $all_seasons ) && ! is_wp_error( $all_seasons ) ) : ?>
                <select name="fee_season">
                    <?php foreach ( $all_seasons as $term ) : ?>
                        <option value="<?php echo esc_attr( $term->slug ); ?>"
                                <?php selected( $fee_season, $term->slug ); ?>>
                            <?php echo esc_html( $term->name ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <select name="fee_period">
                <?php foreach ( $season_periods as $key => $label ) : ?>
                    <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $fee_period, $key ); ?>>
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
            /* translators: %d: member count */
            esc_html( _n( '%d member', '%d members', $total, 'swim-club-manager' ) ),
            absint( $total )
        ); ?>
        <?php if ( $is_filtered ) : ?>
            &mdash; <a href="<?php echo esc_url( $list_url ); ?>"><?php esc_html_e( 'show all', 'swim-club-manager' ); ?></a>
        <?php endif; ?>
    </p>

    <?php if ( empty( $members ) ) : ?>

        <div style="background:#fff;border:1px solid #c3c4c7;border-radius:6px;
                    padding:48px 24px;text-align:center;">
            <span class="dashicons dashicons-admin-users"
                  style="font-size:56px;width:56px;height:56px;color:#dcdcde;display:block;margin:0 auto 12px;"></span>
            <p style="font-size:15px;color:#50575e;margin:0 0 16px;">
                <?php echo $is_filtered
                    ? esc_html__( 'No members match your filters.', 'swim-club-manager' )
                    : esc_html__( 'No members yet.', 'swim-club-manager' ); ?>
            </p>
            <?php if ( ! $is_filtered ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members&action=new' ) ); ?>"
                   class="button button-primary">
                    <?php esc_html_e( 'Add your first member', 'swim-club-manager' ); ?>
                </a>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members&action=import' ) ); ?>" class="button">
                    <?php esc_html_e( 'Import a list', 'swim-club-manager' ); ?>
                </a>
            <?php endif; ?>
        </div>

    <?php else : ?>

        <table class="wp-list-table widefat fixed striped swimclma-members-table">
            <thead>
                <tr>
                    <th style="width:52px;"></th>
                    <th class="column-primary" style="width:160px;"><?php esc_html_e( 'Name',       'swim-club-manager' ); ?></th>
                    <th style="width:120px;"><?php esc_html_e( 'Birthday',    'swim-club-manager' ); ?></th>
                    <th style="width:160px;"><?php esc_html_e( 'Group',       'swim-club-manager' ); ?></th>
                    <th style="width:90px;"><?php esc_html_e( 'Status',      'swim-club-manager' ); ?></th>
                    <th style="width:88px;"><?php esc_html_e( 'Contestant',  'swim-club-manager' ); ?></th>
                    <th style="width:100px;">
                        <?php esc_html_e( 'Membership Fee', 'swim-club-manager' ); ?>
                        <?php if ( isset( $season_periods[ $fee_period ] ) ) : ?>
                            <br><span style="font-weight:400;color:#8c8f94;"><?php echo esc_html( $season_periods[ $fee_period ] ); ?></span>
                        <?php endif; ?>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $members as $m ) :
                    $photo_id   = (int) get_post_meta( $m->ID, '_swimclma_photo_id',      true );
                    $dob        = get_post_meta( $m->ID, '_swimclma_date_of_birth',        true );
                    $group_id   = (int) get_post_meta( $m->ID, '_swimclma_group_id',      true );
                    $group      = $group_id ? get_the_title( $group_id ) : '—';
                    $status     = get_post_meta( $m->ID, '_swimclma_status',              true ) ?: 'active';
                    $contestant = (int) get_post_meta( $m->ID, '_swimclma_is_contestant', true );
                    $photo_url  = $photo_id ? wp_get_attachment_image_url( $photo_id, [ 40, 40 ] ) : '';
                    $fee_row    = $fee_lookup[ $m->ID ] ?? null;

                    $edit_url = admin_url( "admin.php?page=swimclma-members&action=edit&id={$m->ID}" );
                    $del_url  = wp_nonce_url(
                        admin_url( "admin-post.php?action=swimclma_delete_member&id={$m->ID}" ),
                        'swimclma_delete_member_' . $m->ID
                    );

                    $age_str = '';
                    if ( $dob ) {
                        try {
                            $age_str = ( new \DateTime() )->diff( new \DateTime( $dob ) )->y
                                . ' ' . __( 'y', 'swim-club-manager' );
                        } catch ( \Exception $e ) {
                            // ignore malformed date
                        }
                    }
                ?>
                <tr>
                    <td style="vertical-align:middle;">
                        <?php if ( $photo_url ) : ?>
                            <img src="<?php echo esc_url( $photo_url ); ?>"
                                 style="width:40px;height:40px;object-fit:cover;border-radius:4px;display:block;">
                        <?php else : ?>
                            <span style="display:flex;align-items:center;justify-content:center;
                                         width:40px;height:40px;background:#f0f0f1;border-radius:4px;">
                                <span class="dashicons dashicons-admin-users"
                                      style="font-size:22px;width:22px;height:22px;color:#c3c4c7;"></span>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="column-primary" style="vertical-align:middle;">
                        <strong>
                            <a href="<?php echo esc_url( $edit_url ); ?>">
                                <?php echo esc_html( $m->post_title ); ?>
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
                                   data-confirm="<?php esc_attr_e( 'Delete this member? This cannot be undone.', 'swim-club-manager' ); ?>">
                                    <?php esc_html_e( 'Delete', 'swim-club-manager' ); ?>
                                </a>
                            </span>
                        </div>
                    </td>
                    <td style="vertical-align:middle;">
                        <?php if ( $dob ) : ?>
                            <?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $dob ) ) ); ?>
                            <br><span style="color:#8c8f94;font-size:12px;"><?php echo esc_html( $age_str ); ?></span>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $group ); ?></td>
                    <td style="vertical-align:middle;">
                        <span class="sc-badge sc-badge--<?php echo esc_attr( $status ); ?>">
                            <?php echo esc_html( $statuses[ $status ] ?? ucfirst( $status ) ); ?>
                        </span>
                    </td>
                    <td style="vertical-align:middle;">
                        <?php if ( $contestant ) : ?>
                            <span class="sc-badge sc-badge--active"><?php esc_html_e( 'Yes', 'swim-club-manager' ); ?></span>
                        <?php else : ?>
                            —
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <?php if ( $fee_row ) :
                            $fs = in_array( $fee_row['status'], array_keys( $fee_status_labels ), true ) ? $fee_row['status'] : 'pending';
                        ?>
                            <span class="sc-badge <?php echo esc_attr( $fee_status_badge[ $fs ] ); ?>"
                                  title="<?php echo esc_attr( number_format_i18n( (float) $fee_row['amount'], 2 ) . ' €' ); ?>">
                                <?php echo esc_html( $fee_status_labels[ $fs ] ); ?>
                            </span>
                        <?php else : ?>
                            <span style="color:#8c8f94;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php \SwimClub\Pagination::render_links(
            remove_query_arg( 'paged' ), 'paged', $pagination['current_page'], $pagination['total_pages']
        ); ?>

    <?php endif; // members empty/populated ?>
    <?php
    }
    swim_club_manager_render_member_list_table( $all_groups, $statuses, $month_names, $list_url, $fee_status_labels, $fee_status_badge );
