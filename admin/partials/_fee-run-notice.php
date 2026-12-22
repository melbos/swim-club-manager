<?php
/**
 * Notice after sending payment slips to many members at once (enrolment fee
 * from Settings, entry fee from Competitions): how many went out, and who did
 * not get one.
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'swim_club_manager_fee_run_notice' ) ) {
    function swim_club_manager_fee_run_notice(): void {
        // Read-only flag set by our own redirect after a nonce-checked action.
        if ( ! isset( $_GET['fee_run'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            return;
        }
        $key = 'swimclma_fee_run_' . get_current_user_id();
        $run = get_transient( $key );
        delete_transient( $key );
        if ( ! is_array( $run ) ) {
            return;
        }
        ?>
        <div class="notice <?php echo $run['problems'] ? 'notice-warning' : 'notice-success'; ?> is-dismissible">
            <p>
                <?php
                /* translators: %d: number of payment slips */
                echo esc_html( sprintf( _n( '%d payment slip was sent.', '%d payment slips were sent.', (int) $run['sent'], 'swim-club-manager' ), (int) $run['sent'] ) );
                ?>
            </p>
            <?php if ( $run['problems'] ) : ?>
                <p><?php esc_html_e( 'These members did not get one:', 'swim-club-manager' ); ?></p>
                <ul style="list-style:disc;margin-left:20px;">
                    <?php foreach ( $run['problems'] as $problem ) : ?>
                        <li><?php echo esc_html( $problem ); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
        <?php
    }
}

swim_club_manager_fee_run_notice();
