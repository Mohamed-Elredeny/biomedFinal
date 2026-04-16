/**
 * V1-021: Dashboard Auto-Refresh
 * Automatically refreshes Nova dashboard metric cards every 60 seconds.
 * Only activates when the user is on a dashboard page.
 */
(function () {
                'use strict';

                var REFRESH_INTERVAL = 60000; // 60 seconds
                var refreshTimer = null;

                function isDashboardPage() {
                                return window.location.pathname.indexOf('/dashboards/') !== -1
                                                || window.location.pathname === '/nova'
                                                || window.location.pathname === '/nova/';
                }

                function refreshMetricCards() {
                                if (!isDashboardPage()) return;

                                // Find all Nova metric card refresh buttons and click them
                                var refreshButtons = document.querySelectorAll(
                                                '[dusk="metric-refresh-button"], button[aria-label="Refresh"]'
                                );

                                if (refreshButtons.length > 0) {
                                                refreshButtons.forEach(function (btn) {
                                                                btn.click();
                                                });
                                                return;
                                }

                                // Fallback: trigger Nova's Inertia reload for the current page
                                if (window.Nova && window.Nova.visit) {
                                                window.Nova.visit(window.location.pathname, {
                                                                preserveState: true,
                                                                preserveScroll: true,
                                                });
                                } else if (window.Inertia && window.Inertia.reload) {
                                                window.Inertia.reload({ preserveScroll: true, preserveState: true });
                                }
                }

                function startAutoRefresh() {
                                stopAutoRefresh();
                                if (isDashboardPage()) {
                                                refreshTimer = setInterval(refreshMetricCards, REFRESH_INTERVAL);
                                }
                }

                function stopAutoRefresh() {
                                if (refreshTimer) {
                                                clearInterval(refreshTimer);
                                                refreshTimer = null;
                                }
                }

                // Listen for Nova page navigation events
                document.addEventListener('inertia:navigate', function () {
                                setTimeout(function () {
                                                if (isDashboardPage()) {
                                                                startAutoRefresh();
                                                } else {
                                                                stopAutoRefresh();
                                                }
                                }, 500);
                });

                // Also listen for popstate (browser back/forward)
                window.addEventListener('popstate', function () {
                                setTimeout(function () {
                                                if (isDashboardPage()) {
                                                                startAutoRefresh();
                                                } else {
                                                                stopAutoRefresh();
                                                }
                                }, 500);
                });

                // Initial start if on dashboard
                if (document.readyState === 'loading') {
                                document.addEventListener('DOMContentLoaded', function () {
                                                if (isDashboardPage()) startAutoRefresh();
                                });
                } else {
                                if (isDashboardPage()) startAutoRefresh();
                }
})();
