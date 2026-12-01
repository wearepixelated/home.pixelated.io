/* MOCKUP ONLY: demo behaviour for the proposed person page. Nothing is saved. Not production code. */
( function () {
    var $ = function ( s, r ) { return ( r || document ).querySelector( s ); };
    var $$ = function ( s, r ) { return Array.prototype.slice.call( ( r || document ).querySelectorAll( s ) ); };

    // theme: the same key the app uses
    var root = document.documentElement;
    try { var t = localStorage.getItem( 'home-theme' ); if ( t ) { root.setAttribute( 'data-theme', t ); } } catch ( e ) {}
    var themeBtn = $( '#theme' );
    if ( themeBtn ) { themeBtn.addEventListener( 'click', function () {
        var next = root.getAttribute( 'data-theme' ) === 'light' ? 'dark' : 'light';
        root.setAttribute( 'data-theme', next );
        try { localStorage.setItem( 'home-theme', next ); } catch ( e ) {}
    } ); }

    // tabs: a tab has its own address ( #diet ), so Back works
    var tabs = $$( '.tabs a[data-tab]' );
    var showTab = function () {
        var name = ( location.hash || '#profile' ).slice( 1 );
        if ( !tabs.some( function ( a ) { return a.dataset.tab === name; } ) ) { name = 'profile'; }
        tabs.forEach( function ( a ) { a.setAttribute( 'aria-selected', a.dataset.tab === name ? 'true' : 'false' ); } );
        $$( '.tabpanel' ).forEach( function ( p ) { p.hidden = p.id !== 'tab-' + name; } );
    };
    if ( tabs.length ) { window.addEventListener( 'hashchange', showTab ); showTab(); }

    // toast with Undo
    var bar = $( '#toastbar' ), timer, undoFn = null;
    var toast = function ( message, undo ) {
        if ( !bar ) { return; }
        $( 'span', bar ).textContent = message;
        undoFn = undo || null;
        $( 'button', bar ).hidden = !undo;
        bar.classList.add( 'show' );
        clearTimeout( timer );
        timer = setTimeout( function () { bar.classList.remove( 'show' ); }, 8000 );
    };
    if ( bar ) { $( 'button', bar ).addEventListener( 'click', function () { if ( undoFn ) { undoFn(); } bar.classList.remove( 'show' ); } ); }

    // the selector
    var picker = $( '.picker' );
    if ( !picker ) { return; }
    var rows = $$( '.irow', picker );
    var filter = 'all';

    var setState = function ( row, state, quiet ) {
        row.dataset.state = state;
        $$( '.seg button', row ).forEach( function ( b ) { b.setAttribute( 'aria-checked', b.dataset.v === state ? 'true' : 'false' ); } );
        if ( !quiet ) { refresh(); }
    };

    var refresh = function () {
        var totals = { avoid: 0, some: 0, ok: 0 };
        $$( '.group', picker ).forEach( function ( g ) {
            var r = $$( '.irow', g ), c = { avoid: 0, some: 0, ok: 0 };
            r.forEach( function ( row ) { c[row.dataset.state]++; totals[row.dataset.state]++; } );
            $( '.gsub', g ).textContent = c.avoid + ' avoided, ' + c.some + ' some, ' + c.ok + ' OK';
            var a = $( '.bar .a', g ), s = $( '.bar .s', g );
            a.style.width = ( 100 * c.avoid / r.length ) + '%';
            s.style.width = ( 100 * c.some / r.length ) + '%';
        } );
        $$( '[data-count]' ).forEach( function ( el ) { el.textContent = totals[el.dataset.count]; } );
        $$( '.presets .chip' ).forEach( function ( chip ) {
            var set = rows.filter( function ( r ) { return r.dataset[chip.dataset.preset] === '1'; } );
            var n = set.filter( function ( r ) { return r.dataset.state === 'avoid'; } ).length;
            chip.setAttribute( 'aria-pressed', n === set.length && set.length ? 'true' : 'false' );
            chip.dataset.part = n > 0 && n < set.length ? 'some' : 'none';
            $( '.cnt', chip ).textContent = n + '/' + set.length;
        } );
        applyFilter();
    };

    var applyFilter = function () {
        var q = ( $( '#q' ).value || '' ).trim().toLowerCase();
        rows.forEach( function ( row ) {
            var show = ( !q || row.dataset.name.indexOf( q ) !== -1 ) && ( filter === 'all' || row.dataset.state === filter );
            row.hidden = !show;
        } );
        $$( '.group', picker ).forEach( function ( g ) {
            var any = $$( '.irow:not([hidden])', g ).length;
            g.hidden = !any;
            if ( q && any ) { g.open = true; }
        } );
        var none = $( '#none' );
        if ( none ) { none.hidden = $$( '.group:not([hidden])', picker ).length > 0; }
    };

    picker.addEventListener( 'click', function ( e ) {
        var b = e.target.closest( '.seg button' );
        if ( b ) {
            var row = b.closest( '.irow' ), was = row.dataset.state;
            setState( row, b.dataset.v );
            var name = $( '.iname', row ).textContent;
            toast( name + ': ' + { avoid: 'avoided', some: 'can have some', ok: 'OK to have all of it' }[b.dataset.v], function () { setState( row, was ); } );
            return;
        }
        var g = e.target.closest( '[data-all]' );
        if ( g ) {
            e.preventDefault();
            var group = g.closest( '.group' ), before = {};
            var to = g.dataset.all, set = $$( '.irow', group ).filter( function ( r ) { return !r.hidden; } );
            set.forEach( function ( r ) { before[r.dataset.name] = r.dataset.state; setState( r, to, true ); } );
            refresh();
            toast( set.length + ' in ' + $( 'h3', group ).textContent + ': ' + { avoid: 'avoided', ok: 'all OK' }[to], function () { set.forEach( function ( r ) { setState( r, before[r.dataset.name], true ); } ); refresh(); } );
        }
    } );

    $$( '.presets .chip' ).forEach( function ( chip ) {
        chip.addEventListener( 'click', function () {
            var set = rows.filter( function ( r ) { return r.dataset[chip.dataset.preset] === '1'; } ), before = {};
            var all = chip.getAttribute( 'aria-pressed' ) === 'true', to = all ? 'ok' : 'avoid';
            set.forEach( function ( r ) { before[r.dataset.name] = r.dataset.state; setState( r, to, true ); } );
            refresh();
            toast( chip.firstChild.textContent.trim() + ': ' + set.length + ( all ? ' cleared' : ' selected' ), function () { set.forEach( function ( r ) { setState( r, before[r.dataset.name], true ); } ); refresh(); } );
        } );
    } );

    $( '#q' ).addEventListener( 'input', applyFilter );
    $$( '[data-filter]' ).forEach( function ( chip ) {
        chip.addEventListener( 'click', function () {
            filter = chip.dataset.filter;
            $$( '[data-filter]' ).forEach( function ( c ) { c.setAttribute( 'aria-pressed', c === chip ? 'true' : 'false' ); } );
            applyFilter();
        } );
    } );

    rows.forEach( function ( row ) { setState( row, row.dataset.state, true ); } );
    refresh();
}() );
