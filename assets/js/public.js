/**
 * AI Appointment Triage Assistant — public.js
 * Handles triage analysis and booking form submission via WP AJAX.
 */

/* global aiTriage, jQuery */
( function ( $ ) {
	'use strict';

	const ROOT     = '#ai-triage-root';
	const STEPS    = [ '#ai-triage-step-1', '#ai-triage-step-2', '#ai-triage-step-3', '#ai-triage-step-4' ];

	// -------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------

	/**
	 * Show one step, hide the rest. Scrolls to top of widget.
	 * @param {number} index  0-based step index.
	 */
	function showStep( index ) {
		STEPS.forEach( function ( sel, i ) {
			const $el = $( sel );
			if ( i === index ) {
				$el.removeAttr( 'hidden' ).addClass( 'is-active' );
			} else {
				$el.attr( 'hidden', '' ).removeClass( 'is-active' );
			}
		} );

		// Smooth scroll to widget.
		const top = $( ROOT ).offset().top - 80;
		if ( top > 0 ) {
			$( 'html, body' ).animate( { scrollTop: top }, 320 );
		}
	}

	/**
	 * Set a status message in a container.
	 * @param {string} selector   Status container selector.
	 * @param {string} text       Message text.
	 * @param {'info'|'error'|'success'} type
	 */
	function setStatus( selector, text, type ) {
		const $el = $( selector );
		$el
			.text( text )
			.attr( 'class', 'ai-triage-status ai-triage-status--' + type )
			.show();
	}

	function clearStatus( selector ) {
		$( selector ).text( '' ).hide();
	}

	/**
	 * Toggle button loading state.
	 * @param {jQuery} $btn
	 * @param {boolean} loading
	 */
	function setLoading( $btn, loading ) {
		$btn.prop( 'disabled', loading );
		const label = $btn.data( 'original-label' );
		if ( loading ) {
			if ( ! label ) {
				$btn.data( 'original-label', $btn.text() );
			}
			$btn.addClass( 'is-loading' );
		} else {
			$btn.removeClass( 'is-loading' );
			if ( label ) {
				$btn.text( label );
			}
		}
	}

	// -------------------------------------------------------------------
	// Step 1 → Step 2: Analyze symptoms
	// -------------------------------------------------------------------

	$( document ).on( 'click', '#ai-triage-analyze-btn', function () {
		const $btn      = $( this );
		const symptoms  = $( '#ai-triage-symptoms' ).val().trim();
		const $status   = '#ai-triage-status';

		clearStatus( $status );

		if ( symptoms.length < 10 ) {
			setStatus( $status, 'Please describe your symptoms in at least 10 characters.', 'error' );
			$( '#ai-triage-symptoms' ).trigger( 'focus' );
			return;
		}

		setLoading( $btn, true );
		setStatus( $status, aiTriage.i18n.analyzing, 'info' );

		$.ajax( {
			url    : aiTriage.ajaxUrl,
			method : 'POST',
			data   : {
				action  : 'ai_triage_analyze',
				nonce   : aiTriage.triageNonce,
				symptoms: symptoms,
			},
			success: function ( response ) {
				if ( ! response.success ) {
					setStatus( $status, response.data.message || aiTriage.i18n.error, 'error' );
					return;
				}

				const { department, reason } = response.data;

				// Populate result card.
				$( '#ai-triage-result-dept' ).text( department );
				$( '#ai-triage-result-reason' ).text( reason );

				// Pre-fill booking department fields.
				$( '#ai-triage-dept-display' ).val( department );
				$( '#ai-triage-dept-value' ).val( department );

				showStep( 1 ); // Step 2 (0-indexed).
			},
			error: function () {
				setStatus( $status, aiTriage.i18n.error, 'error' );
			},
			complete: function () {
				setLoading( $btn, false );
				clearStatus( $status );
			},
		} );
	} );

	// -------------------------------------------------------------------
	// Step 2 → Step 3: Show booking form
	// -------------------------------------------------------------------

	$( document ).on( 'click', '#ai-triage-book-btn', function () {
		// Set minimum date to tomorrow.
		const tomorrow = new Date();
		tomorrow.setDate( tomorrow.getDate() + 1 );
		const iso = tomorrow.toISOString().split( 'T' )[ 0 ];
		$( '#ai-triage-date' ).attr( 'min', iso );

		showStep( 2 );
	} );

	// -------------------------------------------------------------------
	// Step 3 → Step 4: Submit booking
	// -------------------------------------------------------------------

	$( document ).on( 'click', '#ai-triage-submit-btn', function () {
		const $btn    = $( this );
		const $status = '#ai-triage-booking-status';

		clearStatus( $status );

		// Basic client-side validation.
		const name  = $( '#ai-triage-name' ).val().trim();
		const phone = $( '#ai-triage-phone' ).val().trim();
		const date  = $( '#ai-triage-date' ).val();
		const dept  = $( '#ai-triage-dept-value' ).val();
		const msg   = $( '#ai-triage-message' ).val().trim();

		const errors = [];
		if ( ! name )  errors.push( 'Full name is required.' );
		if ( ! phone ) errors.push( 'Phone number is required.' );
		if ( ! date )  errors.push( 'Preferred date is required.' );

		if ( errors.length ) {
			setStatus( $status, errors.join( ' ' ), 'error' );
			return;
		}

		setLoading( $btn, true );
		setStatus( $status, aiTriage.i18n.booking, 'info' );

		$.ajax( {
			url    : aiTriage.ajaxUrl,
			method : 'POST',
			data   : {
				action        : 'ai_triage_booking',
				nonce         : aiTriage.bookingNonce,
				patient_name  : name,
				phone         : phone,
				preferred_date: date,
				department    : dept,
				message       : msg,
			},
			success: function ( response ) {
				if ( ! response.success ) {
					setStatus( $status, response.data.message || aiTriage.i18n.error, 'error' );
					return;
				}
				showStep( 3 ); // Success screen.
			},
			error: function () {
				setStatus( $status, aiTriage.i18n.error, 'error' );
			},
			complete: function () {
				setLoading( $btn, false );
			},
		} );
	} );

	// -------------------------------------------------------------------
	// Step 4 → Step 1: Restart
	// -------------------------------------------------------------------

	$( document ).on( 'click', '#ai-triage-restart-btn', function () {
		// Clear all inputs.
		$( '#ai-triage-symptoms' ).val( '' );
		$( '#ai-triage-name, #ai-triage-phone, #ai-triage-date, #ai-triage-message' ).val( '' );
		$( '#ai-triage-dept-display, #ai-triage-dept-value' ).val( '' );
		showStep( 0 );
	} );

	// -------------------------------------------------------------------
	// Allow Enter key in textarea → submit analyze.
	// -------------------------------------------------------------------

	$( document ).on( 'keydown', '#ai-triage-symptoms', function ( e ) {
		if ( e.key === 'Enter' && ( e.ctrlKey || e.metaKey ) ) {
			$( '#ai-triage-analyze-btn' ).trigger( 'click' );
		}
	} );

} )( jQuery );
