<?php
/**
 * A public page for every competitor, and the list that links to them.
 *
 *   [swimclma_competitors]       Competitors by group, each linking to their page.
 *   [swimclma_swimmer_profile]   One competitor (?swimmer=ID on the page that holds it):
 *                                figures, personal bests, progress and recent swims.
 *
 * Only members who are competitors, active, and whose family allows the public
 * list (the "show on the public group list" consent) are shown. The birth date
 * is never shown, only the year; photos are not shown.
 *
 * Results come from every source the plugin keeps: the club's own entries,
 * croswimspace.org and imported results files.
 *
 * @package SwimClub
 */

namespace SwimClub;

use SwimClub\DB\CompetitionEntries;

defined( 'ABSPATH' ) || exit;

class SwimmerProfile {

    public const TAG_PROFILE = 'swimclma_swimmer_profile';
    public const TAG_LIST    = 'swimclma_competitors';
    public const QUERY_VAR   = 'swimmer';

    public function register(): void {
        add_shortcode( self::TAG_PROFILE, [ $this, 'profile' ] );
        add_shortcode( self::TAG_LIST, [ $this, 'competitors' ] );
    }

    // ── Who is shown ──────────────────────────────────────────────────────────

    public static function is_public( int $member_id ): bool {
        return PostTypes\Member::POST_TYPE === get_post_type( $member_id )
            && 'publish' === get_post_status( $member_id )
            && ( get_post_meta( $member_id, '_swimclma_status', true ) ?: 'active' ) === 'active'
            && (int) get_post_meta( $member_id, '_swimclma_is_contestant', true )
            && ! get_post_meta( $member_id, '_swimclma_hide_public', true );
    }

    /** The link to a competitor's page, or '' if there is no profile page or the member is not public. */
    public static function url( int $member_id ): string {
        $page = self::page( self::TAG_PROFILE );
        return '' !== $page && self::is_public( $member_id ) ? add_query_arg( self::QUERY_VAR, $member_id, $page ) : '';
    }

    /** The page holding a shortcode, in the current language when Polylang is used. */
    public static function page( string $tag ): string {
        $url = ParentAccount::page_with( $tag );
        if ( '' !== $url && function_exists( 'pll_get_post' ) ) {
            $translated = pll_get_post( url_to_postid( $url ) );
            if ( $translated ) {
                $url = (string) get_permalink( $translated );
            }
        }
        return $url;
    }

    // ── Data ──────────────────────────────────────────────────────────────────

