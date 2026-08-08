(function () {
    'use strict';

    // Quality-Form (1011/x) device picker — mirrors the Calibration picker
    // (public/js/calibration-devices.js) but for Central-Lab *equipment* only,
    // filtered by the form's `specialty` select. No quantity, no inline-add.
    console.log('[Quality Form Devices JS] Script loaded v1');

    var CONTAINER_ID = 'quality-devices-container';
    var FIELD_ID     = 'quality_selected_devices_json_field';

    // ======================
    // STATE
    // ======================
    var pickedDevices = [];      // { rowId, id, label }
    var nextRowId = 1;
    var existingDataLoaded = false;
    var lastSignature = null;    // specialty — wipe picks when it changes

    // ======================
    // HELPERS
    // ======================
    function getEl(id) { return document.getElementById(id); }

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

    function csrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function showNewDeviceMsg(text, isError) {
        var el = getEl('quality_new_device_msg');
        if (!el) return;
        el.style.display = 'block';
        el.style.color = isError ? '#f87171' : '#34d399';
        el.textContent = text;
    }

    // Append a freshly-created device to the container's data-options so it
    // survives re-renders (and stays selectable) without a page reload.
    function addOptionToContainer(container, specialty, dev) {
        var data;
        try { data = JSON.parse(container.getAttribute('data-options') || '{}'); }
        catch (e) { data = {}; }
        if (!data.bySpecialty) data.bySpecialty = {};
        if (!data.bySpecialty[specialty]) data.bySpecialty[specialty] = [];
        var exists = data.bySpecialty[specialty].some(function (o) { return String(o.id) === String(dev.id); });
        if (!exists) {
            data.bySpecialty[specialty].push({ id: dev.id, label: dev.label });
        }
        container.setAttribute('data-options', JSON.stringify(data));
    }

    function buildSelectOptions(options, placeholder) {
        var html = '<option value="">' + (placeholder || '-- اختر --') + '</option>';
        for (var i = 0; i < options.length; i++) {
            html += '<option value="' + options[i].id + '">' + escapeHtml(options[i].label) + '</option>';
        }
        return html;
    }

    function currentOptionList(container) {
        var data;
        try { data = JSON.parse(container.getAttribute('data-options') || '{}'); }
        catch (e) { return { options: [], specialty: '' }; }

        var specialty = getSelectValue('specialty');
        var list = (data.bySpecialty && data.bySpecialty[specialty]) || [];
        return { options: list, specialty: specialty };
    }

    function updateHiddenField() {
        var field = getEl(FIELD_ID);
        if (!field) return;
        field.value = JSON.stringify(pickedDevices.map(function (d) {
            return { id: d.id };
        }));
    }

    // ======================
    // RENDER
    // ======================
    function renderContainer() {
        var container = getEl(CONTAINER_ID);
        if (!container) return;

        var meta = currentOptionList(container);

        // Reset picks when the specialty changes so we never keep stale ids.
        var sig = meta.specialty || '';
        if (lastSignature !== null && lastSignature !== sig) {
            pickedDevices = [];
            updateHiddenField();
        }
        lastSignature = sig;

        container.style.display = 'block';

        if (!meta.specialty) {
            container.innerHTML = wrap(
                '<div style="padding:18px;text-align:center;color:var(--panel-text-dim);font-size:13px;">'
                + 'اختار التخصص أولاً / Pick a specialty first'
                + '</div>'
            );
            return;
        }

        var pickedIds = pickedDevices.reduce(function (acc, d) { acc[d.id] = true; return acc; }, {});
        var available = meta.options.filter(function (o) { return !pickedIds[o.id]; });

        var html = '';
        html += '<div style="color:var(--panel-heading);font-size:14px;font-weight:600;margin-bottom:14px;">'
              + 'الأجهزة / Devices</div>';

        // Picker row: dropdown + Add + Add all
        html += '<div style="margin-bottom:16px;">';
        html += '<label style="color:var(--panel-text-muted);font-size:12px;display:block;margin-bottom:6px;">'
              + 'اختار الجهاز / Select Device</label>';
        html += '<div style="display:flex;gap:8px;">';
        html += '<select id="quality_device_select" class="w-full" style="flex:2;padding:10px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        html += buildSelectOptions(available, '-- اختر جهاز --');
        html += '</select>';
        html += '<button type="button" id="quality_add_device_btn" style="background:#10b981;color:#fff;border:none;padding:10px 20px;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;">+ اضافة</button>';
        html += '<button type="button" id="quality_add_all_btn" style="background:#1e3a5f;color:#fff;border:none;padding:10px 16px;border-radius:6px;cursor:pointer;font-size:12px;font-weight:600;" title="Add every device for this specialty">+ الكل</button>';
        html += '</div>';
        html += '</div>';

        // Admin-only: add a brand-new central-lab device for this specialty inline.
        if (meta.specialty && canManage(container)) {
            html += renderAddNewForm();
        }

        // Picked list
        if (pickedDevices.length === 0) {
            html += '<div style="padding:20px;text-align:center;color:var(--panel-text-dim);font-size:13px;border:1px dashed var(--panel-border);border-radius:8px;">'
                  + 'اختار جهاز واضغط "اضافة" / Pick a device and click Add</div>';
        } else {
            html += '<div id="quality-devices-list">';
            for (var i = 0; i < pickedDevices.length; i++) {
                html += renderDeviceCard(pickedDevices[i], i);
            }
            html += '</div>';
            html += '<div style="margin-top:12px;padding:10px 14px;background:var(--panel-bg);border:1px solid var(--panel-border);border-radius:8px;font-size:13px;color:var(--panel-text);">'
                  + '<strong>الإجمالي / Total:</strong> ' + pickedDevices.length + ' devices</div>';
        }

        container.innerHTML = wrap(html);
        bindEvents(meta);
    }

    function wrap(inner) {
        return '<div style="background:var(--panel-bg);border-radius:10px;border:1px solid var(--panel-border);padding:16px;margin-bottom:16px;">'
             + inner + '</div>';
    }

    function renderDeviceCard(item, index) {
        var html = '<div style="background:var(--panel-bg-inner);border-radius:8px;border:1px solid var(--panel-border);padding:14px;margin-bottom:10px;" data-device-index="' + index + '">';
        html += '<div style="display:flex;justify-content:space-between;align-items:center;gap:10px;">';
        html += '<div style="flex:1;min-width:0;color:var(--panel-highlight);font-size:13px;font-weight:600;">' + escapeHtml(item.label) + '</div>';
        html += '<button type="button" onclick="window.removeQualityDevice(' + index + ')" style="background:#dc2626;color:#fff;border:none;width:28px;height:28px;border-radius:6px;cursor:pointer;font-size:14px;">✕</button>';
        html += '</div>';
        html += '</div>';
        return html;
    }

    // Inline "create a new central-lab device" form (admins only). Creates an
    // Equipment row for the selected specialty, then auto-selects it.
    function renderAddNewForm() {
        var h = '';
        h += '<div style="margin:4px 0 16px;padding:14px;border:1px dashed var(--panel-border);border-radius:8px;background:var(--panel-bg-inner);">';
        h += '<div style="color:var(--panel-text-muted);font-size:12px;font-weight:600;margin-bottom:8px;">'
           + '&#43; جهاز جديد غير موجود بالقائمة / Add a new device (admin)</div>';
        h += '<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end;">';
        h += '<div style="flex:2;min-width:160px;">';
        h += '<label style="color:var(--panel-text-muted);font-size:10px;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">اسم الجهاز / Device name</label>';
        h += '<input type="text" id="quality_new_device_name" placeholder="اكتب اسم الجهاز الجديد" style="width:100%;padding:9px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        h += '</div>';
        h += '<div style="width:140px;">';
        h += '<label style="color:var(--panel-text-muted);font-size:10px;display:block;margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">الكود / Code</label>';
        h += '<input type="text" id="quality_new_device_code" placeholder="اختياري / optional" style="width:100%;padding:9px;border:1px solid var(--panel-input-border);border-radius:6px;background:var(--panel-input-bg);color:var(--panel-input-text);font-size:13px;">';
        h += '</div>';
        h += '<button type="button" id="quality_create_device_btn" style="background:#2563eb;color:#fff;border:none;padding:10px 18px;border-radius:6px;cursor:pointer;font-size:13px;font-weight:600;white-space:nowrap;">حفظ جهاز جديد / Save new device</button>';
        h += '</div>';
        h += '<div id="quality_new_device_msg" style="margin-top:8px;font-size:12px;display:none;"></div>';
        h += '</div>';
        return h;
    }

    function bindEvents(meta) {
        var addBtn = getEl('quality_add_device_btn');
        if (addBtn) {
            addBtn.onclick = function () {
                var select = getEl('quality_device_select');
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
                pickedDevices.push({ rowId: nextRowId++, id: picked.id, label: picked.label });
                renderContainer();
                updateHiddenField();
            };
        }

        var addAllBtn = getEl('quality_add_all_btn');
        if (addAllBtn) {
            addAllBtn.onclick = function () {
                var pickedIds = pickedDevices.reduce(function (acc, d) { acc[d.id] = true; return acc; }, {});
                var added = 0;
                meta.options.forEach(function (o) {
                    if (pickedIds[o.id]) return;
                    pickedDevices.push({ rowId: nextRowId++, id: o.id, label: o.label });
                    added++;
                });
                if (added > 0) {
                    renderContainer();
                    updateHiddenField();
                }
            };
        }

        var createBtn = getEl('quality_create_device_btn');
        if (createBtn) {
            createBtn.onclick = function () {
                var container = getEl(CONTAINER_ID);
                if (!container) return;
                var nameEl = getEl('quality_new_device_name');
                var codeEl = getEl('quality_new_device_code');
                var name = nameEl ? String(nameEl.value || '').trim() : '';
                var code = codeEl ? String(codeEl.value || '').trim() : '';

                if (!name) { showNewDeviceMsg('اكتب اسم الجهاز أولاً / Enter a device name first', true); return; }
                if (!meta.specialty) { showNewDeviceMsg('اختر التخصص أولاً / Pick a specialty first', true); return; }

                var url = storeUrl(container);
                if (!url) { showNewDeviceMsg('Store URL missing', true); return; }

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
                    body: JSON.stringify({ name: name, code: code, specialty: meta.specialty })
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
                    addOptionToContainer(container, meta.specialty, dev);
                    if (!pickedDevices.some(function (d) { return String(d.id) === String(dev.id); })) {
                        pickedDevices.push({ rowId: nextRowId++, id: dev.id, label: dev.label });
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
    window.removeQualityDevice = function (index) {
        pickedDevices.splice(index, 1);
        renderContainer();
        updateHiddenField();
    };

    // ======================
    // FORM SUBMISSION HOOK — inject selected_devices_json into the save request
    // ======================
    (function () {
        var origOpen = XMLHttpRequest.prototype.open;
        var origSend = XMLHttpRequest.prototype.send;
        XMLHttpRequest.prototype.open = function (method, url) {
            this._qfMethod = method;
            return origOpen.apply(this, arguments);
        };
        XMLHttpRequest.prototype.send = function (data) {
            var method = (this._qfMethod || '').toUpperCase();
            var isWrite = method === 'POST' || method === 'PUT' || method === 'PATCH';
            // Only act when the Quality-Form picker is actually on the page.
            if (isWrite && data instanceof FormData && getEl(CONTAINER_ID)) {
                updateHiddenField();
                var field = getEl(FIELD_ID);
                if (field) {
                    data.set('selected_devices_json', field.value || '[]');
                    console.log('[Quality Form Devices JS] Injected selected_devices_json');
                }
            }
            return origSend.apply(this, arguments);
        };
    })();

    // ======================
    // MAIN WATCHER
    // ======================
    var lastSpec = null;
    var watching = false;
    function startWatching() {
        if (watching) return;
        watching = true;
        setInterval(function () {
            var container = getEl(CONTAINER_ID);
            if (!container) {
                lastSpec = null;
                existingDataLoaded = false;
                return;
            }

            // Hydrate existing selections (edit page) once.
            if (!existingDataLoaded) {
                existingDataLoaded = true;
                try {
                    var field = getEl(FIELD_ID);
                    if (field && field.value) {
                        var parsed = JSON.parse(field.value);
                        if (Array.isArray(parsed) && parsed.length > 0) {
                            pickedDevices = parsed.map(function (p) {
                                return { rowId: nextRowId++, id: p.id, label: p.label || ('#' + p.id) };
                            });
                            console.log('[Quality Form Devices JS] Loaded existing picks:', pickedDevices.length);
                        }
                    }
                } catch (e) { /* ignore */ }
            }

            var specialty = getSelectValue('specialty');
            if (specialty !== lastSpec) {
                lastSpec = specialty;
                // Resolve labels against current option list (edit-page hydration).
                var meta = currentOptionList(container);
                var lookup = {};
                meta.options.forEach(function (o) { lookup[o.id] = o; });
                pickedDevices.forEach(function (d) {
                    var match = lookup[d.id];
                    if (match) d.label = match.label;
                });
                renderContainer();
            }
        }, 300);
    }
    startWatching();
})();
