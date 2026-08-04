<?php
/**
 * Public competition calendar — [sc_competition_calendar] shortcode output.
 *
 * Expects $competitions (array<WP_Post>) and $atts in scope from
 * Shortcodes::competition_calendar().
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

$type_labels = [
    'local'         => __( 'Local',         'sc-plugin' ),
    'regional'      => __( 'Regional',      'sc-plugin' ),
    'national'      => __( 'National',      'sc-plugin' ),
    'international' => __( 'International', 'sc-plugin' ),
];

$obligation_labels = [
    'none'        => __( 'Not obligatory', 'sc-plugin' ),
    'mandatory'   => __( 'Mandatory', 'sc-plugin' ),
    'club_funded' => __( 'Mandatory — club co-funded', 'sc-plugin' ),
];

$today = current_time( 'Y-m-d' );
?>
<div class="sc-competition-calendar">

    <table class="sc-cc-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Date',       'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'Competition', 'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'City',        'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'Type',        'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'Obligation',  'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'Categories',  'sc-plugin' ); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $competitions as $comp ) :
                $c_start      = get_post_meta( $comp->ID, '_sc_date_start', true );
                $c_end        = get_post_meta( $comp->ID, '_sc_date_end',   true );
                $c_city       = get_post_meta( $comp->ID, '_sc_city',       true );
                $c_type       = get_post_meta( $comp->ID, '_sc_type',       true );
                $c_obligation = get_post_meta( $comp->ID, '_sc_obligation', true ) ?: 'none';

                $age_cat_terms = wp_get_post_terms( $comp->ID, 'sc_age_category' );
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
                } else {
                    $date_display = $ds->format( 'j. n. Y.' ) . ' – ' . $de->format( 'j. n. Y.' );
                }
            ?>
            <tr class="<?php echo $is_past ? 'sc-cc-row--past' : ''; ?>">
                <td data-colname="<?php esc_attr_e( 'Date', 'sc-plugin' ); ?>"><?php echo esc_html( $date_display ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Competition', 'sc-plugin' ); ?>"><?php echo esc_html( $comp->post_title ); ?></td>
                <td data-colname="<?php esc_attr_e( 'City', 'sc-plugin' ); ?>"><?php echo esc_html( $c_city ?: '—' ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Type', 'sc-plugin' ); ?>">
                    <?php if ( $c_type ) : ?>
                        <span class="sc-cc-badge sc-cc-badge--type-<?php echo esc_attr( $c_type ); ?>">
                            <?php echo esc_html( $type_labels[ $c_type ] ?? ucfirst( $c_type ) ); ?>
                        </span>
                    <?php else : ?>
                        —
                    <?php endif; ?>
                </td>
                <td data-colname="<?php esc_attr_e( 'Obligation', 'sc-plugin' ); ?>">
                    <span class="sc-cc-badge sc-cc-badge--obligation-<?php echo esc_attr( $c_obligation ); ?>">
                        <?php echo esc_html( $obligation_labels[ $c_obligation ] ?? ucfirst( $c_obligation ) ); ?>
                    </span>
                </td>
                <td data-colname="<?php esc_attr_e( 'Categories', 'sc-plugin' ); ?>">
                    <?php echo $age_cat_names ? esc_html( implode( ', ', $age_cat_names ) ) : esc_html__( 'All categories', 'sc-plugin' ); ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</div>