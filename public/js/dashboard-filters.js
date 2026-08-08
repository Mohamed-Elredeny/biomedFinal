(function () {
    var STATE = { sites: null, fetched: false, show: true, siteEnabled: true, fetchInflight: false };
    var DEBUG = true;
    function log() { if (DEBUG && window.console) console.log.apply(console, ['[df]'].concat([].slice.call(arguments))); }

    function isDashboardPage() {
        return /\/dashboards\//.test(window.location.pathname || '');
    }

    function getParams() {
        var p = new URLSearchParams(window.location.search);
        return {
            site_id: p.get('site_id') || '',
            from:    p.get('from') || '',
            to:      p.get('to') || '',
        };
    }

    function fetchSites(cb) {
        if (STATE.fetched) { cb(); return; }
        if (STATE.fetchInflight) return;
        STATE.fetchInflight = true;
        log('fetching sites');
        fetch('/dashboard-filters/data', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                STATE.sites = Array.isArray(data.sites) ? data.sites : [];
                STATE.show = data.show !== false;
                STATE.siteEnabled = data.site_enabled !== false;
                STATE.fetched = true;
                STATE.fetchInflight = false;
                log('sites loaded', STATE.sites.length, 'show=', STATE.show, 'siteEnabled=', STATE.siteEnabled);
                cb();
            })
            .catch(function (e) {
                STATE.fetchInflight = false;
                STATE.fetched = true;
                log('fetch error', e);
                cb();
            });
    }

    function buildBar() {
        var p = getParams();
        var bar = document.createElement('div');
        bar.id = 'dashboard-filters-bar';
        bar.style.cssText = 'background:rgba(255,255,255,0.92);backdrop-filter:blur(12px);border:1px solid rgba(30,58,95,0.12);border-radius:12px;padding:14px 16px;margin:0 0 18px 0;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;box-shadow:0 4px 16px rgba(0,0,0,0.06);width:100%;box-sizing:border-box;';

        var siteBlock = '';
        if (STATE.siteEnabled) {
            var siteOptions = '<option value="">' + tr('All Sites', 'كل المواقع') + '</option>';
            (STATE.sites || []).forEach(function (s) {
                var sel = String(s.id) === String(p.site_id) ? ' selected' : '';
                siteOptions += '<option value="' + s.id + '"' + sel + '>' + escapeHtml(s.name) + '</option>';
            });
            siteBlock =
                '<div style="display:flex;flex-direction:column;gap:4px;min-width:180px;">' +
                    '<label style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;">' + tr('Site', 'الموقع') + '</label>' +
                    '<select id="df-site" style="padding:8px 10px;border-radius:8px;border:1px solid rgba(30,58,95,0.15);background:#fff;font-size:13px;color:#1e293b;">' + siteOptions + '</select>' +
                '</div>';
        }

        bar.innerHTML =
            siteBlock +
            '<div style="display:flex;flex-direction:column;gap:4px;">' +
                '<label style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;">' + tr('From', 'من') + '</label>' +
                '<input type="date" id="df-from" value="' + escapeAttr(p.from) + '" style="padding:8px 10px;border-radius:8px;border:1px solid rgba(30,58,95,0.15);background:#fff;font-size:13px;color:#1e293b;" />' +
            '</div>' +
            '<div style="display:flex;flex-direction:column;gap:4px;">' +
                '<label style="font-size:11px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;">' + tr('To', 'إلى') + '</label>' +
                '<input type="date" id="df-to" value="' + escapeAttr(p.to) + '" style="padding:8px 10px;border-radius:8px;border:1px solid rgba(30,58,95,0.15);background:#fff;font-size:13px;color:#1e293b;" />' +
            '</div>' +
            '<div style="display:flex;gap:8px;margin-inline-start:auto;">' +
                '<button id="df-apply" type="button" style="padding:9px 18px;border-radius:8px;border:none;background:linear-gradient(135deg,#1e3a5f 0%,#2563a3 100%);color:#fff;font-weight:600;font-size:13px;cursor:pointer;box-shadow:0 2px 8px rgba(30,58,95,0.18);">' + tr('Apply', 'تطبيق') + '</button>' +
                '<button id="df-reset" type="button" style="padding:9px 16px;border-radius:8px;border:1px solid rgba(30,58,95,0.15);background:#fff;color:#475569;font-weight:600;font-size:13px;cursor:pointer;">' + tr('Reset', 'إعادة') + '</button>' +
            '</div>';

        bar.querySelector('#df-apply').addEventListener('click', apply);
        bar.querySelector('#df-reset').addEventListener('click', reset);
        return bar;
    }

    function apply() {
        var siteEl = document.getElementById('df-site');
        var site = siteEl ? siteEl.value : '';
        var from = document.getElementById('df-from').value;
        var to   = document.getElementById('df-to').value;

        // The dashboard URL is the source of truth — Nova metric AJAX calls
        // include this URL as the Referer, and DashboardFilters parses it.
        var p = new URLSearchParams(window.location.search);
        if (site) p.set('site_id', site); else p.delete('site_id');
        if (from) p.set('from', from); else p.delete('from');
        if (to)   p.set('to', to);     else p.delete('to');
        var qs = p.toString();
        window.location.href = window.location.pathname + (qs ? ('?' + qs) : '');
    }

    function reset() {
        window.location.href = window.location.pathname;
    }

    function tr(en, ar) {
        var html = document.documentElement;
        var isAr = (html.lang || '').toLowerCase().startsWith('ar') || html.dir === 'rtl';
        return isAr ? ar : en;
    }

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }
    function escapeAttr(s) { return escapeHtml(s); }

    function findCardsGrid() {
        // Prefer a grid that is *inside* main and contains multiple card-like
        // children (Nova dashboard cards). Fall back to the first .grid in main.
        var main = document.querySelector('main') || document.body;
        var grids = main.querySelectorAll('div.grid, [class*="grid-cols"]');
        for (var i = 0; i < grids.length; i++) {
            var g = grids[i];
            if (g.id === 'dashboard-filters-bar') continue;
            if (g.children && g.children.length >= 2) {
                return g;
            }
        }
        return grids[0] || null;
    }

    function inject() {
        if (!isDashboardPage()) return;
        if (document.getElementById('dashboard-filters-bar')) return;
        if (!STATE.show) { log('show=false, skipping'); return; }

        var grid = findCardsGrid();
        if (!grid || !grid.parentElement) { log('no cards grid found'); return; }

        var bar = buildBar();
        grid.parentElement.insertBefore(bar, grid);
        log('injected before grid', grid.className);
    }

    function tick() {
        if (!isDashboardPage()) {
            var existing = document.getElementById('dashboard-filters-bar');
            if (existing) existing.remove();
            return;
        }
        fetchSites(inject);
    }

    // Best-effort: nuke any cookies left over from earlier versions so
    // server-side stale-cookie reads can't poison results.
    document.cookie = 'df_site_id=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
    document.cookie = 'df_from=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';
    document.cookie = 'df_to=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/';

    // ── Patch fetch + XHR so Nova metric AJAX calls always carry the
    // active dashboard filters as query params (relying on Referer alone
    // is brittle — some browsers strip query from referer, and Nova's
    // axios instance may set its own referrerPolicy).
    function activeFilters() {
        if (!isDashboardPage()) return null;
        return getParams();
    }
    function shouldPatch(url) {
        if (typeof url !== 'string') url = String(url || '');
        return /\/nova-api\/(metrics|.*\/metrics)/i.test(url);
    }
    function patchUrl(url) {
        var f = activeFilters();
        if (!f) return url;
        try {
            var u = new URL(url, window.location.origin);
            if (f.site_id && !u.searchParams.has('site_id')) u.searchParams.set('site_id', f.site_id);
            if (f.from    && !u.searchParams.has('from'))    u.searchParams.set('from', f.from);
            if (f.to      && !u.searchParams.has('to'))      u.searchParams.set('to', f.to);
            return u.toString();
        } catch (e) { return url; }
    }

    // fetch()
    var origFetch = window.fetch;
    if (origFetch) {
        window.fetch = function (input, init) {
            try {
                if (typeof input === 'string' && shouldPatch(input)) {
                    input = patchUrl(input);
                } else if (input && input.url && shouldPatch(input.url)) {
                    input = new Request(patchUrl(input.url), input);
                }
            } catch (e) { /* fall through */ }
            return origFetch.call(this, input, init);
        };
    }

    // XMLHttpRequest
    var origOpen = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function (method, url) {
        try {
            if (shouldPatch(url)) url = patchUrl(url);
        } catch (e) { /* fall through */ }
        arguments[1] = url;
        return origOpen.apply(this, arguments);
    };

    log('script loaded');
    var obs = new MutationObserver(function () { setTimeout(tick, 150); });
    obs.observe(document.documentElement, { childList: true, subtree: true });
    setTimeout(tick, 200);
    setTimeout(tick, 800);
    setTimeout(tick, 1800);
    setInterval(tick, 3000);
})();
