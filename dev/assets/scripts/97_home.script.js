/*
 * Home: the behaviour the pages need. Everything works without this; this makes it quicker and gentler.
 *   theme button    dark / light, remembered in this browser ( home-theme )
 *   clock           the time, in the top bar
 *   toast           the message at the bottom: shows what the server flashed, hides itself, and is the place an Undo lives
 *   [data-autosubmit]  submit the form as soon as the field changes
 *   list filter     a search box, an aisle and two toggles that narrow a long list ( Ingredients ) as you type, nothing reloads
 *   recipe form     add / clear an ingredient row, and a live step count under the method
 *   the die         a [data-die-roll] button in a form tumbles its die ( Ui::die() ) before the form is sent, so the roll is felt, then the page loads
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
    // an Undo made by the script ( the selector ): a function that puts things back, shown as a button on the toast for the same eight seconds
    var toastUndo = null, undoButton = null;
    if ( toast ) {
        undoButton = document.createElement( 'button' );
        undoButton.type = 'button';
        undoButton.className = 'toast-undo';
        undoButton.textContent = 'Undo';
        undoButton.hidden = true;
        toast.appendChild( undoButton );
        undoButton.addEventListener( 'click', function () {
            var run = toastUndo;
            toastUndo = null;
            toast.classList.remove( 'show' );
            if ( run ) { run(); }
        } );
    }
    window.homeToast = function ( message, failed, undo ) {
        if ( !toast ) { return; }
        $( '.toast-msg', toast ).textContent = message;
        toast.classList.toggle( 'fail', !!failed );
        toast.removeAttribute( 'data-flash' );
        toastUndo = undo || null;
        undoButton.hidden = !toastUndo;
        toast.classList.add( 'show' );
        clearTimeout( toastTimer );
        toastTimer = setTimeout( function () { toast.classList.remove( 'show' ); }, 8000 );
    };
    if ( toast && toast.hasAttribute( 'data-flash' ) && $( '.toast-msg', toast ).textContent.trim() !== '' ) {
        toast.removeAttribute( 'data-flash' );
        toast.classList.add( 'show' );
        toastTimer = setTimeout( function () { toast.classList.remove( 'show' ); }, $( 'form', toast ) ? 8000 : 6000 );   // an Undo gets the longer wait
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

    // ----- the recipe form: add an ingredient row ( a copy of the blank template ), clear one, count the steps
    var ingLines = $( '[data-ing-lines]' );
    if ( ingLines ) {
        var ingTemplate = $( '[data-ing-template]' );
        document.addEventListener( 'click', function ( event ) {
            if ( event.target.closest( '[data-ing-add]' ) && ingTemplate ) {
                var row = ingTemplate.content.firstElementChild.cloneNode( true );
                var n = $$( '[data-ing-row]', ingLines ).length + 1;
                $$( '[id]', row ).forEach( function ( el ) { el.id = el.id.replace( /\d+$/, n ); } );
                $$( 'label[for]', row ).forEach( function ( el ) { el.htmlFor = el.htmlFor.replace( /\d+$/, n ); } );
                ingLines.appendChild( row );
                $( 'input', row ).focus();
            }
            var clear = event.target.closest( '[data-ing-clear]' );
            if ( clear ) {
                var line = clear.closest( '[data-ing-row]' );
                $$( 'input', line ).forEach( function ( el ) { el.value = ''; } );
                $( 'input', line ).focus();
            }
        } );
    }
    var steps = $( '[data-step-count]' );
    if ( steps ) {
        var counter = $( steps.dataset.stepCount );
        var count = function () {
            var n = steps.value.split( '\n' ).filter( function ( l ) { return l.trim() !== ''; } ).length;
            if ( counter ) { counter.textContent = n === 0 ? 'No steps yet.' : n + ( n === 1 ? ' step.' : ' steps.' ); }
        };
        steps.addEventListener( 'input', count );
        count();
    }

    // ----- the die: throw it, let it land, then send the form ( ported from the Pathfinder die: hop, a few full turns on each axis, springy landing )
    // Turns that bring each face to the front: [ x, y ] degrees ( the faces are laid out like a real die, 1 opposite 6 )
    var DIE_TURN = { 1: [0, 0], 2: [0, -90], 3: [-90, 0], 4: [90, 0], 5: [0, 90], 6: [0, 180] };
    // a die rests on the face it last landed on ( this tab ), not always on 1
    try {
        var landedFace = sessionStorage.getItem( 'home-die' );
        if ( landedFace && DIE_TURN[landedFace] ) { $$( '.die-cube' ).forEach( function ( cube ) { cube.dataset.face = landedFace; } ); }
    } catch ( e ) {}
    document.addEventListener( 'submit', function ( event ) {
        var form = event.target;
        var button = form.querySelector ? form.querySelector( '[data-die-roll]' ) : null;
        if ( !button || form.dataset.rolled === '1' ) { return; }
        var cube = $( '.die-cube', button );
        var still = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
        if ( !cube || still ) { return; }

        event.preventDefault();
        if ( button.classList.contains( 'is-rolling' ) ) { return; }   // one roll at a time
        button.classList.add( 'is-rolling' );
        var face = 1 + Math.floor( Math.random() * 6 );
        var turns = function () { return 360 * ( 2 + Math.floor( Math.random() * 2 ) ); };
        cube.dataset.face = String( face );   // the face it lands on, so the edge-on faces can be hidden at the end
        try { sessionStorage.setItem( 'home-die', String( face ) ); } catch ( e ) {}   // the next page rests on the face it landed on
        cube.style.transform = 'translateZ(calc(var(--die) / -2)) rotateX(' + ( DIE_TURN[face][0] + turns() ) + 'deg) rotateY(' + ( DIE_TURN[face][1] + turns() ) + 'deg)';
        // it must finish exactly as it rests ( flat, face-on, one face drawn ): ease the tilt away as it slows, then drop the edge-on faces
        setTimeout( function () { button.classList.add( 'is-settling' ); }, 650 );
        setTimeout( function () { button.classList.add( 'is-landed' ); }, 1000 );
        // send the form once it has landed ( the page that loads next shows the new week )
        setTimeout( function () { form.dataset.rolled = '1'; form.requestSubmit ? form.requestSubmit() : form.submit(); }, 1100 );
    } );

    // ----- the roll options: a click anywhere else ( or Escape ) closes the panel, and what was chosen is kept in this browser for the next roll
    var rollOptions = $( '.roll-options' );
    if ( rollOptions ) {
        var rollFields = $$( 'select', rollOptions );
        var rollKey = 'home-roll-options';
        try {
            var kept = JSON.parse( localStorage.getItem( rollKey ) || '{}' );
            rollFields.forEach( function ( field ) {
                var known = Array.prototype.some.call( field.options, function ( option ) { return option.value === kept[field.name]; } );
                if ( known ) { field.value = kept[field.name]; }
            } );
        } catch ( e ) {}
        rollOptions.addEventListener( 'change', function () {
            try {
                var now = {};
                rollFields.forEach( function ( field ) { now[field.name] = field.value; } );
                localStorage.setItem( rollKey, JSON.stringify( now ) );
            } catch ( e ) {}
        } );
        document.addEventListener( 'click', function ( event ) {
            if ( rollOptions.open && !rollOptions.contains( event.target ) ) { rollOptions.open = false; }
        } );
        document.addEventListener( 'keydown', function ( event ) {
            if ( event.key === 'Escape' && rollOptions.open ) { rollOptions.open = false; $( 'summary', rollOptions ).focus(); }
        } );
    }

    // ----- the ingredient selector ( a person's Diet tab ): a tap changes the row at once and is sent in the background, with Undo. Without this script the same buttons
    // are plain form posts. Each row carries its reasons and its own amount ( data-reasons, data-own-* ) so Undo puts back exactly what was there.
    var picker = $( '[data-picker]' );
    if ( picker ) {
        var pickerRows = $$( '.irow', picker );
        var pickerFilter = 'all';
        var wording = { avoid: 'avoided', some: 'can have some', ok: 'OK' };

        var post = function ( form, fields ) {
            var body = new FormData( form );
            Object.keys( fields ).forEach( function ( key ) { body.set( key, fields[key] ); } );
            return fetch( form.action, { method: 'POST', body: body, headers: { 'X-Enhance': '1' }, credentials: 'same-origin' } );
        };

        // what a row looks like in a state: the same rule as DietPicker::set(), so the page and the server agree without a reload
        var paint = function ( row, state, reasons, quantity, unit ) {
            row.dataset.state = state;
            row.dataset.reasons = reasons;
            row.dataset.ownQuantity = quantity;
            row.dataset.ownUnit = unit;
            $$( '.seg button', row ).forEach( function ( button ) { button.setAttribute( 'aria-pressed', button.value === state ? 'true' : 'false' ); } );
            var amount = $( '[name="quantity"]', row );
            if ( amount ) { amount.value = quantity; $( '[name="unit"]', row ).value = unit; }
        };
        var after = function ( row, state, quantity, unit ) {
            var reasons = row.dataset.reasons ? row.dataset.reasons.split( ',' ) : [];
            if ( state === 'ok' ) { return { reasons: '', quantity: '', unit: '' }; }
            if ( state === 'avoid' ) { if ( reasons.indexOf( 'manual' ) === -1 ) { reasons.push( 'manual' ); } return { reasons: reasons.join( ',' ), quantity: '', unit: '' }; }
            return { reasons: row.dataset.level === 'high' ? 'fodmap' : 'fodmap_mod', quantity: quantity, unit: quantity === '' ? '' : unit };
        };
        var restore = function ( row ) {
            var was = { state: row.dataset.state, reasons: row.dataset.reasons, quantity: row.dataset.ownQuantity, unit: row.dataset.ownUnit };
            return function () {
                var form = $( 'form[data-pick]', row );
                paint( row, was.state, was.reasons, was.quantity, was.unit );
                tally();
                post( form, { state: 'restore', reasons: was.reasons, quantity: was.quantity, unit: was.unit } ).then( function ( r ) { if ( !r.ok ) { window.homeToast( 'That could not be put back', true ); } } );
            };
        };

        var tally = function () {
            var totals = { avoid: 0, some: 0, ok: 0 };
            $$( '.group', picker ).forEach( function ( group ) {
                var rows = $$( '.irow', group ), c = { avoid: 0, some: 0, ok: 0 };
                rows.forEach( function ( row ) { c[row.dataset.state]++; totals[row.dataset.state]++; } );
                var sub = $( '[data-group-sub]', group );
                if ( sub ) { sub.textContent = c.avoid + ' avoided, ' + c.some + ' some, ' + c.ok + ' OK'; }
                var a = $( '.bar .a', group ), b = $( '.bar .s', group );
                if ( a ) { a.style.width = ( 100 * c.avoid / rows.length ) + '%'; b.style.width = ( 100 * c.some / rows.length ) + '%'; }
            } );
            $$( '[data-picker-count]' ).forEach( function ( el ) { el.textContent = totals[el.dataset.pickerCount]; } );
            narrow();
        };

        var narrow = function () {
            var term = ( $( '[data-picker-search]', picker ).value || '' ).trim().toLowerCase();
            pickerRows.forEach( function ( row ) {
                row.hidden = !( ( term === '' || row.dataset.name.indexOf( term ) !== -1 ) && ( pickerFilter === 'all' || row.dataset.state === pickerFilter ) );
            } );
            $$( '.group', picker ).forEach( function ( group ) {
                var any = $$( '.irow:not([hidden])', group ).length;
                group.hidden = any === 0;
                if ( term !== '' && any ) { group.open = true; }
            } );
            var none = $( '[data-picker-none]', picker );
            if ( none ) { none.hidden = $$( '.group:not([hidden])', picker ).length > 0; }
        };

        $( '[data-picker-search]', picker ).addEventListener( 'input', narrow );
        $$( '[data-picker-filter]', picker ).forEach( function ( chip ) {
            chip.addEventListener( 'click', function () {
                pickerFilter = chip.dataset.pickerFilter;
                $$( '[data-picker-filter]', picker ).forEach( function ( c ) { c.setAttribute( 'aria-pressed', c === chip ? 'true' : 'false' ); } );
                narrow();
            } );
        } );

        picker.addEventListener( 'click', function ( event ) {
            var button = event.target.closest( 'button[name="state"]' );
            if ( !button ) { return; }
            var one = button.closest( 'form[data-pick]' ), group = button.closest( 'form[data-group-form]' );
            if ( !one && !group ) { return; }
            event.preventDefault();

            if ( one ) {
                var row = one.closest( '.irow' ), undo = restore( row ), state = button.value;
                var quantity = ( $( '[name="quantity"]', row ) || { value: '' } ).value.trim().replace( ',', '.' );
                var unit = ( $( '[name="unit"]', row ) || { value: '' } ).value;
                var next = after( row, state, quantity, unit );
                row.classList.add( 'is-saving' );
                paint( row, state, next.reasons, next.quantity, next.unit );
                tally();
                post( one, { state: state, quantity: quantity, unit: unit } ).then( function ( r ) {
                    row.classList.remove( 'is-saving' );
                    if ( !r.ok ) { undo(); window.homeToast( 'That did not save', true ); return; }
                    window.homeToast( one.dataset.name + ': ' + wording[state], false, undo );
                } ).catch( function () { row.classList.remove( 'is-saving' ); undo(); window.homeToast( 'That did not save', true ); } );
                return;
            }

            // a whole group: every row in it changes, and Undo puts each one back
            var state2 = button.value, rows = $$( '.irow', button.closest( '.group' ) ), undos = rows.map( restore );
            rows.forEach( function ( row ) { var n = after( row, state2, '', '' ); paint( row, state2, n.reasons, n.quantity, n.unit ); } );
            tally();
            post( group, { state: state2 } ).then( function ( r ) {
                if ( !r.ok ) { undos.forEach( function ( u ) { u(); } ); window.homeToast( 'Nothing was changed', true ); return; }
                window.homeToast( rows.length + ' in ' + $( 'h3', button.closest( '.group' ) ).textContent + ': ' + wording[state2], false, function () { undos.forEach( function ( u ) { u(); } ); } );
            } );
        } );

        tally();
    }

    // ----- fields that submit themselves
    document.addEventListener( 'change', function ( event ) {
        var field = event.target.closest( '[data-autosubmit]' );
        if ( field && field.form ) { field.form.requestSubmit(); }
    } );
}() );
