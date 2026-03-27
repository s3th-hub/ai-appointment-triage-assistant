<?php
/**
 * Template: Triage form — rendered by [ai_triage] shortcode.
 *
 * @var array $atts  Shortcode attributes (unused currently).
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="ai-triage-wrap" id="ai-triage-root" role="main">

    <!-- ── Step 1: Symptom Input ─────────────────────────────────────── -->
    <section class="ai-triage-step ai-triage-step--symptom is-active" id="ai-triage-step-1" aria-labelledby="ai-triage-heading-1">

        <div class="ai-triage-step__header">
            <span class="ai-triage-step__badge">Step 1</span>
            <h2 class="ai-triage-step__title" id="ai-triage-heading-1">
                <?php esc_html_e( 'Describe Your Symptoms', 'ai-triage' ); ?>
            </h2>
            <p class="ai-triage-step__sub">
                <?php esc_html_e( 'Our AI will analyze your symptoms and recommend the right department.', 'ai-triage' ); ?>
            </p>
        </div>

        <div class="ai-triage-field">
            <label for="ai-triage-symptoms" class="ai-triage-label">
                <?php esc_html_e( 'Your Symptoms', 'ai-triage' ); ?>
                <span class="ai-triage-required" aria-hidden="true">*</span>
            </label>
            <textarea
                id="ai-triage-symptoms"
                name="symptoms"
                class="ai-triage-textarea"
                rows="5"
                placeholder="<?php esc_attr_e( 'e.g. I have had chest pain and shortness of breath for the past two days…', 'ai-triage' ); ?>"
                maxlength="800"
                aria-required="true"
                aria-describedby="ai-triage-symptoms-hint"
            ></textarea>
            <small id="ai-triage-symptoms-hint" class="ai-triage-hint">
                <?php esc_html_e( 'Be as specific as possible. Min 10 characters.', 'ai-triage' ); ?>
            </small>
        </div>

        <button type="button" id="ai-triage-analyze-btn" class="ai-triage-btn ai-triage-btn--primary">
            <span class="ai-triage-btn__icon">&#x2764;</span>
            <?php esc_html_e( 'Analyze Symptoms', 'ai-triage' ); ?>
        </button>

        <div class="ai-triage-status" id="ai-triage-status" role="status" aria-live="polite"></div>
    </section>

    <!-- ── Step 2: AI Result ─────────────────────────────────────────── -->
    <section class="ai-triage-step ai-triage-step--result" id="ai-triage-step-2" aria-labelledby="ai-triage-heading-2" hidden>

        <div class="ai-triage-step__header">
            <span class="ai-triage-step__badge">Step 2</span>
            <h2 class="ai-triage-step__title" id="ai-triage-heading-2">
                <?php esc_html_e( 'AI Recommendation', 'ai-triage' ); ?>
            </h2>
        </div>

        <div class="ai-triage-result-card" id="ai-triage-result-card" role="region" aria-label="<?php esc_attr_e( 'Recommendation result', 'ai-triage' ); ?>">
            <div class="ai-triage-result-card__icon" aria-hidden="true">&#x1F3E5;</div>
            <div class="ai-triage-result-card__body">
                <span class="ai-triage-result-card__label"><?php esc_html_e( 'Recommended Department', 'ai-triage' ); ?></span>
                <strong class="ai-triage-result-card__dept" id="ai-triage-result-dept"></strong>
                <p class="ai-triage-result-card__reason" id="ai-triage-result-reason"></p>
            </div>
        </div>

        <button type="button" id="ai-triage-book-btn" class="ai-triage-btn ai-triage-btn--secondary">
            <?php esc_html_e( 'Book an Appointment →', 'ai-triage' ); ?>
        </button>
    </section>

    <!-- ── Step 3: Booking Form ──────────────────────────────────────── -->
    <section class="ai-triage-step ai-triage-step--booking" id="ai-triage-step-3" aria-labelledby="ai-triage-heading-3" hidden>

        <div class="ai-triage-step__header">
            <span class="ai-triage-step__badge">Step 3</span>
            <h2 class="ai-triage-step__title" id="ai-triage-heading-3">
                <?php esc_html_e( 'Book Your Appointment', 'ai-triage' ); ?>
            </h2>
        </div>

        <div class="ai-triage-form">
            <div class="ai-triage-field">
                <label for="ai-triage-name" class="ai-triage-label">
                    <?php esc_html_e( 'Full Name', 'ai-triage' ); ?>
                    <span class="ai-triage-required" aria-hidden="true">*</span>
                </label>
                <input
                    type="text"
                    id="ai-triage-name"
                    name="patient_name"
                    class="ai-triage-input"
                    placeholder="<?php esc_attr_e( 'Jane Doe', 'ai-triage' ); ?>"
                    required
                    aria-required="true"
                >
            </div>

            <div class="ai-triage-field">
                <label for="ai-triage-phone" class="ai-triage-label">
                    <?php esc_html_e( 'Phone Number', 'ai-triage' ); ?>
                    <span class="ai-triage-required" aria-hidden="true">*</span>
                </label>
                <input
                    type="tel"
                    id="ai-triage-phone"
                    name="phone"
                    class="ai-triage-input"
                    placeholder="<?php esc_attr_e( '+1 555 000 0000', 'ai-triage' ); ?>"
                    required
                    aria-required="true"
                >
            </div>

            <div class="ai-triage-field">
                <label for="ai-triage-date" class="ai-triage-label">
                    <?php esc_html_e( 'Preferred Date', 'ai-triage' ); ?>
                    <span class="ai-triage-required" aria-hidden="true">*</span>
                </label>
                <input
                    type="date"
                    id="ai-triage-date"
                    name="preferred_date"
                    class="ai-triage-input"
                    required
                    aria-required="true"
                >
            </div>

            <div class="ai-triage-field">
                <label for="ai-triage-dept-display" class="ai-triage-label">
                    <?php esc_html_e( 'Department', 'ai-triage' ); ?>
                </label>
                <input
                    type="text"
                    id="ai-triage-dept-display"
                    class="ai-triage-input ai-triage-input--locked"
                    readonly
                    aria-label="<?php esc_attr_e( 'AI-recommended department (locked)', 'ai-triage' ); ?>"
                >
                <!-- Hidden real value sent with the AJAX request -->
                <input type="hidden" id="ai-triage-dept-value" name="department">
            </div>

            <div class="ai-triage-field">
                <label for="ai-triage-message" class="ai-triage-label">
                    <?php esc_html_e( 'Additional Notes', 'ai-triage' ); ?>
                    <span class="ai-triage-optional"><?php esc_html_e( '(optional)', 'ai-triage' ); ?></span>
                </label>
                <textarea
                    id="ai-triage-message"
                    name="message"
                    class="ai-triage-textarea"
                    rows="3"
                    placeholder="<?php esc_attr_e( 'Any additional information for the clinic…', 'ai-triage' ); ?>"
                    maxlength="500"
                ></textarea>
            </div>

            <button type="button" id="ai-triage-submit-btn" class="ai-triage-btn ai-triage-btn--primary">
                <span class="ai-triage-btn__icon">&#x1F4C5;</span>
                <?php esc_html_e( 'Confirm Appointment', 'ai-triage' ); ?>
            </button>

            <div class="ai-triage-status" id="ai-triage-booking-status" role="status" aria-live="polite"></div>
        </div>
    </section>

    <!-- ── Step 4: Success ──────────────────────────────────────────── -->
    <section class="ai-triage-step ai-triage-step--success" id="ai-triage-step-4" aria-labelledby="ai-triage-heading-4" hidden>
        <div class="ai-triage-success">
            <div class="ai-triage-success__icon" aria-hidden="true">&#x2714;</div>
            <h2 class="ai-triage-success__title" id="ai-triage-heading-4">
                <?php esc_html_e( 'Appointment Requested!', 'ai-triage' ); ?>
            </h2>
            <p class="ai-triage-success__msg">
                <?php esc_html_e( 'Your appointment request has been sent. A member of our team will reach out to confirm your booking.', 'ai-triage' ); ?>
            </p>
            <button type="button" id="ai-triage-restart-btn" class="ai-triage-btn ai-triage-btn--ghost">
                <?php esc_html_e( '← Start over', 'ai-triage' ); ?>
            </button>
        </div>
    </section>

</div><!-- /.ai-triage-wrap -->
