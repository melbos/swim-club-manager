<?php
/**
 * Public template for [swimclma_competition_calendar layout="list"]: one row
 * per competition with a date box, the place and pool, and a status label.
 * A row opens to show the details. Optional filters (all, entries open, 25 m,
 * 50 m) work through the page address, and an iCalendar link adds the season
 * to a phone calendar.
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param array<\WP_Post>     $competitions In date order.
 * @param array<string,mixed> $atts         Shortcode attributes: limit, filters, ical, season.
 */
function swim_club_manager_render_competition_list( array $competitions, array $atts = [] ): void {
    global $wp_locale;

    $today = wp_date( 'Y-m-d' );
    $limit = absint( $atts['limit'] ?? 0 );
    $meta  = static fn( \WP_Post $c, string $key ): string => (string) get_post_meta( $c->ID, '_swimclma_' . $key, true );
    $types = [
        'local'         => __( 'Local', 'swim-club-manager' ),
        'regional'      => __( 'Regional', 'swim-club-manager' ),
        'national'      => __( 'National', 'swim-club-manager' ),
        'international' => __( 'International', 'swim-club-manager' ),
    ];
    $obligations = [
        'mandatory'   => __( 'Mandatory', 'swim-club-manager' ),
        'club_funded' => __( 'Mandatory — club co-funded', 'swim-club-manager' ),
    ];
    // Entries are open while there is still time to answer in the parent account.
    $open_until = wp_date( 'Y-m-d', strtotime( '+' . \SwimClub\ParentAccount::ANSWER_DAYS . ' days' ) );

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only filter.
    $filter  = ! empty( $atts['filters'] ) ? sanitize_key( wp_unslash( $_GET['swimclma_cal'] ?? '' ) ) : '';
    $filters = [
        ''     => __( 'All', 'swim-club-manager' ),
        'open' => __( 'Entries open', 'swim-club-manager' ),
        '25'   => __( '25 m', 'swim-club-manager' ),
        '50'   => __( '50 m', 'swim-club-manager' ),
    ];
    $filter = array_key_exists( $filter, $filters ) ? $filter : '';

    $upcoming = static fn( \WP_Post $c ): bool => max( $meta( $c, 'date_start' ), $meta( $c, 'date_end' ) ) >= $today;
    $shown    = array_values( array_filter( $competitions, static function ( \WP_Post $c ) use ( $filter, $meta, $open_until ): bool {
        if ( 'open' === $filter ) {
            return $meta( $c, 'date_start' ) >= $open_until;
        }
        if ( '25' === $filter || '50' === $filter ) {
            return $meta( $c, 'pool_length' ) === $filter;
        }
        return true;
    } ) );
    if ( $limit ) {
        $shown = array_slice( array_values( array_filter( $shown, $upcoming ) ), 0, $limit );
    }
    $page = (string) get_permalink();
    ?>
<div class="swimclma-competitions" id="swimclma-calendar">
    <?php if ( ! empty( $atts['filters'] ) ) : ?>
        <nav class="sc-cl-filters" aria-label="<?php esc_attr_e( 'Filter competitions', 'swim-club-manager' ); ?>">
            <?php foreach ( $filters as $key => $label ) : ?>
                <a class="sc-cl-filter<?php echo $key === $filter ? ' is-current' : ''; ?>" <?php echo $key === $filter ? 'aria-current="true"' : ''; ?>
                   href="<?php echo esc_url( ( '' === $key ? remove_query_arg( 'swimclma_cal', $page ) : add_query_arg( 'swimclma_cal', $key, $page ) ) . '#swimclma-calendar' ); ?>"><?php echo esc_html( $label ); ?></a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <?php if ( ! $shown ) : ?>
        <p class="sc-cl-empty"><?php esc_html_e( 'No competitions match this filter.', 'swim-club-manager' ); ?></p>
    <?php endif; ?>

    <ol class="swimclma-competition-list">
    <?php foreach ( $shown as $comp ) :
        $start = $meta( $comp, 'date_start' );
        $end   = $meta( $comp, 'date_end' ) ?: $start;
        $past  = $end && $end < $today;
        $open  = ! $past && $start >= $open_until;
        $cats  = wp_get_post_terms( $comp->ID, 'swimclma_age_category', [ 'fields' => 'names' ] );
        $cats  = is_array( $cats ) ? implode( ', ', $cats ) : '';
        $line  = array_filter( [
            $meta( $comp, 'location' ) ?: $meta( $comp, 'city' ),
            $meta( $comp, 'pool_length' ) ? $meta( $comp, 'pool_length' ) . ' m' : '',
            $cats,
        ] );
        $time  = $start ? strtotime( $start ) : 0;
        if ( $past ) {
            [ $tone, $status ] = [ 'past', __( 'Finished', 'swim-club-manager' ) ];
        } elseif ( $open ) {
            /* translators: %s: date */
            [ $tone, $status ] = [ 'open', sprintf( __( 'Entries until %s', 'swim-club-manager' ), wp_date( 'j. n.', strtotime( $start . ' -' . \SwimClub\ParentAccount::ANSWER_DAYS . ' days' ) ) ) ];
        } else {
            [ $tone, $status ] = [ 'soon', __( 'Entries closed', 'swim-club-manager' ) ];
        }
        $details = array_filter( [
            __( 'Date', 'swim-club-manager' )      => $time ? wp_date( 'j. n. Y.', $time ) . ( $end !== $start ? ' – ' . wp_date( 'j. n. Y.', strtotime( $end ) ) : '' ) : '',
            __( 'Place', 'swim-club-manager' )     => implode( ', ', array_filter( [ $meta( $comp, 'location' ), $meta( $comp, 'city' ) ] ) ),
            __( 'Pool', 'swim-club-manager' )      => $meta( $comp, 'pool_length' ) ? $meta( $comp, 'pool_length' ) . ' m' : '',
            __( 'Level', 'swim-club-manager' )     => $types[ $meta( $comp, 'type' ) ] ?? '',
            __( 'Categories', 'swim-club-manager' ) => $cats,
            __( 'Organizer', 'swim-club-manager' ) => $meta( $comp, 'organizer' ),
            __( 'Entry fee', 'swim-club-manager' ) => $meta( $comp, 'fee_full' ) ? number_format_i18n( (float) $meta( $comp, 'fee_full' ), 2 ) . ' €' : '',
            __( 'For our swimmers', 'swim-club-manager' ) => $obligations[ $meta( $comp, 'obligation' ) ] ?? '',
        ] );
        $notes = $meta( $comp, 'notes' );
    ?>
        <li class="sc-cl-row<?php echo $past ? ' sc-cl-row--past' : ''; ?>">
            <details class="sc-cl-item">
                <summary class="sc-cl-summary">
                    <?php if ( $time ) : ?>
                        <time class="sc-cl-date" datetime="<?php echo esc_attr( $start ); ?>">
                            <b><?php echo esc_html( wp_date( 'd', $time ) ); ?></b>
                            <span><?php echo esc_html( $wp_locale->get_month_abbrev( $wp_locale->get_month( (int) wp_date( 'n', $time ) ) ) ); ?></span>
                        </time>
                    <?php endif; ?>
                    <span class="sc-cl-body">
                        <b class="sc-cl-title"><?php echo esc_html( $comp->post_title ); ?></b>
                        <?php if ( $line ) : ?>
                            <span class="sc-cl-meta"><?php echo esc_html( implode( ' · ', $line ) ); ?></span>
                        <?php endif; ?>
                    </span>
                    <span class="sc-cl-status sc-cl-status--<?php echo esc_attr( $tone ); ?>"><?php echo esc_html( $status ); ?></span>
                </summary>
                <div class="sc-cl-details">
                    <dl>
                        <?php foreach ( $details as $label => $value ) : ?>
                            <div><dt><?php echo esc_html( $label ); ?></dt><dd><?php echo esc_html( $value ); ?></dd></div>
                        <?php endforeach; ?>
                    </dl>
                    <?php if ( $notes ) : ?>
                        <div class="sc-cl-notes"><?php echo wp_kses_post( wpautop( $notes ) ); ?></div>
                    <?php endif; ?>
                    <?php if ( $open ) : ?>
                        <p class="sc-cl-how"><?php esc_html_e( 'The coach proposes swimmers; parents confirm in the parent account.', 'swim-club-manager' ); ?></p>
                    <?php endif; ?>
                </div>
            </details>
        </li>
    <?php endforeach; ?>
    </ol>

    <?php if ( ! empty( $atts['ical'] ) ) : ?>
        <p class="sc-cl-ical">
            <a href="<?php echo esc_url( \SwimClub\CalendarFeed::url( (string) ( $atts['season'] ?? '' ) ) ); ?>"><?php esc_html_e( 'Add the calendar to your phone (iCal) →', 'swim-club-manager' ); ?></a>
        </p>
    <?php endif; ?>
</div>
    <?php
}
