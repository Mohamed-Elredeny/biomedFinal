<!DOCTYPE html>
<html lang="{{ $locale = \Laravel\Nova\Nova::resolveUserLocale(request()) }}"
    dir="{{ \Laravel\Nova\Nova::rtlEnabled() ? 'rtl' : 'ltr' }}" class="h-full font-sans antialiased">

<head>
    <meta name="theme-color" content="#0a0a0a">
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width" />
    <meta name="locale" content="{{ $locale }}" />
    <meta name="robots" content="noindex">

    @include('nova::partials.meta')

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Styles -->
    <link rel="stylesheet" href="{{ mix('app.css', 'vendor/nova') }}">
    <link rel="stylesheet" href="/css/nova-custom.css?v={{ filemtime(public_path('css/nova-custom.css')) }}">

    @if ($styles = \Laravel\Nova\Nova::availableStyles(request()))
        <!-- Tool Styles -->
        @foreach ($styles as $asset)
            <link rel="stylesheet" href="{!! $asset->url() !!}">
        @endforeach
    @endif

    <script>
        if (localStorage.novaTheme === 'light') {
            document.documentElement.classList.remove('dark')
            document.documentElement.style.colorScheme = 'light'
            document.querySelector('meta[name="theme-color"]').content = '#f0f2f5'
        } else {
            document.documentElement.classList.add('dark')
            document.documentElement.style.colorScheme = 'dark'
            document.querySelector('meta[name="theme-color"]').content = '#0a0a0a'
        }
    </script>

    <style>
        button[dusk="create-and-add-another-button"] {
            display: none !important;
        }
    </style>
</head>

