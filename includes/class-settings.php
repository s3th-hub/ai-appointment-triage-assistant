<?php

declare( strict_types=1 );

namespace AiTriage;

defined( 'ABSPATH' ) || exit;

/**
 * Typed settings model with helpers.
 */
final class Settings {

    private const OPTION_KEY = 'ai_triage_settings';

    /** Default departments list. */
    public static function defaults(): array {
        return [
            'api_key'      => '',
            'model'        => 'gpt-4o-mini',
            'departments'  => implode( "\n", [
                'General Practice',
                'Cardiology',
                'Neurology',
                'Orthopedics',
                'Dermatology',
                'Pediatrics',
                'Gastroenterology',
                'Pulmonology',
                'Ophthalmology',
                'ENT (Ear, Nose & Throat)',
                'Urology',
                'Gynecology',
                'Oncology',
                'Psychiatry',
                'Emergency / Trauma',
            ] ),
            'booking_email' => get_option( 'admin_email', '' ),
        ];
    }

    /** Return the full settings array, merged with defaults. */
    public static function all(): array {
        $saved = get_option( self::OPTION_KEY, [] );
        return array_merge( self::defaults(), is_array( $saved ) ? $saved : [] );
    }

    public static function get( string $key, mixed $fallback = '' ): mixed {
        return self::all()[ $key ] ?? $fallback;
    }

    /** Persist sanitized values. Returns true on success. */
    public static function save( array $raw ): bool {
        $clean = [
            'api_key'       => sanitize_text_field( $raw['api_key'] ?? '' ),
            'model'         => sanitize_text_field( $raw['model'] ?? 'gpt-4o-mini' ),
            'departments'   => sanitize_textarea_field( $raw['departments'] ?? '' ),
            'booking_email' => sanitize_email( $raw['booking_email'] ?? '' ),
        ];
        return update_option( self::OPTION_KEY, $clean );
    }

    /** Return departments as an indexed array. */
    public static function departments_array(): array {
        $raw  = self::get( 'departments', '' );
        $list = array_filter( array_map( 'trim', explode( "\n", $raw ) ) );
        return array_values( $list );
    }
}
