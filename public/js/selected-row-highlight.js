(function () {
    'use strict';

    var isDark = function () {
        return document.documentElement.classList.contains('dark');
    };

    function sync() {
        var rows = document.querySelectorAll('tbody tr');
        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            var cb = row.querySelector('input');
            if (!cb) continue;

            var tds = row.querySelectorAll('td');
            // Try both .checked property and the HTML attribute
            var isChecked = cb.checked || cb.hasAttribute('checked') || cb.getAttribute('aria-checked') === 'true';

            // DEBUG: log first time
            if (!window.__selRowDebug) {
                window.__selRowDebug = true;
                console.log('[row-highlight] found input:', cb.tagName, cb.type, 'checked:', cb.checked, 'attr:', cb.hasAttribute('checked'));
            }

            if (isChecked) {
                var dark = isDark();
                for (var j = 0; j < tds.length; j++) {
                    tds[j].style.setProperty('background-color',
                        dark ? 'rgba(245,158,11,0.18)' : 'rgba(30,58,95,0.18)', 'important');
                    if (dark) {
                        tds[j].style.setProperty('color', '#fef3c7', 'important');
                    }
                    tds[j].style.setProperty('font-weight', '600', 'important');
                    if (j === 0) {
                        tds[j].style.setProperty('box-shadow',
                            dark ? 'inset 4px 0 0 #f59e0b' : 'inset 4px 0 0 #1e3a5f', 'important');
                    }
                }
            } else {
                for (var k = 0; k < tds.length; k++) {
                    tds[k].style.removeProperty('background-color');
                    tds[k].style.removeProperty('color');
                    tds[k].style.removeProperty('font-weight');
                    tds[k].style.removeProperty('box-shadow');
                }
            }
        }
    }

    document.addEventListener('change', function () { setTimeout(sync, 10); }, true);
    document.addEventListener('click', function () { setTimeout(sync, 50); }, true);

    var observer = new MutationObserver(function () { sync(); });

    function start() {
        sync();
        observer.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['checked']
        });
        setInterval(sync, 400);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();
