/**
 * PREVIEW: the "Preview" switch (bottom right) for the floating sidebar, smooth motion and the glass look.
 * The look is applied before the page paints by a small script in the layout head;
 * this file only handles the switches and the fading of success messages.
 * Remove this file (and its import in app.js) once a look is decided.
 */

const root = document.documentElement;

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
    });
});

const previewSwitch = document.querySelector('[data-preview-switch]');
document.addEventListener('click', (event) => {
    if (previewSwitch?.open && !previewSwitch.contains(event.target)) previewSwitch.open = false;
});
