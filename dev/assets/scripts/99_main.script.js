/*
 * @Author: Scott Alexander
 * @Email:   scott@pixelated.io
 * @Date:   2021-02-17 11:51:24
 * @File:    /srv/http/pixelated/home.pixelated.io/dev/assets/scripts/99_main.script.js
 * @Project: home.pixelated.io
 * @Last Modified by:   Scott Alexander
 * @Last Modified time: 2025-08-06 10:40:18
 */

'use strict';

class callbackHandler {

    constructor() {
        let url = this.url_data();
        return url;
    }

    url_data() {
        let queryString = window.location.search;
        let id = new URLSearchParams(queryString).get("id");
        let route = window.location.pathname.split("/")[1];
        let route_plural = route + 's';
        let sub_route = window.location.pathname.split("/")[2];

        let url = window.location.href;
        let domain = (new URL(url));
        domain = domain.hostname;
        let fe_domain = domain.replace("admin.", "");

        var url_data = {
            id: id,
            route: route,
            route_plural: route_plural,
            sub_route: sub_route,
            domain: domain,
            fe_domain: fe_domain
        };
        return url_data;
    }
}

/**
 * Flash message in the top bar. The server renders the first one, this draws the ones that come back from fetch calls.
 * new flash(['success', 'Saved']) or new flash(['fail', 'Could not save'])
 */
// Re-read parts of the current page after something changed, so counts, pills and lists are never stale.
// "selectors" is a comma separated list of element selectors; each one is swapped for the same element
// from a fresh copy of this page. Anything bound inside a swapped region is bound again.
function refreshRegions(selectors) {
    fetch(window.location.pathname + window.location.search, {
        method: "GET",
        headers: {
            "Content-Type": "text/html",
            "X-Live-Refresh": "1"
        }
    })
        .then(function (response) {
            return (response.text());
        })
        .then(function (html) {
            swapRegions(html, selectors);
            new toggleBinds();
        });
}

// Replace each region ( by selector ) with the same one from a page's html
function swapRegions(html, selectors) {
    const fresh_page = new DOMParser().parseFromString(html, "text/html");

    selectors.split(',').forEach(function (selector) {
        const current = document.querySelector(selector.trim());
        const fresh = fresh_page.querySelector(selector.trim());
        if (current && fresh) {
            current.innerHTML = fresh.innerHTML;
        }
    });
}

// A search or filter form that needs no button: <form data-live="#list,#tabs" data-live-min="2">
// It runs on its own as you type ( once there are at least data-live-min characters, or none ) and when
// a filter changes, swaps the listed regions for the new results and keeps the url in step.
class liveForms {

    constructor() {

        // the buttons these forms offer without scripts are not needed now
        document.documentElement.classList.add('js');

        document.querySelectorAll('form[data-live]').forEach(function bind_form(form) {

            if (form.getAttribute('live-listener') === 'true') {
                return;
            }
            form.setAttribute('live-listener', 'true');

            const min = parseInt(form.dataset.liveMin || '2', 10);
            let timer = null;
            let last = query();

            // what the form says now, without the empty fields
            function query() {
                const params = new URLSearchParams(new FormData(form));
                Array.from(params.keys()).forEach(function (key) {
                    if (params.get(key) === '') {
                        params.delete(key);
                    }
                });
                return params.toString();
            }

            function run() {
                const now = query();
                if (now === last) {
                    return;
                }
                last = now;

                const url = form.getAttribute('action') + (now ? '?' + now : '');
                fetch(url, {
                    method: "GET",
                    headers: {
                        "Content-Type": "text/html",
                        "X-Live-Refresh": "1"
                    }
                })
                    .then(function (response) {
                        return (response.text());
                    })
                    .then(function (html) {
                        swapRegions(html, form.dataset.live);
                        window.history.replaceState(null, '', url);
                        new toggleBinds();
                    });
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                clearTimeout(timer);
                run();
            });

            form.addEventListener('input', function (e) {
                // a single character is not searched for yet; none at all puts the list back
                if (e.target.type === 'search') {
                    const length = e.target.value.trim().length;
                    if (length > 0 && length < min) {
                        return;
                    }
                }
                clearTimeout(timer);
                timer = setTimeout(run, 250);
            });
        });
    }
}

class flash {

