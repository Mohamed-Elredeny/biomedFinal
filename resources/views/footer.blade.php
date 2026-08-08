<div class="text-center" style="opacity:0.5;font-size:11px;padding:6px 0">
   Copyright &copy; {{ date('Y') }}
   <strong><a href="#" style="text-decoration:none">MOI – Forensic Laboratory Maintenance</a></strong>
</div>

<script>
    window.__APP_USER_ROLES__ = @json(auth()->user()?->roles?->pluck('name')?->all() ?? []);

    /* checkbox fix is pure CSS now — see <style> above */
</script>

<style>
/* checkbox fix moved to /css/nova-custom.css (loads on login page too) */

/*
 * Nova Card.vue = <div class="relative overflow-hidden bg-white dark:bg-gray-800 rounded-lg shadow isolate">
 * Inside grid  = <div class="grid md:grid-cols-12 gap-6">
 * CardWrapper   = <div class="md:col-span-4 h-full">
 *
 * Target: .rounded-lg.shadow inside dashboard grid
 */

/* ── 3D Card Base ── */
.grid.gap-6 .rounded-lg.shadow {
    border-radius: 16px !important;
    border: 1px solid rgba(255,255,255,0.06) !important;
    border-top: 2px solid rgba(245,158,11,0.35) !important;
    box-shadow:
        0 4px 6px rgba(0,0,0,0.35),
        0 10px 30px rgba(0,0,0,0.20),
        inset 0 1px 0 rgba(255,255,255,0.03) !important;
    transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1) !important;
    cursor: pointer !important;
}

/* ── 3D Hover Lift ── */
.grid.gap-6 .rounded-lg.shadow:hover {
    transform: translateY(-6px) scale(1.015) !important;
    box-shadow:
        0 20px 50px rgba(0,0,0,0.5),
        0 8px 16px rgba(245,158,11,0.08),
        inset 0 1px 0 rgba(255,255,255,0.06) !important;
    border-top-color: rgba(245,158,11,0.7) !important;
    z-index: 10 !important;
}

/* ── Metric Number Text — solid gold, visible ── */
.grid.gap-6 .rounded-lg.shadow .text-4xl {
    color: #f59e0b !important;
    -webkit-text-fill-color: #f59e0b !important;
    font-weight: 800 !important;
    font-size: 2.25rem !important;
}

/* ── Icon Glow on Hover ── */
.grid.gap-6 .rounded-lg.shadow:hover .bg-primary-500 {
    box-shadow: 0 0 20px rgba(245,158,11,0.35) !important;
    transition: box-shadow 0.3s !important;
}

/* ── Partition Table Rows ── */
.grid.gap-6 .rounded-lg.shadow table tr {
    transition: background 0.2s !important;
}
.grid.gap-6 .rounded-lg.shadow table tr:hover {
    background: rgba(245,158,11,0.06) !important;
}

/* ════════════════════════════════════════════════
   Activity Timeline Styles
   ════════════════════════════════════════════════ */
