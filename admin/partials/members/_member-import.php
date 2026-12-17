<?php
/**
 * Import of a members' list: choose a file or paste a list, check, import.
 *
 * @package SwimClub\Admin
 */

defined( 'ABSPATH' ) || exit;

use SwimClub\Admin\Controllers\MemberImportController;
use SwimClub\MemberImport;

/** Step 1: the file or the pasted list. */
function swim_club_manager_render_import_form(): void {
    $template_url = wp_nonce_url( admin_url( 'admin-post.php?action=swimclma_import_template' ), 'swimclma_import_template' );
    ?>
    <p>
        <?php esc_html_e( 'Bring in the list your club already has. Nothing is saved until you have checked it on the next screen.', 'swim-club-manager' ); ?>
    </p>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
        <?php wp_nonce_field( 'swimclma_import_read', 'swimclma_import_nonce' ); ?>
        <input type="hidden" name="action" value="swimclma_import_read">

        <div class="sc-import-box">
            <h2><label for="swimclma_file"><?php esc_html_e( 'From Excel', 'swim-club-manager' ); ?></label></h2>
            <p><input type="file" id="swimclma_file" name="swimclma_file" accept=".xlsx,.csv"></p>
            <p class="description">
                <?php esc_html_e( 'An Excel workbook (.xlsx) or a CSV file. The first sheet is read, and the columns are recognised by their headings, in any order: first name, last name, date of birth, OIB, parent, email, phone, address, group…', 'swim-club-manager' ); ?>
                <a href="<?php echo esc_url( $template_url ); ?>"><?php esc_html_e( 'Download an empty table', 'swim-club-manager' ); ?></a>
            </p>
        </div>

        <div class="sc-import-box">
            <h2><label for="swimclma_list"><?php esc_html_e( 'Or paste a list', 'swim-club-manager' ); ?></label></h2>
            <p><textarea id="swimclma_list" name="swimclma_list" rows="8" class="large-text" placeholder="<?php echo esc_attr( __( 'Swimming school 1', 'swim-club-manager' ) . "\n1. Ana Horvat, 2019.\n2. Ivan Babić, 2020." ); ?>"></textarea></p>
            <p class="description">
                <?php esc_html_e( 'Copy it from Word or Excel: the name of a group, and below it a swimmer in each row with the year of birth. Several groups next to each other in a table work too.', 'swim-club-manager' ); ?>
            </p>
        </div>

        <p><button type="submit" class="button button-primary"><?php esc_html_e( 'Continue', 'swim-club-manager' ); ?></button></p>
    </form>
    <?php
}

