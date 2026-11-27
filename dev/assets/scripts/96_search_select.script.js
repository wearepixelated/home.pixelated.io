/*
 * Home: a long <select> becomes a searchable list.
 * A drop-down with more than LONG options ( the ingredients, 500 and more ) opens a panel with a search box and the options, filtered as you type.
 * The real <select> stays in the page and holds the value, so forms, labels and [data-autosubmit] work as they always did, and without this
 * script the plain drop-down is still there. Short drop-downs ( an aisle, adult or child ) stay as they are; data-search="off" opts one out.
 *
 * Keys: type to filter, Up / Down to move, Enter to choose, Esc to close.
 */
( function () {
    'use strict';

    var LONG = 12;

    function build( select ) {
        var options = Array.prototype.slice.call( select.options );
        var wrap = document.createElement( 'div' );
        wrap.className = 'ss';
        var button = document.createElement( 'button' );
        button.type = 'button';
        button.className = 'ss-btn field';
        button.setAttribute( 'aria-haspopup', 'listbox' );
        button.setAttribute( 'aria-expanded', 'false' );
        if ( select.getAttribute( 'aria-label' ) ) { button.setAttribute( 'aria-label', select.getAttribute( 'aria-label' ) ); }
        var panel = document.createElement( 'div' );
        panel.className = 'ss-panel';
        panel.hidden = true;
        var search = document.createElement( 'input' );
        search.type = 'search';
        search.className = 'ss-search field';
        search.placeholder = 'Search';
        search.setAttribute( 'aria-label', 'Search the list' );
        search.autocomplete = 'off';
        var list = document.createElement( 'ul' );
        list.className = 'ss-list';
        list.setAttribute( 'role', 'listbox' );
        panel.appendChild( search );
        panel.appendChild( list );

        select.parentNode.insertBefore( wrap, select );
        wrap.appendChild( button );
        wrap.appendChild( panel );
        wrap.appendChild( select );
        select.classList.add( 'ss-native' );
        select.tabIndex = -1;
        select.setAttribute( 'aria-hidden', 'true' );

        var shown = [];
        var active = -1;

        function label() { button.textContent = select.selectedOptions[0] ? select.selectedOptions[0].textContent : ''; }

        function draw( term ) {
            term = term.trim().toLowerCase();
            shown = options.filter( function ( option ) { return option.value !== '' && !option.disabled && option.textContent.toLowerCase().indexOf( term ) !== -1; } );
            list.textContent = '';
            shown.slice( 0, 200 ).forEach( function ( option, i ) {
                var item = document.createElement( 'li' );
                item.setAttribute( 'role', 'option' );
                item.textContent = option.textContent;
                item.dataset.i = i;
                if ( option.selected ) { item.setAttribute( 'aria-selected', 'true' ); }
                list.appendChild( item );
            } );
            if ( !shown.length ) {
                var none = document.createElement( 'li' );
                none.className = 'ss-none';
                none.textContent = 'Nothing matches';
                list.appendChild( none );
            }
            mark( shown.length ? 0 : -1 );
        }

        function mark( i ) {
            active = i;
            Array.prototype.forEach.call( list.children, function ( item, n ) { item.classList.toggle( 'on', n === i ); } );
            if ( list.children[i] ) { list.children[i].scrollIntoView( { block: 'nearest' } ); }
        }

        function open() {
            panel.hidden = false;
            button.setAttribute( 'aria-expanded', 'true' );
            search.value = '';
            draw( '' );
            search.focus();
        }

        function close( refocus ) {
            panel.hidden = true;
            button.setAttribute( 'aria-expanded', 'false' );
            if ( refocus ) { button.focus(); }
        }

        function choose( i ) {
            if ( !shown[i] ) { return; }
            select.value = shown[i].value;
            label();
            close( true );
            select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
        }

        button.addEventListener( 'click', function () { if ( panel.hidden ) { open(); } else { close( true ); } } );
        search.addEventListener( 'input', function () { draw( search.value ); } );
        search.addEventListener( 'keydown', function ( event ) {
            if ( event.key === 'ArrowDown' ) { event.preventDefault(); mark( Math.min( shown.length - 1, active + 1 ) ); }
            else if ( event.key === 'ArrowUp' ) { event.preventDefault(); mark( Math.max( 0, active - 1 ) ); }
            else if ( event.key === 'Enter' ) { event.preventDefault(); choose( active ); }
            else if ( event.key === 'Escape' ) { event.preventDefault(); close( true ); }
            else if ( event.key === 'Tab' ) { close( false ); }
        } );
        list.addEventListener( 'mousedown', function ( event ) {
            var item = event.target.closest( 'li[data-i]' );
            if ( item ) { event.preventDefault(); choose( parseInt( item.dataset.i, 10 ) ); }
        } );
        document.addEventListener( 'mousedown', function ( event ) { if ( !panel.hidden && !wrap.contains( event.target ) ) { close( false ); } } );
        // a <label for> focuses the hidden select: hand that to the button
        select.addEventListener( 'focus', function () { button.focus(); } );
        // the form was reset, or something else set the value
        select.addEventListener( 'change', label );
        if ( select.form ) { select.form.addEventListener( 'reset', function () { setTimeout( label ); } ); }
        label();
    }

    Array.prototype.forEach.call( document.querySelectorAll( 'select' ), function ( select ) {
        if ( !select.multiple && select.dataset.search !== 'off' && select.options.length > LONG ) { build( select ); }
    } );
}() );
