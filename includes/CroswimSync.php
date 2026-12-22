<?php
/**
 * Keeps results from croswimspace.org up to date without anyone pressing a
 * button. Switched on in Settings; off by default, because it contacts
 * croswimspace.org (the Croatian Swimming Federation's results database).
 *
 * Once a day, a few competitors at a time (those checked longest ago first):
 *  - a competitor already linked to a federation swimmer gets fresh results;
 *  - one who isn't linked yet is linked when exactly one federation swimmer
 *    has the same name and year of birth, and their results are imported.
 *    With several possible swimmers nothing is linked; staff choose on the
 *    member's Results tab.
 *
 * Only the member's name and year of birth are sent, as in the manual search.
 *
 * @package SwimClub
 */

namespace SwimClub;

defined( 'ABSPATH' ) || exit;

class CroswimSync {

    public const HOOK    = 'swimclma_croswim_sync';
    public const OPTION  = 'swimclma_croswim_auto';
    public const LAST    = 'swimclma_croswim_last_run';
    public const CHECKED = '_swimclma_croswim_checked';

    /** Members per run: a request takes about a second, and cron should stay short. */
    private const BATCH = 12;

    public static function is_on(): bool {
        return '1' === (string) get_option( self::OPTION, '0' );
    }

    public static function switch_to( bool $on ): void {
        update_option( self::OPTION, $on ? '1' : '0' );
        self::sync_schedule();
    }

    public static function sync_schedule(): void {
        $next = wp_next_scheduled( self::HOOK );
        if ( self::is_on() && ! $next ) {
            wp_schedule_event( time() + 300, 'daily', self::HOOK );
        } elseif ( ! self::is_on() && $next ) {
            wp_clear_scheduled_hook( self::HOOK );
        }
    }

    /** @return array{time:int, updated:int, linked:int, problems:int} */
    public static function run(): array {
        $run = [ 'time' => time(), 'updated' => 0, 'linked' => 0, 'problems' => 0 ];
        if ( ! self::is_on() ) {
            return $run;
        }
        foreach ( self::due() as $member_id ) {
            update_post_meta( $member_id, self::CHECKED, time() );
            $linked = (string) get_post_meta( $member_id, Croswim::META_ID, true );
            $id     = $linked;
            if ( '' === $id ) {
                $found = Croswim::find( $member_id );
                if ( is_wp_error( $found ) ) {
                    ++$run['problems'];
                    continue;
                }
                if ( 1 !== count( $found ) ) {
                    continue; // None, or several to choose from: staff decide.
                }
                $id = $found[0]['id'];
            }
            if ( is_wp_error( Croswim::import( $member_id, $id ) ) ) {
                ++$run['problems'];
            } else {
                ++$run[ '' === $linked ? 'linked' : 'updated' ];
            }
        }
        update_option( self::LAST, $run, false );
        return $run;
    }

    /** Active competitors with a name and birth date, checked longest ago first. @return int[] */
    public static function due(): array {
        $ids = get_posts( [
            'post_type'   => PostTypes\Member::POST_TYPE,
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields'      => 'ids',
            'meta_key'    => '_swimclma_is_contestant', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- daily cron, competitors only.
            'meta_value'  => '1', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
        ] );
        $ids = array_filter( $ids, static fn( $id ) => 'active' === ( get_post_meta( $id, '_swimclma_status', true ) ?: 'active' )
            && get_post_meta( $id, '_swimclma_date_of_birth', true ) );
        usort( $ids, static fn( $a, $b ) => (int) get_post_meta( $a, self::CHECKED, true ) <=> (int) get_post_meta( $b, self::CHECKED, true ) );
        return array_slice( array_map( 'intval', $ids ), 0, self::BATCH );
    }
}
