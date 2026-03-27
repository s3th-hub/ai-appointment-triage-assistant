<?php

declare( strict_types=1 );

namespace AiTriage;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin orchestrator — singleton.
 */
final class Plugin {

    private static ?Plugin $instance = null;

    private function __construct() {}

    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Wire up all hooks.
     */
    public function init(): void {
        $this->load_dependencies();

        // Admin.
        if ( is_admin() ) {
            ( new Admin\Settings_Page() )->init();
        }

        // Public-facing.
        ( new Shortcode() )->init();
        ( new Assets() )->init();

        // AJAX handlers (both logged-in and guest).
        ( new Ajax\Triage_Handler() )->init();
        ( new Ajax\Booking_Handler() )->init();
    }

    private function load_dependencies(): void {
        $files = [
            'class-settings.php',
            'class-assets.php',
            'class-shortcode.php',
            'admin/class-settings-page.php',
            'ajax/class-triage-handler.php',
            'ajax/class-booking-handler.php',
        ];

        foreach ( $files as $file ) {
            require_once AI_TRIAGE_PLUGIN_DIR . 'includes/' . $file;
        }
    }
}
