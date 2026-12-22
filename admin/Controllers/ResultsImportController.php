<?php
/**
 * Import of a meet's result file (LENEX or SDIF) on Competitions → Import results:
 * admin_post_swimclma_results_read (upload and read), admin_post_swimclma_results_run
 * (store the chosen swimmers' times) and admin_post_swimclma_results_forget
 * (remove a member's results from files).
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

use SwimClub\ResultsFile;

defined( 'ABSPATH' ) || exit;

class ResultsImportController extends Controller {

	const PAGE = 'admin.php?page=swimclma-competitions&action=results';

	/** The file as read, kept between the upload and the import. */
	public static function data_key(): string {
		return 'swimclma_results_file_' . get_current_user_id();
	}

	/** Message shown once after a redirect. */
	public static function notice_key(): string {
		return 'swimclma_results_notice_' . get_current_user_id();
	}

	public function read(): void {
		check_admin_referer( 'swimclma_results_read', 'swimclma_results_nonce' );
		$this->require_cap_or_die( 'manage_swimclma_members' );

		$file = $_FILES['swimclma_results_file'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below, read by ResultsFile.
		if ( ! is_array( $file ) || UPLOAD_ERR_OK !== ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			$this->back( 'error', __( 'Choose a result file first.', 'swim-club-manager' ) );
		}

		$data = ResultsFile::read( $file['tmp_name'], sanitize_file_name( (string) $file['name'] ) );
		if ( is_wp_error( $data ) ) {
			$this->back( 'error', $data->get_error_message() );
		}
		set_transient( self::data_key(), $data, HOUR_IN_SECONDS );
		$this->back();
	}

	public function run(): void {
		check_admin_referer( 'swimclma_results_run', 'swimclma_results_nonce' );
		$this->require_cap_or_die( 'manage_swimclma_members' );

		$data = get_transient( self::data_key() );
		if ( ! is_array( $data ) ) {
			$this->back( 'error', __( 'The file is no longer here. Please choose it again.', 'swim-club-manager' ) );
		}

		$meet    = $data['meet'];
		$meet['name'] = sanitize_text_field( wp_unslash( $_POST['meet_name'] ?? '' ) ) ?: $meet['name'];
		$chosen  = array_map( 'absint', (array) wp_unslash( $_POST['member'] ?? [] ) );
		$members = 0;
		$swims   = 0;
		foreach ( $chosen as $index => $member_id ) {
			$swimmer = $data['swimmers'][ $index ] ?? null;
			if ( ! $swimmer || ! $member_id || 'swimclma_member' !== get_post_type( $member_id ) ) {
				continue;
			}
			$swims += ResultsFile::store( $member_id, $meet, $swimmer['times'] );
			++$members;
		}
		delete_transient( self::data_key() );

		$this->back(
			'success',
			sprintf(
				/* translators: 1: number of results, 2: number of members */
				_n( 'Imported %1$d result. Members: %2$d.', 'Imported %1$d results. Members: %2$d.', $swims, 'swim-club-manager' ),
				$swims,
				$members
			)
		);
	}

	/** Start again with another file. */
	public function cancel(): void {
		check_admin_referer( 'swimclma_results_cancel' );
		$this->require_cap_or_die( 'manage_swimclma_members' );
		delete_transient( self::data_key() );
		$this->back();
	}

	public function forget(): void {
		check_admin_referer( 'swimclma_results_forget', 'swimclma_results_nonce' );
		$this->require_cap_or_die( 'manage_swimclma_members' );
		$member_id = absint( $_POST['member_id'] ?? 0 );
		if ( 'swimclma_member' !== get_post_type( $member_id ) ) {
			wp_die( esc_html__( 'Invalid member.', 'swim-club-manager' ) );
		}
		ResultsFile::forget( $member_id );
		wp_safe_redirect( admin_url( "admin.php?page=swimclma-members&action=edit&id={$member_id}&tab=results" ) );
		exit;
	}

	private function back( string $type = '', string $text = '' ): never {
		if ( '' !== $text ) {
			set_transient( self::notice_key(), [ 'type' => $type, 'text' => $text ], 5 * MINUTE_IN_SECONDS );
		}
		wp_safe_redirect( admin_url( self::PAGE ) );
		exit;
	}
}
