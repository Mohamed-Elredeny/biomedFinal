// Workflow Timeline Action Buttons
window._woTrigger = function(uriKey) {
    // Find the Nova action dropdown trigger (three dots button)
    var trigger = document.querySelector('[dusk$="-control-selector"]');
    if (!trigger) return;

    // Open the dropdown
    trigger.click();

    // Poll for the action menu item to appear
    var attempts = 0;
    var interval = setInterval(function() {
        attempts++;
        var el = document.querySelector('[data-action-id="' + uriKey + '"]');
        if (el) {
            clearInterval(interval);
            el.click();
            return;
        }
        if (attempts >= 25) {
            clearInterval(interval);
            document.body.click(); // close dropdown
        }
    }, 120);
};
