<?php
/**
 * Public template for [swimclma_groups_schedule layout="week"]: the whole
 * club's week, one column per training day, sessions in time order.
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param array<\WP_Post> $groups
 */
function swim_club_manager_render_week( array $groups ): void {
    global $wp_locale;

    $week = [];
    foreach ( $groups as $group ) {
        foreach ( \SwimClub\PostTypes\Group::sessions( $group->ID ) as $day => $sessions ) {
            foreach ( $sessions as [ $start, $end ] ) {
                $week[ $day ][] = [ 'start' => $start, 'end' => $end, 'group' => $group->post_title, 'location' => (string) get_post_meta( $group->ID, '_swimclma_location', true ) ];
            }
        }
    }
    $index = [ 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 0 ];
    ?>
<div class="swimclma-week">
    <?php foreach ( $index as $day => $number ) :
        if ( empty( $week[ $day ] ) ) {
            continue;
        }
        usort( $week[ $day ], static fn( array $a, array $b ): int => strcmp( $a['start'], $b['start'] ) );
    ?>
        <section class="sc-week__day">
            <h3 class="sc-week__name"><?php echo esc_html( ucfirst( $wp_locale->get_weekday( $number ) ) ); ?></h3>
            <ul class="sc-week__list">
                <?php foreach ( $week[ $day ] as $slot ) : ?>
                    <li class="sc-week__slot">
                        <time class="sc-week__time"><?php echo esc_html( $slot['start'] ); ?></time>
                        <span class="sc-week__group"><?php echo esc_html( $slot['group'] ); ?></span>
                        <span class="screen-reader-text"><?php echo esc_html( '– ' . $slot['end'] . ( $slot['location'] ? ', ' . $slot['location'] : '' ) ); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
</div>
    <?php
}
