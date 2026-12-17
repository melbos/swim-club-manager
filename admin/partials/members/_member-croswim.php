<?php
/**
 * "Results from the Croatian Swimming Federation" box on the Results tab.
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

/** Staff only; parents see just the results. */
function swim_club_manager_render_member_croswim( int $member_id ): void {

if ( ! current_user_can( 'manage_swimclma_members' ) ) {
    return;
}

$linked_id = (string) get_post_meta( $member_id, \SwimClub\Croswim::META_ID, true );
$stored    = \SwimClub\Croswim::stored( $member_id );

$notice_key = \SwimClub\Admin\Controllers\CroswimController::notice_key( $member_id );
$notice     = get_transient( $notice_key );
delete_transient( $notice_key );
?>
<div class="sc-croswim" style="margin:16px 0 24px;padding:12px 16px;border:1px solid #dcdcde;border-radius:4px;background:#fff;">
    <h3 style="margin:0 0 6px;"><?php esc_html_e( 'Results from the Croatian Swimming Federation', 'swim-club-manager' ); ?></h3>

    <?php if ( is_array( $notice ) && ! empty( $notice['text'] ) ) : ?>
        <div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> inline"><p><?php echo esc_html( $notice['text'] ); ?></p></div>
    <?php endif; ?>

    <?php if ( $stored ) : ?>
        <p>
            <?php
            echo esc_html( sprintf(
                /* translators: 1: date and time, 2: club names */
                __( 'Last fetched: %1$s. Clubs: %2$s.', 'swim-club-manager' ),
                wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $stored['fetched'] ),
                implode( ', ', $stored['clubs'] )
            ) );
            ?>
            <a href="<?php echo esc_url( \SwimClub\Croswim::profile_url( $linked_id ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open on croswimspace.org', 'swim-club-manager' ); ?></a>
        </p>
    <?php else : ?>
        <p class="description">
            <?php esc_html_e( 'Finds the swimmer on croswimspace.org by name and year of birth and adds their official results to the table below. The member\'s first and last name are sent to that site.', 'swim-club-manager' ); ?>
        </p>
    <?php endif; ?>

    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <?php wp_nonce_field( 'swimclma_croswim_fetch', 'swimclma_croswim_nonce' ); ?>
            <input type="hidden" name="action" value="swimclma_croswim_fetch">
            <input type="hidden" name="member_id" value="<?php echo esc_attr( $member_id ); ?>">
            <?php if ( ! empty( $notice['found'] ) ) : ?>
                <?php foreach ( $notice['found'] as $swimmer ) : ?>
                    <p>
                        <label>
                            <input type="radio" name="croswim_id" value="<?php echo esc_attr( $swimmer['id'] ); ?>" required>
                            <?php echo esc_html( $swimmer['name'] . ', ' . date_i18n( 'd.m.Y', strtotime( $swimmer['born'] ) ) ); ?>
                        </label>
                        — <a href="<?php echo esc_url( \SwimClub\Croswim::profile_url( $swimmer['id'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Open on croswimspace.org', 'swim-club-manager' ); ?></a>
                    </p>
                <?php endforeach; ?>
            <?php endif; ?>
            <button type="submit" class="button button-primary">
                <?php echo $linked_id ? esc_html__( 'Refresh results', 'swim-club-manager' ) : esc_html__( 'Fetch results', 'swim-club-manager' ); ?>
            </button>
        </form>

        <?php if ( $linked_id ) : ?>
            <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
                <?php wp_nonce_field( 'swimclma_croswim_forget', 'swimclma_croswim_nonce' ); ?>
                <input type="hidden" name="action" value="swimclma_croswim_forget">
                <input type="hidden" name="member_id" value="<?php echo esc_attr( $member_id ); ?>">
                <button type="submit" class="button"><?php esc_html_e( 'Remove fetched results', 'swim-club-manager' ); ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>
    <?php
}
