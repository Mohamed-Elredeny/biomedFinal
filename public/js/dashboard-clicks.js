(function() {
    function filterUrl(resource, filters) {
        var encoded = btoa(unescape(encodeURIComponent(JSON.stringify(filters))));
        return '/resources/' + resource + '?' + resource + '_filter=' + encoded;
    }

    var R = {
        // ── KPI Cards ──
        'Pending Approval': function() { return filterUrl('workorders', [{'Badge:approval_status':'Pending'}]); },
        'في انتظار الاعتماد': function() { return filterUrl('workorders', [{'Badge:approval_status':'Pending'}]); },

        'Hold Workorders': function() { return filterUrl('workorders', [{'Badge:wo_status':'Hold'}]); },
        'أوامر العمل المعلقة': function() { return filterUrl('workorders', [{'Badge:wo_status':'Hold'}]); },

        'Urgent Workorder': function() { return filterUrl('workorders', [{'Badge:priority':'Urgent'}]); },
        'أوامر العمل العاجلة': function() { return filterUrl('workorders', [{'Badge:priority':'Urgent'}]); },

        'Low Stock Supplies': function() { return '/resources/supplies'; },
        'مواد منخفضة المخزون': function() { return '/resources/supplies'; },

        // ── New Workorders ──
        'New Workorders': function() { return '/resources/corrective-workorders'; },
        'اوامر اصلاح جديدة': function() { return '/resources/corrective-workorders'; },
        'أوامر اصلاح جديدة': function() { return '/resources/corrective-workorders'; },
        'أوامر إصلاح جديدة': function() { return '/resources/corrective-workorders'; },
        'اوامر إصلاح جديدة': function() { return '/resources/corrective-workorders'; },
        'أوامر عمل جديدة': function() { return '/resources/corrective-workorders'; },
        'اوامر عمل جديدة': function() { return '/resources/corrective-workorders'; },

        // ── Corrective ──
        'Open Cor Workorders': function() { return '/resources/corrective-workorders'; },
        'أوامر الإصلاح المفتوحة': function() { return '/resources/corrective-workorders'; },

        'Delayed Workorder': function() { return filterUrl('corrective-workorders', [{'App\\Nova\\Filters\\DelayedWorkorder':'Corrective'}]); },
        'أوامر العمل المتأخرة': function() { return filterUrl('corrective-workorders', [{'App\\Nova\\Filters\\DelayedWorkorder':'Corrective'}]); },

        'Monthly Progress Cor Workorders': function() { return '/resources/corrective-workorders'; },
        'التقدم الشهري لأوامر الإصلاح': function() { return '/resources/corrective-workorders'; },

        // ── PPM ──
        'Open PPM Workorders': function() { return '/resources/p-p-m-workorders'; },
        'Open Ppm Workorders': function() { return '/resources/p-p-m-workorders'; },
        'أوامر الصيانة الوقائية المفتوحة': function() { return '/resources/p-p-m-workorders'; },

        'Delayed PPM': function() { return filterUrl('p-p-m-workorders', [{'App\\Nova\\Filters\\DelayedWorkorder':'PPM'}]); },
        'Delayed Ppm': function() { return filterUrl('p-p-m-workorders', [{'App\\Nova\\Filters\\DelayedWorkorder':'PPM'}]); },
        'تأخر الصيانة الوقائية': function() { return filterUrl('p-p-m-workorders', [{'App\\Nova\\Filters\\DelayedWorkorder':'PPM'}]); },

        'Monthly Progress PPM Workorders': function() { return '/resources/p-p-m-workorders'; },
        'Monthly Progress Ppm Workorders': function() { return '/resources/p-p-m-workorders'; },
        'التقدم الشهري لأوامر الصيانة الوقائية': function() { return '/resources/p-p-m-workorders'; },

        // ── Supply Consumables ──
        'Open Supply Workorders': function() { return '/resources/supply-workorders'; },
        'اوامر توريد مستهلكات المفتوحة': function() { return '/resources/supply-workorders'; },
        'أوامر التوريد المفتوحة': function() { return '/resources/supply-workorders'; },
        'اوامر طلب مستهلكات مفتوحة': function() { return '/resources/supply-workorders'; },

        'Delayed Supply Workorder': function() { return '/resources/supply-workorders'; },
        'تأخر اوامر توريد مستهلكات': function() { return '/resources/supply-workorders'; },
        'أوامر التوريد المتأخرة': function() { return '/resources/supply-workorders'; },
        'اوامر طلب مستهلكات متاخرة': function() { return '/resources/supply-workorders'; },

        'Monthly Progress Supply Workorders': function() { return '/resources/supply-workorders'; },
        'التقدم الشهري لاوامر توريد مستهلكات': function() { return '/resources/supply-workorders'; },
        'التقدم الشهري لأوامر التوريد': function() { return '/resources/supply-workorders'; },

        // ── IT Systems (Services) ──
        'Open Services Workorders': function() { return '/resources/services-workorders'; },
        'اوامر انظمه ال IT المفتوحة': function() { return '/resources/services-workorders'; },
        'أوامر الخدمات المفتوحة': function() { return '/resources/services-workorders'; },
        'اوامر اصلاح تقنية المعلومات مفتوحة': function() { return '/resources/services-workorders'; },

        'Delayed Services Workorder': function() { return '/resources/services-workorders'; },
        'تأخر اوامر انظمه ال IT': function() { return '/resources/services-workorders'; },
        'أوامر الخدمات المتأخرة': function() { return '/resources/services-workorders'; },
        'اوامر اصلاح تقنية المعلومات متاخرة': function() { return '/resources/services-workorders'; },

        'Monthly Progress Services Workorders': function() { return '/resources/services-workorders'; },
        'التقدم الشهري لاوامر انظمه ال IT': function() { return '/resources/services-workorders'; },
        'التقدم الشهري لأوامر الخدمات': function() { return '/resources/services-workorders'; },

        // ── User-scoped ──
        'Open Cor Workorders': function() { return '/resources/corrective-workorders'; },
        'User Open Cor Workorders': function() { return '/resources/corrective-workorders'; },
        'User Open Supply Workorders': function() { return '/resources/supply-workorders'; },
        'User Open Services Workorders': function() { return '/resources/services-workorders'; },

        // ── Engineer-scoped ──
        'Engineer Open Cor Workorders': function() { return '/resources/corrective-workorders'; },
        'Engineer Open PPM Workorders': function() { return '/resources/p-p-m-workorders'; },
        'Engineer Open Supply Workorders': function() { return '/resources/supply-workorders'; },
        'Engineer Open Services Workorders': function() { return '/resources/services-workorders'; },

        // ── Equipment & Performance ──
        'Total Equipment': function() { return '/resources/equipment'; },
        'إجمالي الأجهزة': function() { return '/resources/equipment'; },
        'User Total Equipment': function() { return '/resources/equipment'; },
        'Equipment Failures (This Month)': function() { return '/resources/corrective-workorders'; },
        'أعطال الأجهزة (هذا الشهر)': function() { return '/resources/corrective-workorders'; },
        'Breakdowns This Month': function() { return '/resources/corrective-workorders'; },
        'الأعطال هذا الشهر': function() { return '/resources/corrective-workorders'; },
        'Equipment with >3 Breakdowns (Year)': function() { return '/resources/equipment'; },

        'MTTR (Avg Repair Time)': function() { return '/resources/corrective-workorders'; },
        'MTBF (Avg Time Between Failures)': function() { return '/resources/corrective-workorders'; },
        'SLA Compliance (60 days)': function() { return '/resources/corrective-workorders'; },
        'PPM Completion Rate': function() { return '/resources/p-p-m-workorders'; },
        'Predictive Maintenance Alerts': function() { return '/resources/equipment'; },

        'Current Month Ppm': function() { return '/resources/p-p-m-workorders'; },
        'صيانة وقائية الشهر الحالي': function() { return '/resources/p-p-m-workorders'; },
        'My Equipment': function() { return '/resources/equipment'; },
        'أجهزتي': function() { return '/resources/equipment'; },

        'Budget Value': function() { return '/resources/purchaseorders'; },
        'Purchaseorders Value': function() { return '/resources/purchaseorders'; },
        'Purchaseorders Count': function() { return '/resources/purchaseorders'; },
        'Delivered Purchaseorders': function() { return '/resources/purchaseorders'; },
        'Wait Part Purchaseorders': function() { return '/resources/purchaseorders'; },
        'Canceled Purchaseorders': function() { return '/resources/purchaseorders'; },
        'Delayed Purchaseorders': function() { return '/resources/purchaseorders'; },
    };

    // PHP-provided card→URL map (App\Providers\NovaServiceProvider). Keyed by the
    // same __() names the metrics render, so it can't drift when a translation
    // changes — unlike the hardcoded Arabic map above.
    function readInjectedLinks() {
        try {
            if (window.Nova && typeof window.Nova.config === 'function') {
                return window.Nova.config('dashboardCardLinks') || {};
            }
        } catch (e) {}
        return {};
    }

    // Carry the dashboard's current zone/date filter into the drill-down URL.
    function withDashboardFilters(url) {
        var cur = new URLSearchParams(window.location.search);
        var extra = [];
        ['site_id', 'from', 'to'].forEach(function (k) {
            var v = cur.get(k);
            if (v) extra.push(k + '=' + encodeURIComponent(v));
        });
        if (!extra.length) return url;
        return url + (url.indexOf('?') === -1 ? '?' : '&') + extra.join('&');
    }

    function enhance() {
        if (location.pathname.indexOf('/dashboards') === -1) return;
        var injected = readInjectedLinks();

        document.querySelectorAll('h3').forEach(function(h3) {
            var card = h3.closest('.rounded-lg');
            if (!card) return;
            if (card.dataset.clickLinked) return;
            if (card.closest('nav')) return;

            var title = h3.textContent.trim();
            if (!title || title.length < 2) return;

            var getUrl;
            // 1) PHP-injected exact match wins (self-healing, filtered drill-down).
            if (injected[title]) {
                var injectedUrl = injected[title];
                getUrl = function () { return withDashboardFilters(injectedUrl); };
            } else {
                // 2) Fallback: the legacy in-file map (equipment / POs / other KPIs).
                getUrl = R[title];
                if (!getUrl) {
                    for (var key in R) {
                        if (title.indexOf(key) !== -1 || key.indexOf(title) !== -1) {
                            getUrl = R[key]; break;
                        }
                    }
                }
            }
            if (!getUrl) return;

            card.dataset.clickLinked = '1';
            card.style.cursor = 'pointer';
            card.title = title;
            card.addEventListener('click', function(e) {
                if (e.target.closest('a,button,select,input')) return;
                if (e.target.tagName === 'CANVAS') return;
                window.location.href = getUrl();
            });
        });
    }

    var obs = new MutationObserver(function() { setTimeout(enhance, 200); });
    obs.observe(document.body, { childList: true, subtree: true });
    setTimeout(enhance, 500);
    setTimeout(enhance, 2000);
    setInterval(enhance, 3000);
})();
