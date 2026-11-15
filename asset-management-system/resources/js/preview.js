/**
 * PREVIEW: the "Preview" switch (bottom right) for the floating sidebar, smooth motion and the glass look.
 * The look is applied before the page paints by a small script in the layout head;
 * this file only handles the switches and the fading of success messages.
 * Remove this file (and its import in app.js) once a look is decided.
 */

const root = document.documentElement;
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

function setPageTransitions(enabled) {
    let style = document.getElementById('axora-page-transitions');
    if (enabled && !style && !reducedMotion.matches) {
        style = document.createElement('style');
        style.id = 'axora-page-transitions';
        style.textContent = '@view-transition { navigation: auto; }';
        document.head.appendChild(style);
    }
    if (!enabled) style?.remove();
}

document.querySelectorAll('[data-preview-option]').forEach((input) => {
    const name = input.dataset.previewOption;
    input.checked = root.dataset[name] === input.dataset.on;

    input.addEventListener('change', () => {
        const value = input.checked ? input.dataset.on : input.dataset.off;
        try {
            localStorage.setItem(input.dataset.key, value);
        } catch {
            // Without storage the choice lasts until the next page.
        }
        if (input.checked) root.dataset[name] = value;
        else delete root.dataset[name];
        if (name === 'motion') setPageTransitions(input.checked);
    });
});

const previewSwitch = document.querySelector('[data-preview-switch]');
document.addEventListener('click', (event) => {
    if (previewSwitch?.open && !previewSwitch.contains(event.target)) previewSwitch.open = false;
});

/* With smooth motion on, success messages fade away after a few seconds (not while hovered or focused). */
document.querySelectorAll('.ui-alert.ui-tone-success').forEach((alert) => {
    let timer;
    const leave = () => {
        if (root.dataset.motion !== 'smooth' || reducedMotion.matches) return;
        alert.classList.add('is-leaving');
        alert.addEventListener('transitionend', () => alert.remove(), { once: true });
    };
    const start = () => { timer = window.setTimeout(leave, 6000); };
    const stop = () => window.clearTimeout(timer);

    alert.addEventListener('mouseenter', stop);
    alert.addEventListener('mouseleave', start);
    alert.addEventListener('focusin', stop);
    alert.addEventListener('focusout', start);
    start();
});
