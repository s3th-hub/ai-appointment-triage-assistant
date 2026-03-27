<?php

declare( strict_types=1 );

namespace AiTriage\Admin;

use AiTriage\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the admin settings page under Settings > AI Triage.
 */
final class Settings_Page {

    private const MENU_SLUG = 'ai-triage-settings';
    private const NONCE     = 'ai_triage_settings_save';

    public function init(): void {
        add_action( 'admin_menu', [ $this, 'add_page' ] );
        add_action( 'admin_init', [ $this, 'handle_save' ] );
    }

    public function add_page(): void {
        add_options_page(
            __( 'AI Triage Assistant', 'ai-triage' ),
            __( 'AI Triage', 'ai-triage' ),
            'manage_options',
            self::MENU_SLUG,
            [ $this, 'render_page' ]
        );
    }

    /** Process form submission with nonce + capability check. */
    public function handle_save(): void {
        if (
            ! isset( $_POST['ai_triage_save'] ) ||
            ! current_user_can( 'manage_options' ) ||
            ! check_admin_referer( self::NONCE )
        ) {
            return;
        }

        $raw = wp_unslash( $_POST['ai_triage'] ?? [] );

        if ( ! is_array( $raw ) ) {
            return;
        }

        Settings::save( $raw );

        wp_safe_redirect(
            add_query_arg( [ 'page' => self::MENU_SLUG, 'updated' => '1' ], admin_url( 'options-general.php' ) )
        );
        exit;
    }

    /** Render the settings UI. */
    public function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Unauthorized.', 'ai-triage' ) );
        }

        $s       = Settings::all();
        $models  = [ 'gpt-4o-mini', 'gpt-4o', 'gpt-4-turbo', 'gpt-3.5-turbo' ];
        $updated = isset( $_GET['updated'] );
        ?>
        <div class="wrap ai-triage-admin">
            <h1><?php esc_html_e( 'AI Appointment Triage — Settings', 'ai-triage' ); ?></h1>

            <?php if ( $updated ) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e( 'Settings saved successfully.', 'ai-triage' ); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="" novalidate>
                <?php wp_nonce_field( self::NONCE ); ?>
                <input type="hidden" name="ai_triage_save" value="1">

                <div class="ai-triage-card">
                    <h2><?php esc_html_e( 'OpenAI Configuration', 'ai-triage' ); ?></h2>

                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row">
                                <label for="ai_triage_api_key"><?php esc_html_e( 'API Key', 'ai-triage' ); ?></label>
                            </th>
                            <td>
                                <input
                                    type="password"
                                    id="ai_triage_api_key"
                                    name="ai_triage[api_key]"
                                    value="<?php echo esc_attr( $s['api_key'] ); ?>"
                                    class="regular-text"
                                    autocomplete="off"
                                    placeholder="sk-..."
                                >
                                <p class="description">
                                    <?php esc_html_e( 'Your OpenAI secret key. Never share this publicly.', 'ai-triage' ); ?>
                                </p>
                            </td>
                        </tr>

                        <tr>
                            <th scope="row">
                                <label for="ai_triage_model"><?php esc_html_e( 'AI Model', 'ai-triage' ); ?></label>
                            </th>
                            <td>
                                <select id="ai_triage_model" name="ai_triage[model]">
                                    <?php foreach ( $models as $model ) : ?>
                                        <option
                                            value="<?php echo esc_attr( $model ); ?>"
                                            <?php selected( $s['model'], $model ); ?>
                                        >
                                            <?php echo esc_html( $model ); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="ai-triage-card">
                    <h2><?php esc_html_e( 'Hospital Departments', 'ai-triage' ); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row">
                                <label for="ai_triage_departments"><?php esc_html_e( 'Departments List', 'ai-triage' ); ?></label>
                            </th>
                            <td>
                                <textarea
                                    id="ai_triage_departments"
                                    name="ai_triage[departments]"
                                    rows="12"
                                    class="large-text"
                                ><?php echo esc_textarea( $s['departments'] ); ?></textarea>
                                <p class="description">
                                    <?php esc_html_e( 'One department per line. The AI will match symptoms to these departments.', 'ai-triage' ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="ai-triage-card">
                    <h2><?php esc_html_e( 'Booking Notifications', 'ai-triage' ); ?></h2>
                    <table class="form-table" role="presentation">
                        <tr>
                            <th scope="row">
                                <label for="ai_triage_booking_email"><?php esc_html_e( 'Booking Email', 'ai-triage' ); ?></label>
                            </th>
                            <td>
                                <input
                                    type="email"
                                    id="ai_triage_booking_email"
                                    name="ai_triage[booking_email]"
                                    value="<?php echo esc_attr( $s['booking_email'] ); ?>"
                                    class="regular-text"
                                >
                                <p class="description">
                                    <?php esc_html_e( 'Appointment notifications will be sent to this address.', 'ai-triage' ); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                </div>

                <?php submit_button( __( 'Save Settings', 'ai-triage' ), 'primary', 'submit', true ); ?>
            </form>
        </div>
        <?php
    }
}
