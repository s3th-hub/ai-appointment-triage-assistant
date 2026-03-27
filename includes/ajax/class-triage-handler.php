<?php

declare( strict_types=1 );

namespace AiTriage\Ajax;

use AiTriage\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Handles wp_ajax_ai_triage_analyze — calls OpenAI and returns department recommendation.
 */
final class Triage_Handler {

    private const ACTION = 'ai_triage_analyze';
    private const NONCE  = 'ai_triage_analyze';

    public function init(): void {
        add_action( 'wp_ajax_' . self::ACTION,        [ $this, 'handle' ] );
        add_action( 'wp_ajax_nopriv_' . self::ACTION, [ $this, 'handle' ] );
    }

    public function handle(): void {
        // 1. Verify nonce.
        if ( ! check_ajax_referer( self::NONCE, 'nonce', false ) ) {
            wp_send_json_error( [ 'message' => __( 'Security check failed.', 'ai-triage' ) ], 403 );
        }

        // 2. Sanitize input.
        $symptoms = sanitize_textarea_field( wp_unslash( $_POST['symptoms'] ?? '' ) );

        if ( strlen( trim( $symptoms ) ) < 10 ) {
            wp_send_json_error( [ 'message' => __( 'Please describe your symptoms in more detail.', 'ai-triage' ) ], 422 );
        }

        // 3. Build prompt.
        $api_key     = Settings::get( 'api_key' );
        $model       = Settings::get( 'model', 'gpt-4o-mini' );
        $departments = Settings::departments_array();

        if ( empty( $api_key ) ) {
            wp_send_json_error( [ 'message' => __( 'AI service is not configured. Please contact support.', 'ai-triage' ) ], 500 );
        }

        $dept_list = implode( ', ', $departments );
        $system    = <<<PROMPT
You are a hospital triage assistant. Analyze the patient's symptoms and recommend the most appropriate hospital department from the list provided.
Always respond with a valid JSON object only — no markdown, no preamble.
Format: {"department": "<department name>", "reason": "<one or two sentence explanation>"}
Available departments: {$dept_list}
If no department clearly matches, recommend "General Practice".
PROMPT;

        // 4. Call OpenAI via wp_remote_post.
        $response = wp_remote_post(
            'https://api.openai.com/v1/chat/completions',
            [
                'timeout' => 30,
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'Bearer ' . $api_key,
                ],
                'body' => wp_json_encode( [
                    'model'       => $model,
                    'max_tokens'  => 256,
                    'temperature' => 0.3,
                    'messages'    => [
                        [ 'role' => 'system', 'content' => $system ],
                        [ 'role' => 'user',   'content' => 'Symptoms: ' . $symptoms ],
                    ],
                ] ),
            ]
        );

        // 5. Handle HTTP-level errors.
        if ( is_wp_error( $response ) ) {
            wp_send_json_error( [ 'message' => __( 'Unable to reach the AI service. Please try again.', 'ai-triage' ) ], 502 );
        }

        $status = wp_remote_retrieve_response_code( $response );
        $body   = wp_remote_retrieve_body( $response );
        $data   = json_decode( $body, true );

        if ( 200 !== (int) $status || empty( $data['choices'][0]['message']['content'] ) ) {
            // Surface the OpenAI error message if present (safe to log, not expose fully).
            $err_msg = $data['error']['message'] ?? 'Unknown error from AI service.';
            error_log( '[AI Triage] OpenAI error: ' . $err_msg );
            wp_send_json_error( [ 'message' => __( 'AI service returned an error. Please try again later.', 'ai-triage' ) ], 502 );
        }

        // 6. Parse the JSON response from the model.
        $ai_text   = trim( $data['choices'][0]['message']['content'] );
        $ai_result = json_decode( $ai_text, true );

        if (
            ! is_array( $ai_result ) ||
            empty( $ai_result['department'] ) ||
            empty( $ai_result['reason'] )
        ) {
            wp_send_json_error( [ 'message' => __( 'AI returned an unexpected response. Please try again.', 'ai-triage' ) ], 500 );
        }

        // 7. Validate department against known list (security: prevent prompt injection affecting UI).
        $dept_clean = sanitize_text_field( $ai_result['department'] );
        if ( ! in_array( $dept_clean, $departments, true ) ) {
            $dept_clean = 'General Practice';
        }

        wp_send_json_success( [
            'department' => $dept_clean,
            'reason'     => sanitize_text_field( $ai_result['reason'] ),
        ] );
    }
}