    constructor(flash = []) {

        let flash_banner = document.getElementById("flash-banner");

        if (!flash_banner) {
            return;
        }

        // Reset visibility in case a previous flash was dismissed or faded.
        flash_banner.style.display = '';
        flash_banner.classList.remove('flash-fade-out');
        flash_banner.innerHTML = '<div class="flash' + (flash[0] == 'success' ? '' : ' fail') + '" role="status">' + flash[1] +
                                 '<a class="flash-close" href="#" aria-label="Dismiss">&times;</a></div>';
        new flashClose;
        new flashAutoDismiss;
    }

}

// Auto-dismiss the flash banner after a short delay.
class flashAutoDismiss {

    constructor() {
        let flash_banner = document.getElementById("flash-banner");

        if (!flash_banner || !flash_banner.querySelector('.flash')) {
            return;
        }

        // Single shared timer so repeated flashes don't stack timeouts.
        clearTimeout(window._flashDismissTimer);
        window._flashDismissTimer = setTimeout(function () {
            flash_banner.classList.add('flash-fade-out');
            setTimeout(function () {
                flash_banner.style.display = 'none';
            }, 600);
        }, 4000);
    }
}

class flashClose {

    constructor() {
        let action_items = document.querySelectorAll("a.flash-close");
        action_items.forEach(bind_close);

        function bind_close(item) {
            // Only add an event listener if not already bound
            if (item.getAttribute('flash-close-listener') === 'true') {
                return;
            }
            item.addEventListener('click', function (e) {
                e.preventDefault();
                document.getElementById("flash-banner").style.display = 'none';
            }, false);
            item.setAttribute('flash-close-listener', 'true');
        };

    }
}

/**
 * Search bar.
 * Bind a search function to an input with the searchbar class eg:
 * <input class="searchbar" data-bind="packages" data-search_route="packages" type="text" placeholder="Search" aria-label="Search">
 */
class searchBar {

    constructor() {
        let action_items = document.querySelectorAll('input.searchbar');
        action_items.forEach(bind_search);

        function bind_search(item) {
            item.addEventListener("input", function () {
                let [bind, bind_id] = item.dataset.bind.split('-');
                let search_route = item.dataset.search_route;
                let callback = item.dataset.callback;
                if (callback) {
                    var alternator = callback;
                } else {
                    var alternator = bind;
                }

                let type = item.dataset.product_type;

                let io_output = document.getElementById(alternator + '-' + search_route + '-io');

                if (item.value.length > 1) {
                    let search_value = item.value;

                    const pdata = {
                        bind: bind,
                        bind_id: bind_id,
                        search_route: search_route,
                        search_value: search_value,
                        type: type,
                        when: item.dataset.search_when,
                    }

                    let ep = '';
                    if (item.dataset.searchtype) {
                        ep = '/search?id=' + document.querySelector('#' + item.dataset.searchtype + '-id').value;
                    } else {
                        // Determine if this is a bind or standard search
                        ep = (bind_id > 0) ? '/searchbind' : '/search';
                    }

                    fetch("/" + search_route + ep, {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json"
                        },
                        body: JSON.stringify(pdata)
                    })
                        .then(function (response) {
                            return (response.json());
                        })
                        .then(function (data) {
                            io_output.innerHTML = data;
                            new toggleBinds();
                        });
                } else if (item.value.length == 0) {
                    // Reload the original page content when search is cleared
                    // keep the query string: a page such as /team?id=3 needs its id to come back
                    let currentPath = window.location.pathname + window.location.search;
                    fetch(currentPath, {
                        method: "GET",
                        headers: {
                            "Content-Type": "text/html"
                        }
                    })
                    .then(function (response) {
                        return response.text();
                    })
                    .then(function (html) {
                        // Extract just the content we need from the full page
                        let parser = new DOMParser();
                        let doc = parser.parseFromString(html, 'text/html');
                        let originalContent = doc.getElementById(alternator + '-' + search_route + '-io');
                        if (originalContent) {
                            io_output.innerHTML = originalContent.innerHTML;
                            // Reinitialize dynamic components
                            new toggleBinds();
                        }
                    });
                }
            });
        }

    }
}

// let test = new updateField();

class toggleField {

