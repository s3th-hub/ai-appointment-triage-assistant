<?php

declare( strict_types=1 );

namespace AiTriage;

defined( 'ABSPATH' ) || exit;

/**
 * Handles enqueueing of front-end and admin assets.
 */
final class Assets {

    public function init(): void {
        add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_public' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin' ] );
    }

    public function enqueue_public(): void {
        global $post;

        // Only load on pages that contain the shortcode.
        if (
            ! is_a( $post, 'WP_Post' ) ||
            ! has_shortcode( $post->post_content, 'ai_triage' )
        ) {
            return;
        }

        wp_enqueue_style(
            'ai-triage-public',
            AI_TRIAGE_PLUGIN_URL . 'assets/css/public.css',
            [],
            AI_TRIAGE_VERSION
        );

        wp_enqueue_script(
            'ai-triage-public',
            AI_TRIAGE_PLUGIN_URL . 'assets/js/public.js',
            [ 'jquery' ],
            AI_TRIAGE_VERSION,
            true
        );

        wp_localize_script(
            'ai-triage-public',
            'aiTriage',
            [
                'ajaxUrl'        => admin_url( 'admin-ajax.php' ),
                'triageNonce'    => wp_create_nonce( 'ai_triage_analyze' ),
                'bookingNonce'   => wp_create_nonce( 'ai_triage_booking' ),
                'i18n'           => [
                    'analyzing'    => __( 'Analyzing your symptoms…', 'ai-triage' ),
                    'booking'      => __( 'Booking appointment…', 'ai-triage' ),
                    'error'        => __( 'Something went wrong. Please try again.', 'ai-triage' ),
                    'booked'       => __( 'Appointment request sent! We will contact you shortly.', 'ai-triage' ),
                ],
            ]
        );
    }

    public function enqueue_admin( string $hook ): void {
        // Only on our settings page.
        if ( 'settings_page_ai-triage-settings' !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'ai-triage-admin',
            AI_TRIAGE_PLUGIN_URL . 'assets/css/admin.css',
            [],
            AI_TRIAGE_VERSION
        );
    }
}