#atl-container {
    background: #161616;
    border-radius: 12px;
    padding: 24px;
    margin-bottom: 24px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.4);
    border: 1px solid rgba(255,255,255,0.06);
}
.atl-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(255,255,255,0.08);
}
.atl-title {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 20px;
    font-weight: 700;
    color: #e4e4e7;
    margin: 0;
}
.atl-title svg { color: #f59e0b; }
.atl-toggle-btn, .atl-load-btn {
    padding: 8px 20px;
    border-radius: 8px;
    border: 1px solid rgba(245,158,11,0.3);
    background: rgba(245,158,11,0.08);
    color: #fbbf24;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
}
.atl-toggle-btn:hover, .atl-load-btn:hover {
    background: rgba(245,158,11,0.18);
    border-color: rgba(245,158,11,0.6);
}
.atl-date-group { margin-bottom: 8px; }
.atl-date-label {
    font-size: 13px;
    font-weight: 700;
    color: #a1a1aa;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 12px 0 8px 56px;
    border-bottom: 1px solid rgba(255,255,255,0.04);
    margin-bottom: 4px;
}
.atl-entry {
    display: flex;
    align-items: flex-start;
    padding: 12px 0;
    transition: background 0.2s;
    border-radius: 8px;
}
.atl-entry:hover { background: rgba(255,255,255,0.03); }
.atl-time {
    width: 56px;
    flex-shrink: 0;
    text-align: right;
    font-size: 11px;
    font-weight: 600;
    color: #71717a;
    padding-top: 6px;
    padding-right: 8px;
}
.atl-connector {
    display: flex;
    flex-direction: column;
    align-items: center;
    width: 40px;
    flex-shrink: 0;
    position: relative;
}
.atl-icon {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    z-index: 2;
    flex-shrink: 0;
}
.atl-icon svg { width: 16px; height: 16px; }
.atl-line {
    width: 2px;
    flex: 1;
    min-height: 20px;
    background: linear-gradient(180deg, rgba(245,158,11,0.35) 0%, rgba(245,158,11,0.06) 100%);
    margin-top: 4px;
}
.atl-date-group:last-child .atl-entry:last-child .atl-line { display: none; }
.atl-content {
    flex: 1;
    padding: 4px 0 4px 12px;
    min-width: 0;
}
.atl-user-row {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 6px;
}
.atl-avatar {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    flex-shrink: 0;
}
.atl-info { display: flex; align-items: baseline; gap: 8px; flex-wrap: wrap; }
.atl-username {
    font-size: 14px;
    font-weight: 600;
    color: #e4e4e7;
}
.atl-ago {
    font-size: 11px;
    color: #71717a;
}
.atl-desc {
    margin-bottom: 6px;
    font-size: 13px;
    color: #a1a1aa;
}
.atl-model-link {
    color: #f59e0b;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.2s;
}
.atl-model-link:hover { color: #fbbf24; text-decoration: underline; }
.atl-action-badge {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 600;
}
.atl-detail-link {
    color: #666;
    font-size: 11px;
    text-decoration: none;
    margin-left: 12px;
    opacity: 0;
    transition: opacity 0.2s;
}
.atl-entry:hover .atl-detail-link { opacity: 1; }
.atl-detail-link:hover { color: #fbbf24; text-decoration: underline; }
.atl-changes {
    margin-top: 8px;
    padding: 8px 12px;
    background: rgba(0,0,0,0.25);
    border-radius: 8px;
    border-left: 3px solid rgba(245,158,11,0.3);
}
.atl-change-row {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 3px 0;
    font-size: 12px;
    flex-wrap: wrap;
}
.atl-change-row + .atl-change-row {
    border-top: 1px solid rgba(255,255,255,0.04);
}
.atl-field-name {
    color: #a1a1aa;
    font-weight: 600;
    min-width: 100px;
    flex-shrink: 0;
}
.atl-val {
    padding: 1px 8px;
    border-radius: 4px;
    font-size: 11px;
    font-family: monospace;
    max-width: 250px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.atl-val-old {
    background: rgba(239,68,68,0.15);
    color: #fca5a5;
    text-decoration: line-through;
}
.atl-val-new {
    background: rgba(16,185,129,0.15);
    color: #6ee7b7;
}
.atl-arrow {
    color: #71717a;
    font-size: 14px;
}
.atl-null { color: #3f3f46; font-style: italic; }
.atl-show-more-btn {
    background: none;
    border: none;
    color: #f59e0b;
    font-size: 11px;
    cursor: pointer;
    padding: 4px 0;
    font-weight: 600;
}
.atl-show-more-btn:hover { text-decoration: underline; }
.atl-more-changes { display: none; }

/* ════════════════════════════════════════════════
   Full-Width for Request Summary & Workflow Timeline
   ════════════════════════════════════════════════ */
.wo-fw-hide { display: none !important; }
.wo-fw-row {
    display: block !important;
    width: 100% !important;
    max-width: 100% !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
}
.wo-fw-value {
    width: 100% !important;
    max-width: 100% !important;
    flex: 1 1 100% !important;
    padding: 0 !important;
    margin: 0 !important;
}
.wo-fw-value > div { width: 100% !important; }
</style>

<script>
(function(){
    function forceFullWidth(){
        var targets = document.querySelectorAll('.wo-summary, .wo-timeline');
        for(var i=0; i<targets.length; i++){
            var el = targets[i];
            if(el.dataset.woFixed) continue;
            var node = el.parentElement;
            for(var d=0; d<8 && node; d++){
                var cls = node.className || '';
                if(cls.indexOf('w-1/4') !== -1){
                    node.classList.add('wo-fw-hide');
                    el.dataset.woFixed = '1';
                    break;
                }
                if(cls.indexOf('w-3/4') !== -1){
                    node.classList.add('wo-fw-value');
                }
                if(node.children.length >= 2 && (cls.indexOf('-mx-') !== -1 || cls.indexOf('flex') !== -1)){
                    var labelDiv = null;
                    var valueDiv = null;
                    for(var j=0; j<node.children.length; j++){
                        var ch = node.children[j];
                        if(ch.contains(el)){
                            valueDiv = ch;
                        } else {
                            labelDiv = ch;
                        }
                    }
                    if(labelDiv && valueDiv){
                        node.classList.add('wo-fw-row');
                        labelDiv.classList.add('wo-fw-hide');
                        valueDiv.classList.add('wo-fw-value');
                        el.dataset.woFixed = '1';
                        break;
                    }
                }
                node = node.parentElement;
            }
        }
    }
    var obs = new MutationObserver(function(){ forceFullWidth(); });
    obs.observe(document.body, {childList:true, subtree:true});
    setInterval(forceFullWidth, 800);
})();
</script>
