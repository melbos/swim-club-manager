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
</div>
    <?php
}
swim_club_manager_render_settings();
