(function () {
    'use strict';

    var DONE_ATTR = 'data-logo-relocated';

    function relocate() {
        // Find the login form heading (Welcome Back / مرحبا)
        var heading = null;
        var candidates = document.querySelectorAll('form h1, form h2, form h3, form h4');
        for (var i = 0; i < candidates.length; i++) {
            var t = candidates[i].textContent || '';
            if (t.indexOf('مرحبا') !== -1 || t.toLowerCase().indexOf('welcome') !== -1) {
                heading = candidates[i];
                break;
            }
        }
        if (!heading) return;

        var svg = document.querySelector('svg[viewBox="0 0 1536 1024"]');
        if (!svg) return;

        var logoSpan = svg.closest('span');
        if (!logoSpan) return;

        // Skip if logo is already inside the form
        var form = heading.closest('form');
        if (!form) return;
        if (form.hasAttribute(DONE_ATTR)) return;
        if (form.contains(logoSpan)) {
            form.setAttribute(DONE_ATTR, '1');
            return;
        }

        // Move the logo's parent container (the outer div) into the form
        form.insertBefore(logoSpan, form.firstChild);
        form.setAttribute(DONE_ATTR, '1');

        // Also hide any remaining empty parent that held the logo
        var parent = logoSpan.parentElement;
        // (no cleanup needed — moving the node is enough)
    }

    var observer = new MutationObserver(function () { relocate(); });

    function start() {
        relocate();
        observer.observe(document.body, { childList: true, subtree: true });
        setInterval(relocate, 500);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
