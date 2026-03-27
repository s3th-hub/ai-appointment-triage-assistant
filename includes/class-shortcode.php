<?php

declare( strict_types=1 );

namespace AiTriage;

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the [ai_triage] shortcode.
 */
final class Shortcode {

    public function init(): void {
        add_shortcode( 'ai_triage', [ $this, 'render' ] );
    }

    /**
     * Shortcode callback — returns HTML string.
     */
    public function render( array $atts ): string {
        ob_start();
        include AI_TRIAGE_PLUGIN_DIR . 'templates/triage-form.php';
        return ob_get_clean();
    }
}
