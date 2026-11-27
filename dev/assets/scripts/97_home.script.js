/*
 * Home: the behaviour the pages need. Everything works without this; this makes it quicker and gentler.
 *   theme button    dark / light, remembered in this browser ( home-theme )
 *   clock           the time, in the top bar
 *   toast           the message at the bottom: shows what the server flashed, hides itself, and is the place an Undo lives
 *   [data-autosubmit]  submit the form as soon as the field changes
 *   list filter     a search box, an aisle and two toggles that narrow a long list ( Ingredients ) as you type, nothing reloads
 *   photo preview   a picked picture shows on the badge before it is saved
 *   recipe filters  the selection ( search, diet toggles, favourites ) is remembered in this browser ( home-recipes ) and restored on a bare /recipes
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

    // ----- the colour scheme chips on Profile ( the same choice as the top bar button ); they show the current one
    var schemeChips = $$( '[data-set-theme]' );
    var showScheme = function () {
        var now = document.documentElement.getAttribute( 'data-theme' ) === 'light' ? 'light' : 'dark';
        schemeChips.forEach( function ( chip ) { chip.setAttribute( 'aria-pressed', chip.dataset.setTheme === now ? 'true' : 'false' ); } );
    };
    schemeChips.forEach( function ( chip ) {
        chip.addEventListener( 'click', function () {
            document.documentElement.setAttribute( 'data-theme', chip.dataset.setTheme );
            try { localStorage.setItem( 'home-theme', chip.dataset.setTheme ); } catch ( e ) {}
            showScheme();
        } );
    } );
    if ( themeButton ) { themeButton.addEventListener( 'click', showScheme ); }
    showScheme();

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

    // ----- recipe filters: remembered. Every selection carries "needs" ( even empty ), so a bare /recipes means "restore what I had".
    if ( location.pathname === '/recipes' ) {
        try {
            var query = new URLSearchParams( location.search );
            if ( query.has( 'needs' ) ) {
                query.delete( 'n' );   // how many are shown is not a selection
                localStorage.setItem( 'home-recipes', query.toString() );
            } else {
                var saved = localStorage.getItem( 'home-recipes' );
                if ( saved !== null ) { location.replace( '/recipes?' + saved ); }
            }
        } catch ( e ) {}
    }

    // ----- a picture chosen on People shows on its badge at once ( it is saved with the Save button )
    document.addEventListener( 'change', function ( event ) {
        var input = event.target.closest( '[data-photo-preview]' );
        if ( !input || !input.files || !input.files[0] ) { return; }
        var holder = input.closest( '.person-top' );
        var badge = $( '.badge', holder );
        var note = $( '[data-photo-note]', holder );
        var url = URL.createObjectURL( input.files[0] );
        var img = $( 'img', badge );
        if ( !img ) { badge.textContent = ''; img = document.createElement( 'img' ); img.alt = ''; badge.appendChild( img ); }
        img.src = url;
        if ( note ) { note.textContent = 'New picture chosen. Save to keep it.'; }
    } );

    // ----- a long list narrowed as you type ( Ingredients ). Rows carry data-name, data-aisle and a 0/1 per flag.
    var filterList = $( '[data-filter-list]' );
    if ( filterList ) {
        var rows = $$( 'li', filterList );
        var text = $( '[data-filter-text]' );
        var aisle = $( '[data-filter-aisle]' );
        var flags = $$( '[data-filter-flag]' );
        var count = $( '[data-filter-count]' );
        var none = $( '[data-filter-none]' );
        var narrow = function () {
            var term = text ? text.value.trim().toLowerCase() : '';
            var on = flags.filter( function ( chip ) { return chip.getAttribute( 'aria-pressed' ) === 'true'; } ).map( function ( chip ) { return chip.dataset.filterFlag; } );
            var shown = 0;
            rows.forEach( function ( row ) {
                var keep = ( term === '' || row.dataset.name.indexOf( term ) !== -1 )
                    && ( !aisle || aisle.value === '' || row.dataset.aisle === aisle.value )
                    && on.every( function ( flag ) { return row.dataset[flag] === '1'; } );
                row.hidden = !keep;
                if ( keep ) { shown++; }
            } );
            if ( count ) { count.textContent = shown === rows.length ? rows.length + ' ingredients' : shown + ' of ' + rows.length; }
            if ( none ) { none.hidden = shown !== 0; }
        };
        if ( text ) { text.addEventListener( 'input', narrow ); }
        if ( aisle ) { aisle.addEventListener( 'change', narrow ); }
        flags.forEach( function ( chip ) {
            chip.addEventListener( 'click', function () { chip.setAttribute( 'aria-pressed', chip.getAttribute( 'aria-pressed' ) === 'true' ? 'false' : 'true' ); narrow(); } );
        } );
        narrow();
    }

    // ----- fields that submit themselves
    document.addEventListener( 'change', function ( event ) {
        var field = event.target.closest( '[data-autosubmit]' );
        if ( field && field.form ) { field.form.requestSubmit(); }
    } );
}() );
