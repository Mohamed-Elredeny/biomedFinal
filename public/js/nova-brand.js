// Replace "Laravel Nova" brand text in navbar with system name
// Uses MutationObserver to handle Vue SPA re-renders
(function () {
                var BRAND = 'MOI \u2013 Forensic Lab';

                function replaceBrand() {
                                var walker = document.createTreeWalker(
                                                document.body,
                                                NodeFilter.SHOW_TEXT,
                                                null,
                                                false
                                );
                                var node;
                                while ((node = walker.nextNode())) {
                                                if (node.nodeValue && node.nodeValue.trim() === 'Laravel Nova') {
                                                                node.nodeValue = BRAND;
                                                }
                                }
                }

                // Run immediately and after a short delay
                replaceBrand();
                setTimeout(replaceBrand, 300);
                setTimeout(replaceBrand, 1000);

                // Keep watching for Vue re-renders
                var observer = new MutationObserver(function (mutations) {
                                for (var m = 0; m < mutations.length; m++) {
                                                var added = mutations[m].addedNodes;
                                                for (var i = 0; i < added.length; i++) {
                                                                if (added[i].nodeType === 1) { // Element node
                                                                                replaceBrand();
                                                                                break;
                                                                }
                                                }
                                }
                });

                observer.observe(document.body, {
                                childList: true,
                                subtree: true
                });
})();
