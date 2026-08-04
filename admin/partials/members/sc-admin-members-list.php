<?php
/**
 * Members admin page — routing shell.
 *
 * Loads shared data (current action, member record, lookup tables) and
 * dispatches to the list view or the add/edit form (which itself renders
 * the fee / equipment / competition sections as tabs when editing).
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

// ── Routing ───────────────────────────────────────────────────────────────────
$can_manage_members = current_user_can( 'manage_sc_members' );
$linked_member_ids  = [];

if ( $can_manage_members ) {
    $action    = isset( $_GET['action'] ) ? sanitize_key( $_GET['action'] ) : 'list';
    $member_id = isset( $_GET['id'] )     ? absint( $_GET['id'] )           : 0;
} else {
    // View-only (Parent) accounts never see the full list or another
    // family's record — always land on their own linked child(ren), and
    // ignore any ?action=/?id= tampering.
    $linked_member_ids = \SwimClub\PostTypes\Member::linked_member_ids( get_current_user_id() );
    $requested_id      = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;

    if ( $requested_id && in_array( $requested_id, $linked_member_ids, true ) ) {
        $member_id = $requested_id;
    } elseif ( 1 === count( $linked_member_ids ) ) {
        $member_id = $linked_member_ids[0];
    } else {
        $member_id = 0;
    }
    $action = $member_id ? 'edit' : 'list';
}

$list_url = admin_url( 'admin.php?page=sc-members' );
$is_form  = in_array( $action, [ 'new', 'edit' ], true );

// ── Load member data for edit ─────────────────────────────────────────────────
$member = null;
$meta   = [];
if ( 'edit' === $action && $member_id ) {
    $member = get_post( $member_id );
    if ( ! $member || 'sc_member' !== $member->post_type ) {
        $action  = 'list';
        $is_form = false;
    } else {
        foreach ( array_keys( \SwimClub\PostTypes\Member::META_FIELDS ) as $key ) {
            $meta[ $key ] = get_post_meta( $member_id, $key, true );
        }
    }
}

// ── Shared data ───────────────────────────────────────────────────────────────
$statuses = [
    'active'   => __( 'Active',   'sc-plugin' ),
    'inactive' => __( 'Inactive', 'sc-plugin' ),
    'pending'  => __( 'Pending',  'sc-plugin' ),
];

$all_groups = get_posts( [
    'post_type'      => 'sc_group',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'title',
    'order'          => 'ASC',
] );

$month_names = [
    1 => __( 'January', 'sc-plugin' ),   2 => __( 'February', 'sc-plugin' ), 3 => __( 'March', 'sc-plugin' ),
    4 => __( 'April', 'sc-plugin' ),     5 => __( 'May', 'sc-plugin' ),      6 => __( 'June', 'sc-plugin' ),
    7 => __( 'July', 'sc-plugin' ),      8 => __( 'August', 'sc-plugin' ),   9 => __( 'September', 'sc-plugin' ),
    10 => __( 'October', 'sc-plugin' ), 11 => __( 'November', 'sc-plugin' ), 12 => __( 'December', 'sc-plugin' ),
];

$fee_status_labels = [
    'pending' => __( 'Pending', 'sc-plugin' ),
    'paid'    => __( 'Paid',    'sc-plugin' ),
    'waived'  => __( 'Waived',  'sc-plugin' ),
];
$fee_status_badge = [
    'pending' => 'sc-badge--pending',
    'paid'    => 'sc-badge--active',
    'waived'  => 'sc-badge--delivered',
];
?>
<div class="wrap sc-admin">

    <h1 class="wp-heading-inline"><?php esc_html_e( 'Members', 'sc-plugin' ); ?></h1>

    <?php if ( ! $is_form && $can_manage_members ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=sc-members&action=new' ) ); ?>"
           class="page-title-action">
            <?php esc_html_e( 'Add New Member', 'sc-plugin' ); ?>
        </a>
    <?php endif; ?>

    <hr class="wp-header-end">

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Member saved successfully.', 'sc-plugin' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Member deleted.', 'sc-plugin' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( $is_form ) : ?>

        <?php include __DIR__ . '/_member-form.php'; ?>

    <?php elseif ( $can_manage_members ) : ?>

        <?php include __DIR__ . '/_member-list.php'; ?>

    <?php elseif ( ! empty( $linked_member_ids ) ) : ?>

        <?php // Parent account linked to more than one child (siblings) — pick one. ?>
        <p><?php esc_html_e( 'Choose a member to view:', 'sc-plugin' ); ?></p>
        <ul>
            <?php foreach ( $linked_member_ids as $lid ) :
                $lm = get_post( $lid );
                if ( ! $lm ) {
                    continue;
                }
            ?>
                <li>
                    <a href="<?php echo esc_url( admin_url( "admin.php?page=sc-members&id={$lid}" ) ); ?>">
                        <?php echo esc_html( $lm->post_title ); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

    <?php else : ?>

        <div class="notice notice-warning inline">
            <p><?php esc_html_e( 'No member record is linked to your account yet. Please contact the club.', 'sc-plugin' ); ?></p>
        </div>

    <?php endif; ?>

</div>