(function () {
    'use strict';

    console.log('[Calibration Devices JS] Script loaded v2');

    // ======================
    // STATE
    // ======================
    var pickedDevices = []; // { id, label, qty, isAux, default_qty }
    var nextRowId = 1;
    var existingDataLoaded = false;
    var lastSignature = null; // type|specialty — used to wipe picks when the form structure changes

    // ======================
    // HELPERS
    // ======================
    function getContainer(id) { return document.getElementById(id); }

    function getSelectValue(attr) {
        var selectors = [
            'select[dusk="' + attr + '"]',
            '[dusk="' + attr + '"] select',
            '#' + attr,
            '[data-attribute="' + attr + '"] select'
        ];
        for (var i = 0; i < selectors.length; i++) {
            var el = document.querySelector(selectors[i]);
            if (el) return el.value || '';
        }
        return '';
    }

    function buildSelectOptions(options, placeholder) {
        var html = '<option value="">' + (placeholder || '-- اختر --') + '</option>';
        for (var i = 0; i < options.length; i++) {
            html += '<option value="' + options[i].id + '">' + escapeHtml(options[i].label) + '</option>';
        }
        return html;
    }

    function escapeHtml(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    // --- Admin inline "add new device" helpers ---
    function canManage(container) {
        return !!container && container.getAttribute('data-can-manage') === '1';
    }

    function storeUrl(container) {
        return container ? (container.getAttribute('data-store-url') || '') : '';
    }

    // Analysis devices create a central-lab Equipment row via a different
    // endpoint than the auxiliary catalogue.
    function analysisStoreUrl(container) {
        return container ? (container.getAttribute('data-analysis-store-url') || '') : '';
    }

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function showNewDeviceMsg(text, isError) {
        var el = getContainer('calibration_new_device_msg');
        if (!el) return;
        el.style.display = 'block';
        el.style.color = isError ? '#f87171' : '#34d399';
        el.textContent = text;
    }

    // Append a freshly-created device to the container's data-options so it
    // survives re-renders (and stays selectable) without a page reload.
    // `group` is 'auxiliary' or 'analysis'.
    function addOptionToContainer(container, group, section, dev) {
        var data;
        try { data = JSON.parse(container.getAttribute('data-options') || '{}'); }
        catch (e) { data = {}; }
        if (!data[group]) data[group] = {};
        if (!data[group][section]) data[group][section] = [];
        var exists = data[group][section].some(function (o) { return String(o.id) === String(dev.id); });
        if (!exists) {
            var opt = { id: dev.id, label: dev.label };
            if (group === 'auxiliary') opt.default_qty = dev.default_qty || 1;
            data[group][section].push(opt);
        }
        container.setAttribute('data-options', JSON.stringify(data));
    }

    function currentOptionList(container) {
        var data;
        try { data = JSON.parse(container.getAttribute('data-options') || '{}'); }
        catch (e) { return { isAux: false, options: [] }; }

        var type = getSelectValue('type');
        var specialty = getSelectValue('specialty');

        if (type === 'auxiliary') {
            var sectionList = (data.auxiliary && data.auxiliary[specialty]) || [];
            return { isAux: true, options: sectionList, type: type, specialty: specialty };
        }
        if (type === 'analysis') {
            // Analysis devices are now grouped by specialty too (data.analysis is
            // either a {specialty: [...]} map, or a flat array for old payloads).
            var analysisList;
            if (data.analysis && !Array.isArray(data.analysis)) {
                analysisList = data.analysis[specialty] || [];
            } else {
                analysisList = data.analysis || [];
            }
            return { isAux: false, options: analysisList, type: type, specialty: specialty };
        }
        return { isAux: false, options: [], type: type, specialty: specialty };
    }

    function updateHiddenField() {
        var field = getContainer('selected_devices_json_field');
        if (!field) return;
        field.value = JSON.stringify(pickedDevices.map(function (d) {
            return { id: d.id, qty: d.qty || 1 };
        }));
    }

    // ======================
    // RENDER
    // ======================
    function renderContainer() {
        var container = getContainer('calibration-devices-container');
        if (!container) return;

        var meta = currentOptionList(container);

        // If the user changed type/specialty, reset picks so we don't keep stale ids.
        var sig = (meta.type || '') + '|' + (meta.specialty || '');
        if (lastSignature !== null && lastSignature !== sig) {
            pickedDevices = [];
            updateHiddenField();
        }
        lastSignature = sig;

        if (!meta.type) {
            container.style.display = 'none';
            return;
        }
        if ((meta.type === 'auxiliary' || meta.type === 'analysis') && !meta.specialty) {
            container.style.display = 'block';
            container.innerHTML = wrap(
                '<div style="padding:18px;text-align:center;color:var(--panel-text-dim);font-size:13px;">'
                + 'اختار التخصص أولاً / Pick a specialty first'
                + '</div>'
            );
            return;
        }

        container.style.display = 'block';

        var pickedIds = pickedDevices.reduce(function (acc, d) { acc[d.id] = true; return acc; }, {});
        var available = meta.options.filter(function (o) { return !pickedIds[o.id]; });

        var html = '';
        html += '<div style="color:var(--panel-heading);font-size:14px;font-weight:600;margin-bottom:14px;">'
              + 'الأجهزة / Devices to Calibrate</div>';

        // Picker row: dropdown + Add button
        html += '<div style="margin-bottom:16px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:12px;display:block;margin-bottom:6px;">'
              + 'اختار الجهاز / Select Device</label>';
        html += '<div style="display:flex;gap:8px;">';
        html += '<select id="calibration_device_select" class="w-full" style="flex:2;padding:10px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        html += buildSelectOptions(available, '-- اختر جهاز --');
        html += '</select>';
        html += '<button type="button" id="calibration_add_device_btn" style="background:#10b981;color:#fff;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;">+ اضافة</button>';
        html += '<button type="button" id="calibration_add_all_btn" style="background:#1e3a5f;color:#fff;border:none;padding:10px 16px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;" title="Add every device for this type">+ الكل</button>';
        html += '</div>';
        html += '</div>';

        // Admin-only: add a brand-new device for this specialty inline. Works
        // for both auxiliary (AuxiliaryInstrument) and analysis (central-lab
        // Equipment) picks.
        if (meta.specialty && canManage(container)) {
            html += renderAddNewForm(meta);
        }

        // Picked list
        if (pickedDevices.length === 0) {
            html += '<div style="padding:20px;text-align:center;color:var(--panel-text-dim);font-size:13px;border:1px dashed var(--panel-border);border-radius:8px;">'
                  + 'اختار جهاز واضغط "اضافة" / Pick a device and click Add</div>';
        } else {
            html += '<div id="calibration-devices-list">';
            for (var i = 0; i < pickedDevices.length; i++) {
                html += renderDeviceCard(pickedDevices[i], i, meta.isAux);
            }
            html += '</div>';

            var totalQty = pickedDevices.reduce(function (s, d) { return s + (parseInt(d.qty) || 0); }, 0);
            if (meta.isAux) {
                html += '<div style="margin-top:12px;padding:10px 14px;background:var(--panel-bg);border:1px solid var(--panel-border);border-radius:8px;font-size:13px;color:var(--panel-text);">'
                      + '<strong>الإجمالي / Total:</strong> ' + pickedDevices.length + ' devices, ' + totalQty + ' units</div>';
            } else {
                html += '<div style="margin-top:12px;padding:10px 14px;background:var(--panel-bg);border:1px solid var(--panel-border);border-radius:8px;font-size:13px;color:var(--panel-text);">'
                      + '<strong>الإجمالي / Total:</strong> ' + pickedDevices.length + ' devices</div>';
            }
        }

        container.innerHTML = wrap(html);
        bindEvents(meta);
    }

    function wrap(inner) {
        return '<div style="background:var(--panel-bg);border-radius:10px;border:1px solid var(--panel-border);padding:16px;margin-bottom:16px;">'
             + inner + '</div>';
    }

    function renderDeviceCard(item, index, isAux) {
        var html = '<div style="background:var(--panel-bg-inner);border-radius:8px;border:1px solid var(--panel-border);padding:14px;margin-bottom:10px;" data-device-index="' + index + '">';

        // Header row
        html += '<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">';
        html += '<div style="flex:1;min-width:0;">';
        html += '<div style="color:var(--panel-highlight);font-size:13px;font-weight:600;">' + escapeHtml(item.label) + '</div>';
        if (isAux && item.default_qty) {
            html += '<div style="color:var(--panel-text-dim);font-size:11px;margin-top:2px;">الكمية الافتراضية / Default qty: ' + item.default_qty + '</div>';
        }
        html += '</div>';

        if (isAux) {
            html += '<div style="width:110px;">';
            html += '<label style="color:var(--panel-text-muted);font-size:10px;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">الكمية / Qty</label>';
            html += '<input type="number" value="' + (item.qty || 1) + '" min="1" style="width:100%;padding:8px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);text-align:center;font-size:13px;font-weight:600;" onchange="window.updateCalibrationDeviceQty(' + index + ',this.value)">';
            html += '</div>';
        }

        html += '<button type="button" onclick="window.removeCalibrationDevice(' + index + ')" style="background:#dc2626;color:#fff;border:none;width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;">✕</button>';
        html += '</div>';

        html += '</div>';
        return html;
    }

    // Inline "create a new device" form (admins only). Auxiliary picks save to
    // the AuxiliaryInstrument catalogue (name + qty); analysis picks create a
    // central-lab Equipment row (name + optional code). Either way the new
    // device is auto-selected once saved.
    function renderAddNewForm(meta) {
        var h = '';
        h += '<div style="margin:4px 0 16px;padding:14px;border:1px dashed var(--panel-border);border-radius:8px;background:var(--panel-bg-inner);">';
        h += '<div style="color:var(--panel-text-muted);font-size:12px;font-weight:600;margin-bottom:8px;">'
           + '&#43; جهاز جديد غير موجود بالقائمة / Add a new device (admin)</div>';
        h += '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">';
        h += '<div style="flex:2;min-width:160px;">';
        h += '<label style="color:var(--panel-text-muted);font-size:10px;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">اسم الجهاز / Device name</label>';
        h += '<input type="text" id="calibration_new_device_name" placeholder="اكتب اسم الجهاز الجديد" style="width:100%;padding:9px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        h += '</div>';
        if (meta.isAux) {
            h += '<div style="width:90px;">';
            h += '<label style="color:var(--panel-text-muted);font-size:10px;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">الكمية / Qty</label>';
            h += '<input type="number" id="calibration_new_device_qty" value="1" min="1" style="width:100%;padding:9px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);text-align:center;font-size:13px;">';
            h += '</div>';
        } else {
            // Analysis devices have an equipment code — optional, auto-generated when blank.
            h += '<div style="width:140px;">';
            h += '<label style="color:var(--panel-text-muted);font-size:10px;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">الكود / Code</label>';
            h += '<input type="text" id="calibration_new_device_code" placeholder="اختياري / optional" style="width:100%;padding:9px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
            h += '</div>';
        }
        h += '<button type="button" id="calibration_create_device_btn" style="background:#2563eb;color:#fff;border:none;padding:10px 18px;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;white-space:nowrap;">حفظ جهاز جديد / Save new device</button>';
        h += '</div>';
        h += '<div id="calibration_new_device_msg" style="margin-top:8px;font-size:12px;display:none;"></div>';
        h += '</div>';
        return h;
    }

    function bindEvents(meta) {
        var addBtn = getContainer('calibration_add_device_btn');
        if (addBtn) {
            addBtn.onclick = function () {
                var select = getContainer('calibration_device_select');
                if (!select || !select.value) {
                    alert('اختار جهاز أولاً / Pick a device first');
                    return;
                }
                var picked = meta.options.filter(function (o) { return String(o.id) === String(select.value); })[0];
                if (!picked) return;
                if (pickedDevices.some(function (d) { return String(d.id) === String(picked.id); })) {
                    alert('هذا الجهاز موجود بالفعل / Already added');
                    return;
                }
                pickedDevices.push({
                    rowId: nextRowId++,
                    id: picked.id,
                    label: picked.label,
                    qty: picked.default_qty || 1,
                    default_qty: picked.default_qty || null,
                    isAux: meta.isAux
                });
                renderContainer();
                updateHiddenField();
            };
        }

        var addAllBtn = getContainer('calibration_add_all_btn');
        if (addAllBtn) {
            addAllBtn.onclick = function () {
                var pickedIds = pickedDevices.reduce(function (acc, d) { acc[d.id] = true; return acc; }, {});
                var added = 0;
                meta.options.forEach(function (o) {
                    if (pickedIds[o.id]) return;
                    pickedDevices.push({
                        rowId: nextRowId++,
                        id: o.id,
                        label: o.label,
                        qty: o.default_qty || 1,
                        default_qty: o.default_qty || null,
                        isAux: meta.isAux
                    });
                    added++;
                });
                if (added > 0) {
                    renderContainer();
                    updateHiddenField();
                }
            };
        }

        var createBtn = getContainer('calibration_create_device_btn');
        if (createBtn) {
            createBtn.onclick = function () {
                var container = getContainer('calibration-devices-container');
                if (!container) return;
                var nameEl = getContainer('calibration_new_device_name');
                var qtyEl  = getContainer('calibration_new_device_qty');
                var codeEl = getContainer('calibration_new_device_code');
                var name = nameEl ? String(nameEl.value || '').trim() : '';
                var qty  = qtyEl ? parseInt(qtyEl.value, 10) : 1;
                var code = codeEl ? String(codeEl.value || '').trim() : '';
                if (isNaN(qty) || qty < 1) qty = 1;

                if (!name) { showNewDeviceMsg('اكتب اسم الجهاز أولاً / Enter a device name first', true); return; }
                if (!meta.specialty) { showNewDeviceMsg('اختر التخصص أولاً / Pick a specialty first', true); return; }

                // Auxiliary → AuxiliaryInstrument catalogue; analysis → central-lab Equipment.
                var url = meta.isAux ? storeUrl(container) : analysisStoreUrl(container);
                if (!url) { showNewDeviceMsg('Store URL missing', true); return; }

                var body = meta.isAux
                    ? { instrument_name: name, section: meta.specialty, quantity: qty }
                    : { name: name, code: code, specialty: meta.specialty };

                createBtn.disabled = true;
                var origLabel = createBtn.textContent;
                createBtn.textContent = '... جارٍ الحفظ / Saving';

                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify(body)
                })
                .then(function (r) {
                    return r.json().catch(function () { return {}; }).then(function (j) {
                        return { ok: r.ok, status: r.status, body: j };
                    });
                })
                .then(function (res) {
                    if (!res.ok) {
                        var msg = (res.body && res.body.message) ? res.body.message : ('HTTP ' + res.status);
                        if (res.body && res.body.errors) {
                            var first = Object.keys(res.body.errors)[0];
                            if (first) msg = res.body.errors[first][0];
                        }
                        if (res.status === 403) msg = 'غير مصرح / Not authorized to add devices';
                        showNewDeviceMsg(msg, true);
                        createBtn.disabled = false;
                        createBtn.textContent = origLabel;
                        return;
                    }
                    var dev = res.body;
                    // Persist into the option list so it stays selectable, then auto-select it.
                    addOptionToContainer(container, meta.isAux ? 'auxiliary' : 'analysis', meta.specialty, dev);
                    if (!pickedDevices.some(function (d) { return String(d.id) === String(dev.id); })) {
                        pickedDevices.push({
                            rowId: nextRowId++,
                            id: dev.id,
                            label: dev.label,
                            qty: meta.isAux ? (dev.default_qty || qty || 1) : 1,
                            default_qty: meta.isAux ? (dev.default_qty || null) : null,
                            isAux: meta.isAux
                        });
                    }
                    renderContainer();   // rebuilds the form (inputs cleared) and shows the new device in the picked list
                    updateHiddenField();
                })
                .catch(function (e) {
                    showNewDeviceMsg('خطأ في الحفظ / Save failed: ' + e, true);
                    createBtn.disabled = false;
                    createBtn.textContent = origLabel;
                });
            };
        }
    }

    // ======================
    // GLOBAL FUNCTIONS (called from HTML)
    // ======================
    window.removeCalibrationDevice = function (index) {
        pickedDevices.splice(index, 1);
        renderContainer();
        updateHiddenField();
    };

    window.updateCalibrationDeviceQty = function (index, value) {
        var n = parseInt(value, 10);
        pickedDevices[index].qty = (isNaN(n) || n < 1) ? 1 : n;
        updateHiddenField();
    };

    // ======================
    // FORM SUBMISSION HOOK
    // ======================
    (function () {
        var origOpen = XMLHttpRequest.prototype.open;
        var origSend = XMLHttpRequest.prototype.send;
        XMLHttpRequest.prototype.open = function (method, url) {
            this._calMethod = method;
            return origOpen.apply(this, arguments);
        };
        XMLHttpRequest.prototype.send = function (data) {
            var method = (this._calMethod || '').toUpperCase();
            var isWrite = method === 'POST' || method === 'PUT' || method === 'PATCH';
            if (isWrite && data instanceof FormData) {
                updateHiddenField();
                var field = getContainer('selected_devices_json_field');
                if (field && field.value) {
                    data.set('selected_devices_json', field.value);
                    console.log('[Calibration Devices JS] Injected selected_devices_json');
                }
            }
            return origSend.apply(this, arguments);
        };
        console.log('[Calibration Devices JS] XHR interceptor installed');
    })();

    // ======================
    // MAIN WATCHER
    // ======================
    var lastTypeSpec = null;
    var watching = false;
    function startWatching() {
        if (watching) return;
        watching = true;
        setInterval(function () {
            var container = getContainer('calibration-devices-container');
            if (!container) {
                lastTypeSpec = null;
                existingDataLoaded = false;
                return;
            }

            // Hydrate existing selections (edit page)
            if (!existingDataLoaded) {
                existingDataLoaded = true;
                try {
                    var field = getContainer('selected_devices_json_field');
                    if (field && field.value) {
                        var parsed = JSON.parse(field.value);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            // Resolve labels against the option list once it's available below.
                            pickedDevices = parsed.map(function (p) {
                                return {
                                    rowId: nextRowId++,
                                    id: p.id,
                                    label: p.label || ('#' + p.id),
                                    qty: p.qty || 1,
                                    default_qty: p.default_qty || null,
                                    isAux: !!p.isAux
                                };
                            });
                            console.log('[Calibration Devices JS] Loaded existing picks:', pickedDevices.length);
                        }
                    }
                } catch (e) { /* ignore */ }
            }

            var type = getSelectValue('type');
            var specialty = getSelectValue('specialty');
            var sig = type + '|' + specialty;
            if (sig !== lastTypeSpec) {
                lastTypeSpec = sig;
                // Resolve labels against current option list (handles edit-page hydration too)
                var meta = currentOptionList(container);
                var lookup = {};
                meta.options.forEach(function (o) { lookup[o.id] = o; });
                pickedDevices.forEach(function (d) {
                    var match = lookup[d.id];
                    if (match) {
                        d.label = match.label;
                        d.default_qty = match.default_qty || null;
                        d.isAux = meta.isAux;
                    }
                });
                renderContainer();
            }
        }, 300);
    }
    startWatching();
})();
