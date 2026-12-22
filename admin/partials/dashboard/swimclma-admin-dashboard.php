<?php
/**
 * Dashboard — plugin intro and overview.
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
function swim_club_manager_render_dashboard(): void {

// ── Stats ─────────────────────────────────────────────────────────────────────

$total_members  = (int) wp_count_posts( 'swimclma_member' )->publish;
$total_groups   = (int) wp_count_posts( 'swimclma_group' )->publish;
$active_season  = \SwimClub\Season::active();
$club_name      = get_option( 'swimclma_club_name', '' );

$active_members = count( get_posts( [
    'post_type'      => 'swimclma_member',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'meta_query'     => [ [ 'key' => '_swimclma_status', 'value' => 'active' ] ],
    'fields'         => 'ids',
] ) );

// Today's groups — match day abbreviation against _swimclma_days meta.
$today_slug   = strtolower( wp_date( 'D' ) ); // mon, tue, …
$today_groups = get_posts( [
    'post_type'      => 'swimclma_group',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'meta_value',
    'meta_key'       => '_swimclma_time_start',
    'order'          => 'ASC',
    'meta_query'     => [ [
        'key'     => '_swimclma_days',
        'value'   => $today_slug,
        'compare' => 'LIKE',
    ] ],
] );

// Setup checklist state.
$has_groups    = $total_groups > 0;
$has_members   = $total_members > 0;
$has_attended  = false;
if ( $has_groups && $has_members ) {
    $has_attended = \SwimClub\DB\Attendance::has_any();
}
?>

<div class="wrap swimclma-admin sc-dash">

    <?php /* ── HERO ──────────────────────────────────────────────────────── */ ?>
    <div class="sc-dash__hero">
        <div class="sc-dash__hero-icon">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -64 640 640" width="48" height="48" aria-hidden="true">
                <path fill="#fff" d="M189.61 310.58c3.54 3.26 15.27 9.42 34.39 9.42s30.86-6.16 34.39-9.42c16.02-14.77 34.5-22.58 53.46-22.58h16.3c18.96 0 37.45 7.81 53.46 22.58 3.54 3.26 15.27 9.42 34.39 9.42s30.86-6.16 34.39-9.42c14.86-13.71 31.88-21.12 49.39-22.16l-112.84-80.6 18-12.86c3.64-2.58 8.28-3.52 12.62-2.61l100.35 21.53c25.91 5.53 51.44-10.97 57-36.88 5.55-25.92-10.95-51.44-36.88-57L437.68 98.47c-30.73-6.58-63.02.12-88.56 18.38l-80.02 57.17c-10.38 7.39-19.36 16.44-26.72 26.94L173.75 299c5.47 3.23 10.82 6.93 15.86 11.58zM624 352h-16c-26.04 0-45.8-8.42-56.09-17.9-8.9-8.21-19.66-14.1-31.77-14.1h-16.3c-12.11 0-22.87 5.89-31.77 14.1C461.8 343.58 442.04 352 416 352s-45.8-8.42-56.09-17.9c-8.9-8.21-19.66-14.1-31.77-14.1h-16.3c-12.11 0-22.87 5.89-31.77 14.1C269.8 343.58 250.04 352 224 352s-45.8-8.42-56.09-17.9c-8.9-8.21-19.66-14.1-31.77-14.1h-16.3c-12.11 0-22.87 5.89-31.77 14.1C77.8 343.58 58.04 352 32 352H16c-8.84 0-16 7.16-16 16v32c0 8.84 7.16 16 16 16h16c38.62 0 72.72-12.19 96-31.84 23.28 19.66 57.38 31.84 96 31.84s72.72-12.19 96-31.84c23.28 19.66 57.38 31.84 96 31.84s72.72-12.19 96-31.84c23.28 19.66 57.38 31.84 96 31.84h16c8.84 0 16-7.16 16-16v-32c0-8.84-7.16-16-16-16zM112 256c44.18 0 80-35.82 80-80s-35.82-80-80-80-80 35.82-80 80 35.82 80 80 80z"/>
            </svg>
        </div>
        <div class="sc-dash__hero-text">
            <h1>
                <?php if ( $club_name ) : ?>
                    <?php echo esc_html( $club_name ); ?>
                <?php else : ?>
                    <?php esc_html_e( 'Swim Club Manager', 'swim-club-manager' ); ?>
                <?php endif; ?>
            </h1>
            <p>
                <?php esc_html_e( 'Member management, training attendance, groups, competitions and club equipment — all in one place.', 'swim-club-manager' ); ?>
                <span class="sc-dash__season">
                    <?php printf(
                        /* translators: %s = season label */
                        esc_html__( 'Season %s', 'swim-club-manager' ),
                        esc_html( $active_season )
                    ); ?>
                </span>
            </p>
        </div>
    </div>

    <?php /* ── STAT CARDS ──────────────────────────────────────────────── */ ?>
    <div class="sc-dash__stats">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members' ) ); ?>" class="sc-dash__stat">
            <span class="sc-dash__stat-number"><?php echo esc_html( $total_members ); ?></span>
            <span class="sc-dash__stat-label"><?php esc_html_e( 'Total Members', 'swim-club-manager' ); ?></span>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members' ) ); ?>" class="sc-dash__stat">
            <span class="sc-dash__stat-number sc-dash__stat-number--green"><?php echo esc_html( $active_members ); ?></span>
            <span class="sc-dash__stat-label"><?php esc_html_e( 'Active Members', 'swim-club-manager' ); ?></span>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-groups' ) ); ?>" class="sc-dash__stat">
            <span class="sc-dash__stat-number"><?php echo esc_html( $total_groups ); ?></span>
            <span class="sc-dash__stat-label"><?php esc_html_e( 'Training Groups', 'swim-club-manager' ); ?></span>
        </a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-attendance' ) ); ?>" class="sc-dash__stat">
            <span class="sc-dash__stat-number"><?php echo esc_html( count( $today_groups ) ); ?></span>
            <span class="sc-dash__stat-label"><?php esc_html_e( "Today's Sessions", 'swim-club-manager' ); ?></span>
        </a>
    </div>

    <div class="sc-dash__body">

        <?php /* ── LEFT COLUMN ─────────────────────────────────────────── */ ?>
        <div class="sc-dash__col">

            <?php /* TODAY'S SESSIONS */ ?>
            <div class="sc-dash__box">
                <h2 class="sc-dash__box-title">
                    <?php esc_html_e( "Today's Sessions", 'swim-club-manager' ); ?>
                    <span class="sc-dash__box-date"><?php echo esc_html( wp_date( get_option( 'date_format' ) ) ); ?></span>
                </h2>

                <?php if ( empty( $today_groups ) ) : ?>
                    <p class="sc-dash__empty"><?php esc_html_e( 'No training groups scheduled for today.', 'swim-club-manager' ); ?></p>
                <?php else : ?>
                    <ul class="sc-dash__sessions">
                        <?php foreach ( $today_groups as $g ) :
                            $t_start      = get_post_meta( $g->ID, '_swimclma_time_start', true );
                            $t_end        = get_post_meta( $g->ID, '_swimclma_time_end',   true );
                            $trainer      = get_post_meta( $g->ID, '_swimclma_trainer',    true );
                            $location     = get_post_meta( $g->ID, '_swimclma_location',   true );
                            $member_count = count( get_posts( [
                                'post_type'      => 'swimclma_member',
                                'posts_per_page' => -1,
                                'post_status'    => 'publish',
                                'meta_query'     => [ [ 'key' => '_swimclma_group_id', 'value' => $g->ID, 'type' => 'NUMERIC' ] ],
                                'fields'         => 'ids',
                            ] ) );
                            $att_url = add_query_arg(
                                [ 'page' => 'swimclma-attendance', 'group_id' => $g->ID, 'date' => wp_date( 'Y-m-d' ) ],
                                admin_url( 'admin.php' )
                            );
                        ?>
                            <li class="sc-dash__session">
                                <div class="sc-dash__session-time">
                                    <?php if ( $t_start ) : ?>
                                        <?php echo esc_html( substr( $t_start, 0, 5 ) ); ?>
                                        <?php if ( $t_end ) : ?>
                                            <span>–<?php echo esc_html( substr( $t_end, 0, 5 ) ); ?></span>
                                        <?php endif; ?>
                                    <?php else : ?>
                                        <span class="sc-dash__muted">—</span>
                                    <?php endif; ?>
                                </div>
                                <div class="sc-dash__session-info">
                                    <strong><?php echo esc_html( $g->post_title ); ?></strong>
                                    <span class="sc-dash__session-meta">
                                        <?php if ( $location ) : ?>
                                            <span><?php echo esc_html( $location ); ?></span>
                                        <?php endif; ?>
                                        <?php if ( $trainer ) : ?>
                                            <span><?php echo esc_html( $trainer ); ?></span>
                                        <?php endif; ?>
                                        <span>
                                            <?php
                                            /* translators: %d: number of members in the training group */
                                            echo esc_html( sprintf( __( '%d members', 'swim-club-manager' ), $member_count ) );
                                            ?>
                                        </span>
                                    </span>
                                </div>
                                <a href="<?php echo esc_url( $att_url ); ?>" class="button button-small sc-dash__session-btn">
                                    <?php esc_html_e( 'Take attendance', 'swim-club-manager' ); ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <?php /* QUICK ACTIONS */ ?>
            <div class="sc-dash__box">
                <h2 class="sc-dash__box-title"><?php esc_html_e( 'Quick Actions', 'swim-club-manager' ); ?></h2>
                <div class="sc-dash__actions">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members&action=new' ) ); ?>" class="sc-dash__action">
                        <span class="dashicons dashicons-plus-alt2"></span>
                        <?php esc_html_e( 'Add Member', 'swim-club-manager' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-attendance' ) ); ?>" class="sc-dash__action">
                        <span class="dashicons dashicons-yes-alt"></span>
                        <?php esc_html_e( 'Record Attendance', 'swim-club-manager' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-groups&action=new' ) ); ?>" class="sc-dash__action">
                        <span class="dashicons dashicons-groups"></span>
                        <?php esc_html_e( 'Add Group', 'swim-club-manager' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members' ) ); ?>" class="sc-dash__action">
                        <span class="dashicons dashicons-list-view"></span>
                        <?php esc_html_e( 'All Members', 'swim-club-manager' ); ?>
                    </a>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-groups' ) ); ?>" class="sc-dash__action">
                        <span class="dashicons dashicons-calendar-alt"></span>
                        <?php esc_html_e( 'All Groups', 'swim-club-manager' ); ?>
                    </a>
                    <?php if ( current_user_can( 'manage_options' ) ) : // Settings are for the website administrator only. ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-settings' ) ); ?>" class="sc-dash__action">
                        <span class="dashicons dashicons-admin-settings"></span>
                        <?php esc_html_e( 'Settings', 'swim-club-manager' ); ?>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <?php /* ── RIGHT COLUMN ─────────────────────────────────────────── */ ?>
        <div class="sc-dash__col sc-dash__col--narrow">

            <?php /* SETUP CHECKLIST */ ?>
            <div class="sc-dash__box">
                <h2 class="sc-dash__box-title"><?php esc_html_e( 'Getting Started', 'swim-club-manager' ); ?></h2>
                <ul class="sc-dash__checklist">
                    <li class="sc-dash__check sc-dash__check--done">
                        <span class="sc-dash__check-icon dashicons dashicons-yes-alt"></span>
                        <span><?php esc_html_e( 'Plugin activated', 'swim-club-manager' ); ?></span>
                    </li>
                    <li class="sc-dash__check <?php echo $has_groups ? 'sc-dash__check--done' : ''; ?>">
                        <span class="sc-dash__check-icon dashicons <?php echo $has_groups ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>"></span>
                        <span>
                            <?php if ( $has_groups ) : ?>
                                <?php
                                /* translators: %d: number of training groups created */
                                echo esc_html( sprintf( __( '%d groups created', 'swim-club-manager' ), $total_groups ) );
                                ?>
                            <?php else : ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-groups&action=new' ) ); ?>">
                                    <?php esc_html_e( 'Create your first training group', 'swim-club-manager' ); ?>
                                </a>
                            <?php endif; ?>
                        </span>
                    </li>
                    <li class="sc-dash__check <?php echo $has_members ? 'sc-dash__check--done' : ''; ?>">
                        <span class="sc-dash__check-icon dashicons <?php echo $has_members ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>"></span>
                        <span>
                            <?php if ( $has_members ) : ?>
                                <?php
                                /* translators: %d: number of members added */
                                echo esc_html( sprintf( __( '%d members added', 'swim-club-manager' ), $total_members ) );
                                ?>
                            <?php else : ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members&action=new' ) ); ?>">
                                    <?php esc_html_e( 'Add your first member', 'swim-club-manager' ); ?>
                                </a>
                            <?php endif; ?>
                        </span>
                    </li>
                    <li class="sc-dash__check <?php echo $has_attended ? 'sc-dash__check--done' : ''; ?>">
                        <span class="sc-dash__check-icon dashicons <?php echo $has_attended ? 'dashicons-yes-alt' : 'dashicons-marker'; ?>"></span>
                        <span>
                            <?php if ( $has_attended ) : ?>
                                <?php esc_html_e( 'Attendance recorded', 'swim-club-manager' ); ?>
                            <?php else : ?>
                                <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-attendance' ) ); ?>">
                                    <?php esc_html_e( 'Record first attendance', 'swim-club-manager' ); ?>
                                </a>
                            <?php endif; ?>
                        </span>
                    </li>
                </ul>
            </div>

            <?php /* PLUGIN INFO */ ?>
            <div class="sc-dash__box sc-dash__box--info">
                <h2 class="sc-dash__box-title"><?php esc_html_e( 'About', 'swim-club-manager' ); ?></h2>
                <ul class="sc-dash__info-list">
                    <li>
                        <span><?php esc_html_e( 'Version', 'swim-club-manager' ); ?></span>
                        <strong><?php echo esc_html( SWIM_CLUB_MANAGER_VERSION ); ?></strong>
                    </li>
                    <li>
                        <span><?php esc_html_e( 'Active season', 'swim-club-manager' ); ?></span>
                        <strong><?php echo esc_html( $active_season ); ?></strong>
                    </li>
                    <li>
                        <span><?php esc_html_e( 'Members', 'swim-club-manager' ); ?></span>
                        <strong><?php echo esc_html( $total_members ); ?></strong>
                    </li>
                    <li>
                        <span><?php esc_html_e( 'Groups', 'swim-club-manager' ); ?></span>
                        <strong><?php echo esc_html( $total_groups ); ?></strong>
                    </li>
                </ul>
                <p style="margin-top:12px;">
                    <?php if ( current_user_can( 'manage_options' ) ) : // Settings are for the website administrator only. ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-settings' ) ); ?>" class="button button-secondary button-small">
                        <?php esc_html_e( 'Club Settings', 'swim-club-manager' ); ?>
                    </a>
                    <?php endif; ?>
                </p>
            </div>

            <?php /* SHORTCODES */ ?>
            <div class="sc-dash__box">
                <h2 class="sc-dash__box-title"><?php esc_html_e( 'Frontend Shortcodes', 'swim-club-manager' ); ?></h2>
                <p class="description" style="margin:0 0 10px;">
                    <?php esc_html_e( 'Paste these into any page or post to display club data on your website.', 'swim-club-manager' ); ?>
                </p>
                <ul class="sc-dash__shortcode-list">
                    <?php
                    $shortcodes = [
                        [
                            'code' => '[swimclma_groups_schedule group_id="123" season="2025-26"]',
                            'desc' => __( 'Training groups & weekly schedule (both attributes optional).', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_competition_calendar season="2025-26"]',
                            'desc' => __( 'Upcoming competitions for a season.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_equipment_catalog in_stock="1"]',
                            'desc' => __( 'Club equipment catalog. Logged-in parents order for their linked members; everyone else gets a link to ask by email.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_member_list]',
                            'desc' => __( 'Member list — visible to logged-in staff only.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_attendance_stats member_id="123"]',
                            'desc' => __( 'One member\'s attendance rate.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_member_results member_id="123"]',
                            'desc' => __( 'One member\'s personal-best times, grouped by pool length, year and discipline.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_competitors]',
                            'desc' => __( 'The club\'s competitors by group, each linking to their own page. Only swimmers whose family allows the public list are shown.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_swimmer_profile]',
                            'desc' => __( 'One competitor\'s page: personal bests with World Aquatics points and the gap to the norms, progress by season and recent competitions. Put it on its own page; the competitors list links to it.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_registration]',
                            'desc' => __( 'Membership registration form. New registrations appear in Members as Pending.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_parent_account]',
                            'desc' => __( 'The parent account: fees and payment slips, next training, attendance, competition answers and consents. Parents land here after signing in.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_contact_form]',
                            'desc' => __( 'Contact form. Messages go to the club email in Settings.', 'swim-club-manager' ),
                        ],
                        [
                            'code' => '[swimclma_event_form event="Mini marathon" options="400 m|1.5 km|3 km"]',
                            'desc' => __( 'Entry form for a club event. Entries go to the club email in Settings.', 'swim-club-manager' ),
                        ],
                    ];
                    ?>
                    <?php foreach ( $shortcodes as $sc ) : ?>
                        <li>
                            <code><?php echo esc_html( $sc['code'] ); ?></code>
                            <span><?php echo esc_html( $sc['desc'] ); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>

        </div>
    </div>

</div>
    <?php
}
swim_club_manager_render_dashboard();