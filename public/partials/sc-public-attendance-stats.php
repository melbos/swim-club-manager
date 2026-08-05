<?php
/**
 * Public attendance stats — [sc_attendance_stats] shortcode output.
 *
 * Expects $rate (float, 0-100) and $member_id (int) in scope from
 * Shortcodes::attendance_stats().
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

$rate    = max( 0.0, min( 100.0, (float) $rate ) );
$season  = get_option( 'sc_active_season', '' );
$bar_color = $rate >= 80 ? '#28a745' : ( $rate >= 50 ? '#ffc107' : '#dc3545' );
?>
<div class="sc-attendance-stats">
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