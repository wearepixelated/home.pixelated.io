/*
 * Home: the behaviour the pages need. Everything works without this; this makes it quicker and gentler.
 *   theme button    dark / light, remembered in this browser ( home-theme )
 *   clock           the time, in the top bar
 *   toast           the message at the bottom: shows what the server flashed, hides itself, and is the place an Undo lives
 *   [data-autosubmit]  submit the form as soon as the field changes
 */
( function () {
    'use strict';

    var $ = function ( selector, root ) { return ( root || document ).querySelector( selector ); };
    var $$ = function ( selector, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( selector ) ); };

    // ----- theme: dark or light
    var themeButton = $( '#theme' );
    if ( themeButton ) {
        themeButton.addEventListener( 'click', function () {
            var next = document.documentElement.getAttribute( 'data-theme' ) === 'light' ? 'dark' : 'light';
            document.documentElement.setAttribute( 'data-theme', next );
            try { localStorage.setItem( 'home-theme', next ); } catch ( e ) {}
        } );
    }

    // ----- clock
    var clock = $( '#clock' );
    if ( clock ) {
        var tick = function () { clock.textContent = new Date().toLocaleTimeString( 'en-GB', { hour: '2-digit', minute: '2-digit' } ); };
        tick();
        setInterval( tick, 20000 );
    }

    // ----- toast
    var toast = $( '#toast' );
    var toastTimer;
    window.homeToast = function ( message, failed ) {
        if ( !toast ) { return; }
        $( '.toast-msg', toast ).textContent = message;
        toast.classList.toggle( 'fail', !!failed );
        toast.removeAttribute( 'data-flash' );
        toast.classList.add( 'show' );
        clearTimeout( toastTimer );
        toastTimer = setTimeout( function () { toast.classList.remove( 'show' ); }, 8000 );
    };
    if ( toast && toast.hasAttribute( 'data-flash' ) && $( '.toast-msg', toast ).textContent.trim() !== '' ) {
        toast.removeAttribute( 'data-flash' );
        toast.classList.add( 'show' );
        toastTimer = setTimeout( function () { toast.classList.remove( 'show' ); }, 6000 );
    }

    // ----- fields that submit themselves
    document.addEventListener( 'change', function ( event ) {
        var field = event.target.closest( '[data-autosubmit]' );
        if ( field && field.form ) { field.form.requestSubmit(); }
    } );
}() );