    /**
     * Everything the profile shows, also used by the parent account.
     *
     * @return array{bests: array<int, array{slug:string, event:string, time:string, seconds:?float, pool:string, date:?string, competition:string}>, progress: array{event:string, rows: array<int, array{season:string, time:string, width:int}>}|null, recent: array<int, array{title:string, date:string, swims:string[]}>, season_meets:int, starts:int}
     */
    public static function data( int $member_id ): array {
        $labels  = Disciplines::all();
        $swims   = CompetitionEntries::swims( $member_id );
        $bests   = [];
        $season  = [];
        $starts  = 0;
        $meets   = 0;
        $recent  = [];
        $current = Season::active();

        foreach ( $swims as $entry ) {
            $date  = (string) ( $entry['competition_date'] ?? '' );
            $pool  = (string) ( $entry['pool_length'] ?? '' );
            $times = [];
            foreach ( (array) $entry['disciplines'] as $slug ) {
                $result = $entry['results'][ $slug ] ?? null;
                $time   = is_array( $result ) ? (string) ( $result['time'] ?? '' ) : (string) ( $result ?? '' );
                if ( '' === $time || str_contains( $slug, '_relay' ) ) {
                    continue;
                }
                $seconds = CompetitionEntries::time_to_seconds( $time );
                ++$starts;
                $times[] = ( $labels[ $slug ] ?? $slug ) . ' ' . $time;

                $key = $slug . '|' . $pool;
                if ( null !== $seconds && ( ! isset( $bests[ $key ] ) || $seconds < $bests[ $key ]['seconds'] ) ) {
                    $bests[ $key ] = [
                        'slug'        => $slug,
                        'event'       => $labels[ $slug ] ?? $slug,
                        'time'        => $time,
                        'seconds'     => $seconds,
                        'pool'        => $pool,
                        'date'        => $date ?: null,
                        'competition' => (string) $entry['competition_title'],
                    ];
                }
                if ( null !== $seconds && '' !== $date ) {
                    $s = Season::for_month( (int) substr( $date, 0, 4 ), (int) substr( $date, 5, 2 ) );
                    if ( ! isset( $season[ $key ][ $s ] ) || $seconds < $season[ $key ][ $s ][0] ) {
                        $season[ $key ][ $s ] = [ $seconds, $time ];
                    }
                }
            }
            if ( ! $times ) {
                continue;
            }
            if ( '' !== $date && Season::for_month( (int) substr( $date, 0, 4 ), (int) substr( $date, 5, 2 ) ) === $current ) {
                ++$meets;
            }
            $recent[] = [ 'title' => (string) $entry['competition_title'], 'date' => $date, 'swims' => $times ];
        }

        usort( $recent, static fn( $a, $b ) => strcmp( $b['date'], $a['date'] ) );
        uasort( $bests, static fn( $a, $b ) => [ array_search( $a['slug'], array_keys( $labels ), true ), $a['pool'] ] <=> [ array_search( $b['slug'], array_keys( $labels ), true ), $b['pool'] ] );

        // Progress for the event swum in the most seasons.
        $progress = null;
        uasort( $season, static fn( $a, $b ) => count( $b ) <=> count( $a ) );
        $key = array_key_first( $season );
        if ( null !== $key && count( $season[ $key ] ) > 1 ) {
            ksort( $season[ $key ] );
            $fastest = min( array_column( $season[ $key ], 0 ) );
            $rows    = [];
            foreach ( array_slice( $season[ $key ], -5, null, true ) as $s => [ $seconds, $time ] ) {
                $rows[] = [ 'season' => str_replace( '-', '/', $s ), 'time' => $time, 'width' => (int) round( 92 * $fastest / $seconds ) ];
            }
            [ $slug, $pool ] = explode( '|', $key );
            $progress        = [ 'event' => ( $labels[ $slug ] ?? $slug ) . ( $pool ? " · {$pool} m" : '' ), 'rows' => $rows ];
        }

        return [
            'bests'        => array_values( $bests ),
            'progress'     => $progress,
            'recent'       => array_slice( $recent, 0, 6 ),
            'season_meets' => $meets,
            'starts'       => $starts,
        ];
    }

    // ── [swimclma_swimmer_profile] ────────────────────────────────────────────

