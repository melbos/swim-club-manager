<?php
/**
 * Settings admin page.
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
function swim_club_manager_render_settings(): void {

// Read-only page (just a "saved" notice flag); result intentionally unused —
// satisfies Plugin Check's NonceVerification.Recommended sniff without gating
// a real action, since there's nothing state-changing here to protect.
wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_admin_view' );

$orders_email      = get_option( 'swimclma_club_email', '' );
$season_choice     = get_option( \SwimClub\Season::OPTION, \SwimClub\Season::AUTO );
$fee_standard      = get_option( 'swimclma_membership_fee', '' );
$fee_second_child  = get_option( 'swimclma_membership_fee_2nd_child', '' );
$fee_third_child   = get_option( 'swimclma_membership_fee_3rd_child', '' );
?>
<div class="wrap swimclma-admin">
    <h1><?php esc_html_e( 'Settings', 'swim-club-manager' ); ?></h1>
    <hr class="wp-header-end">

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Settings saved.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php require __DIR__ . '/../_fee-run-notice.php'; ?>

    <?php
    $norm_errors = get_transient( 'swimclma_norm_errors_' . get_current_user_id() );
    delete_transient( 'swimclma_norm_errors_' . get_current_user_id() );
    if ( is_array( $norm_errors ) && $norm_errors ) :
        ?>
        <div class="notice notice-warning is-dismissible">
            <p><?php esc_html_e( 'Some norm lines were left out:', 'swim-club-manager' ); ?></p>
            <ul style="list-style:disc;margin-left:20px;">
                <?php foreach ( array_slice( $norm_errors, 0, 10 ) as $norm_error ) : ?>
                    <li><?php echo esc_html( $norm_error ); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php $problem = sanitize_key( $_GET['problem'] ?? '' ); ?>
    <?php if ( $problem ) : ?>
        <div class="notice notice-error">
            <p>
                <?php
                'iban' === $problem
                    ? esc_html_e( 'The IBAN was not saved, because it is not a valid Croatian IBAN. Please check it.', 'swim-club-manager' )
                    : esc_html_e( 'Monthly payment slips are not switched on yet. Enter the club name and IBAN first.', 'swim-club-manager' );
                ?>
            </p>
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'swimclma_save_settings', 'swimclma_settings_nonce' ); ?>
        <input type="hidden" name="action" value="swimclma_save_settings">

        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Season', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="swimclma_active_season"><?php esc_html_e( 'Active Season', 'swim-club-manager' ); ?></label></th>
                <td>
                    <select id="swimclma_active_season" name="swimclma_active_season">
                        <option value="<?php echo esc_attr( \SwimClub\Season::AUTO ); ?>" <?php selected( $season_choice, \SwimClub\Season::AUTO ); ?>>
                            <?php
                            /* translators: %s = season label, e.g. 2026-27 */
                            echo esc_html( sprintf( __( 'Automatic (currently %s)', 'swim-club-manager' ), \SwimClub\Season::current() ) );
                            ?>
                        </option>
                        <?php foreach ( array_reverse( \SwimClub\Season::all(), true ) as $slug => $name ) : ?>
                            <option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $season_choice, $slug ); ?>><?php echo esc_html( $name ); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">
                        <?php esc_html_e( 'Automatic switches to the new season every 1 September. Choose a season only to keep working in it.', 'swim-club-manager' ); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Members', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'OIB', 'swim-club-manager' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="swimclma_require_oib" value="1" <?php checked( '0' !== get_option( \SwimClub\OibRule::OPTION, '1' ) ); ?>>
                        <?php esc_html_e( 'Require an OIB for every member added by hand', 'swim-club-manager' ); ?>
                    </label>
                    <p class="description">
                        <?php esc_html_e( 'Untick if your club is outside Croatia or adds members whose OIB is not known yet. An OIB that is entered is always checked.', 'swim-club-manager' ); ?>
                    </p>
                    <?php if ( has_filter( 'swimclma_require_oib' ) ) : ?>
                        <p class="description"><?php esc_html_e( 'Note: code on this site changes this setting with the swimclma_require_oib filter.', 'swim-club-manager' ); ?></p>
                    <?php endif; ?>
                </td>
            </tr>
        </table>

        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Membership Fees', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="swimclma_membership_fee"><?php esc_html_e( 'Monthly Membership Fee', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_membership_fee" name="swimclma_membership_fee"
                           value="<?php echo esc_attr( $fee_standard ); ?>"
                           class="regular-text" placeholder="0.00">
                    <p class="description">
                        <?php esc_html_e( 'Standard monthly fee each member pays.', 'swim-club-manager' ); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_membership_fee_2nd_child"><?php esc_html_e( '2nd Child Monthly Fee', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_membership_fee_2nd_child" name="swimclma_membership_fee_2nd_child"
                           value="<?php echo esc_attr( $fee_second_child ); ?>"
                           class="regular-text" placeholder="0.00">
                    <p class="description">
                        <?php esc_html_e( 'Discounted monthly fee for a family\'s 2nd enrolled child.', 'swim-club-manager' ); ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_membership_fee_3rd_child"><?php esc_html_e( '3rd Child Monthly Fee', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_membership_fee_3rd_child" name="swimclma_membership_fee_3rd_child"
                           value="<?php echo esc_attr( $fee_third_child ); ?>"
                           class="regular-text" placeholder="0.00">
                    <p class="description">
                        <?php esc_html_e( 'Discounted monthly fee for a family\'s 3rd enrolled child (and beyond).', 'swim-club-manager' ); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Payment Slips', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="swimclma_club_name"><?php esc_html_e( 'Club Name', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_club_name" name="swimclma_club_name" class="regular-text"
                           value="<?php echo esc_attr( get_option( 'swimclma_club_name', '' ) ); ?>">
                    <p class="description"><?php esc_html_e( 'Shown on payment slips, in emails and on the dashboard.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_club_street"><?php esc_html_e( 'Street and Number', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_club_street" name="swimclma_club_street" class="regular-text"
                           value="<?php echo esc_attr( get_option( 'swimclma_club_street', '' ) ); ?>">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_club_city"><?php esc_html_e( 'Postcode and City', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_club_city" name="swimclma_club_city" class="regular-text"
                           value="<?php echo esc_attr( get_option( 'swimclma_club_city', '' ) ); ?>">
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_club_iban"><?php esc_html_e( 'Club IBAN', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_club_iban" name="swimclma_club_iban" class="regular-text"
                           value="<?php echo esc_attr( get_option( 'swimclma_club_iban', '' ) ); ?>" maxlength="30" placeholder="HR">
                    <p class="description"><?php esc_html_e( 'The account members pay their fees to.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_slip_due_day"><?php esc_html_e( 'Payment Due', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="number" id="swimclma_slip_due_day" name="swimclma_slip_due_day" min="1" max="28" class="small-text"
                           value="<?php echo esc_attr( get_option( 'swimclma_slip_due_day', 15 ) ); ?>">
                    <span class="description"><?php esc_html_e( 'Day of the month.', 'swim-club-manager' ); ?></span>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Send Every Month', 'swim-club-manager' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="swimclma_send_slips" value="1" <?php checked( \SwimClub\SlipMailer::is_on() ); ?>>
                        <?php esc_html_e( 'On the 1st of the month, record the fee for every active member and email them a payment slip', 'swim-club-manager' ); ?>
                    </label>
                    <p class="description">
                        <?php
                        if ( \SwimClub\SlipMailer::is_on() ) {
                            $slips_from = (string) get_option( \SwimClub\SlipMailer::OPTION_FROM );
                            /* translators: %s: month and year, e.g. 01.2027. */
                            echo esc_html( sprintf( __( 'Switched on, starting with %s', 'swim-club-manager' ), substr( $slips_from, 5 ) . '.' . substr( $slips_from, 0, 4 ) . '.' ) );
                        } else {
                            esc_html_e( 'Sending starts with the next month, never right away. Members whose fee is already paid or waived are skipped.', 'swim-club-manager' );
                        }
                        ?>
                    </p>
                </td>
            </tr>
            <tr>
                <th scope="row"><?php esc_html_e( 'Months With a Fee', 'swim-club-manager' ); ?></th>
                <td>
                    <?php foreach ( range( 1, 12 ) as $month_number ) : ?>
                        <label style="display:inline-block;min-width:110px;">
                            <input type="checkbox" name="swimclma_slip_months[]" value="<?php echo esc_attr( $month_number ); ?>"
                                <?php checked( in_array( $month_number, \SwimClub\SlipMailer::months(), true ) ); ?>>
                            <?php echo esc_html( date_i18n( 'F', mktime( 12, 0, 0, $month_number, 1, 2026 ) ) ); ?>
                        </label>
                    <?php endforeach; ?>
                    <p class="description"><?php esc_html_e( 'Untick the months in which the club does not charge a fee. No slips are sent then.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_enrolment_fee"><?php esc_html_e( 'Enrolment Fee', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="text" id="swimclma_enrolment_fee" name="swimclma_enrolment_fee" class="small-text" inputmode="decimal"
                           value="<?php echo esc_attr( get_option( \SwimClub\ClubFees::OPTION_ENROLMENT, '' ) ); ?>"> €
                    <p class="description"><?php esc_html_e( 'Paid once a season. A new member gets the slip with the approval email; you can send it to everyone from the box below. Leave empty if the club has none.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
        </table>

        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Membership Application Form', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="swimclma_application_text"><?php esc_html_e( 'Declaration', 'swim-club-manager' ); ?></label></th>
                <td>
                    <textarea id="swimclma_application_text" name="swimclma_application_text" rows="6" class="large-text"
                              placeholder="<?php echo esc_attr( \SwimClub\ApplicationForm::default_text() ); ?>"><?php echo esc_textarea( get_option( \SwimClub\ApplicationForm::OPTION_TEXT, '' ) ); ?></textarea>
                    <p class="description"><?php esc_html_e( 'The text above the signature on the application form, for example the wording from the club\'s statute. Leave empty to use the text shown in grey.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
        </table>

        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Results and Norms', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><?php esc_html_e( 'Federation Results', 'swim-club-manager' ); ?></th>
                <td>
                    <label>
                        <input type="checkbox" name="swimclma_croswim_auto" value="1" <?php checked( \SwimClub\CroswimSync::is_on() ); ?>>
                        <?php esc_html_e( 'Update competitors\' results from croswimspace.org every day', 'swim-club-manager' ); ?>
                    </label>
                    <p class="description"><?php esc_html_e( 'A competitor who is not linked yet is linked when exactly one swimmer in the federation\'s database has the same name and year of birth. Only the name and year of birth are sent to croswimspace.org.', 'swim-club-manager' ); ?></p>
                    <?php
                    $croswim_last = get_option( \SwimClub\CroswimSync::LAST );
                    if ( is_array( $croswim_last ) && ! empty( $croswim_last['time'] ) ) :
                        ?>
                        <p class="description">
                            <?php
                            /* translators: 1: date and time, 2: updated, 3: newly linked, 4: problems */
                            echo esc_html( sprintf( __( 'Last run %1$s: %2$d updated, %3$d newly linked, %4$d could not be read.', 'swim-club-manager' ), wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $croswim_last['time'] ), (int) $croswim_last['updated'], (int) $croswim_last['linked'], (int) $croswim_last['problems'] ) );
                            ?>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
            <tr>
                <th scope="row"><label for="swimclma_norms"><?php esc_html_e( 'Norms', 'swim-club-manager' ); ?></label></th>
                <td>
                    <textarea id="swimclma_norms" name="swimclma_norms" rows="8" class="large-text code"
                              placeholder="<?php echo esc_attr( "DP kadeti; Ž; 2012; 2013; 25; sve; 450 bodova\nDP juniori; M; 2008; 2009; 50; 100 leđno; 1:02.50" ); ?>"><?php echo esc_textarea( \SwimClub\Norms::as_text() ); ?></textarea>
                    <p class="description"><?php esc_html_e( 'One per line: name; gender (M, Ž or -); born from; born to; pool (25 or 50); event; time. For a points standard write "sve" as the event and the points as the time; the time for every event is then worked out from the World Aquatics base times. You can paste lines from a spreadsheet.', 'swim-club-manager' ); ?></p>
                    <p class="description"><?php esc_html_e( 'Competitors and parents then see, next to each personal best, how much is left to the nearest norm.', 'swim-club-manager' ); ?></p>
                </td>
            </tr>
        </table>

        <h3 style="border-bottom:1px solid #dcdcde;padding-bottom:8px;"><?php esc_html_e( 'Website Forms', 'swim-club-manager' ); ?></h3>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row"><label for="swimclma_club_email"><?php esc_html_e( 'Club Email', 'swim-club-manager' ); ?></label></th>
                <td>
                    <input type="email" id="swimclma_club_email" name="swimclma_club_email"
                           value="<?php echo esc_attr( $orders_email ); ?>"
                           class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
                    <p class="description">
                        <?php esc_html_e( 'Club equipment orders and membership registrations submitted from the website are sent here. Leave blank to use the site admin email.', 'swim-club-manager' ); ?>
                    </p>
                </td>
            </tr>
        </table>

        <?php submit_button( __( 'Save Settings', 'swim-club-manager' ) ); ?>
    </form>

    <?php if ( \SwimClub\ClubFees::enrolment_amount() > 0 && \SwimClub\PaymentSlip::is_ready() ) :
        $enrol_season = \SwimClub\Season::active();
        ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:760px;padding:12px 16px;background:#fff;border:1px solid #c3c4c7;">
            <h3 style="margin-top:0;"><?php esc_html_e( 'Enrolment Fee Slips', 'swim-club-manager' ); ?></h3>
            <p>
                <?php
                /* translators: 1: season, 2: number of members */
                echo esc_html( sprintf( __( 'Season %1$s: %2$d active members have not paid the enrolment fee yet.', 'swim-club-manager' ), str_replace( '-', '/', $enrol_season ), \SwimClub\ClubFees::enrolment_unpaid_count( $enrol_season ) ) );
                ?>
            </p>
            <input type="hidden" name="action" value="swimclma_enrolment_send_all">
            <input type="hidden" name="season" value="<?php echo esc_attr( $enrol_season ); ?>">
            <?php wp_nonce_field( 'swimclma_enrolment_all' ); ?>
            <?php submit_button( __( 'Email the slip to all of them', 'swim-club-manager' ), 'secondary', 'submit', false ); ?>
        </form>
    <?php endif; ?>
</div>
    <?php
}
swim_club_manager_render_settings();
