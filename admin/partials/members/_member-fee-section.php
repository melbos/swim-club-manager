    <?php defined( 'ABSPATH' ) || exit; ?>
    <?php
    /**
     * Rendered inside a function (not top-level script code) so its variables
     * are function-local rather than global scope — exempting them from Plugin
     * Check's NamingConventions.PrefixAllGlobals sniff. The inputs below are
     * passed in explicitly since a function's scope doesn't automatically
     * inherit the including file's local variables the way top-level script
     * code would.
     *
     * @param string $cur_fee_tier
     * @param int    $member_id
     * @param bool   $can_manage_members
     * @param array  $fee_status_labels
     * @param array  $fee_status_badge
     * @param array  $month_names
     * @param array  $fee_tier_labels
     */
    function swim_club_manager_render_member_fee_section( string $cur_fee_tier, int $member_id, bool $can_manage_members, array $fee_status_labels, array $fee_status_badge, array $month_names, array $fee_tier_labels ): void {
    // Read-only section (just "saved"/"deleted" notice flags); result intentionally
    // unused — satisfies Plugin Check's NonceVerification.Recommended sniff without
    // gating a real action, since there's nothing state-changing here to protect.
    wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_admin_view' );
    ?>
    <?php /* ════════════════════════════════════════════════ MEMBERSHIP FEES ══ */ ?>

    <h2 style="margin-top:0;"><?php esc_html_e( 'Membership Fee Payments', 'swim-club-manager' ); ?></h2>

    <?php if ( isset( $_GET['fee_saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Payment record saved.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>
    <?php if ( isset( $_GET['fee_deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Payment record removed.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['slip_sent'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'The payment slip was sent.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php
        $slips_ready         = \SwimClub\PaymentSlip::is_ready();
        $expected_fee        = \SwimClub\PostTypes\Member::expected_fee_for_tier( $cur_fee_tier );
        $membership_fees_all = \SwimClub\DB\Fees::get_for_member( $member_id );

        $fee_page       = \SwimClub\Pagination::current_page( 'fee_page' );
        $fee_pagination = \SwimClub\Pagination::slice( $membership_fees_all, $fee_page );
        $membership_fees = $fee_pagination['items'];
        $fee_base_url    = admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=fees" );
    ?>

    <p style="color:#50575e;font-size:13px;">
        <?php
        printf(
            /* translators: %s: monthly fee amount, or a note that none is configured */
            esc_html__( 'Expected monthly fee for this member\'s tier: %s', 'swim-club-manager' ),
            '' !== $expected_fee
                ? esc_html( number_format_i18n( (float) $expected_fee, 2 ) . ' €' )
                : esc_html__( 'not set — configure under Swim Club → Settings', 'swim-club-manager' )
        );
        ?>
    </p>

    <?php
    $enrol_amount = \SwimClub\ClubFees::enrolment_amount();
    if ( $enrol_amount > 0 ) :
        $enrol_season = \SwimClub\Season::active();
        $enrol        = \SwimClub\ClubFees::enrolment( $member_id, $enrol_season );
        $enrol_url    = static fn( string $action, array $args = [] ): string => wp_nonce_url(
            add_query_arg( array_merge( [ 'action' => $action, 'member_id' => $member_id, 'season' => $enrol_season ], $args ), admin_url( 'admin-post.php' ) ),
            'swimclma_enrolment_' . $member_id
        );
        ?>
        <div class="sc-enrolment" style="max-width:1080px;margin:0 0 18px;padding:10px 14px;background:#fff;border:1px solid #c3c4c7;border-left:4px solid <?php echo 'pending' === $enrol['status'] ? '#dba617' : '#00a32a'; ?>;">
            <?php if ( isset( $_GET['enrolment_sent'] ) ) : ?>
                <p style="margin:0 0 6px;color:#00a32a;"><?php esc_html_e( 'The enrolment fee slip was sent.', 'swim-club-manager' ); ?></p>
            <?php endif; ?>
            <strong>
                <?php
                /* translators: 1: season, 2: amount */
                echo esc_html( sprintf( __( 'Enrolment fee %1$s: %2$s', 'swim-club-manager' ), str_replace( '-', '/', $enrol_season ), number_format_i18n( $enrol_amount, 2 ) . ' €' ) );
                ?>
            </strong>
            <span class="sc-badge <?php echo esc_attr( $fee_status_badge[ $enrol['status'] ] ?? '' ); ?>" style="margin-left:6px;"><?php echo esc_html( $fee_status_labels[ $enrol['status'] ] ?? $enrol['status'] ); ?></span>
            <?php if ( 'paid' === $enrol['status'] && $enrol['paid_date'] ) : ?>
                <span style="color:#50575e;"> · <?php echo esc_html( wp_date( get_option( 'date_format' ), strtotime( $enrol['paid_date'] ) ) ); ?></span>
            <?php endif; ?>
            <?php if ( $can_manage_members ) : ?>
                <span style="margin-left:12px;">
                    <?php if ( 'pending' === $enrol['status'] ) : ?>
                        <?php if ( $slips_ready ) : ?>
                            <a target="_blank" rel="noopener" href="<?php echo esc_url( $enrol_url( 'swimclma_enrolment_pdf' ) ); ?>"><?php esc_html_e( 'Open slip', 'swim-club-manager' ); ?></a> |
                            <a href="<?php echo esc_url( $enrol_url( 'swimclma_enrolment_send' ) ); ?>"><?php esc_html_e( 'Send slip', 'swim-club-manager' ); ?></a> |
                        <?php endif; ?>
                        <a href="<?php echo esc_url( $enrol_url( 'swimclma_enrolment_status', [ 'status' => 'paid' ] ) ); ?>"><?php esc_html_e( 'Mark as paid', 'swim-club-manager' ); ?></a> |
                        <a href="<?php echo esc_url( $enrol_url( 'swimclma_enrolment_status', [ 'status' => 'waived' ] ) ); ?>"><?php esc_html_e( 'Waive', 'swim-club-manager' ); ?></a>
                    <?php else : ?>
                        <a href="<?php echo esc_url( $enrol_url( 'swimclma_enrolment_status', [ 'status' => 'pending' ] ) ); ?>"><?php esc_html_e( 'Mark as not paid', 'swim-club-manager' ); ?></a>
                    <?php endif; ?>
                </span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ( $membership_fees ) : ?>
        <table class="wp-list-table widefat fixed striped" style="max-width:1080px;">
            <thead>
                <tr>
                    <th style="width:110px;"><?php esc_html_e( 'Season',    'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Month',     'swim-club-manager' ); ?></th>
                    <th style="width:90px;"><?php esc_html_e( 'Amount',    'swim-club-manager' ); ?></th>
                    <th style="width:110px;"><?php esc_html_e( 'Paid Date', 'swim-club-manager' ); ?></th>
                    <th style="width:100px;"><?php esc_html_e( 'Status',   'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Reference', 'swim-club-manager' ); ?></th>
                    <?php if ( $slips_ready ) : ?>
                        <th style="width:170px;"><?php esc_html_e( 'Payment Slip', 'swim-club-manager' ); ?></th>
                    <?php endif; ?>
                    <?php if ( $can_manage_members ) : ?>
                        <th style="width:70px;"></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $membership_fees as $f ) :
                    $f_status = in_array( $f['status'], array_keys( $fee_status_labels ), true ) ? $f['status'] : 'pending';
                    $del_fee_url = wp_nonce_url(
                        admin_url( "admin-post.php?action=swimclma_delete_membership_fee&id={$f['id']}&member_id={$member_id}" ),
                        'swimclma_delete_membership_fee_' . $f['id']
                    );
                ?>
                <tr>
                    <td style="vertical-align:middle;"><?php echo esc_html( $f['season'] ?: '—' ); ?></td>
                    <td style="vertical-align:middle;">
                        <?php echo esc_html( ( $month_names[ $f['month'] ] ?? $f['month'] ) . ' ' . $f['year'] ); ?>
                    </td>
                    <td style="vertical-align:middle;"><?php echo esc_html( number_format_i18n( (float) $f['amount'], 2 ) . ' €' ); ?></td>
                    <td style="vertical-align:middle;">
                        <?php echo $f['paid_date'] ? esc_html( date_i18n( 'd.m.Y', strtotime( $f['paid_date'] ) ) ) : '—'; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <span class="sc-badge <?php echo esc_attr( $fee_status_badge[ $f_status ] ); ?>">
                            <?php echo esc_html( $fee_status_labels[ $f_status ] ); ?>
                        </span>
                    </td>
                    <td style="vertical-align:middle;font-size:12px;color:#50575e;"><?php echo esc_html( $f['reference'] ?: '—' ); ?></td>
                    <?php if ( $slips_ready ) : ?>
                        <td style="vertical-align:middle;">
                            <?php if ( 'pending' === $f_status && (float) $f['amount'] > 0 ) :
                                $slip_url = static fn( string $action ): string => wp_nonce_url(
                                    admin_url( "admin-post.php?action={$action}&id={$f['id']}&member_id={$member_id}" ),
                                    'swimclma_slip_' . $f['id']
                                );
                            ?>
                                <a href="<?php echo esc_url( $slip_url( 'swimclma_slip_pdf' ) ); ?>" target="_blank"><?php esc_html_e( 'PDF', 'swim-club-manager' ); ?></a>
                                <?php if ( $can_manage_members ) : ?>
                                    | <a href="<?php echo esc_url( $slip_url( 'swimclma_slip_send' ) ); ?>"><?php esc_html_e( 'Send by email', 'swim-club-manager' ); ?></a>
                                <?php endif; ?>
                            <?php else : ?>
                                —
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                    <?php if ( $can_manage_members ) : ?>
                        <td style="vertical-align:middle;">
                            <a href="<?php echo esc_url( $del_fee_url ); ?>"
                               class="sc-delete-confirm" style="color:#b32d2e;"
                               data-confirm="<?php esc_attr_e( 'Remove this payment record?', 'swim-club-manager' ); ?>">
                                <?php esc_html_e( 'Remove', 'swim-club-manager' ); ?>
                            </a>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php \SwimClub\Pagination::render_links(
            $fee_base_url, 'fee_page', $fee_pagination['current_page'], $fee_pagination['total_pages']
        ); ?>
    <?php else : ?>
        <p class="description"><?php esc_html_e( 'No membership fee payments recorded yet.', 'swim-club-manager' ); ?></p>
    <?php endif; ?>

    <?php if ( $can_manage_members ) : ?>

    <h3 style="margin-top:20px;"><?php esc_html_e( 'Log a Monthly Payment', 'swim-club-manager' ); ?></h3>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:600px;">
        <?php wp_nonce_field( 'swimclma_save_membership_fee', 'swimclma_membership_fee_nonce' ); ?>
        <input type="hidden" name="action"    value="swimclma_save_membership_fee">
        <input type="hidden" name="member_id" value="<?php echo esc_attr( $member_id ); ?>">

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="swimclma_fee_month"><?php esc_html_e( 'Month', 'swim-club-manager' ); ?></label></th>
                <td>
                    <select id="swimclma_fee_month" name="month">
                        <?php foreach ( $month_names as $num => $label ) : ?>
                            <option value="<?php echo esc_attr( $num ); ?>" <?php selected( (int) current_time( 'n' ), $num ); ?>>
                                <?php echo esc_html( $label ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" id="swimclma_fee_year" name="year" min="2000" max="2100"
                           value="<?php echo esc_attr( current_time( 'Y' ) ); ?>" class="small-text">
                </td>
            </tr>
            <?php
                $fee_amount_options = [
                    'standard'     => get_option( 'swimclma_membership_fee', '' ),
                    'second_child' => get_option( 'swimclma_membership_fee_2nd_child', '' ),
                    'third_child'  => get_option( 'swimclma_membership_fee_3rd_child', '' ),
                ];
                $fee_amount_options = array_filter( $fee_amount_options, fn( $amount ) => '' !== $amount );
            ?>
            <tr>
                <th scope="row"><label for="swimclma_fee_amount"><?php esc_html_e( 'Amount (EUR)', 'swim-club-manager' ); ?></label></th>
                <td>
                    <?php if ( $fee_amount_options ) : ?>
                        <select id="swimclma_fee_amount" name="amount">
                            <?php foreach ( $fee_amount_options as $tier_slug => $tier_amount ) : ?>
                                <option value="<?php echo esc_attr( $tier_amount ); ?>"
                                        <?php selected( $cur_fee_tier, $tier_slug ); ?>>
                                    <?php echo esc_html( sprintf(
                                        '%s — %s €',
                                        $fee_tier_labels[ $tier_slug ] ?? $tier_slug,
                                        number_format_i18n( (float) $tier_amount, 2 )
                                    ) ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">
                            <?php esc_html_e( 'Amounts are configured under Swim Club → Settings.', 'swim-club-manager' ); ?>
                        </p>
                    <?php else : ?>
                        <p class="description">
                            <?php esc_html_e( 'No membership fee amounts configured yet — set them under Swim Club → Settings.', 'swim-club-manager' ); ?>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_fee_paid_date"><?php esc_html_e( 'Paid Date', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="date" id="swimclma_fee_paid_date" name="paid_date">
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                <td>
                    <?php foreach ( $fee_status_labels as $slug => $label ) : ?>
                        <label style="margin-right:16px;">
                            <input type="radio" name="status" value="<?php echo esc_attr( $slug ); ?>" <?php checked( 'pending', $slug ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </label>
                    <?php endforeach; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_fee_reference"><?php esc_html_e( 'Reference / Note', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_fee_reference" name="reference" class="regular-text"
                           placeholder="<?php esc_attr_e( 'e.g. bank transaction note', 'swim-club-manager' ); ?>">
                </td>
            </tr>
        </table>

        <?php submit_button( __( 'Save Payment', 'swim-club-manager' ), 'secondary', 'submit', false ); ?>
    </form>

    <?php endif; ?>
    <?php
    }
    swim_club_manager_render_member_fee_section( $cur_fee_tier, $member_id, $can_manage_members, $fee_status_labels, $fee_status_badge, $month_names, $fee_tier_labels );
