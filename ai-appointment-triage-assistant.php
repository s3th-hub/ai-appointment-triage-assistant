<?php
/**
 * Plugin Name:       AI Appointment Triage Assistant
 * Plugin URI:        https://example.com/plugins/ai-appointment-triage-assistant
 * Description:       AI-powered symptom triage that recommends hospital departments and books appointments automatically.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            s3thhub
 * License:           GPL v2 or later
 * Text Domain:       ai-triage
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

define( 'AI_TRIAGE_VERSION', '1.0.0' );
define( 'AI_TRIAGE_PLUGIN_FILE', __FILE__ );
define( 'AI_TRIAGE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'AI_TRIAGE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Autoloader for plugin classes.
 */
spl_autoload_register( function ( string $class ): void {
    $prefix   = 'AiTriage\\';
    $base_dir = AI_TRIAGE_PLUGIN_DIR . 'includes/';

    if ( ! str_starts_with( $class, $prefix ) ) {
        return;
    }

    $relative = str_replace( $prefix, '', $class );
    $file     = $base_dir . 'class-' . strtolower( str_replace( '\\', '-', $relative ) ) . '.php';
    $file     = str_replace( '_', '-', $file );

    if ( file_exists( $file ) ) {
        require $file;
    }
} );

/**
 * Boot the plugin.
 */
function ai_triage_boot(): void {
    require_once AI_TRIAGE_PLUGIN_DIR . 'includes/class-plugin.php';
    AiTriage\Plugin::get_instance()->init();
}
add_action( 'plugins_loaded', 'ai_triage_boot' );

/**
 * Activation hook — flush rewrite rules if needed.
 */
register_activation_hook( __FILE__, function (): void {
    if ( false === get_option( 'ai_triage_settings' ) ) {
        add_option( 'ai_triage_settings', \AiTriage\Settings::defaults() );
    }
} );
