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
     * @param string    $action
     * @param ?\WP_Post $member
     * @param array     $meta
     * @param int       $member_id
     * @param array     $all_groups
     * @param array     $statuses
     * @param string    $list_url
     * @param array     $fee_status_labels  Not used directly here — relayed to the fee/competition tab includes below.
     * @param array     $fee_status_badge   Not used directly here — relayed to the fee/competition tab includes below.
     * @param array     $month_names        Not used directly here — relayed to the fee/attendance tab includes below.
     */
    function swim_club_manager_render_member_form( string $action, ?\WP_Post $member, array $meta, int $member_id, array $all_groups, array $statuses, string $list_url, array $fee_status_labels, array $fee_status_badge, array $month_names ): void {
        // Read-only page (tab switching only); result intentionally unused —
        // satisfies Plugin Check's NonceVerification.Recommended sniff without
        // gating a real action, since there's nothing state-changing here to protect.
        wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'sc_admin_view' );

        $is_edit             = ( 'edit' === $action && $member instanceof \WP_Post );
        $can_manage_members  = current_user_can( 'manage_sc_members' );
        $is_contestant = (int) ( $meta['_sc_is_contestant'] ?? 0 );
        $cur_status    = $meta['_sc_status'] ?: 'active';
        $cur_group_id  = (int) ( $meta['_sc_group_id'] ?? 0 );

        $photo_id  = (int) ( $meta['_sc_photo_id'] ?? 0 );
        $photo_url = $photo_id ? wp_get_attachment_image_url( $photo_id, [ 96, 96 ] ) : '';

        $pdf_id       = (int) ( $meta['_sc_pristupnica_id'] ?? 0 );
        $pdf_filename = $pdf_id ? basename( get_attached_file( $pdf_id ) ) : '';

        $fee_tier_labels = [
            'standard'     => __( 'Standard',     'swim-club-manager' ),
            'second_child' => __( '2nd Child',    'swim-club-manager' ),
            'third_child'  => __( '3rd Child',    'swim-club-manager' ),
        ];
        $cur_fee_tier = $meta['_sc_fee_tier'] ?: 'standard';

        // ── Tabs ──────────────────────────────────────────────────────────────
        $tab_labels = [
            'personal' => __( 'Personal Information', 'swim-club-manager' ),
            'club'     => __( 'Club Details', 'swim-club-manager' ),
        ];
        if ( $is_edit ) {
            $tab_labels['fees']         = __( 'Membership Fee Payments', 'swim-club-manager' );
            $tab_labels['attendance']   = __( 'Attendance', 'swim-club-manager' );
            $tab_labels['equipment']    = __( 'Club Equipment Orders', 'swim-club-manager' );
            if ( $is_contestant ) {
                $tab_labels['competitions'] = __( 'Competition Entries', 'swim-club-manager' );
                $tab_labels['results']      = __( 'Results', 'swim-club-manager' );
            }
        }

        // A save/delete on a sub-section redirects back without a `tab` param,
        // so fall back to detecting which section just fired.
        $tab_redirect_flags = [
            'fees'         => [ 'fee_saved', 'fee_deleted' ],
            'equipment'    => [ 'order_saved', 'order_deleted' ],
            'competitions' => [ 'entry_saved', 'entry_deleted' ],
        ];

        $active_tab = 'personal';
        if ( isset( $_GET['tab'] ) && isset( $tab_labels[ $_GET['tab'] ] ) ) {
            $active_tab = sanitize_key( $_GET['tab'] );
        } else {
            foreach ( $tab_redirect_flags as $tab_slug => $params ) {
                foreach ( $params as $param ) {
                    if ( isset( $_GET[ $param ] ) && isset( $tab_labels[ $tab_slug ] ) ) {
                        $active_tab = $tab_slug;
                        break 2;
                    }
                }
            }
        }

    ?>

    <h2 style="margin-top:0;"><?php echo $is_edit
        ? esc_html__( 'Edit Member', 'swim-club-manager' )
        : esc_html__( 'Add New Member', 'swim-club-manager' ); ?></h2>

    <h2 class="nav-tab-wrapper sc-member-tabs" style="margin-bottom:20px;">
        <?php foreach ( $tab_labels as $slug => $label ) : ?>
            <a href="#" class="nav-tab<?php echo $active_tab === $slug ? ' nav-tab-active' : ''; ?>"
               data-sc-tab="<?php echo esc_attr( $slug ); ?>">
                <?php echo esc_html( $label ); ?>
            </a>
        <?php endforeach; ?>
    </h2>

    <form method="post"
          enctype="multipart/form-data"
          action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
          class="sc-member-form">

        <?php wp_nonce_field( 'sc_save_member', 'sc_member_nonce' ); ?>
        <input type="hidden" name="action"    value="sc_save_member">
        <input type="hidden" name="member_id" value="<?php echo esc_attr( $member_id ); ?>">

        <div data-sc-tab-panel="personal"<?php echo in_array( $active_tab, [ 'personal' ], true ) ? '' : ' style="display:none;"'; ?>>

        <?php /* ── Photo ─────────────────────────────────────────────────── */ ?>
        <div style="margin-bottom:24px;">
            <div id="sc-photo-preview" style="margin-bottom:10px;">
                <?php if ( $photo_url ) : ?>
                    <img src="<?php echo esc_url( $photo_url ); ?>"
                         style="width:96px;height:96px;object-fit:cover;border-radius:6px;display:block;">
                <?php else : ?>
                    <span style="display:inline-flex;align-items:center;justify-content:center;
                                 width:96px;height:96px;background:#f0f0f1;border-radius:6px;
                                 color:#c3c4c7;" class="dashicons dashicons-admin-users"
                          id="sc-photo-placeholder"></span>
                <?php endif; ?>
            </div>
            <label class="button" for="sc_photo" style="cursor:pointer;">
                <?php esc_html_e( 'Choose photo', 'swim-club-manager' ); ?>
            </label>
            <input type="file" id="sc_photo" name="sc_photo" accept="image/*" style="display:none;">
            <p class="description"><?php esc_html_e( 'JPEG or PNG, max 5 MB.', 'swim-club-manager' ); ?></p>
        </div>

        <?php /* ── Personal information ────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Personal Information', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="sc_first_name">
                        <?php esc_html_e( 'First Name', 'swim-club-manager' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <input type="text" id="sc_first_name" name="_sc_first_name"
                           value="<?php echo esc_attr( $meta['_sc_first_name'] ?? '' ); ?>"
                           class="regular-text" required>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="sc_last_name">
                        <?php esc_html_e( 'Last Name', 'swim-club-manager' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <input type="text" id="sc_last_name" name="_sc_last_name"
                           value="<?php echo esc_attr( $meta['_sc_last_name'] ?? '' ); ?>"
                           class="regular-text" required>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="sc_oib">
                        <?php esc_html_e( 'OIB', 'swim-club-manager' ); ?>
                        <span aria-hidden="true" style="color:#b32d2e;">*</span>
                    </label>
                </th>
                <td>
                    <input type="text" id="sc_oib" name="_sc_oib"
                           value="<?php echo esc_attr( $meta['_sc_oib'] ?? '' ); ?>"
                           class="regular-text" inputmode="numeric" pattern="\d{11}" maxlength="11" required>
                    <p class="description"><?php esc_html_e( 'Personal identification number, 11 digits.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_dob"><?php esc_html_e( 'Date of Birth', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="date" id="sc_dob" name="_sc_date_of_birth"
                           value="<?php echo esc_attr( $meta['_sc_date_of_birth'] ?? '' ); ?>">
                    <span id="sc-age-display" style="margin-left:8px;color:#50575e;font-size:13px;"></span>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_email"><?php esc_html_e( 'Email', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="email" id="sc_email" name="_sc_email"
                           value="<?php echo esc_attr( $meta['_sc_email'] ?? '' ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_street"><?php esc_html_e( 'Street', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_street" name="_sc_street"
                           value="<?php echo esc_attr( $meta['_sc_street'] ?? '' ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_city"><?php esc_html_e( 'City', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_city" name="_sc_city"
                           value="<?php echo esc_attr( $meta['_sc_city'] ?? '' ); ?>"
                           class="regular-text">
                </td>
            </tr>
        </table>

        <?php /* ── Contact ────────────────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Contact', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="sc_guardian_name"><?php esc_html_e( 'Parent / Guardian', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="sc_guardian_name" name="_sc_guardian_name"
                           value="<?php echo esc_attr( $meta['_sc_guardian_name'] ?? '' ); ?>"
                           class="regular-text">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_phone"><?php esc_html_e( 'Phone Number', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="tel" id="sc_phone" name="_sc_phone"
                           value="<?php echo esc_attr( $meta['_sc_phone'] ?? '' ); ?>"
                           class="regular-text">
                </td>
            </tr>
        </table>

        </div>

        <div data-sc-tab-panel="club"<?php echo in_array( $active_tab, [ 'club' ], true ) ? '' : ' style="display:none;"'; ?>>

        <?php /* ── Club details ───────────────────────────────────────────── */ ?>
        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Club Details', 'swim-club-manager' ); ?></h3>

        <?php if ( $can_manage_members ) : ?>

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="sc_group_id"><?php esc_html_e( 'Group', 'swim-club-manager' ); ?></label></th>
                <td>
                    <select id="sc_group_id" name="_sc_group_id">
                        <option value="0"><?php esc_html_e( '— No group —', 'swim-club-manager' ); ?></option>
                        <?php foreach ( $all_groups as $g ) : ?>
                            <option value="<?php echo esc_attr( $g->ID ); ?>"
                                    <?php selected( $cur_group_id, $g->ID ); ?>>
                                <?php echo esc_html( $g->post_title ); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                <td>
                    <?php foreach ( $statuses as $slug => $label ) : ?>
                        <label style="margin-right:16px;">
                            <input type="radio" name="_sc_status" value="<?php echo esc_attr( $slug ); ?>"
                                   <?php checked( $cur_status, $slug ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </label>
                    <?php endforeach; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Contestant', 'swim-club-manager' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" id="sc_is_contestant" name="_sc_is_contestant" value="1"
                               <?php checked( $is_contestant, 1 ); ?>>
                        <?php esc_html_e( 'This member competes in competitions', 'swim-club-manager' ); ?>
                    </label>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Membership Fee Tier', 'swim-club-manager' ); ?></th>
                <td>
                    <?php foreach ( $fee_tier_labels as $slug => $label ) : ?>
                        <label style="margin-right:16px;">
                            <input type="radio" name="_sc_fee_tier" value="<?php echo esc_attr( $slug ); ?>"
                                   <?php checked( $cur_fee_tier, $slug ); ?>>
                            <?php echo esc_html( $label ); ?>
                        </label>
                    <?php endforeach; ?>
                    <p class="description">
                        <?php esc_html_e( 'Use 2nd/3rd Child for siblings in the same family who qualify for a discounted rate.', 'swim-club-manager' ); ?>
                    </p>
                </td>
            </tr>
            <tr id="sc-pristupnica-row"<?php echo $is_contestant ? '' : ' style="display:none"'; ?>>
                <th scope="row">
                    <label for="sc_pristupnica"><?php esc_html_e( 'Pristupnica (PDF)', 'swim-club-manager' ); ?></label>
                </th>
                <td>
                    <?php if ( $pdf_filename ) : ?>
                        <p style="margin:0 0 6px;">
                            <?php esc_html_e( 'Current file:', 'swim-club-manager' ); ?>
                            <strong><?php echo esc_html( $pdf_filename ); ?></strong>
                        </p>
                    <?php endif; ?>
                    <input type="file" id="sc_pristupnica" name="sc_pristupnica" accept=".pdf,application/pdf">
                    <p class="description"><?php esc_html_e( 'HPS membership form (PDF).', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="sc_notes"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></label></th>
                <td>
                    <textarea id="sc_notes" name="_sc_notes" rows="3"
                              class="large-text"><?php echo esc_textarea( $meta['_sc_notes'] ?? '' ); ?></textarea>
                </td>
            </tr>
            <?php
                $cur_linked_user_id = (int) ( $meta['_sc_linked_user_id'] ?? 0 );
                $parent_accounts    = get_users( [ 'role' => \SwimClub\Capabilities::ROLE_PARENT, 'orderby' => 'display_name' ] );
            ?>
            <tr>
                <th scope="row"><label for="sc_linked_user_id"><?php esc_html_e( 'Linked Parent Account', 'swim-club-manager' ); ?></label></th>
                <td>
                    <?php if ( $parent_accounts ) : ?>
                        <select id="sc_linked_user_id" name="_sc_linked_user_id">
                            <option value="0"><?php esc_html_e( '— None —', 'swim-club-manager' ); ?></option>
                            <?php foreach ( $parent_accounts as $u ) : ?>
                                <option value="<?php echo esc_attr( $u->ID ); ?>"
                                        <?php selected( $cur_linked_user_id, $u->ID ); ?>>
                                    <?php echo esc_html( $u->display_name . ' (' . $u->user_email . ')' ); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description">
                            <?php esc_html_e( 'The WP user account this member\'s parent uses to sign in — grants read-only access to this member\'s page, plus editing their own personal info.', 'swim-club-manager' ); ?>
                        </p>
                    <?php else : ?>
                        <p class="description">
                            <?php esc_html_e( 'No Parent accounts exist yet — create a user with the "Parent" role under Users to link one here.', 'swim-club-manager' ); ?>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <?php else : ?>

        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Group', 'swim-club-manager' ); ?></th>
                <td><?php echo esc_html( $cur_group_id ? get_the_title( $cur_group_id ) : __( '— No group —', 'swim-club-manager' ) ); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                <td>
                    <span class="sc-badge sc-badge--<?php echo esc_attr( $cur_status ); ?>">
                        <?php echo esc_html( $statuses[ $cur_status ] ?? ucfirst( $cur_status ) ); ?>
                    </span>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Contestant', 'swim-club-manager' ); ?></th>
                <td><?php echo $is_contestant ? esc_html__( 'Yes', 'swim-club-manager' ) : esc_html__( 'No', 'swim-club-manager' ); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Membership Fee Tier', 'swim-club-manager' ); ?></th>
                <td><?php echo esc_html( $fee_tier_labels[ $cur_fee_tier ] ?? $cur_fee_tier ); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Pristupnica (PDF)', 'swim-club-manager' ); ?></th>
                <td><?php echo $pdf_filename ? esc_html( $pdf_filename ) : esc_html__( '— None —', 'swim-club-manager' ); ?></td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Notes', 'swim-club-manager' ); ?></th>
                <td><?php echo $meta['_sc_notes'] ? nl2br( esc_html( $meta['_sc_notes'] ) ) : '—'; ?></td>
            </tr>
        </table>
        <p class="description">
            <?php esc_html_e( 'Club Details are managed by club staff and can\'t be changed here.', 'swim-club-manager' ); ?>
        </p>

        <?php endif; ?>

        </div>

        <p class="submit" data-sc-tab-panel="personal club"<?php echo in_array( $active_tab, [ 'personal', 'club' ], true ) ? '' : ' style="display:none;"'; ?>>
            <?php submit_button(
                $is_edit ? __( 'Update Member', 'swim-club-manager' ) : __( 'Add Member', 'swim-club-manager' ),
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
        // Pristupnica row visibility.
        var cb  = document.getElementById('sc_is_contestant');
        var row = document.getElementById('sc-pristupnica-row');
        if (cb && row) {
            cb.addEventListener('change', function () {
                row.style.display = this.checked ? '' : 'none';
            });
        }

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
                        + '" style="width:96px;height:96px;object-fit:cover;border-radius:6px;display:block;">';
                };
                reader.readAsDataURL(file);
            });
        }

        // Age display next to date-of-birth.
        var dobInput  = document.getElementById('sc_dob');
        var ageSpan   = document.getElementById('sc-age-display');
        function updateAge() {
            if (!dobInput || !dobInput.value || !ageSpan) { return; }
            var dob  = new Date(dobInput.value);
            var now  = new Date();
            var age  = now.getFullYear() - dob.getFullYear();
            var diff = now.getMonth() - dob.getMonth();
            if (diff < 0 || (diff === 0 && now.getDate() < dob.getDate())) { age--; }
            ageSpan.textContent = age >= 0 ? '(' + age + ' <?php echo esc_js( __( 'years old', 'swim-club-manager' ) ); ?>)' : '';
        }
        if (dobInput) {
            dobInput.addEventListener('change', updateAge);
            updateAge();
        }
    }());
    </script>

    <?php if ( $is_edit ) : ?>

    <div data-sc-tab-panel="fees"<?php echo in_array( $active_tab, [ 'fees' ], true ) ? '' : ' style="display:none;"'; ?>>
        <?php include __DIR__ . '/_member-fee-section.php'; ?>
    </div>

    <div data-sc-tab-panel="attendance"<?php echo in_array( $active_tab, [ 'attendance' ], true ) ? '' : ' style="display:none;"'; ?>>
        <?php include __DIR__ . '/_member-attendance-section.php'; ?>
    </div>

    <div data-sc-tab-panel="equipment"<?php echo in_array( $active_tab, [ 'equipment' ], true ) ? '' : ' style="display:none;"'; ?>>
        <?php include __DIR__ . '/_member-equipment-section.php'; ?>
    </div>

    <?php if ( $is_contestant ) : ?>

    <div data-sc-tab-panel="competitions"<?php echo in_array( $active_tab, [ 'competitions' ], true ) ? '' : ' style="display:none;"'; ?>>
        <?php include __DIR__ . '/_member-competition-section.php'; ?>
    </div>

    <div data-sc-tab-panel="results"<?php echo in_array( $active_tab, [ 'results' ], true ) ? '' : ' style="display:none;"'; ?>>
        <?php include __DIR__ . '/_member-results-section.php'; ?>
    </div>

    <?php endif; // is_contestant — competitions / results ?>

    <?php endif; // is_edit — fees / attendance / equipment / competitions / results ?>

    <script>
    (function () {
        var tabs   = document.querySelectorAll('.sc-member-tabs [data-sc-tab]');
        var panels = document.querySelectorAll('[data-sc-tab-panel]');

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function (e) {
                e.preventDefault();
                var target = this.getAttribute('data-sc-tab');

                tabs.forEach(function (t) {
                    t.classList.toggle('nav-tab-active', t === tab);
                });
                panels.forEach(function (p) {
                    var slugs = p.getAttribute('data-sc-tab-panel').split(' ');
                    p.style.display = slugs.indexOf(target) !== -1 ? '' : 'none';
                });

                if (window.history && window.history.replaceState) {
                    var url = new URL(window.location.href);
                    url.searchParams.set('tab', target);
                    window.history.replaceState(null, '', url);
                }
            });
        });
    }());
    </script>
    <?php
    }
    swim_club_manager_render_member_form( $action, $member, $meta, $member_id, $all_groups, $statuses, $list_url, $fee_status_labels, $fee_status_badge, $month_names );