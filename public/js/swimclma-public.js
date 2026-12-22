/* Swim Club Manager — Public JS */
( function () {
    'use strict';

    document.addEventListener( 'DOMContentLoaded', function () {

        // Equipment catalog — toggle the order form for a card.
        document.querySelectorAll( '.sc-eq-card__order-btn' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                var form = document.getElementById( btn.getAttribute( 'data-sc-toggle' ) );
                if ( ! form ) { return; }
                form.hidden = ! form.hidden;
            } );
        } );

        // Registration form — show one step at a time. Without JavaScript all
        // steps show and the form still works.
        document.querySelectorAll( '.swimclma-registration form' ).forEach( function ( form ) {
            var steps = Array.prototype.slice.call( form.querySelectorAll( '.sc-reg-step' ) );
            var marks = form.querySelectorAll( '.sc-reg-steps li' );
            if ( steps.length < 2 ) { return; }
            form.classList.add( 'is-stepped' );
            form.querySelectorAll( '.sc-reg-next, .sc-reg-back, .sc-reg-count' ).forEach( function ( el ) { el.hidden = false; } );

            var show = function ( index, focus ) {
                steps.forEach( function ( step, i ) { step.hidden = i !== index; } );
                Array.prototype.forEach.call( marks, function ( mark, i ) {
                    mark.classList.toggle( 'is-current', i === index );
                    mark.classList.toggle( 'is-done', i < index );
                } );
                if ( focus ) {
                    var legend = steps[ index ].querySelector( 'legend' );
                    steps[ index ].setAttribute( 'tabindex', '-1' );
                    steps[ index ].focus();
                    if ( legend ) { legend.scrollIntoView( { block: 'nearest' } ); }
                }
            };

            // After a failed send, open the first step with an empty required field.
            var start = 0;
            if ( form.closest( '.swimclma-registration' ).querySelector( '.sc-reg-notice--error' ) ) {
                start = steps.findIndex( function ( step ) {
                    return Array.prototype.some.call( step.querySelectorAll( 'input, select, textarea' ), function ( f ) { return ! f.checkValidity(); } );
                } );
                start = start < 0 ? steps.length - 1 : start;
            }
            show( start, false );

            steps.forEach( function ( step, i ) {
                var next = step.querySelector( '.sc-reg-next' );
                var back = step.querySelector( '.sc-reg-back' );
                if ( next ) {
                    next.addEventListener( 'click', function () {
                        var fields = step.querySelectorAll( 'input, select, textarea' );
                        for ( var f = 0; f < fields.length; f++ ) {
                            if ( ! fields[ f ].reportValidity() ) { return; }
                        }
                        show( i + 1, true );
                    } );
                }
                if ( back ) {
                    back.addEventListener( 'click', function () { show( i - 1, true ); } );
                }
            } );
        } );

    } );
}() );
