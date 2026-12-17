<?php
/**
 * Import of a members' list (admin_post_swimclma_import_read / _run / _template).
 *
 * The file itself is never kept. Its rows wait for confirmation in a transient
 * of the person who uploaded them, for an hour at most.
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

use SwimClub\MemberImport;
use SwimClub\Spreadsheet;

defined( 'ABSPATH' ) || exit;

class MemberImportController extends Controller {

    const MAX_FILE = 5 * MB_IN_BYTES;

    public static function data_key(): string {
        return 'swimclma_import_' . get_current_user_id();
    }

    public static function notice_key(): string {
        return 'swimclma_import_notice_' . get_current_user_id();
    }

    /** Step 1: read the uploaded file or the pasted list. */
    public function read(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_import_nonce'] ?? '' ), 'swimclma_import_read' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );

        $pasted = sanitize_textarea_field( wp_unslash( $_POST['swimclma_list'] ?? '' ) );
        // sanitize_textarea_field() trims a tab at the start, which stands for an empty first column.
        if ( '' !== $pasted ) {
            $pasted = wp_kses( wp_unslash( $_POST['swimclma_list'] ), [] );
        }
        $error = absint( $_FILES['swimclma_file']['error'] ?? UPLOAD_ERR_NO_FILE );
        $path  = isset( $_FILES['swimclma_file']['tmp_name'] ) ? sanitize_text_field( $_FILES['swimclma_file']['tmp_name'] ) : '';

        if ( UPLOAD_ERR_NO_FILE !== $error ) {
            $too_big = in_array( $error, [ UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ], true ) || ( ! $error && filesize( $path ) > self::MAX_FILE );
            if ( $too_big ) {
                $rows = new \WP_Error( 'too_big', __( 'The file is too big. A list of members is usually well under 5 MB; remove pictures from it.', 'swim-club-manager' ) );
            } elseif ( $error || ! is_uploaded_file( $path ) ) {
                $rows = new \WP_Error( 'upload', __( 'The file did not arrive. Please try again.', 'swim-club-manager' ) );
            } else {
                $rows = Spreadsheet::read( $path );
            }
        } elseif ( '' !== trim( $pasted ) ) {
            $rows = Spreadsheet::read_text( $pasted );
        } else {
            $rows = new \WP_Error( 'nothing', __( 'Choose a file or paste a list.', 'swim-club-manager' ) );
        }

        if ( is_wp_error( $rows ) ) {
            $this->back( 'error', $rows->get_error_message() );
        }

        $list = MemberImport::is_list( $rows );
        if ( $list ) {
            $rows    = MemberImport::from_list( $rows );
            $heading = 1;
            $map     = $rows[1];
            $names   = MemberImport::fields();
            $rows[1] = array_map( static fn( $field ) => $names[ $field ], $rows[1] );
        } else {
            $heading = MemberImport::heading_row( $rows );
            $map     = MemberImport::guess( $rows[ $heading ] );
        }

        $saved = set_transient( self::data_key(), [
            'rows'          => $rows,
            'list'          => $list,
            'heading'       => $heading,
            'map'           => $map,
            'group'         => 0,
            'create_groups' => current_user_can( 'manage_swimclma_groups' ),
            'hide'          => false,
            'first_january' => false,
        ], HOUR_IN_SECONDS );
        if ( ! $saved ) {
            $this->back( 'error', __( 'The list is too long to be read at once. Split it into two files.', 'swim-club-manager' ) );
        }
        $this->back();
    }

    /** Step 2: change the settings, import, or give up. */
    public function run(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_POST['swimclma_import_nonce'] ?? '' ), 'swimclma_import_run' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );

        $do = sanitize_key( $_POST['do'] ?? '' );
        if ( 'cancel' === $do ) {
            delete_transient( self::data_key() );
            $this->back();
        }

        $data = get_transient( self::data_key() );
        if ( ! is_array( $data ) ) {
            $this->back( 'error', __( 'The list is no longer here. Please upload it again.', 'swim-club-manager' ) );
        }

        $fields = MemberImport::fields();
        $map    = [];
        $posted = isset( $_POST['map'] ) && is_array( $_POST['map'] ) ? array_map( 'sanitize_key', wp_unslash( $_POST['map'] ) ) : [];
        foreach ( $posted as $column => $field ) {
            if ( isset( $fields[ $field ] ) && ! in_array( $field, $map, true ) ) {
                $map[ absint( $column ) ] = $field;
            }
        }
        $group = absint( $_POST['group'] ?? 0 );
        $new   = array_merge( $data, [
            'map'           => $map,
            'group'         => 'swimclma_group' === get_post_type( $group ) ? $group : 0,
            'create_groups' => isset( $_POST['create_groups'] ) && current_user_can( 'manage_swimclma_groups' ),
            'hide'          => isset( $_POST['hide'] ),
            'first_january' => isset( $_POST['first_january'] ),
        ] );
        ksort( $data['map'] );
        ksort( $new['map'] );
        $changed = $new !== $data;
        if ( $changed ) {
            set_transient( self::data_key(), $new, HOUR_IN_SECONDS );
        }

        // Only import what the person has seen in the preview.
        if ( 'import' !== $do ) {
            $this->back();
        }
        if ( $changed ) {
            $this->back( 'warning', __( 'You changed the settings. Check the new preview, then import.', 'swim-club-manager' ) );
        }

        $result = MemberImport::run( $new );
        /* translators: %d: number of members */
        $text = sprintf( _n( '%d member added.', '%d members added.', $result['added'], 'swim-club-manager' ), $result['added'] );
        if ( $result['failed'] ) {
            /* translators: %s: row numbers */
            $text .= ' ' . sprintf( __( 'These rows could not be saved: %s.', 'swim-club-manager' ), implode( ', ', $result['failed'] ) );
        }
        if ( $result['left'] ) {
            /* translators: %d: number of members */
            $text .= ' ' . sprintf( _n( '%d is left. Click the import button again to continue.', '%d are left. Click the import button again to continue.', $result['left'], 'swim-club-manager' ), $result['left'] );
            $this->back( 'warning', $text );
        }
        delete_transient( self::data_key() );
        $this->back( $result['failed'] ? 'warning' : 'success', $text, true );
    }

    /** An example file with the headings the import knows. */
    public function template(): void {
        if ( ! wp_verify_nonce( sanitize_key( $_GET['_wpnonce'] ?? '' ), 'swimclma_import_template' ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->require_cap_or_die( 'manage_swimclma_members' );

        $headings = array_diff_key( MemberImport::fields(), array_flip( [ 'full_name', 'full_name_last', 'birth_year' ] ) );
        nocache_headers();
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="' . sanitize_file_name( __( 'members', 'swim-club-manager' ) ) . '.csv"' );
        // The first three bytes tell Excel that the file is UTF-8.
        echo "\xEF\xBB\xBF" . esc_html( implode( ';', $headings ) ) . "\r\n";
        exit;
    }

    private function back( string $type = '', string $text = '', bool $done = false ): void {
        if ( '' !== $text ) {
            set_transient( self::notice_key(), [ 'type' => $type, 'text' => $text, 'done' => $done ], 5 * MINUTE_IN_SECONDS );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=swimclma-members&action=import' ) );
        exit;
    }
}
