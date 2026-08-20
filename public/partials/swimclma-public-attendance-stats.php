<?php
/**
 * Public attendance stats — [swimclma_attendance_stats] shortcode output.
 *
 * Expects $rate (float, 0-100) in scope from Shortcodes::attendance_stats().
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff. $rate is passed in
 * explicitly since a function's scope doesn't automatically inherit the
 * including method's local variables the way top-level script code would.
 *
 * @param float $rate
 */
function swim_club_manager_render_attendance_stats( float $rate ): void {

$rate    = max( 0.0, min( 100.0, $rate ) );
$season  = get_option( 'swimclma_active_season', '' );
$bar_color = $rate >= 80 ? '#28a745' : ( $rate >= 50 ? '#ffc107' : '#dc3545' );
?>
<div class="swimclma-attendance-stats">
    <div class="sc-as-header">
        <span class="sc-as-label"><?php esc_html_e( 'Attendance Rate', 'swim-club-manager' ); ?></span>
        <?php if ( $season ) : ?>
            <span class="sc-as-season"><?php echo esc_html( $season ); ?></span>
        <?php endif; ?>
    </div>
    <div class="sc-as-bar">
        <div class="sc-as-bar__fill" style="width:<?php echo esc_attr( $rate ); ?>%;background:<?php echo esc_attr( $bar_color ); ?>;"></div>
    </div>
    <p class="sc-as-value"><?php echo esc_html( number_format_i18n( $rate, 1 ) ); ?>%</p>
</div>
<?php
}
swim_club_manager_render_attendance_stats( $rate );