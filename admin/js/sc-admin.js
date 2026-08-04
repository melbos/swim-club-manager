/* Swim Club Manager — Admin JS */
( function () {
    'use strict';

    document.addEventListener( 'DOMContentLoaded', function () {

        // Delete confirmation links.
        document.querySelectorAll( '.sc-delete-confirm' ).forEach( function ( link ) {
            link.addEventListener( 'click', function ( e ) {
                if ( ! window.confirm( this.dataset.confirm || 'Are you sure?' ) ) {
                    e.preventDefault();
                }
            } );
        } );

        // Attendance: P/A/E toggle buttons — keep active class in sync with radio state.
        document.querySelectorAll( '.sc-att-btns' ).forEach( function ( group ) {
            group.querySelectorAll( '.sc-att-btn' ).forEach( function ( btn ) {
                var radio = btn.querySelector( 'input[type="radio"]' );
                if ( ! radio ) { return; }
                radio.addEventListener( 'change', function () {
                    group.querySelectorAll( '.sc-att-btn' ).forEach( function ( b ) {
                        b.classList.remove( 'is-active' );
                    } );
                    btn.classList.add( 'is-active' );
                } );
            } );
        } );

        // Attendance: "All present / All absent" bulk buttons.
        document.querySelectorAll( '.sc-att-mark-all' ).forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                var status = this.dataset.status;
                document.querySelectorAll( '.sc-att-btns' ).forEach( function ( group ) {
                    group.querySelectorAll( '.sc-att-btn' ).forEach( function ( b ) {
                        b.classList.remove( 'is-active' );
                        var radio = b.querySelector( 'input[type="radio"]' );
                        if ( radio && radio.value === status ) {
                            radio.checked = true;
                            b.classList.add( 'is-active' );
                        }
                    } );
                } );
            } );
        } );

    } );
}() );