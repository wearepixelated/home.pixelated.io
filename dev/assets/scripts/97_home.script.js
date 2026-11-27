/*
 * Home: the few things the server rendered pages need.
 *   select[data-autosubmit], input[data-autosubmit]  submit their form as soon as they change ( the planner's meal pickers, the recipe filters )
 *   details.more                                     closes on a click outside it, or Escape ( it opens and closes by itself otherwise )
 */

document.addEventListener('change', function (event) {
    let field = event.target.closest('[data-autosubmit]');
    if (field && field.form) {
        field.form.requestSubmit();
    }
});

document.addEventListener('click', function (event) {
    document.querySelectorAll('details.more[open]').forEach(function (menu) {
        if (!menu.contains(event.target)) {
            menu.removeAttribute('open');
        }
    });
});

document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
        document.querySelectorAll('details.more[open]').forEach(function (menu) {
            menu.removeAttribute('open');
            menu.querySelector('summary').focus();
        });
    }
});
