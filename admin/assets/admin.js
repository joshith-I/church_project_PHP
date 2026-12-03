/* Admin menu button for phones. Plain JavaScript, nothing else. */
document.addEventListener('DOMContentLoaded', function () {
    var btn = document.querySelector('.menu-toggle');
    var nav = document.getElementById('adminNav');
    if (!btn || !nav) return;
    btn.addEventListener('click', function () {
        var open = nav.classList.toggle('open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
});

/* Forms with data-confirm="..." ask "OK / Cancel" before sending (used for Delete buttons). */
document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(window.ChurchI18n && e.target.getAttribute('data-confirm-key') ? window.ChurchI18n.t(e.target.getAttribute('data-confirm-key')) : msg)) {
        e.preventDefault();
    }
});
