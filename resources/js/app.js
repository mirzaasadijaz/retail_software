import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// Loading state: disable and mark the pressed button while a form is submitting,
// which also prevents a double click from recording a stock movement twice.
document.addEventListener('submit', (event) => {
    const button = event.submitter;

    if (event.defaultPrevented || !button) {
        return;
    }

    // Wait a tick so the button's own name/value is still part of the request.
    setTimeout(() => {
        button.setAttribute('aria-busy', 'true');
        button.disabled = true;
    });
});

// Coming back with the browser's Back button restores the page as it was left.
window.addEventListener('pageshow', () => {
    document.querySelectorAll('button[aria-busy="true"]').forEach((button) => {
        button.removeAttribute('aria-busy');
        button.disabled = false;
    });
});
