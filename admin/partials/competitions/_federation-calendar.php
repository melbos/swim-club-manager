<?php
/**
 * Competitions → Federation calendar: fetch the federation's meets and choose
 * the ones the club enters.
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

use SwimClub\Admin\Controllers\FederationCalendarController;
use SwimClub\FederationCalendar;

/** Rendered in a function so its variables stay local. */
function swim_club_manager_render_federation_calendar( array $type_labels ): void {
	$notice = get_transient( FederationCalendarController::notice_key() );
	delete_transient( FederationCalendarController::notice_key() );
	$edit_url = static fn( int $id ): string => admin_url( "admin.php?page=swimclma-competitions&action=edit&id={$id}" );

	if ( is_array( $notice ) ) {
		?>
		<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible"><p>
			<?php echo esc_html( $notice['text'] ); ?>
			<?php if ( ! empty( $notice['edit'] ) ) : ?>
				<a href="<?php echo esc_url( $edit_url( (int) $notice['edit'] ) ); ?>"><?php esc_html_e( 'Edit competition', 'swim-club-manager' ); ?></a>
			<?php endif; ?>
		</p></div>
		<?php
	}

	$data = FederationCalendar::stored();
	?>
	<h2><?php esc_html_e( 'Federation calendar', 'swim-club-manager' ); ?></h2>
	<p style="max-width:46em;">
		<?php esc_html_e( 'Fetch the competitions of the Croatian Swimming Federation from croswim.org and add the ones your club enters. An added competition appears at once in the club calendar on your website.', 'swim-club-manager' ); ?>
	</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'swimclma_federation_fetch', 'swimclma_federation_nonce' ); ?>
		<input type="hidden" name="action" value="swimclma_federation_fetch">
		<p>
			<button type="submit" class="button<?php echo $data ? '' : ' button-primary'; ?>">
				<?php echo $data ? esc_html__( 'Fetch again', 'swim-club-manager' ) : esc_html__( 'Fetch the calendar', 'swim-club-manager' ); ?>
			</button>
			<?php if ( $data ) : ?>
				<span class="description">
					<?php
					/* translators: %s: date and time */
					echo esc_html( sprintf( __( 'Fetched %s', 'swim-club-manager' ), wp_date( 'j. n. Y. H:i', $data['fetched'] ) ) );
					?>
				</span>
			<?php endif; ?>
		</p>
	</form>
	<?php
	if ( ! $data ) {
		return;
	}

	$today = current_time( 'Y-m-d' );
	$meets = array_filter( $data['meets'], static fn( $m ) => $m['end'] >= $today );
	if ( ! $meets ) {
		echo '<p>' . esc_html__( 'The federation has no upcoming competitions in its calendar.', 'swim-club-manager' ) . '</p>';
		return;
	}

	$added   = FederationCalendar::added();
	$by_date = [];
	foreach ( get_posts( [ 'post_type' => 'swimclma_competition', 'post_status' => 'publish', 'posts_per_page' => -1 ] ) as $post ) {
		if ( ! in_array( $post->ID, $added, true ) ) {
			$by_date[ (string) get_post_meta( $post->ID, '_swimclma_date_start', true ) ][] = $post->post_title;
		}
	}
	$names = [];
	foreach ( get_terms( [ 'taxonomy' => 'swimclma_age_category', 'hide_empty' => false ] ) as $term ) {
		$names[ $term->slug ] = $term->name;
	}
	?>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<?php wp_nonce_field( 'swimclma_federation_add', 'swimclma_federation_nonce' ); ?>
		<input type="hidden" name="action" value="swimclma_federation_add">
		<div style="overflow-x:auto;">
		<table class="wp-list-table widefat striped" style="min-width:760px;">
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Date', 'swim-club-manager' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Name', 'swim-club-manager' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Pool', 'swim-club-manager' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Categories', 'swim-club-manager' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Club calendar', 'swim-club-manager' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $meets as $meet ) :
					$post_id = $added[ $meet['id'] ] ?? 0;
					$same    = $post_id ? [] : ( $by_date[ $meet['start'] ] ?? [] );
					$moved   = $post_id && (string) get_post_meta( $post_id, '_swimclma_date_start', true ) !== $meet['start'];
					$details = array_filter( [ $type_labels[ $meet['type'] ] ?? '', $meet['groups'] ] );
					?>
					<tr>
						<td style="white-space:nowrap;"><?php echo esc_html( swim_club_manager_format_date_range( $meet['start'], $meet['end'] ) ); ?></td>
						<td>
							<strong><?php echo esc_html( $meet['name'] ); ?></strong>
							<?php if ( $details ) : ?>
								<br><span class="description"><?php echo esc_html( implode( ' · ', $details ) ); ?></span>
							<?php endif; ?>
							<?php if ( $meet['rules'] ) : ?>
								<br><a href="<?php echo esc_url( $meet['rules'] ); ?>"><?php esc_html_e( 'Rules (PDF)', 'swim-club-manager' ); ?><span class="screen-reader-text"> <?php echo esc_html( $meet['name'] ); ?></span></a>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $meet['pool'] ? $meet['pool'] . ' m' : '—' ); ?></td>
						<td><?php echo $meet['categories'] ? esc_html( implode( ', ', array_map( static fn( $s ) => $names[ $s ] ?? $s, $meet['categories'] ) ) ) : esc_html__( 'All categories', 'swim-club-manager' ); ?></td>
						<td>
							<?php if ( $post_id ) : ?>
								✓ <?php esc_html_e( 'Added', 'swim-club-manager' ); ?> ·
								<a href="<?php echo esc_url( $edit_url( $post_id ) ); ?>"><?php esc_html_e( 'Edit', 'swim-club-manager' ); ?><span class="screen-reader-text"> <?php echo esc_html( $meet['name'] ); ?></span></a>
								<?php if ( $moved ) : ?>
									<br><strong><?php esc_html_e( 'The date in your calendar is different. Check it.', 'swim-club-manager' ); ?></strong>
								<?php endif; ?>
							<?php else : ?>
								<button type="submit" class="button" name="federation_id" value="<?php echo esc_attr( (string) $meet['id'] ); ?>">
									<?php esc_html_e( 'Add to club calendar', 'swim-club-manager' ); ?><span class="screen-reader-text"> <?php echo esc_html( $meet['name'] ); ?></span>
								</button>
								<?php if ( $same ) : ?>
									<br><span class="description">
										<?php
										/* translators: %s: names of competitions */
										echo esc_html( sprintf( __( 'On that day you already have: %s', 'swim-club-manager' ), implode( ', ', $same ) ) );
										?>
									</span>
								<?php endif; ?>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</form>
	<?php
}

swim_club_manager_render_federation_calendar( $type_labels );
