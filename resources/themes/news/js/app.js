import '../../base/js/analytics.js';
import '../../base/js/push.js';

// Mobile menu: a button with [data-menu-toggle] shows/hides the [data-menu] nav.
document.querySelectorAll('[data-menu-toggle]').forEach((button) => {
    const menu = document.getElementById(button.getAttribute('aria-controls')) || document.querySelector('[data-menu]');

    if (!menu) {
        return;
    }

    button.addEventListener('click', () => {
        const open = menu.classList.toggle('hidden') === false;
        button.setAttribute('aria-expanded', String(open));
    });
});

// "Copy link" buttons: [data-copy-url="https://..."].
document.querySelectorAll('[data-copy-url]').forEach((button) => {
    button.addEventListener('click', async () => {
        const label = button.textContent;

        try {
            await navigator.clipboard.writeText(button.dataset.copyUrl);
            button.textContent = 'Copied!';
        } catch {
            button.textContent = 'Copy failed';
        }

        setTimeout(() => { button.textContent = label; }, 2000);
    });
});
