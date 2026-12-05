(function () {
    'use strict';

    // Floating "Reports" button — a quick-access side button mirroring the
    // attendance / leave report FABs (public/js/reports-print-buttons.js), but
    // it opens the Reports Center hub. Shown only when the admin-only "Reports"
    // sidebar link exists (our role signal) and never on the attendance /
    // leave resource pages, where their own FAB already lives.
    //
    // Clicking proxies a click to the real sidebar link so Nova handles the
    // SPA navigation exactly as the menu does (no hard-coded URL to drift).

    var FAB_ID = 'reports-center-fab';

    function onReportPage() {
        // Compare from '/resources/…' on, so the page is recognised whether the
        // app sits at the domain root or in a sub-folder (…/biomed-app/resources/…).
        var path = location.pathname.replace(/\/+$/, '');
        var at = path.indexOf('/resources/');
        if (at > 0) path = path.slice(at);
        return path === '/resources/attendances' || path === '/resources/leave-requests';
    }

    // The admin-only "Reports" sidebar link doubles as the destination AND the
    // role gate: non-admins don't have it, so they never get the button.
    function reportsLink() {
        var links = document.querySelectorAll('a[href]');
        for (var i = 0; i < links.length; i++) {
            var href = links[i].getAttribute('href') || '';
            if (/reports[-\/]center/.test(href)) {
                return links[i];
            }
        }
        return null;
    }

    function removeFab() {
        var fab = document.getElementById(FAB_ID);
        if (fab) fab.remove();
    }

    function buildFab() {
        var isRtl = (document.documentElement.getAttribute('dir') || document.dir || '').toLowerCase() === 'rtl'
            || window.getComputedStyle(document.documentElement).direction === 'rtl';
        var sideStyle = isRtl ? 'left:28px' : 'right:28px';
        var shadow = 'rgba(5,150,105,0.35)';

        var fab = document.createElement('button');
        fab.id = FAB_ID;
        fab.type = 'button';
        fab.title = 'التقارير / Reports';
        fab.style.cssText = [
            'position:fixed', 'bottom:28px', sideStyle, 'z-index:45',
            'display:inline-flex', 'align-items:center', 'gap:8px',
            'padding:11px 20px', 'background:linear-gradient(135deg,#059669 0%,#047857 100%)',
            'color:#fff', 'border:none', 'border-radius:999px', 'font-size:13px',
            'font-weight:700', 'font-family:inherit', 'cursor:pointer',
            'box-shadow:0 6px 18px ' + shadow, 'transition:transform 0.15s ease',
            'white-space:nowrap'
        ].join(';');

        fab.innerHTML =
            '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">' +
                '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6h6v6m-9-6h12M8 3h8v4H8V3zm-3 8h14v10H5V11z"/>' +
            '</svg>' +
            '<span>التقارير</span>';

        fab.onmouseover = function () { fab.style.transform = 'translateY(-1px)'; };
        fab.onmouseout  = function () { fab.style.transform = ''; };
        fab.addEventListener('click', function () {
            var link = reportsLink();
            if (link) link.click();
        });
        return fab;
    }

    function inject() {
        if (!reportsLink() || onReportPage()) {
            removeFab();
            return;
        }
        if (document.getElementById(FAB_ID)) return;
        document.body.appendChild(buildFab());
    }

    var observer = new MutationObserver(inject);

    function patchHistory(method) {
        var orig = history[method];
        history[method] = function () {
            var ret = orig.apply(this, arguments);
            window.dispatchEvent(new Event('locationchange'));
            return ret;
        };
    }
    patchHistory('pushState');
    patchHistory('replaceState');
    window.addEventListener('popstate', function () { window.dispatchEvent(new Event('locationchange')); });
    window.addEventListener('locationchange', inject);

    function start() {
        inject();
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
