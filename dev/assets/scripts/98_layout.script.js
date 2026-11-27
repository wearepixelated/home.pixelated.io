/*
* @Author:  Scott Alexander
* @Email:   scott@pixelated.io
* @Date:    2026-10-19 19:30:00
* @File:    /srv/http/pixelated/home.pixelated.io/dev/assets/scripts/98_layout.script.js
* @Project: home.pixelated.io
*/

'use strict';

/**
 * The few behaviours the layout needs on its own: theme, mobile menu, tabs, dialogs and the section filter.
 *
 *  #themeBtn                       goes round light and dark ( the saved choice is read in the layout head, before paint )
 *  #menuBtn / #rail                opens the left rail on small screens
 *  button[data-tab="panel-id"]     shows .tab-panel#panel-id and hides its siblings
 *  [data-open="#dialog-id"]        opens a <dialog>, [data-close] inside it closes it
 *  #navSearch                      filters the rail links by their text
 *  body.ro                         read access: every control that would change something is disabled
 */
class layoutBehaviours {

    constructor() {
        this.theme();
        this.menu();
        this.tabs();
        this.dialogs();
        this.sectionFilter();
        this.readOnly();
    }

    theme() {
        let root = document.documentElement;
        let button = document.getElementById('themeBtn');

        if (!button) {
            return;
        }

        let cycle = ['light', 'dark'];
        let names = { light: 'Light mode', dark: 'Dark mode' };
        let icons = { light: '#i-sun', dark: '#i-moon' };

        // the theme after the current one ( a theme not in the cycle goes round to light )
        let next = function () {
            return cycle[(cycle.indexOf(root.getAttribute('data-theme')) + 1) % cycle.length];
        };

        // the button shows the theme it switches to
        let paint = function () {
            let to = next();
            button.setAttribute('aria-pressed', root.getAttribute('data-theme') !== 'light');
            button.setAttribute('aria-label', names[to]);
            button.title = names[to];
            button.querySelector('use').setAttribute('href', icons[to]);
        };

        button.addEventListener('click', function () {
            let to = next();
            root.setAttribute('data-theme', to);
            try { localStorage.setItem('home-theme', to); } catch (e) {}
            paint();
        });
        paint();
    }

    menu() {
        let button = document.getElementById('menuBtn');
        let rail = document.getElementById('rail');

        if (!button || !rail) {
            return;
        }

        button.addEventListener('click', function () {
            button.setAttribute('aria-expanded', rail.classList.toggle('open'));
        });
    }

    tabs() {
        let buttons = document.querySelectorAll('button[data-tab]');

        buttons.forEach(function (button) {
            button.addEventListener('click', function () {
                buttons.forEach(function (other) {
                    other.setAttribute('aria-selected', other === button);
                });
                document.querySelectorAll('.tab-panel').forEach(function (panel) {
                    panel.hidden = panel.id !== button.dataset.tab;
                });
            });
        });
    }

    dialogs() {
        document.querySelectorAll('[data-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                document.querySelector(button.dataset.open).showModal();
            });
        });
        document.querySelectorAll('dialog [data-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                button.closest('dialog').close();
            });
        });
    }

    sectionFilter() {
        let input = document.getElementById('navSearch');

        if (!input) {
            return;
        }

        input.addEventListener('input', function () {
            let q = input.value.trim().toLowerCase();
            document.querySelectorAll('#rail a.nav').forEach(function (link) {
                link.style.display = (!q || link.textContent.toLowerCase().indexOf(q) > -1) ? '' : 'none';
            });
        });
    }

    readOnly() {
        if (!document.body.classList.contains('ro')) {
            return;
        }

        document.querySelectorAll('form[method="post"] :is(input:not([type="hidden"]), select, textarea), input.toggle-field-input, input.toggle-bind-input, input.section-access-radio')
            .forEach(function (element) {
                element.disabled = true;
            });
    }
}
