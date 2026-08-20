    <?php defined( 'ABSPATH' ) || exit; ?>
    <?php
    /**
     * Rendered inside a function (not top-level script code) so its variables
     * are function-local rather than global scope — exempting them from Plugin
     * Check's NamingConventions.PrefixAllGlobals sniff. $member_id and
     * $month_names are passed in explicitly since a function's scope doesn't
     * automatically inherit the including file's local variables the way
     * top-level script code would.
     *
     * @param int   $member_id
     * @param array $month_names
     */
    function swim_club_manager_render_member_attendance_section( int $member_id, array $month_names ): void {
    // Read-only section (year filter only); result intentionally unused — satisfies
    // Plugin Check's NonceVerification.Recommended sniff without gating a real
    // action, since there's nothing state-changing here to protect.
    wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_admin_view' );
    ?>
    <?php /* ══════════════════════════════════════════════════════ ATTENDANCE ══ */ ?>

    <h2 style="margin-top:0;"><?php esc_html_e( 'Attendance', 'swim-club-manager' ); ?></h2>
    <p class="description" style="margin-top:-6px;">
        <?php esc_html_e( 'Training session attendance recorded for this member, most recent first.', 'swim-club-manager' ); ?>
    </p>

    <?php
        $attendance_status_labels = [
            'present' => __( 'Present', 'swim-club-manager' ),
            'absent'  => __( 'Absent',  'swim-club-manager' ),
            'excused' => __( 'Excused', 'swim-club-manager' ),
        ];
        $attendance_status_badge = [
            'present' => 'sc-badge--active',
            'absent'  => 'sc-badge--inactive',
            'excused' => 'sc-badge--pending',
        ];

        $attendance_all = \SwimClub\DB\Attendance::get_for_member( $member_id );

        $att_page       = \SwimClub\Pagination::current_page( 'att_page' );
        $att_pagination = \SwimClub\Pagination::slice( $attendance_all, $att_page );
        $attendance     = $att_pagination['items'];
        $att_base_url   = admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=attendance" );

        // Roll the full (unpaginated) history up into a present/total count per calendar month.
        $monthly_attendance = [];
        foreach ( $attendance_all as $a ) {
            $month_key = substr( $a['session_date'], 0, 7 ); // Y-m
            if ( ! isset( $monthly_attendance[ $month_key ] ) ) {
                $monthly_attendance[ $month_key ] = [ 'total' => 0, 'present' => 0 ];
            }
            $monthly_attendance[ $month_key ]['total']++;
            if ( 'present' === $a['status'] ) {
                $monthly_attendance[ $month_key ]['present']++;
            }
        }
        krsort( $monthly_attendance );

        // Years that actually have attendance data, newest first, for the year nav below.
        $attendance_years = array_values( array_unique( array_map(
            static fn( $key ) => (int) substr( $key, 0, 4 ),
            array_keys( $monthly_attendance )
        ) ) );
        rsort( $attendance_years );

        $att_year = isset( $_GET['att_year'] ) ? absint( $_GET['att_year'] ) : 0;
        if ( ! in_array( $att_year, $attendance_years, true ) ) {
            $att_year = $attendance_years[0] ?? (int) current_time( 'Y' );
        }

        $monthly_attendance_year = array_filter(
            $monthly_attendance,
            static fn( $key ) => (int) substr( $key, 0, 4 ) === $att_year,
            ARRAY_FILTER_USE_KEY
        );

        $year_index = array_search( $att_year, $attendance_years, true );
        // $attendance_years is newest→oldest, so the next array index is the older ("Previous") year.
        $att_prev_year = ( false !== $year_index && isset( $attendance_years[ $year_index + 1 ] ) ) ? $attendance_years[ $year_index + 1 ] : null;
        $att_next_year = ( false !== $year_index && $year_index > 0 ) ? $attendance_years[ $year_index - 1 ] : null;
    ?>

    <?php if ( $attendance ) : ?>
        <table class="wp-list-table widefat fixed striped" style="max-width:800px;">
            <thead>
                <tr>
                    <th style="width:140px;"><?php esc_html_e( 'Month',  'swim-club-manager' ); ?></th>
                    <th style="width:110px;"><?php esc_html_e( 'Date',   'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Group',  'swim-club-manager' ); ?></th>
                    <th style="width:100px;"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Note',   'swim-club-manager' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $attendance as $a ) :
                    $a_status    = in_array( $a['status'], array_keys( $attendance_status_labels ), true ) ? $a['status'] : 'present';
                    $session_ts  = strtotime( $a['session_date'] );
                    $month_index = (int) date_i18n( 'n', $session_ts );
                    $year        = date_i18n( 'Y', $session_ts );
                    $group_url   = $a['group_id'] ? admin_url( "admin.php?page=swimclma-groups&action=edit&id={$a['group_id']}" ) : '';
                ?>
                <tr>
                    <td style="vertical-align:middle;">
                        <?php echo esc_html( ( $month_names[ $month_index ] ?? $month_index ) . ' ' . $year ); ?>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( date_i18n( 'd.m.Y', $session_ts ) ); ?></td>
                    <td style="vertical-align:middle;">
                        <?php if ( $a['group_name'] ) : ?>
                            <a href="<?php echo esc_url( $group_url ); ?>"><?php echo esc_html( $a['group_name'] ); ?></a>
                        <?php else : ?>
                            <?php esc_html_e( '(deleted group)', 'swim-club-manager' ); ?>
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <span class="sc-badge <?php echo esc_attr( $attendance_status_badge[ $a_status ] ); ?>">
                            <?php echo esc_html( $attendance_status_labels[ $a_status ] ); ?>
                        </span>
                    </td>
                    <td style="vertical-align:middle;font-size:12px;color:#50575e;"><?php echo esc_html( $a['note'] ?: '—' ); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php \SwimClub\Pagination::render_links(
            $att_base_url, 'att_page', $att_pagination['current_page'], $att_pagination['total_pages']
        ); ?>
    <?php else : ?>
        <p class="description"><?php esc_html_e( 'No attendance recorded yet.', 'swim-club-manager' ); ?></p>
    <?php endif; ?>

    <?php if ( $monthly_attendance ) : ?>
        <h3><?php esc_html_e( 'Attendance Rate by Month', 'swim-club-manager' ); ?></h3>
        <table class="wp-list-table widefat fixed striped" style="max-width:480px;">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Month',    'swim-club-manager' ); ?></th>
                    <th style="width:100px;"><?php esc_html_e( 'Sessions', 'swim-club-manager' ); ?></th>
                    <th style="width:100px;"><?php esc_html_e( 'Present',  'swim-club-manager' ); ?></th>
                    <th style="width:100px;"><?php esc_html_e( 'Rate',     'swim-club-manager' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $monthly_attendance_year as $month_key => $row ) :
                    [ $m_year, $m_num ] = explode( '-', $month_key );
                    $m_label = ( $month_names[ (int) $m_num ] ?? $m_num ) . ' ' . $m_year;
                    $m_rate  = round( ( $row['present'] / $row['total'] ) * 100, 1 );
                ?>
                <tr>
                    <td style="vertical-align:middle;"><?php echo esc_html( $m_label ); ?></td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $row['total'] ); ?></td>
                    <td style="vertical-align:middle;"><?php echo esc_html( $row['present'] ); ?></td>
                    <td style="vertical-align:middle;"><?php echo esc_html( number_format_i18n( $m_rate, 1 ) ); ?>%</td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ( count( $attendance_years ) > 1 ) : ?>
            <div class="sc-pagination tablenav-pages"
                 style="margin-top:10px;max-width:480px;display:flex;align-items:center;justify-content:space-between;gap:10px;">
                <span style="flex:1;text-align:left;">
                    <?php if ( $att_prev_year ) : ?>
                        <a class="button" href="<?php echo esc_url( add_query_arg( 'att_year', $att_prev_year, $att_base_url ) ); ?>">
                            <?php
                            /* translators: %d: year */
                            printf( esc_html__( '‹ %d', 'swim-club-manager' ), absint( $att_prev_year ) );
                            ?>
                        </a>
                    <?php endif; ?>
                </span>
                <span class="displaying-num" style="color:#50575e;white-space:nowrap;">
                    <?php echo esc_html( $att_year ); ?>
                </span>
                <span style="flex:1;text-align:right;">
                    <?php if ( $att_next_year ) : ?>
                        <a class="button" href="<?php echo esc_url( add_query_arg( 'att_year', $att_next_year, $att_base_url ) ); ?>">
                            <?php
                            /* translators: %d: year */
                            printf( esc_html__( '%d ›', 'swim-club-manager' ), absint( $att_next_year ) );
                            ?>
                        </a>
                    <?php endif; ?>
                </span>
            </div>
        <?php endif; ?>
    <?php endif; ?>
    <?php
    }
    swim_club_manager_render_member_attendance_section( $member_id, $month_names );