    public function profile( $atts ): string {
        // A public, read-only page: the id only picks which public profile to show.
        $member_id = absint( $_GET[ self::QUERY_VAR ] ?? 0 ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $list      = self::page( self::TAG_LIST );

        if ( ! $member_id || ! self::is_public( $member_id ) ) {
            return '<div class="swimclma-swimmer"><p>' . esc_html__( 'This swimmer\'s page is not public.', 'swim-club-manager' )
                . ( $list ? ' <a href="' . esc_url( $list ) . '">' . esc_html__( 'All competitors', 'swim-club-manager' ) . ' →</a>' : '' ) . '</p></div>';
        }

        $first   = (string) get_post_meta( $member_id, '_swimclma_first_name', true );
        $last    = (string) get_post_meta( $member_id, '_swimclma_last_name', true );
        $name    = trim( "$first $last" ) ?: get_the_title( $member_id );
        $born    = substr( (string) get_post_meta( $member_id, '_swimclma_date_of_birth', true ), 0, 4 );
        $group   = (int) get_post_meta( $member_id, '_swimclma_group_id', true );
        $trainer = $group ? (string) get_post_meta( $group, '_swimclma_trainer', true ) : '';
        $d       = self::data( $member_id );
        $initial = mb_strtoupper( mb_substr( $first ?: $name, 0, 1 ) . mb_substr( $last, 0, 1 ) );

        $meta = array_filter( [
            $group ? get_the_title( $group ) : '',
            /* translators: %s: year of birth */
            $born ? sprintf( __( 'born %s', 'swim-club-manager' ), $born ) : '',
            /* translators: %s: coach name */
            $trainer ? sprintf( __( 'coach %s', 'swim-club-manager' ), $trainer ) : '',
        ] );

        ob_start();
        ?>
<div class="swimclma-swimmer">
    <div class="sc-sw-head">
        <span class="sc-sw-avatar" aria-hidden="true"><?php echo esc_html( $initial ); ?></span>
        <div>
            <h2 class="sc-sw-name"><?php echo esc_html( $name ); ?></h2>
            <p class="sc-sw-meta"><?php echo esc_html( implode( ' · ', $meta ) ); ?></p>
        </div>
    </div>

    <div class="sc-sw-tiles">
        <div class="sc-sw-tile"><span><?php esc_html_e( 'Competitions this season', 'swim-club-manager' ); ?></span><b><?php echo esc_html( (string) $d['season_meets'] ); ?></b></div>
        <div class="sc-sw-tile"><span><?php esc_html_e( 'Races swum', 'swim-club-manager' ); ?></span><b><?php echo esc_html( (string) $d['starts'] ); ?></b></div>
        <div class="sc-sw-tile"><span><?php esc_html_e( 'Personal bests', 'swim-club-manager' ); ?></span><b><?php echo esc_html( (string) count( $d['bests'] ) ); ?></b></div>
        <div class="sc-sw-tile"><span><?php esc_html_e( 'Last competition', 'swim-club-manager' ); ?></span><b><?php echo esc_html( $d['recent'] && $d['recent'][0]['date'] ? wp_date( 'j. n. Y.', strtotime( $d['recent'][0]['date'] ) ) : '—' ); ?></b></div>
    </div>

    <div class="sc-sw-layout">
        <div class="sc-sw-main">
            <h3><?php esc_html_e( 'Personal bests', 'swim-club-manager' ); ?></h3>
            <?php self::bests_table( $member_id, $d['bests'] ); ?>

            <?php if ( $d['progress'] ) : ?>
                <h3>
                    <?php
                    /* translators: %s: event */
                    echo esc_html( sprintf( __( 'Progress · %s', 'swim-club-manager' ), $d['progress']['event'] ) );
                    ?>
                </h3>
                <div class="sc-sw-bars">
                    <?php foreach ( $d['progress']['rows'] as $row ) : ?>
                        <div class="sc-sw-bar"><span><?php echo esc_html( $row['season'] ); ?></span><i role="img" aria-label="<?php echo esc_attr( $row['time'] ); ?>"><em style="width:<?php echo esc_attr( (string) $row['width'] ); ?>%"></em></i><b><?php echo esc_html( $row['time'] ); ?></b></div>
                    <?php endforeach; ?>
                </div>
                <p class="sc-sw-note"><?php esc_html_e( 'The best time of each season. A longer bar means a faster time.', 'swim-club-manager' ); ?></p>
            <?php endif; ?>
        </div>

        <aside class="sc-sw-side">
            <div class="sc-sw-card">
                <h3><?php esc_html_e( 'Recent competitions', 'swim-club-manager' ); ?></h3>
                <?php if ( ! $d['recent'] ) : ?>
                    <p class="sc-sw-note"><?php esc_html_e( 'No results yet.', 'swim-club-manager' ); ?></p>
                <?php endif; ?>
                <ul>
                    <?php foreach ( $d['recent'] as $meet ) : ?>
                        <li>
                            <strong><?php echo esc_html( $meet['title'] ); ?></strong>
                            <span><?php echo esc_html( ( $meet['date'] ? wp_date( 'j. n. Y.', strtotime( $meet['date'] ) ) . ' · ' : '' ) . implode( ', ', $meet['swims'] ) ); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <p class="sc-sw-note"><?php esc_html_e( 'The page is public only with the family\'s consent. Results come from the club\'s records and the swimming federation\'s results database.', 'swim-club-manager' ); ?></p>
            <?php if ( $list ) : ?>
                <p><a href="<?php echo esc_url( $list ); ?>"><?php esc_html_e( 'All competitors', 'swim-club-manager' ); ?> →</a></p>
            <?php endif; ?>
        </aside>
    </div>
</div>
        <?php
        return (string) ob_get_clean();
    }

    /** Whether a norm exists for this event, but can't be picked because the member's gender is not entered. */
    private static function needs_gender( int $member_id, string $event, string $pool ): bool {
        if ( '' !== (string) get_post_meta( $member_id, '_swimclma_gender', true ) ) {
            return false;
        }
        $born = (int) substr( (string) get_post_meta( $member_id, '_swimclma_date_of_birth', true ), 0, 4 );
        foreach ( Norms::all() as $n ) {
            if ( $n['pool'] !== $pool || $born < $n['from'] || $born > $n['to'] ) {
                continue;
            }
            if ( empty( $n['points'] ) ? $n['event'] === $event : isset( Norms::base_times()[ $pool ]['f'][ $event ] ) ) {
                return true;
            }
        }
        return false;
    }

    /** What to say in place of a norm when the gender is missing: only to staff and the member's own parent. */
    private static function gender_note( int $member_id ): string {
        if ( current_user_can( Capabilities::CAP_MANAGE_MEMBERS ) ) {
            return __( 'Enter the gender to show the norm.', 'swim-club-manager' );
        }
        $user_id = get_current_user_id();
        if ( $user_id && $user_id === (int) get_post_meta( $member_id, '_swimclma_linked_user_id', true ) ) {
            return __( 'The norm will show once the club enters the gender.', 'swim-club-manager' );
        }
        return '';
    }

    /** @param array<int, array<string,mixed>> $bests */
    public static function bests_table( int $member_id, array $bests ): void {
        if ( ! $bests ) {
            echo '<p class="sc-sw-note">' . esc_html__( 'No results yet.', 'swim-club-manager' ) . '</p>';
            return;
        }
        $with_norms  = (bool) Norms::all();
        $gender      = (string) get_post_meta( $member_id, '_swimclma_gender', true );
        $gender_note = $with_norms && ! $gender ? self::gender_note( $member_id ) : '';
        ?>
        <div class="sc-sw-table-wrap">
            <table class="sc-sw-table">
                <thead><tr>
                    <th><?php esc_html_e( 'Event', 'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Time', 'swim-club-manager' ); ?></th>
                    <?php if ( $gender ) : ?>
                        <th><abbr title="<?php esc_attr_e( 'World Aquatics points', 'swim-club-manager' ); ?>"><?php esc_html_e( 'Points', 'swim-club-manager' ); ?></abbr></th>
                    <?php endif; ?>
                    <th><?php esc_html_e( 'Pool', 'swim-club-manager' ); ?></th>
                    <th><?php esc_html_e( 'Date', 'swim-club-manager' ); ?></th>
                    <?php if ( $with_norms ) : ?>
                        <th><?php esc_html_e( 'Norm', 'swim-club-manager' ); ?></th>
                    <?php endif; ?>
                </tr></thead>
                <tbody>
                    <?php foreach ( $bests as $best ) : ?>
                        <tr>
                            <td><?php echo esc_html( $best['event'] ); ?></td>
                            <td><b><?php echo esc_html( $best['time'] ); ?></b></td>
                            <?php if ( $gender ) :
                                $points = null !== $best['seconds'] ? Norms::points( (float) $best['seconds'], $best['slug'], $best['pool'], $gender ) : null;
                                ?>
                                <td><?php echo esc_html( null !== $points ? (string) $points : '—' ); ?></td>
                            <?php endif; ?>
                            <td><?php echo esc_html( $best['pool'] ? $best['pool'] . ' m' : '—' ); ?></td>
                            <td title="<?php echo esc_attr( $best['competition'] ); ?>"><?php echo esc_html( $best['date'] ? wp_date( 'j. n. Y.', strtotime( $best['date'] ) ) : '—' ); ?></td>
                            <?php if ( $with_norms ) :
                                $norm = null !== $best['seconds'] ? Norms::status( $member_id, $best['slug'], $best['pool'], (float) $best['seconds'] ) : null;
                                ?>
                                <td class="sc-sw-norm">
                                    <?php if ( ! $norm && $gender_note && null !== $best['seconds'] && self::needs_gender( $member_id, $best['slug'], $best['pool'] ) ) : ?>
                                        <small><?php echo esc_html( $gender_note ); ?></small>
                                    <?php elseif ( ! $norm ) : ?>
                                        <span class="sc-sw-dash">—</span>
                                    <?php elseif ( $norm['met'] ) : ?>
                                        <span class="sc-sw-pill sc-sw-pill--ok">✓ <?php echo esc_html( $norm['name'] ); ?></span>
                                    <?php else : ?>
                                        <span class="sc-sw-pill">
                                            <?php
                                            /* translators: %s: time still needed, e.g. 1.32 s */
                                            echo esc_html( sprintf( __( '%s to go', 'swim-club-manager' ), Norms::format_gap( $norm['gap'] ) ) );
                                            ?>
                                        </span>
                                        <small><?php echo esc_html( $norm['name'] . ' · ' . $norm['time'] ); ?></small>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    // ── [swimclma_competitors] ────────────────────────────────────────────────

    public function competitors( $atts ): string {
        $ids = get_posts( [
            'post_type'   => PostTypes\Member::POST_TYPE,
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields'      => 'ids',
            'orderby'     => 'title',
            'order'       => 'ASC',
            'meta_key'    => '_swimclma_is_contestant', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- one query, competitors only.
            'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        ] );

        $groups = [];
        foreach ( $ids as $member_id ) {
            if ( ! self::is_public( (int) $member_id ) ) {
                continue;
            }
            $group                = (int) get_post_meta( $member_id, '_swimclma_group_id', true );
            $groups[ $group ][]   = (int) $member_id;
        }
        if ( ! $groups ) {
            return '<div class="swimclma-competitors"><p>' . esc_html__( 'No competitors to show yet.', 'swim-club-manager' ) . '</p></div>';
        }
        uksort( $groups, static fn( $a, $b ) => strcmp( $a ? get_the_title( $a ) : 'zzz', $b ? get_the_title( $b ) : 'zzz' ) );

        ob_start();
        echo '<div class="swimclma-competitors">';
        foreach ( $groups as $group => $members ) {
            echo '<h3 class="sc-cp-group">' . esc_html( $group ? get_the_title( $group ) : __( 'Other competitors', 'swim-club-manager' ) ) . '</h3><ul class="sc-cp-grid">';
            foreach ( $members as $member_id ) {
                $first = (string) get_post_meta( $member_id, '_swimclma_first_name', true );
                $last  = (string) get_post_meta( $member_id, '_swimclma_last_name', true );
                $name  = trim( "$first $last" ) ?: get_the_title( $member_id );
                $born  = substr( (string) get_post_meta( $member_id, '_swimclma_date_of_birth', true ), 0, 4 );
                $url   = self::url( $member_id );
                $count = count( self::data( $member_id )['bests'] );
                echo '<li class="sc-cp-card">';
                echo '<span class="sc-sw-avatar" aria-hidden="true">' . esc_html( mb_strtoupper( mb_substr( $first ?: $name, 0, 1 ) . mb_substr( $last, 0, 1 ) ) ) . '</span><span>';
                echo $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $name ) . '</a>' : '<b>' . esc_html( $name ) . '</b>';
                echo '<small>' . esc_html( implode( ' · ', array_filter( [
                    $born,
                    /* translators: %d: number of personal bests */
                    $count ? sprintf( _n( '%d personal best', '%d personal bests', $count, 'swim-club-manager' ), $count ) : '',
                ] ) ) ) . '</small></span></li>';
            }
            echo '</ul>';
        }
        echo '</div>';
        return (string) ob_get_clean();
    }
}
