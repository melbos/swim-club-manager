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
        'sc_groups_schedule',
        'sc_competition_calendar',
        'sc_equipment_catalog',
        'sc_member_list',
        'sc_attendance_stats',
        'sc_member_results',
    ];

    /**
     * Only enqueue the compiled stylesheet on pages whose content actually
     * contains one of our shortcodes — most pages on the site won't.
     */
    public function enqueue_styles(): void {
        wp_register_style( 'sc-public', SWIM_CLUB_MANAGER_PLUGIN_URL . 'public/css/public.css', [], SWIM_CLUB_MANAGER_VERSION );

        $post = get_post();
        if ( ! $post ) {
            return;
        }

        foreach ( self::SHORTCODE_TAGS as $tag ) {
            if ( has_shortcode( $post->post_content, $tag ) ) {
                wp_enqueue_style( 'sc-public' );
                return;
            }
        }
    }

    /**
     * Only enqueue the shared public script on pages whose content actually
     * contains one of our shortcodes — most pages on the site won't.
     */
    public function enqueue_scripts(): void {
        wp_register_script( 'sc-public', SWIM_CLUB_MANAGER_PLUGIN_URL . 'public/js/sc-public.js', [], SWIM_CLUB_MANAGER_VERSION, true );

        $post = get_post();
        if ( ! $post ) {
            return;
        }

        foreach ( self::SHORTCODE_TAGS as $tag ) {
            if ( has_shortcode( $post->post_content, $tag ) ) {
                wp_enqueue_script( 'sc-public' );
                return;
            }
        }
    }
}