    constructor() {

        let action_items = document.querySelectorAll('input.toggle-field-input');
        action_items.forEach(bind_toggle);

        function bind_toggle(item, index) {

            const _listener = function(e) {

                e.preventDefault();

                let [route, route_id] = item.dataset.route.split('-');
                let [field] = item.dataset.field.split('-');
                let active = item.dataset.active;
                let display = item.dataset.display;

                const pdata = {
                    route: route,
                    route_id: route_id,
                    field: field,
                    active: active,
                    display: display
                };

                fetch("/" + route + "/togglefield", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(pdata)
                })
                .then(function (response) {
                    return (response.json());
                })
                .then(function (data) {
                    if (item.classList.contains('toggle-reload')) {
                        location.reload();
                    }
                    if (item.classList.contains('active-toggle')) {
                        window.location.assign('/' + item.dataset.toggle_route + '/' + item.dataset.sub_toggle_route + 'tabview');
                    } else if (item.classList.contains('active-toggle-all')) {
                        window.location.assign('/' + item.dataset.toggle_route);
                    }
                    if (data[0] == 'fail') {
                        (item.checked == true) ? item.checked = false : item.checked = true;
                    }
                    new flash(data);
                });

            }

            // Only add an event listener if not already bound
            if (item.getAttribute('toggle-listener') !== 'true') {
                item.addEventListener('change', _listener, false);
                item.setAttribute('toggle-listener', 'true');
            }
        }

    }
}

class toggleBinds {

    constructor() {

        let action_items = document.querySelectorAll('input.toggle-bind-input');
        action_items.forEach(bind_toggle);

        function bind_toggle(item, index) {
            // searches and tab reloads call this again over inputs that are already bound
            if (item.getAttribute("toggle-bind-listener") === "true") {
                return;
            }
            item.setAttribute("toggle-bind-listener", "true");

            item.addEventListener("change", function () {
                let [route, route_id] = item.dataset.route.split('-');
                let [bind, bind_id] = item.dataset.bind.split('-');

                const pdata = {
                    route: route,
                    route_id: route_id,
                    bind: bind,
                    bind_id: bind_id,
                };


                fetch("/" + route + "/toggle-" + bind, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(pdata)
                })
                    .then(function (response) {
                        return (response.json());
                    })
                    .then(function (data) {

                        // Do we require a callback?
                        if (data[0] == 'success') {

                            if (item.hasAttribute("data-callback")) {

                                let callback = new callbackHandler();

                                let [c_type, c_route, c_bind, c_sub_id] = item.dataset.callback.split('-');

                                const gdata = {
                                    'id': callback.id,
                                    'sub_id': c_sub_id,
                                }

                                let io_output = document.getElementById(item.dataset.callback);

                                const uri = Object.keys(gdata).map(function (k) {
                                    return encodeURIComponent(k) + "=" + encodeURIComponent(gdata[k]);
                                }).join('&');

                                fetch("/" + c_route + `/${c_bind}tabview?${uri}`, {
                                    method: "GET",
                                    headers: {
                                        "Content-Type": "text/html"
                                    }
                                })
                                    .then(function (response) {
                                        return (response.json());
                                    })
                                    .then(function (data) {
                                        io_output.innerHTML = data;
                                        dynamicInit();
                                    });

                            }
                        }

                        // a switch or chip shows the saved state, so a refusal puts it back
                        if (data[0] == 'fail') {
                            item.checked = !item.checked;
                        }

                        // parts of the page that depend on this change ( counts, lists ) are read again
                        if (data[0] == 'success' && item.hasAttribute("data-refresh")) {
                            refreshRegions(item.dataset.refresh);
                        }

                        new flash(data);
                    });
            });
        }

    }
}

class userPasswordChange {

    constructor() {

        let action_items =  document.querySelectorAll('form.user-change-password-form')
        action_items.forEach(bind_update);

          function bind_update(form, index) {

            const _listener = function(e) {

                e.preventDefault();

                if ( window.confirm("This will update the users password, are you sure?") == false ){
                    return false;
                }

                let form_data = new FormData( form );
                let user_id = form_data.get("user_id");
                let password = form_data.get("password");

                if(  password.length < 8 ){
                    new flash(['fail', 'Password length must 8 chars minimum.']);
                    return false;
                }

                const pdata = {
                    user_id: user_id,
                    password: password,
                    current_password: form_data.get("current_password"),
                };

                fetch("/user/updatepassword", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json"
                    },
                    body: JSON.stringify(pdata)
                })
                .then(function(response) {
                    return (response.json());
                })
                .then(function(data) {
                    new flash(data);
                });
            };

            // Only add an event listener if not already bound
            if (form.getAttribute('user-change-password-listener') !== 'true') {
                form.addEventListener('submit', _listener, false);
                form.setAttribute('user-change-password-listener', 'true');
            }
        };
    }
}

//--INIT------------------------------------------------------------------------

function init() {
    new toggleBinds;
    new flashClose;
    new flashAutoDismiss;
}

function dynamicInit() {
    new layoutBehaviours;
    new toggleField;
    new searchBar;
    new userPasswordChange;
    new liveForms;
}

init();
dynamicInit();
