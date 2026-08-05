<?php
/**
 * Shared request-guard helpers for admin_post_* controllers.
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

abstract class Controller {

    /**
     * wp_die()s with a generic security message unless $nonce_valid is true.
     *
     * Callers must pass the result of an inline wp_verify_nonce()/check_admin_referer()
     * call (not a wrapper) — Plugin Check's nonce-verification scan only credits a
     * function as "verified" when the recognized call is textually present in the
     * same method as the $_POST/$_REQUEST access it's guarding.
     */
    protected function die_unless_verified( bool $nonce_valid ): void {
        if ( ! $nonce_valid ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
    }

    protected function require_cap_or_die( string $cap ): void {
        if ( ! current_user_can( $cap ) ) {
            wp_die( esc_html__( 'Insufficient permissions.', 'swim-club-manager' ) );
        }
    }

    /**
     * Insert a new post or update an existing one, dying on failure.
     *
     * @param int    $id             0 to insert, existing post ID to update.
     * @param array  $post_data      wp_insert_post()/wp_update_post() args (without 'ID').
     * @param string $error_message  Translated (unescaped) message shown if the save fails.
     */
    protected function upsert_post( int $id, array $post_data, string $error_message ): int {
        if ( $id ) {
            $post_data['ID'] = $id;
            wp_update_post( $post_data );
        } else {
            $id = wp_insert_post( $post_data );
        }

        if ( is_wp_error( $id ) || ! $id ) {
            wp_die( esc_html( $error_message ) );
        }

        return $id;
    }

    /**
     * Save a post type's META_FIELDS map from $_POST, covering the checkbox/skip/
     * override quirks every controller's save() otherwise repeats by hand.
     *
     * Re-verifies the nonce (redundant with the caller's own check in save(), since
     * nonces can be checked more than once within their time window) so the
     * verification call is textually present in this method too — see
     * die_unless_verified().
     *
     * @param string        $nonce_field           $_POST key holding the nonce.
     * @param string        $nonce_action           Nonce action string.
     * @param int           $post_id               Post to save meta against.
     * @param array         $meta_fields            [ meta_key => sanitizer_callable ].
     * @param callable|null $skip                  Optional fn( string $key ): bool — return true to leave the field untouched.
     * @param array         $overrides              [ meta_key => raw_value ] to sanitize instead of reading $_POST directly
     *                                              (checkbox groups, computed values, etc).
     * @param bool          $default_when_missing   When true, keys absent from $_POST and $overrides are still
     *                                              sanitized against '' instead of being skipped.
     */
    protected function save_meta_fields(
        string $nonce_field,
        string $nonce_action,
        int $post_id,
        array $meta_fields,
        ?callable $skip = null,
        array $overrides = [],
        bool $default_when_missing = false
    ): void {
        $this->die_unless_verified( wp_verify_nonce( sanitize_key( $_POST[ $nonce_field ] ?? '' ), $nonce_action ) );

        foreach ( $meta_fields as $key => $sanitizer ) {
            if ( $skip && $skip( $key ) ) {
                continue;
            }

            if ( array_key_exists( $key, $overrides ) ) {
                update_post_meta( $post_id, $key, call_user_func( $sanitizer, $overrides[ $key ] ) );
                continue;
            }

            if ( isset( $_POST[ $key ] ) ) {
                // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- $sanitizer is a caller-supplied callable; WPCS can't statically verify a dynamic callback, so this can't be cleared without hardcoding the sanitizer per call site. No effect on Plugin Check either way (it ignores ignore comments) — left as documentation.
                update_post_meta( $post_id, $key, call_user_func( $sanitizer, wp_unslash( $_POST[ $key ] ) ) );
            } elseif ( $default_when_missing ) {
                update_post_meta( $post_id, $key, call_user_func( $sanitizer, '' ) );
            }
        }
    }

    /**
     * The nonce-check/cap-check/wp_delete_post/redirect sequence shared by every
     * CPT-backed controller's delete().
     *
     * @param string $nonce_action_prefix  Nonce action is this prefix + the post ID.
     * @param string $capability           Capability required to delete.
     * @param string $redirect_url         Where to send the admin after deletion.
     */
    protected function delete_post_and_redirect( string $nonce_action_prefix, string $capability, string $redirect_url ): void {
        $id = absint( $_REQUEST['id'] ?? 0 );

        if ( ! $id ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->die_unless_verified( wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ?? '' ), $nonce_action_prefix . $id ) );
        $this->require_cap_or_die( $capability );

        wp_delete_post( $id, true );

        wp_safe_redirect( $redirect_url );
        exit;
    }
}
