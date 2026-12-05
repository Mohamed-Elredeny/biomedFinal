(function () {
    'use strict';

    var BUTTONS_ID = 'attendance-quick-buttons';

    function getCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function isMainPage() {
        // Compare from '/resources/…' on, so the page is recognised whether the
        // app sits at the domain root or in a sub-folder (…/biomed-app/resources/…).
        var path = location.pathname.replace(/\/+$/, '');
        var at = path.indexOf('/resources/');
        if (at > 0) path = path.slice(at);
        return path === '/resources/attendances';
    }

    function removeButtons() {
        var existing = document.getElementById(BUTTONS_ID);
        if (existing) existing.remove();
    }

    function buildButtons() {
        var token = getCsrfToken();
        var wrap = document.createElement('div');
        wrap.id = BUTTONS_ID;
        wrap.style.cssText = [
            'display:flex',
            'gap:14px',
            'margin:20px auto 24px',
            'padding:18px 24px',
            'align-items:center',
            'justify-content:center',
            'flex-wrap:wrap',
            'background:linear-gradient(135deg,#ffffff 0%,#f9fafb 100%)',
            'border:1px solid #e5e7eb',
            'border-radius:16px',
            'box-shadow:0 4px 12px rgba(0,0,0,0.04),0 1px 3px rgba(0,0,0,0.06)',
            'max-width:560px'
        ].join(';');

        var nowStr = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit', hour12: false });

        var labelHtml =
            '<div style="display:flex;align-items:center;gap:10px;color:#6b7280;font-size:13px;font-weight:500;margin-left:6px;margin-right:6px">' +
                '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">' +
                    '<path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>' +
                '</svg>' +
                '<span>' + nowStr + '</span>' +
            '</div>';

        var btnBase =
            'display:inline-flex;align-items:center;gap:8px;' +
            'padding:11px 24px;' +
            'color:#fff;border:none;border-radius:10px;' +
            'font-size:14px;font-weight:600;font-family:inherit;' +
            'cursor:pointer;' +
            'transition:transform 0.15s ease, box-shadow 0.2s ease, filter 0.15s ease;';

        var checkInBtn =
            '<button type="submit" ' +
                'onmouseover="this.style.transform=\'translateY(-2px)\';this.style.boxShadow=\'0 8px 20px rgba(16,185,129,0.35)\';this.style.filter=\'brightness(1.05)\'" ' +
                'onmouseout="this.style.transform=\'\';this.style.boxShadow=\'0 2px 6px rgba(16,185,129,0.25)\';this.style.filter=\'\'" ' +
                'style="' + btnBase + 'background:linear-gradient(135deg,#10b981 0%,#059669 100%);box-shadow:0 2px 6px rgba(16,185,129,0.25)">' +
                '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">' +
                    '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>' +
                '</svg>' +
                'Check In' +
            '</button>';

        var checkOutBtn =
            '<button type="submit" ' +
                'onmouseover="this.style.transform=\'translateY(-2px)\';this.style.boxShadow=\'0 8px 20px rgba(239,68,68,0.35)\';this.style.filter=\'brightness(1.05)\'" ' +
                'onmouseout="this.style.transform=\'\';this.style.boxShadow=\'0 2px 6px rgba(239,68,68,0.25)\';this.style.filter=\'\'" ' +
                'style="' + btnBase + 'background:linear-gradient(135deg,#ef4444 0%,#dc2626 100%);box-shadow:0 2px 6px rgba(239,68,68,0.25)">' +
                '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">' +
                    '<path stroke-linecap="round" stroke-linejoin="round" d="M17 8l-5 5m0 0l-5-5m5 5V3m-7 18h14"/>' +
                '</svg>' +
                'Check Out' +
            '</button>';

        wrap.innerHTML =
            labelHtml +
            '<form method="POST" action="/my-attendance/check-in" style="margin:0">' +
                '<input type="hidden" name="_token" value="' + token + '">' +
                checkInBtn +
            '</form>' +
            '<form method="POST" action="/my-attendance/check-out" style="margin:0">' +
                '<input type="hidden" name="_token" value="' + token + '">' +
                checkOutBtn +
            '</form>';

        return wrap;
    }

    function injectButtons() {
        if (!isMainPage()) {
            removeButtons();
            return;
        }
        if (document.getElementById(BUTTONS_ID)) return;

        // Prefer placing right after the first heading on the page
        var heading = document.querySelector('main h1, [dusk="content"] h1, h1');
        if (heading && heading.parentNode) {
            heading.parentNode.insertBefore(buildButtons(), heading.nextSibling);
            return;
        }

        // Fallback: prepend to main content area
        var main = document.querySelector('[dusk="content"]') || document.querySelector('main');
        if (main) {
            main.insertBefore(buildButtons(), main.firstChild);
        }
    }

    var observer = new MutationObserver(function () {
        injectButtons();
    });

    function start() {
        injectButtons();
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
