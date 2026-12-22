<?php
/**
 * "Results from result files" box on a member's Results tab.
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

/** Staff only; parents see just the results. */
function swim_club_manager_render_member_results_file( int $member_id ): void {
	if ( ! current_user_can( 'manage_swimclma_members' ) ) {
		return;
	}
	$meets = \SwimClub\ResultsFile::stored( $member_id );
	$names = [];
	foreach ( $meets as $meet ) {
		$names[ $meet['key'] ] = $meet['name'] . ', ' . date_i18n( get_option( 'date_format' ), strtotime( $meet['date'] ) );
	}
	?>
	<div class="sc-results-file" style="margin:16px 0 24px;padding:12px 16px;border:1px solid #dcdcde;border-radius:4px;background:#fff;">
		<h3 style="margin:0 0 6px;"><?php esc_html_e( 'Results from result files', 'swim-club-manager' ); ?></h3>
		<?php if ( $names ) : ?>
			<p><?php echo esc_html( implode( '; ', $names ) ); ?></p>
		<?php else : ?>
			<p class="description"><?php esc_html_e( 'Times from a meet\'s LENEX or SDIF result file appear here after an import.', 'swim-club-manager' ); ?></p>
		<?php endif; ?>
		<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-competitions&action=results' ) ); ?>"><?php esc_html_e( 'Import a result file', 'swim-club-manager' ); ?></a>
			<?php if ( $names ) : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<?php wp_nonce_field( 'swimclma_results_forget', 'swimclma_results_nonce' ); ?>
					<input type="hidden" name="action" value="swimclma_results_forget">
					<input type="hidden" name="member_id" value="<?php echo esc_attr( $member_id ); ?>">
					<button type="submit" class="button"><?php esc_html_e( 'Remove these results', 'swim-club-manager' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
