    <?php defined( 'ABSPATH' ) || exit; ?>
    <?php
    /**
     * Rendered inside a function (not top-level script code) so its variables
     * are function-local rather than global scope — exempting them from Plugin
     * Check's NamingConventions.PrefixAllGlobals sniff. $member_id is passed
     * in explicitly since a function's scope doesn't automatically inherit
     * the including file's local variables the way top-level script code
     * would.
     *
     * @param int $member_id
     */
    function swim_club_manager_render_member_results_section( int $member_id ): void {
    ?>
    <?php /* ════════════════════════════════════════════════════ RESULTS ══ */ ?>

    <h2 style="margin-top:0;"><?php esc_html_e( 'Results', 'swim-club-manager' ); ?></h2>
    <p class="description" style="margin-top:-6px;">
        <?php esc_html_e( 'Personal-best times per discipline, derived from the competition entries logged above.', 'swim-club-manager' ); ?>
    </p>

    <?php
        // croswimspace.org holds Croatian swimmers only, so it is offered on Croatian sites
        // or once a member is linked; result files work for any country.
        if ( str_starts_with( get_locale(), 'hr' ) || get_post_meta( $member_id, \SwimClub\Croswim::META_ID, true ) ) {
            require_once __DIR__ . '/_member-croswim.php';
            swim_club_manager_render_member_croswim( $member_id );
        }
        require_once __DIR__ . '/_member-results-file.php';
        swim_club_manager_render_member_results_file( $member_id );

        $results             = \SwimClub\DB\CompetitionEntries::get_personal_bests( $member_id );
        $results_base_url    = admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=results" );
        require_once SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/swimclma-public-member-results.php';
        swim_club_manager_render_member_results( $member_id, $results, $results_base_url );
    ?>
    <?php
    }
    swim_club_manager_render_member_results_section( $member_id );