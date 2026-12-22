<?php
/**
 * Public-facing asset enqueueing.
 *
 * @package SwimClub\Public
 */

namespace SwimClub\Public;

defined( 'ABSPATH' ) || exit;

class PublicAssets {

    /** Shortcode tags registered in Shortcodes::register(), each backed by a
     *  component in public/scss/components/ and compiled into public/css/public.css. */
    private const SHORTCODE_TAGS = [
        'swimclma_groups_schedule',
        'swimclma_competition_calendar',
        'swimclma_equipment_catalog',
        'swimclma_member_list',
        'swimclma_attendance_stats',
        'swimclma_member_results',
        'swimclma_registration',
        'swimclma_parent_account',
        'swimclma_contact_form',
        'swimclma_event_form',
        'swimclma_swimmer_profile',
        'swimclma_competitors',
    ];

    /**
     * Only enqueue the compiled stylesheet on pages whose content actually
     * contains one of our shortcodes — most pages on the site won't.
     */
    public function enqueue_styles(): void {
        wp_register_style( 'swimclma-public', SWIM_CLUB_MANAGER_PLUGIN_URL . 'public/css/public.css', [ 'dashicons' ], SWIM_CLUB_MANAGER_VERSION );

        $post = get_post();
        if ( ! $post ) {
            return;
        }

        foreach ( self::SHORTCODE_TAGS as $tag ) {
            if ( has_shortcode( $post->post_content, $tag ) ) {
                wp_enqueue_style( 'swimclma-public' );
                return;
            }
        }
    }

    /**
     * Only enqueue the shared public script on pages whose content actually
     * contains one of our shortcodes — most pages on the site won't.
     */
    public function enqueue_scripts(): void {
        wp_register_script( 'swimclma-public', SWIM_CLUB_MANAGER_PLUGIN_URL . 'public/js/swimclma-public.js', [], SWIM_CLUB_MANAGER_VERSION, true );

        $post = get_post();
        if ( ! $post ) {
            return;
        }

        foreach ( self::SHORTCODE_TAGS as $tag ) {
            if ( has_shortcode( $post->post_content, $tag ) ) {
                wp_enqueue_script( 'swimclma-public' );
                return;
            }
        }
    }
}
