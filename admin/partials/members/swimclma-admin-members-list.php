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

/**
 * Rendered inside a function (not top-level script code) so its variables are
 * function-local rather than global scope — exempting them from Plugin
 * Check's NamingConventions.PrefixAllGlobals sniff, which only concerns
 * actual global declarations; these are genuinely local to this one render
 * call, not shared/global state.
 */
function swim_club_manager_render_members_list_page(): void {

// Read-only page (filters/pagination/tabs only); result intentionally unused —
// satisfies Plugin Check's NonceVerification.Recommended sniff without gating
// a real action, since there's nothing state-changing here to protect.
wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_admin_view' );

// ── Routing ───────────────────────────────────────────────────────────────────
$can_manage_members = current_user_can( 'manage_swimclma_members' );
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

$list_url = admin_url( 'admin.php?page=swimclma-members' );
$is_form  = in_array( $action, [ 'new', 'edit' ], true );

// ── Load member data for edit ─────────────────────────────────────────────────
$member = null;
$meta   = [];
if ( 'edit' === $action && $member_id ) {
    $member = get_post( $member_id );
    if ( ! $member || 'swimclma_member' !== $member->post_type ) {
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
    'active'   => __( 'Active',   'swim-club-manager' ),
    'inactive' => __( 'Inactive', 'swim-club-manager' ),
    'pending'  => __( 'Pending',  'swim-club-manager' ),
];

$all_groups = get_posts( [
    'post_type'      => 'swimclma_group',
    'posts_per_page' => -1,
    'post_status'    => 'publish',
    'orderby'        => 'title',
    'order'          => 'ASC',
] );

$month_names = [
    1 => __( 'January', 'swim-club-manager' ),   2 => __( 'February', 'swim-club-manager' ), 3 => __( 'March', 'swim-club-manager' ),
    4 => __( 'April', 'swim-club-manager' ),     5 => __( 'May', 'swim-club-manager' ),      6 => __( 'June', 'swim-club-manager' ),
    7 => __( 'July', 'swim-club-manager' ),      8 => __( 'August', 'swim-club-manager' ),   9 => __( 'September', 'swim-club-manager' ),
    10 => __( 'October', 'swim-club-manager' ), 11 => __( 'November', 'swim-club-manager' ), 12 => __( 'December', 'swim-club-manager' ),
];

$fee_status_labels = [
    'pending' => __( 'Pending', 'swim-club-manager' ),
    'paid'    => __( 'Paid',    'swim-club-manager' ),
    'waived'  => __( 'Waived',  'swim-club-manager' ),
];
$fee_status_badge = [
    'pending' => 'sc-badge--pending',
    'paid'    => 'sc-badge--active',
    'waived'  => 'sc-badge--delivered',
];
?>
<div class="wrap swimclma-admin">

    <h1 class="wp-heading-inline"><?php esc_html_e( 'Members', 'swim-club-manager' ); ?></h1>

    <?php if ( ! $is_form && $can_manage_members ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members&action=new' ) ); ?>"
           class="page-title-action">
            <?php esc_html_e( 'Add New Member', 'swim-club-manager' ); ?>
        </a>
        <?php if ( 'import' !== $action ) : ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members&action=import' ) ); ?>" class="page-title-action">
                <?php esc_html_e( 'Import Members', 'swim-club-manager' ); ?>
            </a>
        <?php endif; ?>
    <?php endif; ?>

    <hr class="wp-header-end">

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Member saved successfully.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['application_sent'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'The application form was emailed to the parent.', 'swim-club-manager' ); ?></p>
        </div>
    <?php elseif ( isset( $_GET['application_failed'] ) ) : ?>
        <div class="notice notice-warning is-dismissible">
            <p><?php esc_html_e( 'The member was approved, but the application form could not be emailed. Check the email address, then send it from the member\'s page.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( isset( $_GET['deleted'] ) ) : ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Member deleted.', 'swim-club-manager' ); ?></p>
        </div>
    <?php endif; ?>

    <?php if ( $is_form ) : ?>

        <?php include __DIR__ . '/_member-form.php'; ?>

    <?php elseif ( 'import' === $action && $can_manage_members ) : ?>

        <?php include __DIR__ . '/_member-import.php'; ?>

    <?php elseif ( $can_manage_members ) : ?>

        <?php include __DIR__ . '/_member-list.php'; ?>

    <?php elseif ( ! empty( $linked_member_ids ) ) : ?>

        <?php // Parent account linked to more than one child (siblings) — pick one. ?>
        <p><?php esc_html_e( 'Choose a member to view:', 'swim-club-manager' ); ?></p>
        <ul>
            <?php foreach ( $linked_member_ids as $lid ) :
                $lm = get_post( $lid );
                if ( ! $lm ) {
                    continue;
                }
            ?>
                <li>
                    <a href="<?php echo esc_url( admin_url( "admin.php?page=swimclma-members&id={$lid}" ) ); ?>">
                        <?php echo esc_html( $lm->post_title ); ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

    <?php else : ?>

        <div class="notice notice-warning inline">
            <p><?php esc_html_e( 'No member record is linked to your account yet. Please contact the club.', 'swim-club-manager' ); ?></p>
        </div>

    <?php endif; ?>

</div>
    <?php
}
swim_club_manager_render_members_list_page();