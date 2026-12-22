<?php
/**
 * Public template for the parent account ([swimclma_parent_account]).
 *
 * Declares the render function only; ParentAccount::render() loads this file
 * once and calls it.
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * @param array<string,mixed> $v View data built by ParentAccount::render().
 */
function swim_club_manager_render_parent_account( array $v ): void {
    $member_id = (int) $v['member_id'];
    $page      = (string) get_permalink();
    $post_url  = admin_url( 'admin-post.php' );
    $current   = null;
    foreach ( $v['fees'] as $fee ) {
        if ( 'pending' === $fee['status'] ) {
            $current = $fee;
            break;
        }
    }
    $current  = $current ?? ( $v['fees'][0] ?? null );
    $upper    = static fn( string $text ): string => mb_strtoupper( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 );
    $month    = static fn( array $fee ): string => $upper( wp_date( 'F Y', mktime( 12, 0, 0, (int) $fee['month'], 1, (int) $fee['year'] ) ) );
    $money    = static fn( $amount ): string => number_format_i18n( (float) $amount, 2 ) . ' €';
    $slip_url = static fn( array $fee ): string => wp_nonce_url(
        add_query_arg( [ 'action' => 'swimclma_slip_pdf', 'member_id' => $fee['member_id'], 'id' => $fee['id'] ], $post_url ),
        'swimclma_slip_' . $fee['id']
    );
    $status   = [
        'paid'    => [ 'ok', __( 'Paid', 'swim-club-manager' ) ],
        'waived'  => [ 'info', __( 'Waived', 'swim-club-manager' ) ],
        'pending' => [ 'warn', __( 'Not paid', 'swim-club-manager' ) ],
    ];
    $next_entry = $v['entries'][0] ?? null;
    $user       = $v['user'];
    ?>
<div class="swimclma-account" id="swimclma-account">

    <div class="sc-acc-head">
        <<?php echo esc_html( $v['heading'] ); ?> class="sc-acc-hello">
            <?php
            /* translators: %s: the parent's first name or display name */
            echo esc_html( sprintf( __( 'Hello, %s', 'swim-club-manager' ), $user->first_name ?: $user->display_name ) );
            ?>
        </<?php echo esc_html( $v['heading'] ); ?>>
        <?php if ( count( $v['children'] ) > 1 ) : ?>
            <nav class="sc-acc-children" aria-label="<?php esc_attr_e( 'Child', 'swim-club-manager' ); ?>">
                <?php foreach ( $v['children'] as $child ) : ?>
                    <a class="sc-acc-chip<?php echo $child['id'] === $member_id ? ' is-current' : ''; ?>"
                       href="<?php echo esc_url( add_query_arg( 'member', $child['id'], $page ) . '#swimclma-account' ); ?>"
                       <?php echo $child['id'] === $member_id ? 'aria-current="page"' : ''; ?>>
                        <?php echo esc_html( $child['name'] . ( $child['group'] ? ' · ' . $child['group'] : '' ) ); ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>

    <?php if ( $v['saved'] ) : ?>
        <p class="sc-acc-notice" role="status"><?php esc_html_e( 'Saved. Thank you.', 'swim-club-manager' ); ?></p>
    <?php endif; ?>

    <div class="sc-acc-cards">
        <div class="sc-acc-card<?php echo $current && 'pending' === $current['status'] ? ' sc-acc-card--due' : ''; ?>">
            <?php if ( $current ) : ?>
                <span class="sc-acc-label">
                    <?php
                    /* translators: %s: month name */
                    echo esc_html( sprintf( __( 'Membership fee · %s', 'swim-club-manager' ), wp_date( 'F', mktime( 12, 0, 0, (int) $current['month'], 1 ) ) ) );
                    ?>
                </span>
                <span class="sc-acc-value"><?php echo esc_html( $status[ $current['status'] ][1] ?? $current['status'] ); ?></span>
                <?php if ( 'pending' === $current['status'] && $v['slips'] && (float) $current['amount'] > 0 ) : ?>
                    <a class="button wp-element-button" href="<?php echo esc_url( $slip_url( $current ) ); ?>"><?php esc_html_e( 'Payment slip with barcode', 'swim-club-manager' ); ?></a>
                <?php endif; ?>
            <?php else : ?>
                <span class="sc-acc-label"><?php esc_html_e( 'Membership fee', 'swim-club-manager' ); ?></span>
                <span class="sc-acc-value"><?php esc_html_e( 'Nothing due', 'swim-club-manager' ); ?></span>
            <?php endif; ?>
        </div>

        <div class="sc-acc-card">
            <span class="sc-acc-label"><?php esc_html_e( 'Next training', 'swim-club-manager' ); ?></span>
            <?php if ( $v['next'] ) : ?>
                <span class="sc-acc-value"><?php echo esc_html( wp_date( 'D H:i', $v['next']['time'] ) ); ?></span>
                <span class="sc-acc-muted"><?php echo esc_html( implode( ' · ', array_filter( [ $v['next']['location'], $v['next']['trainer'] ] ) ) ); ?></span>
            <?php else : ?>
                <span class="sc-acc-value">—</span>
                <span class="sc-acc-muted"><?php esc_html_e( 'Not in a group yet', 'swim-club-manager' ); ?></span>
            <?php endif; ?>
        </div>

        <div class="sc-acc-card">
            <span class="sc-acc-label"><?php esc_html_e( 'Attendance this season', 'swim-club-manager' ); ?></span>
            <span class="sc-acc-value"><?php echo esc_html( $v['attendance']['present'] . ' / ' . $v['attendance']['total'] ); ?></span>
            <span class="sc-acc-bar" aria-hidden="true"><i style="width:<?php echo esc_attr( (string) round( 100 * $v['attendance']['present'] / max( 1, $v['attendance']['total'] ) ) ); ?>%"></i></span>
        </div>

        <div class="sc-acc-card">
            <span class="sc-acc-label"><?php esc_html_e( 'Competition', 'swim-club-manager' ); ?></span>
            <?php if ( $next_entry ) : ?>
                <span class="sc-acc-value"><?php echo esc_html( $next_entry['competition_title'] ); ?></span>
                <?php if ( 0 === $next_entry['consent'] ) : ?>
                    <span class="sc-acc-pill sc-acc-pill--warn">
                        <?php
                        /* translators: %s: date */
                        echo esc_html( sprintf( __( 'Answer by %s', 'swim-club-manager' ), \SwimClub\ParentAccount::answer_by( $next_entry['competition_date'] ) ) );
                        ?>
                    </span>
                <?php elseif ( 1 === $next_entry['consent'] ) : ?>
                    <span class="sc-acc-pill sc-acc-pill--ok"><?php esc_html_e( 'Coming', 'swim-club-manager' ); ?></span>
                <?php else : ?>
                    <span class="sc-acc-pill sc-acc-pill--info"><?php esc_html_e( 'Not coming', 'swim-club-manager' ); ?></span>
                <?php endif; ?>
            <?php else : ?>
                <span class="sc-acc-value">—</span>
                <span class="sc-acc-muted"><?php esc_html_e( 'No entries yet', 'swim-club-manager' ); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <div class="sc-acc-layout">
        <div class="sc-acc-main">
            <h2 class="sc-acc-title"><?php esc_html_e( 'Membership fees', 'swim-club-manager' ); ?></h2>
            <?php if ( $v['fees'] ) : ?>
                <table class="sc-acc-table">
                    <thead class="screen-reader-text">
                        <tr>
                            <th scope="col"><?php esc_html_e( 'Month', 'swim-club-manager' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Amount', 'swim-club-manager' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Status', 'swim-club-manager' ); ?></th>
                            <th scope="col"><?php esc_html_e( 'Payment slip', 'swim-club-manager' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ( $v['fees'] as $fee ) : [ $tone, $label ] = $status[ $fee['status'] ] ?? [ 'info', $fee['status'] ]; ?>
                        <tr>
                            <td><?php echo esc_html( $month( $fee ) ); ?></td>
                            <td><?php echo esc_html( $money( $fee['amount'] ) ); ?></td>
                            <td><span class="sc-acc-pill sc-acc-pill--<?php echo esc_attr( $tone ); ?>"><?php echo esc_html( $label ); ?></span></td>
                            <td>
                                <?php if ( 'pending' === $fee['status'] && $v['slips'] && (float) $fee['amount'] > 0 ) : ?>
                                    <a href="<?php echo esc_url( $slip_url( $fee ) ); ?>"><?php esc_html_e( 'Payment slip', 'swim-club-manager' ); ?></a>
                                <?php elseif ( 'paid' === $fee['status'] && $fee['paid_date'] ) : ?>
                                    <span class="sc-acc-muted">
                                        <?php
                                        /* translators: %s: date */
                                        echo esc_html( sprintf( __( 'Paid on %s', 'swim-club-manager' ), wp_date( 'j. n. Y.', strtotime( $fee['paid_date'] ) ) ) );
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p class="sc-acc-muted"><?php esc_html_e( 'No membership fees recorded yet.', 'swim-club-manager' ); ?></p>
            <?php endif; ?>

            <?php if ( $v['attendance']['months'] ) : ?>
                <h2 class="sc-acc-title"><?php esc_html_e( 'Attendance by month', 'swim-club-manager' ); ?></h2>
                <div class="sc-acc-bars">
                    <?php foreach ( $v['attendance']['months'] as $ym => $share ) : ?>
                        <div class="sc-acc-bars__row">
                            <span><?php echo esc_html( $upper( wp_date( 'F', strtotime( $ym . '-15' ) ) ) ); ?></span>
                            <span class="sc-acc-bar" aria-hidden="true"><i style="width:<?php echo esc_attr( (string) $share ); ?>%"></i></span>
                            <b><?php echo esc_html( $share . ' %' ); ?></b>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ( $v['results']['bests'] ) : ?>
                <h2 class="sc-acc-title"><?php esc_html_e( 'Results and personal bests', 'swim-club-manager' ); ?></h2>
                <?php \SwimClub\SwimmerProfile::bests_table( $member_id, $v['results']['bests'] ); ?>
                <p class="sc-acc-muted">
                    <?php
                    /* translators: 1: number of competitions this season, 2: number of races */
                    echo esc_html( sprintf( __( 'This season: %1$d competitions. Races in total: %2$d.', 'swim-club-manager' ), $v['results']['season_meets'], $v['results']['starts'] ) );
                    ?>
                    <?php if ( $v['profile_url'] ) : ?>
                        <a href="<?php echo esc_url( $v['profile_url'] ); ?>"><?php esc_html_e( 'Public swimmer page →', 'swim-club-manager' ); ?></a>
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>

        <aside class="sc-acc-side">
            <div class="sc-acc-box">
                <h2 class="sc-acc-box__title"><?php esc_html_e( 'Competition entries', 'swim-club-manager' ); ?></h2>
                <?php if ( ! $v['entries'] ) : ?>
                    <p class="sc-acc-muted"><?php esc_html_e( 'When the coach proposes a competition, you answer here.', 'swim-club-manager' ); ?></p>
                <?php endif; ?>
                <?php foreach ( $v['entries'] as $entry ) :
                    $events = array_map( static fn( $slug ) => \SwimClub\Disciplines::all()[ $slug ] ?? $slug, $entry['disciplines'] );
                ?>
                    <div class="sc-acc-entry">
                        <b><?php echo esc_html( $entry['competition_title'] . ' · ' . wp_date( 'j. n.', strtotime( $entry['competition_date'] ) ) ); ?></b>
                        <?php if ( $events ) : ?>
                            <p class="sc-acc-muted">
                                <?php
                                /* translators: %s: list of events */
                                echo esc_html( sprintf( __( 'The coach proposed: %s', 'swim-club-manager' ), implode( ', ', $events ) ) );
                                ?>
                            </p>
                        <?php endif; ?>
                        <?php if ( \SwimClub\ClubFees::entry_due( $entry ) && 1 === $entry['consent'] ) : ?>
                            <p>
                                <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'swimclma_entry_slip_pdf', 'member_id' => $member_id, 'id' => $entry['id'] ], $post_url ), 'swimclma_entry_slip_' . $member_id ) ); ?>">
                                    <?php
                                    /* translators: %s: amount */
                                    echo esc_html( sprintf( __( 'Entry fee payment slip (%s)', 'swim-club-manager' ), $money( $entry['fee_amount'] ) ) );
                                    ?>
                                </a>
                            </p>
                        <?php endif; ?>
                        <form method="post" action="<?php echo esc_url( $post_url ); ?>" class="sc-acc-answer">
                            <input type="hidden" name="action" value="swimclma_entry_answer">
                            <input type="hidden" name="member_id" value="<?php echo esc_attr( (string) $member_id ); ?>">
                            <input type="hidden" name="entry_id" value="<?php echo esc_attr( (string) $entry['id'] ); ?>">
                            <input type="hidden" name="back" value="<?php echo esc_url( $page ); ?>">
                            <?php wp_nonce_field( 'swimclma_entry_answer_' . $member_id ); ?>
                            <button type="submit" name="answer" value="yes" class="button wp-element-button<?php echo 1 === $entry['consent'] ? ' is-chosen' : ''; ?>"
                                    aria-pressed="<?php echo 1 === $entry['consent'] ? 'true' : 'false'; ?>"><?php esc_html_e( 'Coming', 'swim-club-manager' ); ?></button>
                            <button type="submit" name="answer" value="no" class="button sc-acc-ghost<?php echo \SwimClub\ParentAccount::CONSENT_DECLINED === $entry['consent'] ? ' is-chosen' : ''; ?>"
                                    aria-pressed="<?php echo \SwimClub\ParentAccount::CONSENT_DECLINED === $entry['consent'] ? 'true' : 'false'; ?>"><?php esc_html_e( 'Not coming', 'swim-club-manager' ); ?></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="sc-acc-box">
                <h2 class="sc-acc-box__title"><?php esc_html_e( 'Documents', 'swim-club-manager' ); ?></h2>
                <?php if ( $v['enrolment'] ) : ?>
                    <p>
                        <a class="button wp-element-button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'swimclma_enrolment_pdf', 'member_id' => $member_id, 'season' => $v['enrolment']['season'] ], $post_url ), 'swimclma_enrolment_' . $member_id ) ); ?>">
                            <?php
                            /* translators: %s: amount */
                            echo esc_html( sprintf( __( 'Enrolment fee payment slip (%s)', 'swim-club-manager' ), $money( $v['enrolment']['amount'] ) ) );
                            ?>
                        </a>
                    </p>
                <?php endif; ?>
                <p>
                    <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'swimclma_application_pdf', 'member_id' => $member_id ], $post_url ), 'swimclma_application_' . $member_id ) ); ?>"><?php esc_html_e( 'Membership application form (PDF) →', 'swim-club-manager' ); ?></a>
                </p>
                <p class="sc-acc-muted"><?php esc_html_e( 'Filled in with your child\'s details, to print and sign.', 'swim-club-manager' ); ?></p>
            </div>

            <?php if ( $v['catalogue'] ) : ?>
                <div class="sc-acc-box">
                    <h2 class="sc-acc-box__title"><?php esc_html_e( 'Club equipment', 'swim-club-manager' ); ?></h2>
                    <p class="sc-acc-muted"><?php esc_html_e( 'Caps, shirts, bags. Orders go in your child\'s name.', 'swim-club-manager' ); ?></p>
                    <p><a href="<?php echo esc_url( $v['catalogue'] ); ?>"><?php esc_html_e( 'Equipment catalogue →', 'swim-club-manager' ); ?></a></p>
                </div>
            <?php endif; ?>

            <form class="sc-acc-box" method="post" action="<?php echo esc_url( $post_url ); ?>">
                <h2 class="sc-acc-box__title"><?php esc_html_e( 'Details and consents', 'swim-club-manager' ); ?></h2>
                <input type="hidden" name="action" value="swimclma_parent_details">
                <input type="hidden" name="member_id" value="<?php echo esc_attr( (string) $member_id ); ?>">
                <input type="hidden" name="back" value="<?php echo esc_url( $page ); ?>">
                <?php wp_nonce_field( 'swimclma_parent_details_' . $member_id ); ?>
                <label class="sc-acc-check">
                    <input type="checkbox" name="show_public" value="1" <?php checked( $v['show_public'] ); ?>>
                    <?php esc_html_e( 'My child may be shown on the public group list', 'swim-club-manager' ); ?>
                </label>
                <label class="sc-acc-check">
                    <input type="checkbox" name="photos" value="1" <?php checked( $v['photos'] ); ?>>
                    <?php esc_html_e( 'Photos from competitions may be published', 'swim-club-manager' ); ?>
                </label>
                <details class="sc-acc-contact">
                    <summary><?php esc_html_e( 'Edit contact →', 'swim-club-manager' ); ?></summary>
                    <?php foreach ( [ 'phone' => [ __( 'Phone', 'swim-club-manager' ), 'tel' ], 'street' => [ __( 'Street and number', 'swim-club-manager' ), 'street-address' ], 'city' => [ __( 'City', 'swim-club-manager' ), 'address-level2' ] ] as $field => [ $label, $auto ] ) : ?>
                        <p>
                            <label for="sc-acc-<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $label ); ?></label>
                            <input id="sc-acc-<?php echo esc_attr( $field ); ?>" type="<?php echo 'phone' === $field ? 'tel' : 'text'; ?>" name="<?php echo esc_attr( $field ); ?>"
                                   value="<?php echo esc_attr( $v[ $field ] ); ?>" autocomplete="<?php echo esc_attr( $auto ); ?>" maxlength="120">
                        </p>
                    <?php endforeach; ?>
                </details>
                <p><button type="submit" class="button sc-acc-ghost"><?php esc_html_e( 'Save', 'swim-club-manager' ); ?></button></p>
            </form>
        </aside>
    </div>
</div>
    <?php
}
