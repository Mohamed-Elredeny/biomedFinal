(function () {
    var ICONS = {
        created: '<svg viewBox="0 0 20 20" fill="currentColor" width="20" height="20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V7z" clip-rule="evenodd"/></svg>',
        updated: '<svg viewBox="0 0 20 20" fill="currentColor" width="20" height="20"><path d="M13.586 3.586a2 2 0 112.828 2.828l-.793.793-2.828-2.828.793-.793zM11.379 5.793L3 14.172V17h2.828l8.38-8.379-2.83-2.828z"/></svg>',
        deleted: '<svg viewBox="0 0 20 20" fill="currentColor" width="20" height="20"><path fill-rule="evenodd" d="M9 2a1 1 0 00-.894.553L7.382 4H4a1 1 0 000 2v10a2 2 0 002 2h8a2 2 0 002-2V6a1 1 0 100-2h-3.382l-.724-1.447A1 1 0 0011 2H9zM7 8a1 1 0 012 0v6a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v6a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>'
    };
    var COLORS = {
        created: { bg: '#10b981', ring: 'rgba(16,185,129,0.25)' },
        updated: { bg: '#f59e0b', ring: 'rgba(245,158,11,0.25)' },
        deleted: { bg: '#ef4444', ring: 'rgba(239,68,68,0.25)' }
    };
    var ACTION_LABELS = {
        created: { en: 'Created', ar: 'إنشاء' },
        updated: { en: 'Updated', ar: 'تحديث' },
        deleted: { en: 'Deleted', ar: 'حذف' }
    };

    var FIELD_LABELS = {
        wo_status: 'Status / الحالة',
        approval_status: 'Approval / الاعتماد',
        priority: 'Priority / الأولوية',
        complain: 'Complaint / الشكوى',
        engineer_comment: 'Engineer Comment / تعليق المهندس',
        repair: 'Repair / الإصلاح',
        wo_date: 'Work Date / تاريخ العمل',
        wo_finish: 'Finished At / انتهى في',
        closed_at: 'Closed At / أُغلق في',
        equipment_id: 'Equipment / الجهاز',
        engineer_id: 'Engineer / المهندس',
        user_id: 'User / المستخدم',
        type: 'Type / النوع',
        no: 'Number / الرقم',
        wo_no: 'WO Number / رقم أمر العمل',
        escalated_to_central_at: 'Escalated At / تاريخ التحويل',
        zone_engineer_resolved_at: 'Resolved At / تاريخ الحل',
        approved_at_manager: 'Manager Approved / موافقة المدير',
        name: 'Name / الاسم',
        email: 'Email / البريد',
        site_id: 'Site / الموقع',
        department_id: 'Department / القسم',
        subdepartment_id: 'Sub-department / الشعبة',
        serial: 'Serial / الرقم التسلسلي',
        model: 'Model / الموديل',
        status: 'Status / الحالة',
        hold_reason: 'Hold Reason / سبب التعليق',
        reject_reason: 'Reject Reason / سبب الرفض',
        quantity: 'Quantity / الكمية',
        adjusted_quantity: 'Adjusted Qty / الكمية المعدلة',
    };

    var currentPage = 1;
    var isLoading = false;
    var hasMore = true;
    var allItems = [];
    var injected = false;

    function isActivityPage() {
        var p = location.pathname;
        var at = p.indexOf('/resources/');
        if (at > 0) p = p.slice(at); // app may live in a sub-folder
        return p.indexOf('/resources/activity-logs') !== -1 &&
               p.replace('/resources/activity-logs', '').replace(/^\/+/, '').length === 0;
    }

    function esc(str) {
        if (str === null || str === undefined) return '<span class="atl-null">—</span>';
        var s = String(str);
        if (s.length > 120) s = s.substring(0, 120) + '…';
        var d = document.createElement('span');
        d.textContent = s;
        return d.innerHTML;
    }

    function fieldLabel(key) {
        return FIELD_LABELS[key] || key.replace(/_/g, ' ');
    }

    function groupByDate(items) {
        var groups = {};
        var order = [];
        items.forEach(function (item) {
            if (!groups[item.date]) {
                groups[item.date] = [];
                order.push(item.date);
            }
            groups[item.date].push(item);
        });
        return { groups: groups, order: order };
    }

    function buildChangesHtml(item) {
        if (!item.changes || item.changes.length === 0) return '';

        var maxShow = 4;
        var html = '<div class="atl-changes">';

        var visible = item.changes.slice(0, maxShow);
        var hidden = item.changes.slice(maxShow);

        visible.forEach(function (ch) {
            html += buildChangeRow(ch, item.action);
        });

        if (hidden.length > 0) {
            html += '<div class="atl-more-changes" data-id="more-' + item.id + '">';
            hidden.forEach(function (ch) {
                html += buildChangeRow(ch, item.action);
            });
            html += '</div>';
            html += '<button class="atl-show-more-btn" onclick="var el=document.querySelector(\'[data-id=more-' + item.id + ']\');if(el.style.display===\'none\'){el.style.display=\'\';this.textContent=\'Show Less\';}else{el.style.display=\'none\';this.textContent=\'+ ' + hidden.length + ' more changes\';}">';
            html += '+ ' + hidden.length + ' more changes';
            html += '</button>';
        }

        html += '</div>';
        return html;
    }

    function buildChangeRow(ch, action) {
        var html = '<div class="atl-change-row">';
        html += '<span class="atl-field-name">' + esc(fieldLabel(ch.field)) + '</span>';

        if (action === 'created') {
            html += '<span class="atl-val atl-val-new">' + esc(ch.new) + '</span>';
        } else if (action === 'deleted') {
            html += '<span class="atl-val atl-val-old">' + esc(ch.old) + '</span>';
        } else {
            if (ch.old !== null && ch.old !== undefined) {
                html += '<span class="atl-val atl-val-old">' + esc(ch.old) + '</span>';
            }
            html += '<span class="atl-arrow">→</span>';
            html += '<span class="atl-val atl-val-new">' + esc(ch.new) + '</span>';
        }

        html += '</div>';
        return html;
    }

    function buildTimeline(items) {
        var g = groupByDate(items);
        var html = '';

        g.order.forEach(function (date) {
            var today = new Date().toISOString().slice(0, 10);
            var yesterday = new Date(Date.now() - 86400000).toISOString().slice(0, 10);
            var label = date;
            if (date === today) label = 'Today — ' + date;
            else if (date === yesterday) label = 'Yesterday — ' + date;

            html += '<div class="atl-date-group">';
            html += '<div class="atl-date-label">' + label + '</div>';

            g.groups[date].forEach(function (item) {
                var c = COLORS[item.action] || COLORS.updated;
                var icon = ICONS[item.action] || ICONS.updated;
                var aLabel = ACTION_LABELS[item.action] || { en: item.action, ar: item.action };

                html += '<div class="atl-entry">';
                html += '  <div class="atl-time">' + item.time + '</div>';
                html += '  <div class="atl-connector">';
                html += '    <div class="atl-icon" style="background:' + c.bg + ';box-shadow:0 0 0 4px ' + c.ring + '">' + icon + '</div>';
                html += '    <div class="atl-line"></div>';
                html += '  </div>';
                html += '  <div class="atl-content">';
                html += '    <div class="atl-user-row">';
                html += '      <div class="atl-avatar" style="background:' + c.bg + '">' + (item.user ? item.user.charAt(0).toUpperCase() : 'S') + '</div>';
                html += '      <div class="atl-info">';
                html += '        <span class="atl-username">' + esc(item.user) + '</span>';
                html += '        <span class="atl-action-badge" style="background:' + c.ring + ';color:' + c.bg + '">' + aLabel.en + ' / ' + aLabel.ar + '</span>';
                html += '        <span class="atl-ago">' + item.ago + '</span>';
                html += '      </div>';
                html += '    </div>';
                html += '    <div class="atl-desc">';
                html += '      <a class="atl-model-link" href="/resources/' + slugify(item.model_type) + '/' + item.model_id + '">';
                html += '        ' + item.model_type + ' #' + item.model_id;
                html += '      </a>';
                html += '      <a class="atl-detail-link" href="/resources/activity-logs/' + item.id + '">';
                html += '        View Details';
                html += '      </a>';
                html += '    </div>';
                html += buildChangesHtml(item);
                html += '  </div>';
                html += '</div>';
            });

            html += '</div>';
        });

        return html;
    }

    var MODEL_SLUGS = {
        'Workorder': 'workorders',
        'Equipment': 'equipment',
        'User': 'users',
        'Engineer': 'engineers',
        'Ppm': 'ppms',
        'Supply': 'supplies',
        'Sparepart': 'spareparts',
        'Purchaseorder': 'purchaseorders',
        'Certificate': 'certificates',
        'Site': 'sites',
        'Department': 'departments',
        'Subdepartment': 'subdepartments',
        'Company': 'companies',
        'Manufacturer': 'manufacturers',
        'Category': 'categories',
        'GasRequest': 'gas-requests',
        'SupplyVendor': 'supply-vendors',
        'Attendance': 'attendances',
        'Fattendance': 'fattendances',
    };

    function slugify(modelName) {
        if (MODEL_SLUGS[modelName]) return MODEL_SLUGS[modelName];
        return modelName
            .replace(/([a-z])([A-Z])/g, '$1-$2')
            .toLowerCase() + 's';
    }

    function fetchPage(page) {
        if (isLoading || !hasMore) return;
        isLoading = true;
        var btn = document.getElementById('atl-load-more');
        if (btn) btn.textContent = 'Loading...';

        fetch('/api/activity-timeline?page=' + page, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (r) { return r.json(); })
        .then(function (json) {
            allItems = allItems.concat(json.data);
            currentPage = json.current_page;
            hasMore = json.current_page < json.last_page;
            renderAll();
            isLoading = false;
        })
        .catch(function (e) {
            isLoading = false;
            var btn = document.getElementById('atl-load-more');
            if (btn) btn.textContent = 'Retry';
        });
    }

    function renderAll() {
        var container = document.getElementById('atl-container');
        if (!container) return;

        var bodyEl = container.querySelector('.atl-body');
        if (!bodyEl) return;
        bodyEl.innerHTML = buildTimeline(allItems);

        bodyEl.querySelectorAll('.atl-more-changes').forEach(function(el) {
            el.style.display = 'none';
        });

        var btn = document.getElementById('atl-load-more');
        if (btn) {
            btn.style.display = hasMore ? '' : 'none';
            btn.textContent = 'Load More';
        }
    }

    function collectIndexElements() {
        var elements = [];
        var h1 = document.querySelector('h1');
        if (!h1) return null;

        var contentArea = h1.closest('[class*="mx-auto"]') || h1.closest('main') || h1.parentElement;
        if (!contentArea) return null;

        var children = contentArea.children;
        var foundH1 = false;
        for (var i = 0; i < children.length; i++) {
            var child = children[i];
            if (child.contains(h1)) { foundH1 = true; continue; }
            if (child.id === 'atl-container') continue;
            if (foundH1) elements.push(child);
        }

        if (elements.length > 0) return { parent: contentArea, elements: elements, h1Container: h1.parentElement };
        return null;
    }

    function injectTimeline() {
        if (injected) return;
        if (!isActivityPage()) return;

        var info = collectIndexElements();
        if (!info || info.elements.length === 0) return;

        injected = true;

        var wrapper = document.createElement('div');
        wrapper.id = 'atl-container';
        wrapper.innerHTML =
            '<div class="atl-header">' +
            '  <h2 class="atl-title">' +
            '    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="24" height="24"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>' +
            '    Activity Timeline / تسلسل النشاطات' +
            '  </h2>' +
            '  <button id="atl-toggle-view" class="atl-toggle-btn">Table View / عرض الجدول</button>' +
            '</div>' +
            '<div class="atl-body"><div style="text-align:center;padding:40px;color:#71717a">Loading timeline...</div></div>' +
            '<div style="text-align:center;padding:16px">' +
            '  <button id="atl-load-more" class="atl-load-btn">Load More</button>' +
            '</div>';

        var firstHidden = info.elements[0];
        info.parent.insertBefore(wrapper, firstHidden);

        info.elements.forEach(function (el) {
            el.style.display = 'none';
            el.dataset.atlOriginal = '1';
        });

        document.getElementById('atl-toggle-view').addEventListener('click', function () {
            var showing = info.elements[0].style.display === 'none';
            if (showing) {
                info.elements.forEach(function (el) { el.style.display = ''; });
                wrapper.querySelector('.atl-body').style.display = 'none';
                document.getElementById('atl-load-more').style.display = 'none';
                this.textContent = 'Timeline View / عرض التسلسل';
            } else {
                info.elements.forEach(function (el) { el.style.display = 'none'; });
                wrapper.querySelector('.atl-body').style.display = '';
                document.getElementById('atl-load-more').style.display = hasMore ? '' : 'none';
                this.textContent = 'Table View / عرض الجدول';
            }
        });

        document.getElementById('atl-load-more').addEventListener('click', function () {
            fetchPage(currentPage + 1);
        });

        fetchPage(1);
    }

    function cleanup() {
        if (!isActivityPage() && injected) {
            var c = document.getElementById('atl-container');
            if (c) c.remove();
            document.querySelectorAll('[data-atl-original]').forEach(function (el) {
                el.style.display = '';
                delete el.dataset.atlOriginal;
            });
            injected = false;
            allItems = [];
            currentPage = 1;
            hasMore = true;
        }
    }

    var obs = new MutationObserver(function () {
        if (isActivityPage()) setTimeout(injectTimeline, 300);
        else cleanup();
    });
    obs.observe(document.body, { childList: true, subtree: true });
    setTimeout(function () { if (isActivityPage()) injectTimeline(); }, 1000);
})();