<body class="min-w-site text-sm font-medium min-h-full text-gray-500 dark:text-gray-400 bg-gray-100 dark:bg-gray-900">
    @inertia

    <!-- Scripts -->
    <script src="{{ mix('manifest.js', 'vendor/nova') }}"></script>
    <script src="{{ mix('vendor.js', 'vendor/nova') }}"></script>
    <script src="{{ mix('app.js', 'vendor/nova') }}"></script>

    <!-- Build Nova Instance -->
    <script>
        const config = @json(\Laravel\Nova\Nova::jsonVariables(request()));
        window.Nova = createNovaApp(config)
        Nova.countdown()
    </script>

    @if ($scripts = \Laravel\Nova\Nova::availableScripts(request()))
        <!-- Tool Scripts -->
        @foreach ($scripts as $asset)
            <script src="{!! $asset->url() !!}"></script>
        @endforeach
    @endif

    <!-- Brand name override -->
    <script>
            (function () {
                var brand = @json(config('app.name'));
                function fix() {
                    document.querySelectorAll('*').forEach(function (el) {
                        if (el.childNodes.length === 1 && el.childNodes[0].nodeType === 3) {
                            if (el.childNodes[0].nodeValue && el.childNodes[0].nodeValue.trim() === 'Laravel Nova') {
                                el.childNodes[0].nodeValue = brand;
                            }
                        }
                    });
                }
                fix();
                new MutationObserver(fix).observe(document.documentElement, { childList: true, subtree: true });
            })();
    </script>

    <!-- Start Nova -->
    <script defer>
        Nova.liftOff()
    </script>

    <!-- Dashboard Cards: Show 3 rows initially, reveal 3 more on each click -->
    <script>
    (function() {
        var ROWS_PER_BATCH = 3;
        var applied = false;

        function getCardSpan(card) {
            var cls = card.className || '';
            if (cls.indexOf('col-span-12') !== -1) return 12;
            if (cls.indexOf('col-span-9') !== -1) return 9;
            if (cls.indexOf('col-span-8') !== -1) return 8;
            if (cls.indexOf('col-span-6') !== -1) return 6;
            if (cls.indexOf('col-span-4') !== -1) return 4;
            return 3;
        }

        function buildRowMap(cards) {
            var rows = [];
            var colsUsed = 0;
            var currentRow = [];
            for (var i = 0; i < cards.length; i++) {
                var span = getCardSpan(cards[i]);
                if (colsUsed + span > 12 && currentRow.length > 0) {
                    rows.push(currentRow);
                    currentRow = [];
                    colsUsed = 0;
                }
                currentRow.push(cards[i]);
                colsUsed += span;
            }
            if (currentRow.length > 0) rows.push(currentRow);
            return rows;
        }

        function applyShowMore() {
            var dashboard = document.querySelector('[dusk^="dashboard-"]');
            if (!dashboard) { applied = false; return; }

            var grid = dashboard.querySelector('.grid.md\\:grid-cols-12');
            if (!grid) return;

            var cards = Array.from(grid.children).filter(function(c) {
                return c.id !== 'dashboard-show-more-btn';
            });
            if (cards.length === 0) return;
            if (applied && grid.dataset.showMoreApplied) return;
            grid.dataset.showMoreApplied = 'true';
            applied = true;

            var rows = buildRowMap(cards);
            if (rows.length <= ROWS_PER_BATCH) return;

            var visibleRows = ROWS_PER_BATCH;

            function updateVisibility() {
                for (var r = 0; r < rows.length; r++) {
                    for (var c = 0; c < rows[r].length; c++) {
                        rows[r][c].style.display = r < visibleRows ? '' : 'none';
                    }
                }
                updateButton();
            }

            // Remove old button
            var oldBtn = document.getElementById('dashboard-show-more-btn');
            if (oldBtn) oldBtn.remove();

            var btn = document.createElement('button');
            btn.id = 'dashboard-show-more-btn';
            btn.type = 'button';
            grid.parentNode.insertBefore(btn, grid.nextSibling);

            function updateButton() {
                var hiddenRows = rows.length - visibleRows;
                if (hiddenRows <= 0) {
                    btn.innerHTML = '<span>Show Less</span><span class="arrow">&#9650;</span>';
                    btn.onclick = function() {
                        visibleRows = ROWS_PER_BATCH;
                        updateVisibility();
                        grid.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    };
                } else {
                    var nextBatch = Math.min(ROWS_PER_BATCH, hiddenRows);
                    btn.innerHTML = '<span>Show ' + nextBatch + ' More Row' + (nextBatch > 1 ? 's' : '') + '</span><span class="arrow">&#9660;</span>';
                    btn.className = '';
                    btn.onclick = function() {
                        visibleRows += ROWS_PER_BATCH;
                        if (visibleRows > rows.length) visibleRows = rows.length;
                        updateVisibility();
                    };
                }
            }

            updateVisibility();
        }

        var observer = new MutationObserver(function() {
            setTimeout(applyShowMore, 500);
        });
        observer.observe(document.body, { childList: true, subtree: true });
        setTimeout(applyShowMore, 1000);
        document.addEventListener('inertia:navigate', function() {
            applied = false;
            setTimeout(applyShowMore, 800);
        });
    })();
    </script>

    <!-- Custom Action Buttons Handler -->
    <script>
        window.NovaAction = {
            run: function(btn) {
                const actionName = btn.getAttribute('data-action');
                const modelId = btn.getAttribute('data-id');
                
                if (!actionName || !modelId) return;

                // Find the action button in the Nova action dropdown and click it
                const actionButtons = document.querySelectorAll('[data-action]');
                for (let button of actionButtons) {
                    if (button.getAttribute('data-action') === actionName) {
                        button.click();
                        return;
                    }
                }

                // If not found in DOM, try triggering via event
                const resourceId = modelId;
                Nova.$emit('action-runner', {
                    resourceId: resourceId,
                    uriKey: actionName
                });
            }
        };

        // Also handle old class-based buttons
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.action-btn');
            if (btn && btn.hasAttribute('data-action')) {
                window.NovaAction.run(btn);
            }
        });
    </script>

    <!-- Password Toggle (Eye Icon) — RTL + LTR -->
    <script>
        (function() {
            function addPasswordToggle() {
                var inputs = document.querySelectorAll('input[type="password"], input.pwd-visible');
                inputs.forEach(function(input) {
                    if (input.parentElement.querySelector('.pwd-toggle')) return;
                    var wrapper = input.parentElement;
                    wrapper.style.position = 'relative';

                    var isRtl = document.documentElement.dir === 'rtl';

                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'pwd-toggle';
                    btn.setAttribute('tabindex', '-1');
                    btn.style.cssText = 'position:absolute;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;padding:6px;color:#71717a;z-index:10;line-height:0;'
                        + (isRtl ? 'left:10px;right:auto;' : 'right:10px;left:auto;');

                    var eyeOpen = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>';
                    var eyeClosed = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>';

                    btn.innerHTML = eyeOpen;
                    var showing = false;

                    btn.addEventListener('click', function(e) {
                        e.preventDefault();
                        showing = !showing;
                        input.type = showing ? 'text' : 'password';
                        btn.innerHTML = showing ? eyeClosed : eyeOpen;
                        btn.style.color = showing ? '#f59e0b' : '#71717a';
                        if (showing) input.classList.add('pwd-visible');
                        else input.classList.remove('pwd-visible');
                        input.focus();
                    });

                    wrapper.appendChild(btn);

                    // Add padding so text doesn't overlap the icon
                    if (isRtl) {
                        input.style.paddingLeft = '40px';
                    } else {
                        input.style.paddingRight = '40px';
                    }
                });
            }
            addPasswordToggle();
            new MutationObserver(function() { setTimeout(addPasswordToggle, 100); })
                .observe(document.body, { childList: true, subtree: true });
        })();
    </script>
</body>

</html>
