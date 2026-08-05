<?php
/**
 * Shared request-guard helpers for admin_post_* controllers.
 *
 * @package SwimClub\Admin\Controllers
 */

namespace SwimClub\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

abstract class Controller {

    protected function verify_nonce_or_die( string $field, string $action ): void {
        if ( ! isset( $_POST[ $field ] ) || ! wp_verify_nonce( sanitize_key( $_POST[ $field ] ), $action ) ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
    }

    protected function verify_request_nonce_or_die( string $action ): void {
        if ( ! wp_verify_nonce( sanitize_key( $_REQUEST['_wpnonce'] ?? '' ), $action ) ) {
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
     * @param int           $post_id               Post to save meta against.
     * @param array         $meta_fields            [ meta_key => sanitizer_callable ].
     * @param callable|null $skip                  Optional fn( string $key ): bool — return true to leave the field untouched.
     * @param array         $overrides              [ meta_key => raw_value ] to sanitize instead of reading $_POST directly
     *                                              (checkbox groups, computed values, etc).
     * @param bool          $default_when_missing   When true, keys absent from $_POST and $overrides are still
     *                                              sanitized against '' instead of being skipped.
     */
    protected function save_meta_fields(
        int $post_id,
        array $meta_fields,
        ?callable $skip = null,
        array $overrides = [],
        bool $default_when_missing = false
    ): void {
        foreach ( $meta_fields as $key => $sanitizer ) {
            if ( $skip && $skip( $key ) ) {
                continue;
            }

            if ( array_key_exists( $key, $overrides ) ) {
                update_post_meta( $post_id, $key, call_user_func( $sanitizer, $overrides[ $key ] ) );
                continue;
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- caller's save() verifies the nonce via verify_nonce_or_die() before this runs.
            if ( isset( $_POST[ $key ] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- nonce verified by caller; value is passed through the caller-supplied $sanitizer callback.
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
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- nonce is verified immediately below via verify_request_nonce_or_die().
        $id = absint( $_REQUEST['id'] ?? 0 );

        if ( ! $id ) {
            wp_die( esc_html__( 'Security check failed.', 'swim-club-manager' ) );
        }
        $this->verify_request_nonce_or_die( $nonce_action_prefix . $id );
        $this->require_cap_or_die( $capability );

        wp_delete_post( $id, true );

        wp_safe_redirect( $redirect_url );
        exit;
    }
}
