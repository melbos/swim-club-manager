<?php
/**
 * Public member list — [sc_member_list] shortcode output.
 *
 * Staff-only: Shortcodes::member_list() already requires manage_sc_members
 * before this partial is ever included, so no capability check happens here.
 *
 * Expects $members (array<WP_Post>), $atts, $pagination and $list_base_url
 * in scope from Shortcodes::member_list().
 *
 * @package SwimClub\Public
 */

defined( 'ABSPATH' ) || exit;

$statuses = [
    'active'   => __( 'Active',   'sc-plugin' ),
    'inactive' => __( 'Inactive', 'sc-plugin' ),
    'pending'  => __( 'Pending',  'sc-plugin' ),
];

$attendance_month       = \SwimClub\PostTypes\Member::last_month_key();
$attendance_month_label = date_i18n( 'F Y', strtotime( $attendance_month . '-01' ) );
?>
<div class="sc-member-list">

    <?php if ( empty( $members ) ) : ?>
        <p><?php esc_html_e( 'No members found.', 'sc-plugin' ); ?></p>
    <?php else : ?>

    <table class="sc-ml-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Name',       'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'Birthday',   'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'City',       'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'Group',      'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'Status',     'sc-plugin' ); ?></th>
                <th><?php esc_html_e( 'Contestant', 'sc-plugin' ); ?></th>
                <th>
                    <?php esc_html_e( 'Attendance Rate', 'sc-plugin' ); ?>
                    <br><span class="sc-ml-muted"><?php echo esc_html( $attendance_month_label ); ?></span>
                </th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ( $members as $m ) :
                $dob        = get_post_meta( $m->ID, '_sc_date_of_birth',   true );
                $city       = get_post_meta( $m->ID, '_sc_city',           true );
                $group_id   = (int) get_post_meta( $m->ID, '_sc_group_id', true );
                $group      = $group_id ? get_the_title( $group_id ) : '—';
                $status     = get_post_meta( $m->ID, '_sc_status',         true ) ?: 'active';
                $contestant = (int) get_post_meta( $m->ID, '_sc_is_contestant', true );
                $attendance_rate = \SwimClub\PostTypes\Member::attendance_rate_for_month( $m->ID, $attendance_month );

                $age_str = '';
                if ( $dob ) {
                    try {
                        $age_str = ( new DateTime() )->diff( new DateTime( $dob ) )->y . ' ' . __( 'y', 'sc-plugin' );
                    } catch ( Exception $e ) {
                        // ignore malformed date
                    }
                }
            ?>
            <tr>
                <td data-colname="<?php esc_attr_e( 'Name', 'sc-plugin' ); ?>"><?php echo esc_html( $m->post_title ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Birthday', 'sc-plugin' ); ?>">
                    <?php if ( $dob ) : ?>
                        <?php echo esc_html( date_i18n( 'd.m.Y', strtotime( $dob ) ) ); ?>
                        <?php if ( $age_str ) : ?><span class="sc-ml-muted"> (<?php echo esc_html( $age_str ); ?>)</span><?php endif; ?>
                    <?php else : ?>
                        —
                    <?php endif; ?>
                </td>
                <td data-colname="<?php esc_attr_e( 'City', 'sc-plugin' ); ?>"><?php echo esc_html( $city ?: '—' ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Group', 'sc-plugin' ); ?>"><?php echo esc_html( $group ); ?></td>
                <td data-colname="<?php esc_attr_e( 'Status', 'sc-plugin' ); ?>">
                    <span class="sc-ml-badge sc-ml-badge--<?php echo esc_attr( $status ); ?>">
                        <?php echo esc_html( $statuses[ $status ] ?? ucfirst( $status ) ); ?>
                    </span>
                </td>
                <td data-colname="<?php esc_attr_e( 'Contestant', 'sc-plugin' ); ?>">
                    <?php echo $contestant ? esc_html__( 'Yes', 'sc-plugin' ) : '—'; ?>
                </td>
                <td data-colname="<?php esc_attr_e( 'Attendance Rate', 'sc-plugin' ); ?>">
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