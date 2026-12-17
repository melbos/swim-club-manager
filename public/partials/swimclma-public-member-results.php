<?php
/**
 * Member results — personal-bests matrix, shared by the [swimclma_member_results]
 * shortcode and the "Results" tab on the admin member edit page.
 *
 * Expects in scope:
 *   $member_id         (int)
 *   $results           (array) — SwimClub\DB\CompetitionEntries::get_personal_bests() output
 *   $results_base_url  (string) — base URL for the pagination links below
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff. The three inputs above
 * are passed in explicitly since a function's scope doesn't automatically
 * inherit the including method's local variables the way top-level script
 * code would.
 *
 * @param int    $member_id
 * @param array  $results
 * @param string $results_base_url
 */
function swim_club_manager_render_member_results( int $member_id, array $results, string $results_base_url ): void {

$pool_length_labels = [
    '50' => __( '50m Pool', 'swim-club-manager' ),
    '25' => __( '25m Pool', 'swim-club-manager' ),
];

$stroke_labels = \SwimClub\Disciplines::strokes() + [ 'medley' => __( 'Medley', 'swim-club-manager' ) ]; // free/back/breast/fly/medley => label

// Build discipline columns grouped by stroke, e.g. 'free' => ['25m_free','50m_free',...],
// preserving Competition::DISCIPLINES' own ordering within each group.
$stroke_groups = array_fill_keys( array_keys( $stroke_labels ), [] );
foreach ( \SwimClub\Disciplines::all() as $slug => $label ) {
    if ( str_contains( $slug, '_relay' ) || str_starts_with( $slug, '25m_' ) ) {
        continue;
    }
    foreach ( $stroke_labels as $stroke => $stroke_label ) {
        if ( str_ends_with( $slug, '_' . $stroke ) ) {
            $stroke_groups[ $stroke ][] = $slug;
            break;
        }
    }
}
$stroke_groups = array_filter( $stroke_groups );

$distance_label = function ( string $slug ): string {
    return preg_match( '/^(\d+)m_/', $slug, $m ) ? $m[1] : $slug;
};

$birth_date = get_post_meta( $member_id, '_swimclma_date_of_birth', true );
$birth_year = $birth_date ? (int) substr( $birth_date, 0, 4 ) : 0;

$has_any_matrix_data = false;
foreach ( $results['pool_lengths'] as $pl_data ) {
    if ( $pl_data['years'] || $pl_data['all_time'] ) {
        $has_any_matrix_data = true;
        break;
    }
}
$has_relays = ! empty( $results['relays'] );
$croswim    = \SwimClub\Croswim::stored( $member_id );

// Paginate the matrix by year — collect every year present across pool lengths,
// newest first, and only render the current page's years in each pool's table.
$all_years = [];
foreach ( $results['pool_lengths'] as $pl_data ) {
    $all_years += $pl_data['years'];
}
krsort( $all_years );

$years_pagination = \SwimClub\Pagination::slice(
    array_keys( $all_years ), \SwimClub\Pagination::current_page( 'results_page' ), 5
);
$visible_years = array_flip( $years_pagination['items'] );

$relays_pagination = \SwimClub\Pagination::slice(
    $results['relays'], \SwimClub\Pagination::current_page( 'relays_page' )
);
?>
<div class="sc-member-results">

    <?php if ( ! $has_any_matrix_data && ! $has_relays ) : ?>
        <p class="sc-mr-empty"><?php esc_html_e( 'No competition results recorded yet.', 'swim-club-manager' ); ?></p>
    <?php endif; ?>

    <?php foreach ( $pool_length_labels as $pool_length => $pool_label ) :
        $pl_data = $results['pool_lengths'][ $pool_length ] ?? [ 'years' => [], 'all_time' => [] ];
        if ( ! $pl_data['years'] && ! $pl_data['all_time'] ) {
            continue;
        }
    ?>
        <h3 class="sc-mr-pool-title"><?php echo esc_html( $pool_label ); ?></h3>
        <div class="sc-mr-table-wrap" style="overflow-x:auto;" tabindex="0" role="region" aria-label="<?php echo esc_attr( $pool_label ); ?>">
            <table class="wp-list-table widefat fixed striped sc-mr-table">
                <thead>
                    <tr>
                        <th class="sc-mr-corner"></th>
                        <?php foreach ( $stroke_groups as $stroke => $slugs ) : ?>
                            <th colspan="<?php echo count( $slugs ); ?>"><?php echo esc_html( $stroke_labels[ $stroke ] ); ?></th>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <th class="sc-mr-corner"></th>
                        <?php foreach ( $stroke_groups as $slugs ) : ?>
                            <?php foreach ( $slugs as $slug ) : ?>
                                <th><?php echo esc_html( $distance_label( $slug ) ); ?></th>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ( $pl_data['all_time'] ) : ?>
                        <tr class="sc-mr-row--best">
                            <td class="sc-mr-row-label"><?php esc_html_e( 'Best Ever', 'swim-club-manager' ); ?></td>
                            <?php foreach ( $stroke_groups as $slugs ) : ?>
                                <?php foreach ( $slugs as $slug ) :
                                    $best = $pl_data['all_time'][ $slug ] ?? null;
                                ?>
                                    <td>
                                        <?php if ( $best ) : ?>
                                            <span class="sc-mr-time"
                                                  title="<?php echo esc_attr( sprintf(
                                                      /* translators: 1: date, 2: competition name */
                                                      __( '%1$s — %2$s', 'swim-club-manager' ),
                                                      $best['date'] ? date_i18n( 'd.m.Y', strtotime( $best['date'] ) ) : '',
                                                      $best['competition']
                                                  ) ); ?>">
                                                <?php echo esc_html( $best['time'] ); ?>
                                            </span>
                                        <?php else : ?>
                                            <span class="sc-mr-dash">—</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ( $pl_data['years'] as $year => $year_data ) :
                        if ( ! isset( $visible_years[ $year ] ) ) {
                            continue;
                        }
                        $age = $birth_year ? $year - $birth_year : null;
                    ?>
                        <tr>
                            <td class="sc-mr-row-label">
                                <?php echo esc_html( $year ); ?>
                                <?php if ( null !== $age ) : ?>
                                    <span class="sc-mr-age">(<?php echo esc_html( $age ); ?>)</span>
                                <?php endif; ?>
                            </td>
                            <?php foreach ( $stroke_groups as $slugs ) : ?>
                                <?php foreach ( $slugs as $slug ) :
                                    $best = $year_data['bests'][ $slug ] ?? null;
                                ?>
                                    <td>
                                        <?php if ( $best ) : ?>
                                            <span class="sc-mr-time"
                                                  title="<?php echo esc_attr( sprintf(
                                                      /* translators: 1: date, 2: competition name, 3: number of times swum that year */
                                                      _n( '%1$s — %2$s (%3$d start)', '%1$s — %2$s (%3$d starts)', $best['starts'], 'swim-club-manager' ),
                                                      $best['date'] ? date_i18n( 'd.m.Y', strtotime( $best['date'] ) ) : '',
                                                      $best['competition'],
                                                      $best['starts']
                                                  ) ); ?>">
                                                <?php echo esc_html( $best['time'] ); ?>
                                            </span>
                                        <?php else : ?>
                                            <span class="sc-mr-dash">—</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endforeach; ?>

    <?php \SwimClub\Pagination::render_links(
        $results_base_url, 'results_page', $years_pagination['current_page'], $years_pagination['total_pages']
    ); ?>

    <?php if ( $has_relays ) : ?>
        <h3 class="sc-mr-pool-title"><?php esc_html_e( 'Relay Results', 'swim-club-manager' ); ?></h3>
        <div class="sc-mr-table-wrap" style="overflow-x:auto;" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Relay Results', 'swim-club-manager' ); ?>">
            <table class="wp-list-table widefat fixed striped sc-mr-table sc-mr-table--relays">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Competition', 'swim-club-manager' ); ?></th>
                        <th><?php esc_html_e( 'Date', 'swim-club-manager' ); ?></th>
                        <th><?php esc_html_e( 'Pool', 'swim-club-manager' ); ?></th>
                        <th><?php esc_html_e( 'Discipline', 'swim-club-manager' ); ?></th>
                        <th><?php esc_html_e( 'Leg', 'swim-club-manager' ); ?></th>
                        <th><?php esc_html_e( 'Stroke', 'swim-club-manager' ); ?></th>
                        <th><?php esc_html_e( 'Time', 'swim-club-manager' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $relays_pagination['items'] as $relay ) : ?>
                        <tr>
                            <td><?php echo esc_html( $relay['competition'] ?: __( '(deleted competition)', 'swim-club-manager' ) ); ?></td>
                            <td><?php echo $relay['date'] ? esc_html( date_i18n( 'd.m.Y', strtotime( $relay['date'] ) ) ) : '—'; ?></td>
                            <td><?php echo esc_html( $pool_length_labels[ $relay['pool_length'] ] ?? '—' ); ?></td>
                            <td><?php echo esc_html( \SwimClub\Disciplines::all()[ $relay['discipline'] ] ?? $relay['discipline'] ); ?></td>
                            <td><?php echo $relay['leg'] ? esc_html( $relay['leg'] ) : '—'; ?></td>
                            <td><?php echo esc_html( $stroke_labels[ $relay['stroke'] ] ?? ( $relay['stroke'] ?: '—' ) ); ?></td>
                            <td><?php echo esc_html( $relay['time'] ); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php \SwimClub\Pagination::render_links(
            $results_base_url, 'relays_page', $relays_pagination['current_page'], $relays_pagination['total_pages']
        ); ?>
    <?php endif; ?>

    <?php if ( $croswim ) : ?>
        <p class="sc-mr-source">
            <?php
            echo esc_html( sprintf(
                /* translators: %s: date */
                __( 'Includes results from the Croatian Swimming Federation (croswimspace.org), fetched on %s.', 'swim-club-manager' ),
                wp_date( 'd.m.Y', $croswim['fetched'] )
            ) );
            ?>
        </p>
    <?php endif; ?>

</div>
    <?php
}
