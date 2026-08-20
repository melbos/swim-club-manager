<?php
/**
 * Public member list — [swimclma_member_list] shortcode output.
 *
 * Staff-only: Shortcodes::member_list() already requires manage_swimclma_members
 * before this partial is ever included, so no capability check happens here.
 *
 * Expects $members (array<WP_Post>), $pagination and $list_base_url in scope
 * from Shortcodes::member_list().
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff. The three inputs above
 * are passed in explicitly since a function's scope doesn't automatically
 * inherit the including method's local variables the way top-level script
 * code would.
 *
 * @param array<\WP_Post> $members
 * @param array           $pagination
 * @param string          $list_base_url
 */
function swim_club_manager_render_member_list( array $members, array $pagination, string $list_base_url ): void {

$statuses = [
    'active'   => __( 'Active',   'swim-club-manager' ),
    'inactive' => __( 'Inactive', 'swim-club-manager' ),
    'pending'  => __( 'Pending',  'swim-club-manager' ),
];

$attendance_month       = \SwimClub\PostTypes\Member::last_month_key();
$attendance_month_label = date_i18n( 'F Y', strtotime( $attendance_month . '-01' ) );
?>
<div class="sc-member-list">

    <?php if ( empty( $members ) ) : ?>
        <p><?php esc_html_e( 'No members found.', 'swim-club-manager' ); ?></p>
    <?php else : ?>

    <table class="sc-ml-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Name',       'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'Birthday',   'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'City',       'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'Group',      'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'Status',     'swim-club-manager' ); ?></th>
                <th><?php esc_html_e( 'Contestant', 'swim-club-manager' ); ?></th>
                <th>
                    <?php esc_html_e( 'Attendance Rate', 'swim-club-manager' ); ?>
                    <br><span class="sc-ml-muted"><?php echo esc_html( $attendance_month_label ); ?></span>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $members as $m ) :
                $dob        = get_post_meta( $m->ID, '_swimclma_date_of_birth',   true );
                $city       = get_post_meta( $m->ID, '_swimclma_city',           true );
                $group_id   = (int) get_post_meta( $m->ID, '_swimclma_group_id', true );
                $group      = $group_id ? get_the_title( $group_id ) : '—';
                $status     = get_post_meta( $m->ID, '_swimclma_status',         true ) ?: 'active';
                $contestant = (int) get_post_meta( $m->ID, '_swimclma_is_contestant', true );
                $attendance_rate = \SwimClub\PostTypes\Member::attendance_rate_for_month( $m->ID, $attendance_month );

                $age_str = '';
                if ( $dob ) {
                    try {
                        $age_str = ( new DateTime() )->diff( new DateTime( $dob ) )->y . ' ' . __( 'y', 'swim-club-manager' );
                    } catch ( Exception $e ) {
                        // ignore malformed date
                    }
                }
            ?>
            <tr>
                <td data-colname="<?php esc_attr_e( 'Name', 'swim-club-manager' ); ?>"><?php echo esc_html( $m->post_title ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Birthday', 'swim-club-manager' ); ?>">
                    <?php if ( $dob ) : ?>
                        <?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $dob ) ) ); ?>
                        <?php if ( $age_str ) : ?><span class="sc-ml-muted"> (<?php echo esc_html( $age_str ); ?>)</span><?php endif; ?>
                    <?php else : ?>
                        —
                    <?php endif; ?>
                </td>
                <td data-colname="<?php esc_attr_e( 'City', 'swim-club-manager' ); ?>"><?php echo esc_html( $city ?: '—' ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Group', 'swim-club-manager' ); ?>"><?php echo esc_html( $group ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Status', 'swim-club-manager' ); ?>">
                    <span class="sc-ml-badge sc-ml-badge--<?php echo esc_attr( $status ); ?>">
                        <?php echo esc_html( $statuses[ $status ] ?? ucfirst( $status ) ); ?>
                    </span>
                </td>
                <td data-colname="<?php esc_attr_e( 'Contestant', 'swim-club-manager' ); ?>">
                    <?php echo $contestant ? esc_html__( 'Yes', 'swim-club-manager' ) : '—'; ?>
                </td>
                <td data-colname="<?php esc_attr_e( 'Attendance Rate', 'swim-club-manager' ); ?>">
                    <?php echo esc_html( number_format_i18n( $attendance_rate, 1 ) ); ?>%
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php \SwimClub\Pagination::render_links(
        $list_base_url, 'member_page', $pagination['current_page'], $pagination['total_pages']
    ); ?>

    <?php endif; ?>

</div>
<?php
}
swim_club_manager_render_member_list( $members, $pagination, $list_base_url );