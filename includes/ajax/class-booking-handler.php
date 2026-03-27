<?php

declare( strict_types=1 );

namespace AiTriage\Ajax;

use AiTriage\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Handles wp_ajax_ai_triage_booking — validates + emails appointment request.
 */
final class Booking_Handler {

    private const ACTION = 'ai_triage_booking';
    private const NONCE  = 'ai_triage_booking';

    public function init(): void {
        add_action( 'wp_ajax_' . self::ACTION,        [ $this, 'handle' ] );
        add_action( 'wp_ajax_nopriv_' . self::ACTION, [ $this, 'handle' ] );
    }

    public function handle(): void {
        // 1. Nonce.
        if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
            wp_send_json_error( [ 'message' => __( 'Security check failed.', 'ai-triage' ) ], 403 );
        }

        // 2. Sanitize all fields.
        $name       = sanitize_text_field( wp_unslash( $_POST['patient_name'] ?? '' ) );
        $phone      = sanitize_text_field( wp_unslash( $_POST['phone'] ?? '' ) );
        $date       = sanitize_text_field( wp_unslash( $_POST['preferred_date'] ?? '' ) );
        $department = sanitize_text_field( wp_unslash( $_POST['department'] ?? '' ) );
        $message    = sanitize_textarea_field( wp_unslash( $_POST['message'] ?? '' ) );

        // 3. Validate required fields.
        $errors = [];

        if ( empty( $name ) ) {
            $errors[] = __( 'Patient name is required.', 'ai-triage' );
        }

        if ( empty( $phone ) ) {
            $errors[] = __( 'Phone number is required.', 'ai-triage' );
        }

        if ( empty( $date ) ) {
            $errors[] = __( 'Preferred date is required.', 'ai-triage' );
        } elseif ( ! $this->is_valid_future_date( $date ) ) {
            $errors[] = __( 'Please choose a future date.', 'ai-triage' );
        }

        if ( empty( $department ) ) {
            $errors[] = __( 'Department is missing.', 'ai-triage' );
        }

        if ( ! empty( $errors ) ) {
            wp_send_json_error( [ 'message' => implode( ' ', $errors ) ], 422 );
        }

        // 4. Validate department is in the allowed list.
        $allowed_departments = Settings::departments_array();
        if ( ! in_array( $department, $allowed_departments, true ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid department selected.', 'ai-triage' ) ], 422 );
        }

        // 5. Send email.
        $to      = Settings::get( 'booking_email', get_option( 'admin_email' ) );
        $subject = sprintf(
            /* translators: 1: department, 2: date */
            __( '[Appointment Request] %1$s — %2$s', 'ai-triage' ),
            $department,
            $date
        );

        $body = $this->build_email_body( [
            'name'       => $name,
            'phone'      => $phone,
            'date'       => $date,
            'department' => $department,
            'message'    => $message,
        ] );

        $headers = [ 'Content-Type: text/html; charset=UTF-8' ];
        $sent    = wp_mail( $to, $subject, $body, $headers );

        if ( ! $sent ) {
            wp_send_json_error( [ 'message' => __( 'Failed to send appointment request. Please try again.', 'ai-triage' ) ], 500 );
        }

        wp_send_json_success( [
            'message' => __( 'Your appointment request has been received! We will contact you shortly.', 'ai-triage' ),
        ] );
    }

    /** Build a clean HTML email. */
    private function build_email_body( array $d ): string {
        $site = esc_html( get_bloginfo( 'name' ) );
        $rows = [
            __( 'Patient Name',     'ai-triage' ) => esc_html( $d['name'] ),
            __( 'Phone',            'ai-triage' ) => esc_html( $d['phone'] ),
            __( 'Preferred Date',   'ai-triage' ) => esc_html( $d['date'] ),
            __( 'Department',       'ai-triage' ) => esc_html( $d['department'] ),
            __( 'Additional Notes', 'ai-triage' ) => nl2br( esc_html( $d['message'] ) ),
        ];

        $rows_html = '';
        foreach ( $rows as $label => $value ) {
            $rows_html .= sprintf(
                '<tr><th align="left" style="padding:8px 12px;background:#f0f4ff;border-bottom:1px solid #dde3f5;">%s</th><td style="padding:8px 12px;border-bottom:1px solid #dde3f5;">%s</td></tr>',
                esc_html( $label ),
                $value
            );
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"></head>
<body style="font-family:Arial,sans-serif;color:#1a1a2e;margin:0;padding:0;background:#f8f9ff;">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;margin:32px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.08);">
  <tr><td style="background:linear-gradient(135deg,#1d3557 0%,#2563eb 100%);padding:28px 32px;">
    <h1 style="margin:0;color:#fff;font-size:20px;">New Appointment Request</h1>
    <p style="margin:4px 0 0;color:#93c5fd;font-size:14px;">{$site}</p>
  </td></tr>
  <tr><td style="padding:24px 32px;">
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;border:1px solid #dde3f5;border-radius:8px;overflow:hidden;">
      {$rows_html}
    </table>
  </td></tr>
  <tr><td style="padding:16px 32px 28px;color:#64748b;font-size:13px;">
    Sent via the AI Appointment Triage Assistant on {$site}
  </td></tr>
</table>
</body>
</html>
HTML;
    }

    /** Check that the date string is a valid future date. */
    private function is_valid_future_date( string $date ): bool {
        $ts = strtotime( $date );
        return $ts !== false && $ts > strtotime( 'today' );
    }
}
