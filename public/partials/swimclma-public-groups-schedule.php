<?php
/**
 * Public groups & schedules — [swimclma_groups_schedule] shortcode output.
 *
 * Expects $groups (array<WP_Post>) in scope from
 * Shortcodes::groups_schedule().
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff. $groups is passed in
 * explicitly since a function's scope doesn't automatically inherit the
 * including method's local variables the way top-level script code would.
 *
 * @param array<\WP_Post> $groups
 */
function swim_club_manager_render_groups_schedule_public( array $groups ): void {

$days_map = [
    'mon' => __( 'Mon', 'swim-club-manager' ),
    'tue' => __( 'Tue', 'swim-club-manager' ),
    'wed' => __( 'Wed', 'swim-club-manager' ),
    'thu' => __( 'Thu', 'swim-club-manager' ),
    'fri' => __( 'Fri', 'swim-club-manager' ),
    'sat' => __( 'Sat', 'swim-club-manager' ),
    'sun' => __( 'Sun', 'swim-club-manager' ),
];
?>
<div class="swimclma-groups-schedule">

    <div class="sc-gs-grid">
        <?php foreach ( $groups as $group ) :
            $days_raw    = get_post_meta( $group->ID, '_swimclma_days',           true );
            $t_start     = get_post_meta( $group->ID, '_swimclma_time_start',     true );
            $t_end       = get_post_meta( $group->ID, '_swimclma_time_end',       true );
            $t_sat_start = get_post_meta( $group->ID, '_swimclma_time_sat_start', true );
            $t_sat_end   = get_post_meta( $group->ID, '_swimclma_time_sat_end',   true );
            $has_morning = (bool) get_post_meta( $group->ID, '_swimclma_has_morning',    true );
            $days_am_raw = get_post_meta( $group->ID, '_swimclma_days_am',              true );
            $t_am_start  = get_post_meta( $group->ID, '_swimclma_time_am_start',        true );
            $t_am_end    = get_post_meta( $group->ID, '_swimclma_time_am_end',          true );
            $t_am_pm_start = get_post_meta( $group->ID, '_swimclma_time_am_pm_start',   true );
            $t_am_pm_end   = get_post_meta( $group->ID, '_swimclma_time_am_pm_end',     true );
            $location    = get_post_meta( $group->ID, '_swimclma_location', true );
            $trainer     = get_post_meta( $group->ID, '_swimclma_trainer',  true );

            $active_days    = array_filter( explode( ',', $days_raw ) );
            $active_days_am = array_filter( explode( ',', $days_am_raw ) );

            // Build a per-weekday list of sessions — double-training days get an
            // AM slot plus their own (usually shorter) PM slot; other training days
            // get a single slot (Saturday uses its own time fields).
            $day_sessions = [];
            foreach ( $days_map as $slug => $label ) {
                $sessions = [];

                if ( $has_morning && in_array( $slug, $active_days_am, true ) ) {
                    if ( $t_am_start && $t_am_end ) {
                        $sessions[] = [ 'tag' => __( 'AM', 'swim-club-manager' ), 'time' => $t_am_start . '–' . $t_am_end ];
                    }
                    if ( $t_am_pm_start && $t_am_pm_end ) {
                        $sessions[] = [ 'tag' => __( 'PM', 'swim-club-manager' ), 'time' => $t_am_pm_start . '–' . $t_am_pm_end ];
                    }
                } elseif ( in_array( $slug, $active_days, true ) ) {
                    if ( 'sat' === $slug ) {
                        if ( $t_sat_start && $t_sat_end ) {
                            $sessions[] = [ 'tag' => '', 'time' => $t_sat_start . '–' . $t_sat_end ];
                        }
                    } elseif ( $t_start && $t_end ) {
                        $sessions[] = [ 'tag' => '', 'time' => $t_start . '–' . $t_end ];
                    }
                }

                $day_sessions[ $slug ] = $sessions;
            }
            $has_any_session = (bool) array_filter( $day_sessions );

            $programs = wp_get_post_terms( $group->ID, 'swimclma_program' );
            $program  = ! empty( $programs ) && ! is_wp_error( $programs ) ? $programs[0]->name : '';

            $members = \SwimClub\PostTypes\Member::active_by_group( $group->ID );
        ?>
        <div class="sc-gs-card">
            <h3 class="sc-gs-card__title"><?php echo esc_html( $group->post_title ); ?></h3>

            <?php if ( $program ) : ?>
                <span class="sc-gs-badge"><?php echo esc_html( $program ); ?></span>
            <?php endif; ?>

            <div class="sc-gs-card__schedule">
                <?php if ( $has_any_session ) : ?>
                    <table class="sc-gs-week">
                        <thead>
                            <tr>
                                <?php foreach ( $days_map as $label ) : ?>
                                    <th><?php echo esc_html( $label ); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <?php foreach ( $days_map as $slug => $label ) :
                                    $sessions = $day_sessions[ $slug ];
                                ?>
                                    <td>
                                        <?php if ( $sessions ) : ?>
                                            <?php foreach ( $sessions as $session ) : ?>
                                                <div class="sc-gs-week__slot">
                                                    <?php if ( $session['tag'] ) : ?>
                                                        <span class="sc-gs-tag"><?php echo esc_html( $session['tag'] ); ?></span>
                                                    <?php endif; ?>
                                                    <?php echo esc_html( $session['time'] ); ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php else : ?>
                                            <span class="sc-gs-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p class="sc-gs-row sc-gs-muted"><?php esc_html_e( 'Schedule not yet published.', 'swim-club-manager' ); ?></p>
                <?php endif; ?>
            </div>

            <?php if ( $location ) : ?>
                <p class="sc-gs-card__meta">
                    <span class="dashicons dashicons-location"></span> <?php echo esc_html( $location ); ?>
                </p>
            <?php endif; ?>

            <?php if ( $trainer ) : ?>
                <p class="sc-gs-card__meta">
                    <span class="dashicons dashicons-admin-users"></span> <?php echo esc_html( $trainer ); ?>
                </p>
            <?php endif; ?>

            <div class="sc-gs-card__members">
                <h4 class="sc-gs-card__members-title"><?php esc_html_e( 'Members', 'swim-club-manager' ); ?></h4>
                <?php if ( $members ) : ?>
                    <ul class="sc-gs-member-list">
                        <?php foreach ( $members as $m ) :
                            $first = get_post_meta( $m->ID, '_swimclma_first_name', true );
                            $last  = get_post_meta( $m->ID, '_swimclma_last_name',  true );
                            $dob   = get_post_meta( $m->ID, '_swimclma_date_of_birth', true );
                            $yob   = $dob ? substr( $dob, 0, 4 ) : '';
                            $full_name = trim( $first . ' ' . $last ) ?: $m->post_title;
                        ?>
                            <li>
                                <?php echo esc_html( $full_name ); ?>
                                <?php if ( $yob ) : ?>
                                    <span class="sc-gs-muted">(<?php echo esc_html( $yob ); ?>)</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else : ?>
                    <p class="sc-gs-muted" style="font-size:13px;margin:0;">
                        <?php esc_html_e( 'No active members in this group yet.', 'swim-club-manager' ); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

</div>
    <?php
}
swim_club_manager_render_groups_schedule_public( $groups );