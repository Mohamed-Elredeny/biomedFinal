/**
 * Reports Center — in-app Nova Inertia page (no build step required).
 *
 * Nova's Inertia resolver auto-applies the real Nova Layout (sidebar + navbar)
 * to any page registered via Nova.inertia(), so this page renders fully inside
 * the genuine Nova chrome. The page itself embeds the filter panel served at
 * /reports/center via an iframe, reusing that view as-is.
 *
 * Registered from NovaServiceProvider with:
 *   Nova::script('reports-center', public_path('js/reports-center.js'));
 */
(function () {
    function reportsCenterPage() {
        var Vue = window.Vue;

        return {
            name: 'ReportsCenter',
            props: {
                // Passed from the Inertia route: inertia('ReportsCenter', ['embedUrl' => ...]).
                embedUrl: { type: String, default: '/reports/center' },
            },
            render: function () {
                return Vue.h(
                    'div',
                    { class: 'reports-center-page', style: 'width:100%;' },
                    [
                        Vue.h('iframe', {
                            src: this.embedUrl,
                            title: 'Reports Center',
                            style:
                                'width:100%; height: calc(100vh - 110px); ' +
                                'border:0; display:block; background:transparent; border-radius:12px;',
                        }),
                    ]
                );
            },
        };
    }

    if (typeof Nova !== 'undefined' && typeof Nova.booting === 'function') {
        Nova.booting(function () {
            Nova.inertia('ReportsCenter', reportsCenterPage());
        });
    }
})();
