<?php
/**
 * Competitions → Import results: choose a LENEX or SDIF file, then say which
 * swimmer in it is which member.
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

use SwimClub\Admin\Controllers\ResultsImportController;
use SwimClub\ResultsFile;

/** Rendered in a function so its variables stay local. */
function swim_club_manager_render_results_import(): void {
	$notice = get_transient( ResultsImportController::notice_key() );
	delete_transient( ResultsImportController::notice_key() );
	$data = get_transient( ResultsImportController::data_key() );

	if ( is_array( $notice ) ) {
		printf( '<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $notice['type'] ), esc_html( $notice['text'] ) );
	}

	if ( ! is_array( $data ) ) {
		?>
		<p style="max-width:46em;">
			<?php esc_html_e( 'After a meet, the organiser publishes a result file made by their meet software. Upload it here and the times of your swimmers are added to their results and personal bests. Nothing is saved until you have checked the swimmers on the next screen.', 'swim-club-manager' ); ?>
		</p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="sc-import-box">
			<?php wp_nonce_field( 'swimclma_results_read', 'swimclma_results_nonce' ); ?>
			<input type="hidden" name="action" value="swimclma_results_read">
			<h2><label for="swimclma_results_file"><?php esc_html_e( 'Result file', 'swim-club-manager' ); ?></label></h2>
			<p><input type="file" id="swimclma_results_file" name="swimclma_results_file" accept=".lef,.lxf,.xml,.zip,.sd3,.cl2,.txt" required></p>
			<p class="description">
				<?php esc_html_e( 'LENEX (.lef or .lxf), as exported by SPLASH Meet Manager and used by most European federations, or SDIF (.sd3 or .cl2), as exported by Hy-Tek Meet Manager and used in the USA. Times from yard pools are left out, because the club keeps 25 m and 50 m pools.', 'swim-club-manager' ); ?>
			</p>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Read the file', 'swim-club-manager' ); ?></button></p>
		</form>
		<?php
		return;
	}

	$members = ResultsFile::members();
	$labels  = [];
	foreach ( $members as $id => $m ) {
		$labels[ $id ] = trim( $m['first'] . ' ' . $m['last'] ) . ( $m['born'] ? ' (' . substr( $m['born'], 0, 4 ) . ')' : '' );
	}
	asort( $labels, SORT_NATURAL | SORT_FLAG_CASE );

	// Clubs with at least one of our members are shown in full; the rest only counted.
	$found = [];
	$clubs = [];
	foreach ( $data['swimmers'] as $index => $swimmer ) {
		$found[ $index ] = ResultsFile::matches( $swimmer, $members );
		if ( $found[ $index ] ) {
			$clubs[ $swimmer['club'] ] = true;
		}
	}
	$rows   = array_filter( $data['swimmers'], static fn( $s ) => isset( $clubs[ $s['club'] ] ) );
	$others = count( $data['swimmers'] ) - count( $rows );
	$pool   = $data['meet']['pool'] ? $data['meet']['pool'] . ' m' : '';
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'swimclma_results_run', 'swimclma_results_nonce' ); ?>
		<input type="hidden" name="action" value="swimclma_results_run">

		<h2 style="margin-bottom:4px;">
			<?php echo esc_html( implode( ' · ', array_filter( [ $data['meet']['name'], $data['meet']['date'] ? date_i18n( get_option( 'date_format' ), strtotime( $data['meet']['date'] ) ) : '', $data['meet']['city'], $pool ] ) ) ); ?>
		</h2>
		<p class="description">
			<?php
			/* translators: 1: LENEX or SDIF, 2: number of swimmers */
			echo esc_html( sprintf( __( '%1$s file with results of %2$d swimmers.', 'swim-club-manager' ), $data['format'], count( $data['swimmers'] ) ) );
			if ( $data['skipped']['yards'] ) {
				echo ' ' . esc_html( sprintf(
					/* translators: %d: number of swims */
					_n( '%d swim in a yard pool was left out.', '%d swims in a yard pool were left out.', $data['skipped']['yards'], 'swim-club-manager' ),
					$data['skipped']['yards']
				) );
			}
			?>
		</p>
		<p>
			<label for="swimclma_meet_name"><?php esc_html_e( 'Name of the meet in the results', 'swim-club-manager' ); ?></label><br>
			<input type="text" id="swimclma_meet_name" name="meet_name" class="regular-text" value="<?php echo esc_attr( $data['meet']['name'] ); ?>">
		</p>

		<?php if ( ! $rows ) : ?>
			<div class="notice notice-warning inline"><p><?php esc_html_e( 'None of the swimmers in this file matches a member by name and year of birth. Check that the members have their date of birth filled in.', 'swim-club-manager' ); ?></p></div>
		<?php else : ?>
			<table class="widefat striped" style="max-width:60em;">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Swimmer in the file', 'swim-club-manager' ); ?></th>
						<th><?php esc_html_e( 'Results', 'swim-club-manager' ); ?></th>
						<th><?php esc_html_e( 'Member', 'swim-club-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $rows as $index => $swimmer ) : ?>
					<?php
					// Only one match is taken for granted; two members with the same name and year need a person.
					$pick = 1 === count( $found[ $index ] ) ? $found[ $index ][0] : 0;
					?>
					<tr>
						<td>
							<strong><?php echo esc_html( $swimmer['first'] . ' ' . $swimmer['last'] ); ?></strong><br>
							<span class="description"><?php echo esc_html( implode( ' · ', array_filter( [ $swimmer['born'] ? substr( $swimmer['born'], 0, 4 ) : '', $swimmer['club'] ] ) ) ); ?></span>
						</td>
						<td>
							<?php
							$swims = [];
							foreach ( $swimmer['times'] as $swim ) {
								[ $p, $d ] = explode( '|', $swim['discipline'], 2 );
								$swims[]   = ( \SwimClub\PostTypes\Competition::DISCIPLINES[ $d ] ?? $d ) . ' ' . $swim['time'] . ( $pool ? '' : " ({$p} m)" );
							}
							echo esc_html( implode( ', ', $swims ) );
							?>
						</td>
						<td>
							<select name="member[<?php echo esc_attr( $index ); ?>]" aria-label="<?php esc_attr_e( 'Member', 'swim-club-manager' ); ?>">
								<option value="0"><?php esc_html_e( '— not imported —', 'swim-club-manager' ); ?></option>
								<?php foreach ( $labels as $id => $label ) : ?>
									<option value="<?php echo esc_attr( $id ); ?>" <?php selected( $pick, $id ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
							<?php if ( count( $found[ $index ] ) > 1 ) : ?>
								<br><span class="description"><?php esc_html_e( 'Several members match. Choose one.', 'swim-club-manager' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>

		<?php if ( $others ) : ?>
			<p class="description">
				<?php
				/* translators: %d: number of swimmers */
				echo esc_html( sprintf( _n( '%d swimmer from other clubs is not shown.', '%d swimmers from other clubs are not shown.', $others, 'swim-club-manager' ), $others ) );
				?>
			</p>
		<?php endif; ?>

		<p>
			<?php if ( $rows ) : ?>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Import results', 'swim-club-manager' ); ?></button>
			<?php endif; ?>
			<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=swimclma_results_cancel' ), 'swimclma_results_cancel' ) ); ?>"><?php esc_html_e( 'Choose another file', 'swim-club-manager' ); ?></a>
		</p>
	</form>
	<?php
}
swim_club_manager_render_results_import();
