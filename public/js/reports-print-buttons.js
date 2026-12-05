(function () {
    'use strict';

    var FAB_ID     = 'reports-print-fab';
    var MODAL_ID   = 'reports-print-modal';

    function pageKind() {
        // Compare from '/resources/…' on, so the page is recognised whether the
        // app sits at the domain root or in a sub-folder (…/biomed-app/resources/…).
        var path = location.pathname.replace(/\/+$/, '');
        var at = path.indexOf('/resources/');
        if (at > 0) path = path.slice(at);
        if (path === '/resources/attendances') return 'attendance';
        if (path === '/resources/leave-requests') return 'leave-requests';
        return null;
    }

    function removeAll() {
        var fab = document.getElementById(FAB_ID);
        if (fab) fab.remove();
        var modal = document.getElementById(MODAL_ID);
        if (modal) modal.remove();
    }

    function todayStr() {
        var d = new Date();
        return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    /* ─── Fixed top-corner Button (non-intrusive) ─── */
    function buildFab(kind) {
        var fab = document.createElement('button');
        fab.id = FAB_ID;
        fab.type = 'button';
        fab.dataset.kind = kind;
        fab.title = kind === 'leave-requests'
            ? 'توليد تقرير الإجازات والاستئذان'
            : 'توليد تقرير الحضور';

        var bg = kind === 'leave-requests'
            ? 'linear-gradient(135deg,#7c3aed 0%,#5b21b6 100%)'
            : 'linear-gradient(135deg,#1e40af 0%,#1e3a8a 100%)';
        var shadow = kind === 'leave-requests'
            ? 'rgba(124,58,237,0.35)'
            : 'rgba(30,64,175,0.35)';

        // Sidebar is on the start side (right in RTL, left in LTR).
        // Place the button on the opposite (end) side.
        var isRtl = (document.documentElement.getAttribute('dir') || document.dir || '').toLowerCase() === 'rtl'
            || window.getComputedStyle(document.documentElement).direction === 'rtl';
        var sideStyle = isRtl ? 'left:28px' : 'right:28px';

        fab.style.cssText = [
            'position:fixed',
            'bottom:28px',
            sideStyle,
            'z-index:45',
            'display:inline-flex',
            'align-items:center',
            'gap:8px',
            'padding:11px 20px',
            'background:' + bg,
            'color:#fff',
            'border:none',
            'border-radius:999px',
            'font-size:13px',
            'font-weight:700',
            'font-family:inherit',
            'cursor:pointer',
            'box-shadow:0 6px 18px ' + shadow,
            'transition:transform 0.15s ease,box-shadow 0.2s ease',
            'white-space:nowrap'
        ].join(';');

        fab.innerHTML =
            '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">' +
                '<path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6h6v6m-9-6h12M8 3h8v4H8V3zm-3 8h14v10H5V11z"/>' +
            '</svg>' +
            '<span>توليد تقرير</span>';

        fab.onmouseover = function () {
            fab.style.transform = 'translateY(-1px)';
            fab.style.boxShadow = '0 6px 16px ' + shadow;
        };
        fab.onmouseout = function () {
            fab.style.transform = '';
            fab.style.boxShadow = '0 2px 6px ' + shadow;
        };

        fab.addEventListener('click', function () {
            openModal(kind);
        });

        return fab;
    }

    /* ─── Modal Builders ─── */
    function buildPresetButton(value, label) {
        return (
            '<button type="button" data-preset="' + value + '" ' +
            'style="padding:8px 14px;border-radius:8px;border:1px solid #e2e8f0;' +
            'background:#ffffff;color:#334155;font-size:12px;font-weight:600;cursor:pointer;' +
            'font-family:inherit;transition:all 0.15s ease">' + label + '</button>'
        );
    }

    function buildTypePill(value, label) {
        return (
            '<button type="button" data-type="' + value + '" ' +
            'style="padding:8px 18px;border-radius:999px;border:1px solid #e2e8f0;' +
            'background:#ffffff;color:#334155;font-size:12px;font-weight:600;cursor:pointer;' +
            'font-family:inherit;transition:all 0.15s ease">' + label + '</button>'
        );
    }

    function buildModal(kind) {
        var isLeave = kind === 'leave-requests';
        var today = todayStr();

        var accentColor = isLeave ? '#7c3aed' : '#1e40af';
        var accentGradient = isLeave
            ? 'linear-gradient(135deg,#7c3aed 0%,#5b21b6 100%)'
            : 'linear-gradient(135deg,#1e40af 0%,#1e3a8a 100%)';

        var icon = isLeave
            ? '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M9 8h6m-9 12a2 2 0 01-2-2V6a2 2 0 012-2h8l6 6v10a2 2 0 01-2 2H6z"/></svg>'
            : '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>';

        var title    = isLeave ? 'تقرير الإجازات والاستئذان' : 'تقرير الحضور والانصراف';
        var subtitle = isLeave ? 'Leave &amp; Permission Report' : 'Attendance Report';

        // Attendance only: narrow the report to one engineer / user.
        var personSection = isLeave ? '' :
            '<div style="margin-bottom:18px">' +
                '<div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">المهندس / الموظف</div>' +
                '<select data-person style="width:100%;padding:9px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;font-family:inherit;color:#0f172a;background:#fff">' +
                    '<option value="">الكل · Everyone</option>' +
                '</select>' +
            '</div>';

        var typeSection = '';
        if (isLeave) {
            typeSection =
                '<div style="margin-bottom:18px">' +
                    '<div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">نوع التقرير</div>' +
                    '<div style="display:flex;gap:8px;flex-wrap:wrap">' +
                        buildTypePill('all', 'الكل · All') +
                        buildTypePill('vacation', 'إجازات · Vacations') +
                        buildTypePill('permission', 'استئذان · Permissions') +
                    '</div>' +
                '</div>';
        }

        var overlay = document.createElement('div');
        overlay.id = MODAL_ID;
        overlay.style.cssText = [
            'position:fixed',
            'top:0',
            'left:0',
            'right:0',
            'bottom:0',
            'background:rgba(15,23,42,0.55)',
            'backdrop-filter:blur(3px)',
            '-webkit-backdrop-filter:blur(3px)',
            'z-index:10000',
            'display:flex',
            'align-items:center',
            'justify-content:center',
            'padding:20px',
            'animation:rpmFadeIn 0.2s ease'
        ].join(';');

        overlay.innerHTML =
            '<style>@keyframes rpmFadeIn{from{opacity:0}to{opacity:1}}@keyframes rpmSlideUp{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:translateY(0)}}</style>' +
            '<div role="dialog" aria-modal="true" ' +
            'style="background:#ffffff;border-radius:16px;width:100%;max-width:640px;max-height:90vh;' +
            'overflow-y:auto;box-shadow:0 24px 48px rgba(0,0,0,0.25);direction:rtl;animation:rpmSlideUp 0.25s ease;font-family:inherit">' +

                /* Header */
                '<div style="background:' + accentGradient + ';padding:20px 24px;color:#fff;border-radius:16px 16px 0 0;display:flex;align-items:center;gap:14px;position:relative">' +
                    '<div style="width:44px;height:44px;background:rgba(255,255,255,0.15);border-radius:12px;display:flex;align-items:center;justify-content:center">' +
                        icon +
                    '</div>' +
                    '<div style="flex:1">' +
                        '<div style="font-size:17px;font-weight:700;line-height:1.2">' + title + '</div>' +
                        '<div style="font-size:12px;opacity:0.85;margin-top:3px">' + subtitle + '</div>' +
                    '</div>' +
                    '<button type="button" data-close style="background:rgba(255,255,255,0.15);border:none;color:#fff;width:34px;height:34px;border-radius:10px;cursor:pointer;font-size:18px;display:flex;align-items:center;justify-content:center;transition:background 0.15s ease">×</button>' +
                '</div>' +

                /* Body */
                '<div style="padding:22px 24px">' +
                    typeSection +
                    personSection +

                    '<div style="margin-bottom:18px">' +
                        '<div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">فترات سريعة</div>' +
                        '<div style="display:flex;gap:6px;flex-wrap:wrap">' +
                            buildPresetButton('today', 'اليوم') +
                            buildPresetButton('yesterday', 'أمس') +
                            buildPresetButton('week', 'هذا الأسبوع') +
                            buildPresetButton('last-week', 'الأسبوع الماضي') +
                            buildPresetButton('month', 'هذا الشهر') +
                            buildPresetButton('last-month', 'الشهر الماضي') +
                            buildPresetButton('year', 'هذه السنة') +
                        '</div>' +
                    '</div>' +

                    '<div style="margin-bottom:4px">' +
                        '<div style="font-size:11px;color:#64748b;font-weight:700;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:8px">فترة مخصصة</div>' +
                        '<div style="display:flex;gap:10px;flex-wrap:wrap">' +
                            '<label style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:140px">' +
                                '<span style="font-size:11px;color:#475569">From · من</span>' +
                                '<input type="date" data-from max="' + today + '" ' +
                                'style="padding:9px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;font-family:inherit;color:#0f172a;background:#fff"/>' +
                            '</label>' +
                            '<label style="display:flex;flex-direction:column;gap:4px;flex:1;min-width:140px">' +
                                '<span style="font-size:11px;color:#475569">To · إلى</span>' +
                                '<input type="date" data-to max="' + today + '" ' +
                                'style="padding:9px 12px;border:1px solid #e2e8f0;border-radius:8px;font-size:13px;font-family:inherit;color:#0f172a;background:#fff"/>' +
                            '</label>' +
                        '</div>' +
                    '</div>' +
                '</div>' +

                /* Footer */
                '<div style="padding:16px 24px;background:#f8fafc;border-top:1px solid #e5e7eb;border-radius:0 0 16px 16px;display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap">' +
                    '<div data-summary style="font-size:12px;color:#64748b;flex:1;min-width:120px"></div>' +
                    '<div style="display:flex;gap:8px">' +
                        '<button type="button" data-close style="padding:10px 18px;background:#fff;color:#334155;border:1px solid #e2e8f0;border-radius:10px;font-size:13px;font-weight:600;cursor:pointer;font-family:inherit">إلغاء</button>' +
                        '<button type="button" data-generate ' +
                        'style="display:inline-flex;align-items:center;gap:8px;padding:10px 22px;' +
                        'background:' + accentGradient + ';color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;' +
                        'box-shadow:0 2px 6px rgba(0,0,0,0.15)">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>' +
                            'توليد PDF' +
                        '</button>' +
                        (isLeave ? '' :
                        '<button type="button" data-generate="xlsx" ' +
                        'style="display:inline-flex;align-items:center;gap:8px;padding:10px 22px;' +
                        'background:#15803d;color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;font-family:inherit;' +
                        'box-shadow:0 2px 6px rgba(0,0,0,0.15)">تصدير Excel</button>') +
                    '</div>' +
                '</div>' +
            '</div>';

        return { element: overlay, accentColor: accentColor };
    }

    /* ─── Modal Behavior ─── */
    function openModal(kind) {
        var existing = document.getElementById(MODAL_ID);
        if (existing) existing.remove();

        var built = buildModal(kind);
        var modal = built.element;
        var accentColor = built.accentColor;
        document.body.appendChild(modal);

        var activePreset = 'today';
        var activeType = 'all';

        function setActivePreset(val) {
            activePreset = val;
            modal.querySelectorAll('[data-preset]').forEach(function (b) {
                var isA = b.dataset.preset === val;
                b.style.background = isA ? accentColor : '#ffffff';
                b.style.color      = isA ? '#ffffff' : '#334155';
                b.style.borderColor= isA ? accentColor : '#e2e8f0';
            });
            var fromEl = modal.querySelector('[data-from]');
            var toEl = modal.querySelector('[data-to]');
            if (fromEl) fromEl.value = '';
            if (toEl) toEl.value = '';
            updateSummary();
        }

        function setActiveType(val) {
            activeType = val;
            modal.querySelectorAll('[data-type]').forEach(function (b) {
                var isA = b.dataset.type === val;
                b.style.background = isA ? accentColor : '#ffffff';
                b.style.color      = isA ? '#ffffff' : '#334155';
                b.style.borderColor= isA ? accentColor : '#e2e8f0';
            });
            updateSummary();
        }

        function updateSummary() {
            var summary = modal.querySelector('[data-summary]');
            if (!summary) return;
            var fromEl = modal.querySelector('[data-from]');
            var toEl   = modal.querySelector('[data-to]');
            var lbl;
            if (fromEl && fromEl.value && toEl && toEl.value) {
                lbl = fromEl.value + ' → ' + toEl.value;
            } else {
                var presetLabels = {
                    'today':'اليوم','yesterday':'أمس','week':'هذا الأسبوع',
                    'last-week':'الأسبوع الماضي','month':'هذا الشهر',
                    'last-month':'الشهر الماضي','year':'هذه السنة'
                };
                lbl = presetLabels[activePreset] || activePreset;
            }
            if (kind === 'leave-requests') {
                var typeLabels = { all: 'الكل', vacation: 'إجازات', permission: 'استئذان' };
                lbl += '  ·  ' + (typeLabels[activeType] || activeType);
            }
            summary.textContent = '→ ' + lbl;
        }

        modal.querySelectorAll('[data-preset]').forEach(function (btn) {
            btn.addEventListener('click', function () { setActivePreset(btn.dataset.preset); });
        });
        modal.querySelectorAll('[data-type]').forEach(function (btn) {
            btn.addEventListener('click', function () { setActiveType(btn.dataset.type); });
        });

        ['data-from', 'data-to'].forEach(function (attr) {
            var el = modal.querySelector('[' + attr + ']');
            if (!el) return;
            el.addEventListener('change', function () {
                modal.querySelectorAll('[data-preset]').forEach(function (b) {
                    b.style.background = '#ffffff';
                    b.style.color = '#334155';
                    b.style.borderColor = '#e2e8f0';
                });
                activePreset = null;
                updateSummary();
            });
        });

        /* Close handlers */
        function closeModal() {
            modal.remove();
            document.removeEventListener('keydown', escHandler);
        }
        function escHandler(e) {
            if (e.key === 'Escape') closeModal();
        }
        document.addEventListener('keydown', escHandler);

        modal.querySelectorAll('[data-close]').forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (e) {
            if (e.target === modal) closeModal();
        });

        /* People picker (attendance) — filled from the requester's own scope */
        var personEl = modal.querySelector('[data-person]');
        if (personEl) {
            fetch('/reports/attendance-people', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : []; })
                .then(function (people) {
                    (people || []).forEach(function (p) {
                        var opt = document.createElement('option');
                        opt.value = p.id;
                        opt.textContent = p.name;
                        personEl.appendChild(opt);
                    });
                })
                .catch(function () { /* the report still works for everyone */ });
        }

        /* Generate (PDF button + Excel button) */
        modal.querySelectorAll('[data-generate]').forEach(function (genBtn) {
            genBtn.addEventListener('click', function () {
                var fromEl = modal.querySelector('[data-from]');
                var toEl = modal.querySelector('[data-to]');
                var params = new URLSearchParams();

                if (fromEl && fromEl.value && toEl && toEl.value) {
                    params.append('from', fromEl.value);
                    params.append('to', toEl.value);
                } else if (activePreset) {
                    params.append('range', activePreset);
                } else {
                    alert('الرجاء اختيار فترة أو تحديد تاريخ مخصص.');
                    return;
                }

                if (kind === 'leave-requests') {
                    params.append('type', activeType || 'all');
                }
                if (personEl && personEl.value) {
                    params.append('person', personEl.value);
                }
                if (genBtn.dataset.generate === 'xlsx') {
                    params.append('format', 'xlsx');
                }

                var route = (kind === 'leave-requests')
                    ? '/reports/leave-requests-print'
                    : '/reports/attendance-print';

                window.open(route + '?' + params.toString(), '_blank');
                closeModal();
            });
        });

        setActivePreset('today');
        if (kind === 'leave-requests') setActiveType('all');
    }

    /* ─── Injection (fixed top-corner, no layout interference) ─── */
    function injectFab() {
        var kind = pageKind();

        if (!kind) {
            removeAll();
            return;
        }

        var existing = document.getElementById(FAB_ID);
        if (existing) {
            // Already correct: nothing to do.
            if (existing.dataset.kind === kind) return;
            // Wrong kind — Nova SPA navigated between resources. Rebuild.
            existing.remove();
            var openModalEl = document.getElementById(MODAL_ID);
            if (openModalEl) openModalEl.remove();
        }

        document.body.appendChild(buildFab(kind));
    }

    var observer = new MutationObserver(function () {
        injectFab();
    });

    // Catch SPA navigations that don't always trigger DOM mutations near the body.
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
    window.addEventListener('popstate', function () {
        window.dispatchEvent(new Event('locationchange'));
    });
    window.addEventListener('locationchange', injectFab);

    function start() {
        injectFab();
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
