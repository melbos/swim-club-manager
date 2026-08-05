    <?php defined( 'ABSPATH' ) || exit; ?>
    <?php /* ════════════════════════════════════════════════════ RESULTS ══ */ ?>

    <h2 style="margin-top:0;"><?php esc_html_e( 'Results', 'swim-club-manager' ); ?></h2>
    <p class="description" style="margin-top:-6px;">
        <?php esc_html_e( 'Personal-best times per discipline, derived from the competition entries logged above.', 'swim-club-manager' ); ?>
    </p>

    <?php
        $results             = \SwimClub\DB\CompetitionEntries::get_personal_bests( $member_id );
        $results_base_url    = admin_url( "admin.php?page=sc-members&action=edit&id={$member_id}&tab=results" );
        include SWIM_CLUB_MANAGER_PLUGIN_DIR . 'public/partials/sc-public-member-results.php';
    ?>