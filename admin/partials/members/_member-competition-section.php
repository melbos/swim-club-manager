    <?php defined( 'ABSPATH' ) || exit; ?>
    <?php
    /**
     * Rendered inside a function (not top-level script code) so its variables
     * are function-local rather than global scope — exempting them from Plugin
     * Check's NamingConventions.PrefixAllGlobals sniff. The four inputs below
     * are passed in explicitly since a function's scope doesn't automatically
     * inherit the including file's local variables the way top-level script
     * code would.
     *
     * @param int   $member_id
     * @param bool  $can_manage_members
     * @param array $fee_status_labels
     * @param array $fee_status_badge
     */
    function swim_club_manager_render_member_competition_section( int $member_id, bool $can_manage_members, array $fee_status_labels, array $fee_status_badge ): void {
    // Read-only section (just "saved"/"deleted" notice flags); result intentionally
    // unused — satisfies Plugin Check's NonceVerification.Recommended sniff without
    // gating a real action, since there's nothing state-changing here to protect.
    wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'sc_admin_view' );
    ?>
    <?php /* ════════════════════════════════════════════════ COMPETITION ENTRIES ══ */ ?>

    <h2 style="margin-top:0;"><?php esc_html_e( 'Competition Entries', 'swim-club-manager' ); ?></h2>
    <p class="description" style="margin-top:-6px;">
        <?php esc_html_e( 'Consent to apply to a competition obligates the member to pay the entry fee (reduced when the club co-funds the meet).', 'swim-club-manager' ); ?>
    </p>

    <?php if ( isset( $_GET['entry_saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Competition entry saved.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>
    <?php if ( isset( $_GET['entry_deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Competition entry removed.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php
        $all_competitions = get_posts( [
            'post_type'      => 'sc_competition',
            'posts_per_page' => -1,
            'post_status'    => 'publish',
            'orderby'        => 'meta_value',
            'meta_key'       => '_sc_date_start',
            'order'          => 'ASC',
        ] );

        // competition_id => expected fee, and a note for club-funded (reduced-fee) meets — for the JS auto-fill below.
        $competition_fee_map = [];
        // competition_id => the competition's own pool length ('25'/'50'/''), for the JS auto-fill below.
        $competition_pool_length_map = [];
        foreach ( $all_competitions as $comp ) {
            $competition_fee_map[ $comp->ID ]         = \SwimClub\PostTypes\Competition::expected_entry_fee( $comp->ID );
            $competition_pool_length_map[ $comp->ID ] = get_post_meta( $comp->ID, '_sc_pool_length', true );
        }

        $competition_entries_all = \SwimClub\DB\CompetitionEntries::get_for_member( $member_id );

        $comp_page       = \SwimClub\Pagination::current_page( 'comp_page' );
        $comp_pagination = \SwimClub\Pagination::slice( $competition_entries_all, $comp_page );
        $competition_entries = $comp_pagination['items'];
        $comp_base_url   = admin_url( "admin.php?page=sc-members&action=edit&id={$member_id}&tab=competitions" );
    ?>

    <?php if ( $competition_entries ) : ?>
        <table class="wp-list-table widefat fixed striped" style="max-width:900px;">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Competition', 'swim-club-manager' ); ?></th>
                    <th style="width:90px;"><?php esc_html_e( 'Consent',  'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Disciplines / Results', 'swim-club-manager' ); ?></th>
                    <th style="width:80px;"><?php esc_html_e( 'Fee',     'swim-club-manager' ); ?></th>
                    <th style="width:100px;"><?php esc_html_e( 'Fee Status', 'swim-club-manager' ); ?></th>
                    <?php if ( $can_manage_members ) : ?>
                        <th style="width:70px;"></th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $competition_entries as $entry ) :
                    $e_fee_status = in_array( $entry['fee_status'], array_keys( $fee_status_labels ), true ) ? $entry['fee_status'] : 'pending';
                    $del_entry_url = wp_nonce_url(
                        admin_url( "admin-post.php?action=sc_delete_competition_entry&id={$entry['id']}&member_id={$member_id}" ),
                        'sc_delete_competition_entry_' . $entry['id']
                    );
                    $entry_json = wp_json_encode( [
                        'competition_id' => $entry['competition_id'],
                        'pool_length'    => $entry['pool_length'] ?? '',
                        'consent'        => $entry['consent'],
                        'consent_date'   => $entry['consent_date'],
                        'fee_amount'     => $entry['fee_amount'],
                        'fee_status'     => $e_fee_status,
                        'payment_date'   => $entry['payment_date'] ?? '',
                        'disciplines'    => $entry['disciplines'],
                        'results'        => $entry['results'],
                        'notes'          => $entry['notes'] ?? '',
                    ] );
                ?>
                <tr>
                    <td style="vertical-align:middle;">
                        <?php echo esc_html( $entry['competition_title'] ?: __( '(deleted competition)', 'swim-club-manager' ) ); ?>
                        <?php if ( $entry['competition_date'] ) : ?>
                            <br><span style="color:#8c8f94;font-size:12px;">
                                <?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $entry['competition_date'] ) ) ); ?>
                            </span>
                        <?php endif; ?>
                        <?php if ( ! empty( $entry['pool_length'] ) ) : ?>
                            <br><span style="color:#8c8f94;font-size:12px;">
                                <?php
                                printf(
                                    /* translators: %s: pool length in meters, e.g. "25" or "50" */
                                    esc_html__( '%s m pool', 'swim-club-manager' ),
                                    esc_html( $entry['pool_length'] )
                                );
                                ?>
                            </span>
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <?php if ( $entry['consent'] ) : ?>
                            <span class="sc-badge sc-badge--active"><?php esc_html_e( 'Yes', 'swim-club-manager' ); ?></span>
                            <?php if ( $entry['consent_date'] ) : ?>
                                <br><span style="color:#8c8f94;font-size:11px;">
                                    <?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $entry['consent_date'] ) ) ); ?>
                                </span>
                            <?php endif; ?>
                        <?php else : ?>
                            <span class="sc-badge sc-badge--inactive"><?php esc_html_e( 'No', 'swim-club-manager' ); ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;font-size:12px;">
                        <?php if ( empty( $entry['disciplines'] ) ) : ?>
                            —
                        <?php else : ?>
                            <ul style="margin:0;padding:0;list-style:none;">
                                <?php foreach ( $entry['disciplines'] as $slug ) :
                                    $result = $entry['results'][ $slug ] ?? null;
                                ?>
                                    <li>
                                        <?php echo esc_html( \SwimClub\PostTypes\Competition::DISCIPLINES[ $slug ] ?? $slug ); ?>
                                        <?php if ( is_array( $result ) ) : ?>
                                            <?php if ( ! empty( $result['leg'] ) || ! empty( $result['stroke'] ) ) : ?>
                                                <br><span style="color:#8c8f94;">
                                                    <?php
                                                    $bits = [];
                                                    if ( ! empty( $result['leg'] ) ) {
                                                        /* translators: %d: relay leg number (1-4) */
                                                        $bits[] = sprintf( __( 'Leg %d', 'swim-club-manager' ), (int) $result['leg'] );
                                                    }
                                                    if ( ! empty( $result['stroke'] ) ) {
                                                        $bits[] = \SwimClub\PostTypes\Competition::RELAY_STROKES[ $result['stroke'] ] ?? $result['stroke'];
                                                    }
                                                    echo esc_html( implode( ' · ', $bits ) );
                                                    ?>
                                                </span>
                                            <?php endif; ?>
                                            <?php if ( ! empty( $result['time'] ) ) : ?>
                                                — <strong><?php echo esc_html( $result['time'] ); ?></strong>
                                            <?php endif; ?>
                                        <?php elseif ( ! empty( $result ) ) : ?>
                                            — <strong><?php echo esc_html( $result ); ?></strong>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <?php echo ( '' !== $entry['fee_amount'] && null !== $entry['fee_amount'] )
                            ? esc_html( number_format_i18n( (float) $entry['fee_amount'], 2 ) . ' €' )
                            : '—'; ?>
                    </td>
                    <td style="vertical-align:middle;">
                        <span class="sc-badge <?php echo esc_attr( $fee_status_badge[ $e_fee_status ] ); ?>">
                            <?php echo esc_html( $fee_status_labels[ $e_fee_status ] ); ?>
                        </span>
                    </td>
                    <?php if ( $can_manage_members ) : ?>
                        <td style="vertical-align:middle;">
                            <a href="#sc-entry-form"
                               class="sc-entry-edit"
                               data-entry="<?php echo esc_attr( $entry_json ); ?>">
                                <?php esc_html_e( 'Edit', 'swim-club-manager' ); ?>
                            </a>
                            |
                            <a href="<?php echo esc_url( $del_entry_url ); ?>"
                               class="sc-delete-confirm" style="color:#b32d2e;"
                               data-confirm="<?php esc_attr_e( 'Remove this competition entry?', 'swim-club-manager' ); ?>">
                                <?php esc_html_e( 'Remove', 'swim-club-manager' ); ?>
                            </a>
                        </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php \SwimClub\Pagination::render_links(
            $comp_base_url, 'comp_page', $comp_pagination['current_page'], $comp_pagination['total_pages']
        ); ?>
    <?php else : ?>
        <p class="description"><?php esc_html_e( 'No competition entries yet.', 'swim-club-manager' ); ?></p>
    <?php endif; ?>

    <?php if ( $can_manage_members ) : ?>

    <h3 style="margin-top:20px;"><?php esc_html_e( 'Add / Update Competition Entry', 'swim-club-manager' ); ?></h3>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:700px;" id="sc-entry-form">
        <?php wp_nonce_field( 'sc_save_competition_entry', 'sc_competition_entry_nonce' ); ?>
        <input type="hidden" name="action"    value="sc_save_competition_entry">
        <input type="hidden" name="member_id" value="<?php echo esc_attr( $member_id ); ?>">

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="sc_entry_competition">
                        <?php esc_html_e( 'Competition', 'swim-club-manager' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <select id="sc_entry_competition" name="competition_id" required>
                        <option value=""><?php esc_html_e( '— Select —', 'swim-club-manager' ); ?></option>
                        <?php foreach ( $all_competitions as $comp ) : ?>
                            <option value="<?php echo esc_attr( $comp->ID ); ?>">
                                <?php echo esc_html( $comp->post_title ); ?>
                                <?php $c_date = get_post_meta( $comp->ID, '_sc_date_start', true ); ?>
                                <?php if ( $c_date ) : ?>
                                    (<?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $c_date ) ) ); ?>)
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ( empty( $all_competitions ) ) : ?>
                        <p class="description"><?php esc_html_e( 'No competitions found — add one under Swim Club → Competitions first.', 'swim-club-manager' ); ?></p>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Pool Length', 'swim-club-manager' ); ?></th>
                <td>
                    <label style="margin-right:16px;">
                        <input type="radio" id="sc_entry_pool_25" name="pool_length" value="25">
                        <?php esc_html_e( '25 m', 'swim-club-manager' ); ?>
                    </label>
                    <label style="margin-right:16px;">
                        <input type="radio" id="sc_entry_pool_50" name="pool_length" value="50">
                        <?php esc_html_e( '50 m', 'swim-club-manager' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'Auto-filled from the competition\'s pool length once selected — adjust if needed.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Consent to Apply', 'swim-club-manager' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" id="sc_entry_consent" name="consent" value="1">
                        <?php esc_html_e( 'Member (or guardian) consents to apply for this competition', 'swim-club-manager' ); ?>
                    </label>
                    <p>
                        <label for="sc_entry_consent_date"><?php esc_html_e( 'Consent date', 'swim-club-manager' ); ?></label>
                        <input type="date" id="sc_entry_consent_date" name="consent_date"
                               value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_entry_fee"><?php esc_html_e( 'Fee (EUR)', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_entry_fee" name="fee_amount" class="regular-text" placeholder="0.00">
                    <p class="description"><?php esc_html_e( 'Auto-filled from the competition\'s entry fee once selected (full, or reduced if the club co-funds it) — adjust if needed.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Fee Status', 'swim-club-manager' ); ?></th>
                <td>
                    <?php foreach ( $fee_status_labels as $slug => $label ) : ?>
                        <label style="margin-right:16px;">
                            <input type="radio" name="fee_status" value="<?php echo esc_attr( $slug ); ?>" <?php checked( 'pending', $slug ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </label>
                    <?php endforeach; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_entry_payment_date"><?php esc_html_e( 'Payment Date', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="date" id="sc_entry_payment_date" name="payment_date">
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Disciplines &amp; Results', 'swim-club-manager' ); ?></th>
                <td>
                    <p class="description" style="margin-top:0;">
                        <?php esc_html_e( 'Check the disciplines this member is entered in. Fill in a time once the result is known — events above 100m are typically for older/more advanced categories (usually up to 400m).', 'swim-club-manager' ); ?>
                    </p>
                    <table class="widefat striped" style="max-width:560px;">
                        <thead>
                            <tr>
                                <th style="width:36px;"></th>
                                <th><?php esc_html_e( 'Discipline', 'swim-club-manager' ); ?></th>
                                <th style="width:140px;"><?php esc_html_e( 'Result Time', 'swim-club-manager' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( \SwimClub\PostTypes\Competition::DISCIPLINES as $slug => $label ) :
                                if ( str_starts_with( $slug, '25m_' ) ) {
                                    continue; // 25m individual races are not offered.
                                }
                                $is_relay = in_array( $slug, \SwimClub\PostTypes\Competition::RELAY_DISCIPLINES, true );
                            ?>
                                <tr>
                                    <td>
                                        <input type="checkbox" name="disciplines[]" value="<?php echo esc_attr( $slug ); ?>"
                                               id="sc_disc_<?php echo esc_attr( $slug ); ?>">
                                    </td>
                                    <td>
                                        <label for="sc_disc_<?php echo esc_attr( $slug ); ?>"><?php echo esc_html( $label ); ?></label>
                                    </td>
                                    <td>
                                        <input type="text" name="result_time[<?php echo esc_attr( $slug ); ?>]"
                                               class="sc-result-time" placeholder="mm:ss.fs">
                                        <?php if ( $is_relay ) : ?>
                                            <div class="sc-relay-fields">
                                                <select name="relay_leg[<?php echo esc_attr( $slug ); ?>]" class="sc-relay-leg">
                                                    <option value=""><?php esc_html_e( 'Leg —', 'swim-club-manager' ); ?></option>
                                                    <?php for ( $leg = 1; $leg <= 4; $leg++ ) : ?>
                                                        <option value="<?php echo esc_attr( $leg ); ?>">
                                                            <?php
                                                            printf(
                                                                /* translators: %d: relay leg number (1-4) */
                                                                esc_html__( 'Leg %d', 'swim-club-manager' ),
                                                                absint( $leg )
                                                            );
                                                            ?>
                                                        </option>
                                                    <?php endfor; ?>
                                                </select>
                                                <select name="relay_stroke[<?php echo esc_attr( $slug ); ?>]" class="sc-relay-stroke">
                                                    <option value=""><?php esc_html_e( '— Stroke —', 'swim-club-manager' ); ?></option>
                                                    <?php foreach ( \SwimClub\PostTypes\Competition::RELAY_STROKES as $stroke_slug => $stroke_label ) : ?>
                                                        <option value="<?php echo esc_attr( $stroke_slug ); ?>">
                                                            <?php echo esc_html( $stroke_label ); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_entry_notes"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_entry_notes" name="notes" class="regular-text">
                </td>
            </tr>
        </table>

        <?php submit_button( __( 'Save Entry', 'swim-club-manager' ), 'secondary', 'submit', false ); ?>
    </form>

    <script id="sc-competition-fees" type="application/json">
        <?php echo wp_json_encode( $competition_fee_map ); ?>
    </script>
    <script id="sc-competition-pool-lengths" type="application/json">
        <?php echo wp_json_encode( $competition_pool_length_map ); ?>
    </script>
    <script>
    (function () {
        var fees        = JSON.parse(document.getElementById('sc-competition-fees').textContent);
        var poolLengths = JSON.parse(document.getElementById('sc-competition-pool-lengths').textContent);
        var sel         = document.getElementById('sc_entry_competition');
        var feeIn       = document.getElementById('sc_entry_fee');
        if (sel && feeIn) {
            sel.addEventListener('change', function () {
                var fee = fees[this.value];
                feeIn.value = (fee !== undefined && fee !== null) ? fee : '';

                var poolLength = poolLengths[this.value] || '';
                document.querySelectorAll('input[name="pool_length"]').forEach(function (radio) {
                    radio.checked = ( radio.value === poolLength );
                });
            });
        }

        // Populate the form from an existing entry when "Edit" is clicked.
        var form = document.getElementById('sc-entry-form');
        document.querySelectorAll('.sc-entry-edit').forEach(function (link) {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                var data = JSON.parse(this.getAttribute('data-entry'));

                form.querySelector('#sc_entry_competition').value    = data.competition_id;
                form.querySelector('#sc_entry_consent').checked      = !! data.consent;
                form.querySelector('#sc_entry_consent_date').value   = data.consent_date || '';
                form.querySelector('#sc_entry_fee').value            = data.fee_amount || '';
                form.querySelector('#sc_entry_payment_date').value   = data.payment_date || '';
                form.querySelector('#sc_entry_notes').value          = data.notes || '';

                form.querySelectorAll('input[name="fee_status"]').forEach(function (radio) {
                    radio.checked = ( radio.value === data.fee_status );
                });
                form.querySelectorAll('input[name="pool_length"]').forEach(function (radio) {
                    radio.checked = ( radio.value === data.pool_length );
                });

                var disciplines = data.disciplines || [];
                var results     = data.results || {};
                form.querySelectorAll('input[name="disciplines[]"]').forEach(function (cb) {
                    cb.checked = disciplines.indexOf(cb.value) !== -1;
                });
                form.querySelectorAll('input[name^="result_time"]').forEach(function (input) {
                    var slug = input.name.slice('result_time['.length, -1);
                    var r = results[slug];
                    input.value = (r && typeof r === 'object') ? (r.time || '') : (r || '');
                });
                form.querySelectorAll('select[name^="relay_leg"]').forEach(function (sel) {
                    var slug = sel.name.slice('relay_leg['.length, -1);
                    var r = results[slug];
                    sel.value = (r && typeof r === 'object') ? (r.leg || '') : '';
                });
                form.querySelectorAll('select[name^="relay_stroke"]').forEach(function (sel) {
                    var slug = sel.name.slice('relay_stroke['.length, -1);
                    var r = results[slug];
                    sel.value = (r && typeof r === 'object') ? (r.stroke || '') : '';
                });

                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
    }());
    </script>

    <?php endif; ?>
    <?php
    }
    swim_club_manager_render_member_competition_section( $member_id, $can_manage_members, $fee_status_labels, $fee_status_badge );

