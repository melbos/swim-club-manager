<?php
/**
 * Public competition calendar — [swimclma_competition_calendar] shortcode output.
 *
 * Expects $competitions (array<WP_Post>) in scope from
 * Shortcodes::competition_calendar().
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff. $competitions is passed
 * in explicitly since a function's scope doesn't automatically inherit the
 * including method's local variables the way top-level script code would.
 *
 * @param array<\WP_Post> $competitions
 */
function swim_club_manager_render_competition_calendar( array $competitions ): void {

$type_labels = [
    'local'         => __( 'Local',         'swim-club-manager' ),
    'regional'      => __( 'Regional',      'swim-club-manager' ),
    'national'      => __( 'National',      'swim-club-manager' ),
    'international' => __( 'International', 'swim-club-manager' ),
];

$obligation_labels = [
    'none'        => __( 'Not obligatory', 'swim-club-manager' ),
    'mandatory'   => __( 'Mandatory', 'swim-club-manager' ),
    'club_funded' => __( 'Mandatory — club co-funded', 'swim-club-manager' ),
];

$today = current_time( 'Y-m-d' );
?>
<div class="sc-competition-calendar">

    <table class="sc-cc-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Date',       'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'Competition', 'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'City',        'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'Type',        'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'Obligation',  'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'Categories',  'swim-club-manager' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $competitions as $comp ) :
                $c_start      = get_post_meta( $comp->ID, '_swimclma_date_start', true );
                $c_end        = get_post_meta( $comp->ID, '_swimclma_date_end',   true );
                $c_city       = get_post_meta( $comp->ID, '_swimclma_city',       true );
                $c_type       = get_post_meta( $comp->ID, '_swimclma_type',       true );
                $c_obligation = get_post_meta( $comp->ID, '_swimclma_obligation', true ) ?: 'none';

                $age_cat_terms = wp_get_post_terms( $comp->ID, 'swimclma_age_category' );
                if ( is_array( $age_cat_terms ) ) {
                    // Youngest first, not alphabetically.
                    $age_order = array_flip( array_keys( \SwimClub\Taxonomies\Age_Category::CATEGORIES ) );
                    usort( $age_cat_terms, static fn( $a, $b ) => ( $age_order[ $a->slug ] ?? 99 ) <=> ( $age_order[ $b->slug ] ?? 99 ) );
                }
                $age_cat_names = ! empty( $age_cat_terms ) && ! is_wp_error( $age_cat_terms )
                    ? wp_list_pluck( $age_cat_terms, 'name' )
                    : [];

                $is_past = $c_start && $c_start < $today;

                $ds = $c_start ? DateTime::createFromFormat( 'Y-m-d', $c_start ) : null;
                $de = DateTime::createFromFormat( 'Y-m-d', $c_end ?: $c_start );
                if ( ! $ds ) {
                    $date_display = '—';
                } elseif ( ! $de || $c_start === ( $c_end ?: $c_start ) ) {
                    $date_display = $ds->format( 'j. n. Y.' );
                } elseif ( $ds->format( 'Y-m' ) === $de->format( 'Y-m' ) ) {
                    $date_display = $ds->format( 'j.' ) . '–' . $de->format( 'j. n. Y.' );
                } elseif ( $ds->format( 'Y' ) === $de->format( 'Y' ) ) {
                    $date_display = $ds->format( 'j. n.' ) . ' – ' . $de->format( 'j. n. Y.' );
                } else {
                    $date_display = $ds->format( 'j. n. Y.' ) . ' – ' . $de->format( 'j. n. Y.' );
                }
            ?>
            <tr class="<?php echo $is_past ? 'sc-cc-row--past' : ''; ?>">
                <td class="sc-cc-date" data-colname="<?php esc_attr_e( 'Date', 'swim-club-manager' ); ?>"><?php echo esc_html( $date_display ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Competition', 'swim-club-manager' ); ?>"><?php echo esc_html( $comp->post_title ); ?></td>
                <td data-colname="<?php esc_attr_e( 'City', 'swim-club-manager' ); ?>"><?php echo esc_html( $c_city ?: '—' ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Type', 'swim-club-manager' ); ?>">
                    <?php if ( $c_type ) : ?>
                        <span class="sc-cc-badge sc-cc-badge--type-<?php echo esc_attr( $c_type ); ?>">
                            <?php echo esc_html( $type_labels[ $c_type ] ?? ucfirst( $c_type ) ); ?>
                        </span>
                    <?php else : ?>
                        —
                    <?php endif; ?>
                </td>
                <td data-colname="<?php esc_attr_e( 'Obligation', 'swim-club-manager' ); ?>">
                    <span class="sc-cc-badge sc-cc-badge--obligation-<?php echo esc_attr( $c_obligation ); ?>">
                        <?php echo esc_html( $obligation_labels[ $c_obligation ] ?? ucfirst( $c_obligation ) ); ?>
                    </span>
                </td>
                <td data-colname="<?php esc_attr_e( 'Categories', 'swim-club-manager' ); ?>">
                    <?php echo $age_cat_names ? esc_html( implode( ', ', $age_cat_names ) ) : esc_html__( 'All categories', 'swim-club-manager' ); ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</div>
    <?php
}