/** Step 2: what each column is, and what would happen. */
function swim_club_manager_render_import_preview( array $data, array $all_groups ): void {
    $items   = MemberImport::preview( $data );
    $by      = [ 'new' => [], 'exists' => [], 'error' => [] ];
    $create  = [];
    $no_date = 0;
    foreach ( $items as $item ) {
        $by[ $item['state'] ][] = $item;
        if ( '' !== $item['group'] ) {
            $create[ MemberImport::plain( $item['group'] ) ] = $item['group'];
        }
        $no_date += '' !== $item['year'] ? 1 : 0;
    }
    $check       = array_values( array_filter( $items, static fn( $item ) => (bool) $item['notes'] ) );
    $fields      = MemberImport::fields();
    $headings    = $data['rows'][ $data['heading'] ];
    $first_rows  = array_slice( $data['rows'], (int) array_search( $data['heading'], array_keys( $data['rows'] ), true ) + 1, 3, true );
    $columns     = array_keys( $headings );
    foreach ( $first_rows as $cells ) {
        $columns = array_unique( array_merge( $columns, array_keys( $cells ) ) );
    }
    sort( $columns );
    $group_names = wp_list_pluck( $all_groups, 'post_title', 'ID' );
    $count       = count( $by['new'] );
    ?>
    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <?php wp_nonce_field( 'swimclma_import_run', 'swimclma_import_nonce' ); ?>
        <input type="hidden" name="action" value="swimclma_import_run">

        <div class="sc-import-box">
            <h2><?php esc_html_e( '1. What is in each column', 'swim-club-manager' ); ?></h2>
            <div class="sc-import-columns">
                <?php foreach ( $columns as $column ) :
                    $samples = array_filter( array_map( static fn( $cells ) => $cells[ $column ] ?? '', $first_rows ), 'strlen' );
                    if ( 'date_of_birth' === ( $data['map'][ $column ] ?? '' ) ) {
                        // Excel stores dates as numbers; show them as dates.
                        $samples = array_map( static fn( $text ) => MemberImport::date( $text ) ? mysql2date( 'd.m.Y', MemberImport::date( $text ) ) : $text, $samples );
                    }
                ?>
                    <p>
                        <label for="sc-map-<?php echo esc_attr( $column ); ?>">
                            <strong><?php echo esc_html( $headings[ $column ] ?? __( '(no heading)', 'swim-club-manager' ) ); ?></strong>
                            <span><?php echo esc_html( wp_html_excerpt( implode( ' · ', $samples ), 60, '…' ) ); ?></span>
                        </label>
                        <select id="sc-map-<?php echo esc_attr( $column ); ?>" name="map[<?php echo esc_attr( $column ); ?>]">
                            <option value=""><?php esc_html_e( '— Leave out —', 'swim-club-manager' ); ?></option>
                            <?php foreach ( $fields as $field => $label ) : ?>
                                <option value="<?php echo esc_attr( $field ); ?>" <?php selected( $data['map'][ $column ] ?? '', $field ); ?>><?php echo esc_html( $label ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </p>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="sc-import-box">
            <h2><?php esc_html_e( '2. Settings', 'swim-club-manager' ); ?></h2>
            <p>
                <label for="sc-import-group"><?php esc_html_e( 'Group for swimmers without one in the list:', 'swim-club-manager' ); ?></label>
                <select id="sc-import-group" name="group">
                    <option value="0"><?php esc_html_e( '— None —', 'swim-club-manager' ); ?></option>
                    <?php foreach ( $group_names as $id => $name ) : ?>
                        <option value="<?php echo esc_attr( $id ); ?>" <?php selected( $data['group'], $id ); ?>><?php echo esc_html( $name ); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <?php if ( current_user_can( 'manage_swimclma_groups' ) ) : ?>
                <p><label><input type="checkbox" name="create_groups" value="1" <?php checked( $data['create_groups'] ); ?>> <?php esc_html_e( 'Add groups from the list that do not exist yet', 'swim-club-manager' ); ?></label></p>
            <?php endif; ?>
            <p><label><input type="checkbox" name="first_january" value="1" <?php checked( $data['first_january'] ); ?>> <?php esc_html_e( 'Where only the year of birth is known, enter 1 January of that year (the age category will be right; correct the date later)', 'swim-club-manager' ); ?></label></p>
            <p><label><input type="checkbox" name="hide" value="1" <?php checked( $data['hide'] ); ?>> <?php esc_html_e( 'Do not show these members on the website', 'swim-club-manager' ); ?></label></p>
            <p><button type="submit" name="do" value="preview" class="button"><?php esc_html_e( 'Update the preview', 'swim-club-manager' ); ?></button></p>
        </div>

        <div class="sc-import-box">
            <h2><?php esc_html_e( '3. Check', 'swim-club-manager' ); ?></h2>
            <ul class="sc-import-summary">
                <?php /* translators: %d: number of members */ ?>
                <li><strong><?php echo esc_html( sprintf( _n( '%d new member', '%d new members', $count, 'swim-club-manager' ), $count ) ); ?></strong></li>
                <?php if ( $by['exists'] ) : ?>
                    <?php /* translators: %d: number of rows */ ?>
                    <li><?php echo esc_html( sprintf( _n( '%d is already a member and will be skipped', '%d are already members and will be skipped', count( $by['exists'] ), 'swim-club-manager' ), count( $by['exists'] ) ) ); ?></li>
                <?php endif; ?>
                <?php if ( $by['error'] ) : ?>
                    <?php /* translators: %d: number of rows */ ?>
                    <li><?php echo esc_html( sprintf( _n( '%d row without a full name will be skipped', '%d rows without a full name will be skipped', count( $by['error'] ), 'swim-club-manager' ), count( $by['error'] ) ) ); ?></li>
                <?php endif; ?>
                <?php if ( $create ) : ?>
                    <?php /* translators: %s: names of groups */ ?>
                    <li><?php echo esc_html( sprintf( __( 'New groups: %s', 'swim-club-manager' ), implode( ', ', $create ) ) ); ?></li>
                <?php endif; ?>
                <?php if ( $no_date && ! $data['first_january'] ) : ?>
                    <?php /* translators: %d: number of members */ ?>
                    <li><?php echo esc_html( sprintf( _n( '%d with only the year of birth; it will be written in the staff notes', '%d with only the year of birth; it will be written in the staff notes', $no_date, 'swim-club-manager' ), $no_date ) ); ?></li>
                <?php endif; ?>
            </ul>

            <?php if ( $check ) : ?>
                <h3><?php esc_html_e( 'Look at these', 'swim-club-manager' ); ?></h3>
                <table class="wp-list-table widefat striped">
                    <thead><tr>
                        <?php if ( ! $data['list'] ) : ?><th style="width:60px;"><?php esc_html_e( 'Row', 'swim-club-manager' ); ?></th><?php endif; ?>
                        <th><?php esc_html_e( 'First and last name', 'swim-club-manager' ); ?></th>
                        <th><?php esc_html_e( 'Note', 'swim-club-manager' ); ?></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ( $check as $item ) : ?>
                            <tr>
                                <?php if ( ! $data['list'] ) : ?><td><?php echo esc_html( $item['line'] ); ?></td><?php endif; ?>
                                <td><?php echo esc_html( trim( $item['first_name'] . ' ' . $item['last_name'] ) ?: '—' ); ?></td>
                                <td><?php echo esc_html( implode( ' ', $item['notes'] ) ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if ( $count ) : ?>
                <h3><?php esc_html_e( 'New members', 'swim-club-manager' ); ?></h3>
                <div class="sc-import-scroll">
                    <table class="wp-list-table widefat striped">
                        <thead><tr>
                            <th><?php esc_html_e( 'First Name', 'swim-club-manager' ); ?></th>
                            <th><?php esc_html_e( 'Last Name', 'swim-club-manager' ); ?></th>
                            <th><?php esc_html_e( 'Date of Birth', 'swim-club-manager' ); ?></th>
                            <th><?php esc_html_e( 'Group', 'swim-club-manager' ); ?></th>
                            <th><?php esc_html_e( 'Parent / Guardian', 'swim-club-manager' ); ?></th>
                            <th><?php esc_html_e( 'Email', 'swim-club-manager' ); ?></th>
                            <th><?php esc_html_e( 'Phone', 'swim-club-manager' ); ?></th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ( $by['new'] as $item ) :
                                $birth = $item['meta']['_swimclma_date_of_birth'];
                                $cells = [
                                    $item['first_name'],
                                    $item['last_name'],
                                    $birth ? mysql2date( 'd.m.Y', $birth ) : $item['year'],
                                    $item['group'] ?: ( $group_names[ $item['meta']['_swimclma_group_id'] ] ?? '' ),
                                    $item['meta']['_swimclma_guardian_name'],
                                    $item['meta']['_swimclma_email'],
                                    $item['meta']['_swimclma_phone'],
                                ];
                            ?>
                                <tr>
                                    <?php foreach ( $cells as $cell ) : ?>
                                        <td><?php echo esc_html( $cell ?: '—' ); ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <p>
            <?php if ( $count ) : ?>
                <button type="submit" name="do" value="import" class="button button-primary">
                    <?php /* translators: %d: number of members */ ?>
                    <?php echo esc_html( sprintf( _n( 'Import %d member', 'Import %d members', $count, 'swim-club-manager' ), $count ) ); ?>
                </button>
            <?php endif; ?>
            <button type="submit" name="do" value="cancel" class="button"><?php esc_html_e( 'Cancel', 'swim-club-manager' ); ?></button>
        </p>
    </form>
    <?php
}

function swim_club_manager_render_member_import( array $all_groups ): void {
    $notice = get_transient( MemberImportController::notice_key() );
    $data   = get_transient( MemberImportController::data_key() );
    delete_transient( MemberImportController::notice_key() );
    ?>
    <h2><?php esc_html_e( 'Import Members', 'swim-club-manager' ); ?></h2>
    <?php if ( is_array( $notice ) ) : ?>
        <div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> inline">
            <p>
                <?php echo esc_html( $notice['text'] ); ?>
                <?php if ( $notice['done'] ) : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=swimclma-members' ) ); ?>"><?php esc_html_e( 'Show members', 'swim-club-manager' ); ?></a>
                <?php endif; ?>
            </p>
        </div>
    <?php endif;

    if ( is_array( $data ) ) {
        swim_club_manager_render_import_preview( $data, $all_groups );
    } else {
        swim_club_manager_render_import_form();
    }
}
swim_club_manager_render_member_import( $all_groups );
