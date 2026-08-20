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

    } );
}() );
