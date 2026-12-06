import './shell';

const headlineSpotlight = document.querySelector('[data-headline-spotlight]');
headlineSpotlight?.addEventListener('pointermove', (event) => {
    const bounds = headlineSpotlight.getBoundingClientRect();
    headlineSpotlight.style.setProperty('--headline-x', `${event.clientX - bounds.left}px`);
    headlineSpotlight.style.setProperty('--headline-y', `${event.clientY - bounds.top}px`);
    headlineSpotlight.setAttribute('data-spotlight-active', '');
});
headlineSpotlight?.addEventListener('pointerleave', () => {
    headlineSpotlight.removeAttribute('data-spotlight-active');
    headlineSpotlight.style.removeProperty('--headline-x');
    headlineSpotlight.style.removeProperty('--headline-y');
});

const authIconLights = document.querySelector('[data-auth-icon-lights]');
const authEffectPreview = document.querySelector('[data-auth-effect-preview]');

if (authIconLights && authEffectPreview) {
    const choices = authEffectPreview.querySelectorAll('[data-effect-choice]');
    choices.forEach((choice) => {
        choice.addEventListener('click', () => {
            authIconLights.dataset.effect = choice.dataset.effectChoice;
            choices.forEach((option) => option.setAttribute('aria-pressed', String(option === choice)));
        });
    });
}

authIconLights?.querySelectorAll('button').forEach((button) => {
    const resetPress = () => button.classList.remove('is-pressing');

    function setEffectPosition(event) {
        const bounds = button.getBoundingClientRect();
        const x = event.clientX - bounds.left;
        const y = event.clientY - bounds.top;
        button.style.setProperty('--effect-x', `${x}px`);
        button.style.setProperty('--effect-y', `${y}px`);
        if (authIconLights.dataset.effect === 'magnet') {
            button.style.setProperty('--magnet-x', `${(x - bounds.width / 2) * 0.22}px`);
            button.style.setProperty('--magnet-y', `${(y - bounds.height / 2) * 0.22}px`);
        }
    }

    button.addEventListener('pointermove', (event) => {
        if (['spotlight', 'magnet'].includes(authIconLights.dataset.effect)) setEffectPosition(event);
    });
    button.addEventListener('click', (event) => {
        if (authIconLights.dataset.effect === 'ripple' && event.detail > 0) setEffectPosition(event);
        resetPress();
        void button.offsetWidth;
        button.classList.add('is-pressing');
    });
    function resetEffect() {
        resetPress();
        button.style.removeProperty('--effect-x');
        button.style.removeProperty('--effect-y');
        button.style.removeProperty('--magnet-x');
        button.style.removeProperty('--magnet-y');
    }

    button.addEventListener('pointerleave', resetEffect);
    button.addEventListener('blur', resetEffect);
    button.addEventListener('animationend', (event) => {
        if (event.animationName !== 'auth-icon-draw') resetPress();
    });
});

document.addEventListener('focusin', async (event) => {
    if (!event.target.matches('[data-brand-search]')) return;
    const picker = event.target.closest('[data-brand-picker]');
    const select = picker?.querySelector('[data-brand-select]');
    if (!select || !picker.dataset.brandOptionsUrl) return;
    try {
        const response = await fetch(picker.dataset.brandOptionsUrl, { headers: { Accept: 'application/json' } });
        if (!response.ok) return;
        const current = select.value;
        const previous = select.selectedOptions[0];
        const brands = await response.json();
        select.replaceChildren(new Option('No brand', ''));
        brands.forEach(brand => select.add(new Option(brand.name, brand.id)));
        if (current && !brands.some(brand => String(brand.id) === current) && previous) select.add(new Option(previous.text, current));
        select.value = current;
        if (event.target.value.trim()) event.target.dispatchEvent(new Event('input', { bubbles: true }));
    } catch { /* Keep the already loaded options if the refresh fails. */ }
});

document.addEventListener('input', (event) => {
    if (!event.target.matches('[data-brand-search]')) return;
    const picker = event.target.closest('[data-brand-picker]');
    const term = event.target.value.trim().toLocaleLowerCase();
    const select = picker?.querySelector('[data-brand-select]');
    if (!select) return;
    for (const option of select.options) {
        option.hidden = Boolean(option.value) && !option.text.toLocaleLowerCase().includes(term);
    }
    const exact = [...select.options].find(option => option.value && !option.disabled && option.text.toLocaleLowerCase() === term);
    select.value = exact?.value || '';
    event.target.setCustomValidity(term && !exact ? 'Choose a matching brand from the list, or clear the search.' : '');
    const add = picker.querySelector('[data-brand-add]');
    if (add) {
        add.textContent = term && ![...select.options].some(option => option.value && option.text.toLocaleLowerCase() === term)
            ? `Add new brand: ${event.target.value.trim()}` : 'Add a new brand';
        add.href = `${add.dataset.brandAddUrl}?name=${encodeURIComponent(event.target.value.trim())}#add-brand`;
    }
});

document.addEventListener('change', (event) => {
    if (!event.target.matches('[data-brand-select]')) return;
    const search = event.target.closest('[data-brand-picker]')?.querySelector('[data-brand-search]');
    if (!search) return;
    search.value = event.target.selectedOptions[0]?.value ? event.target.selectedOptions[0].text : '';
    search.setCustomValidity('');
});

// Old admin "Add / edit asset" modal. Its page was merged into /operations/assets in Phase 3
// (commit f5d215c). Kept until the merge is approved, so a revert still works; then delete it.
const searchInput = document.querySelector('#asset-search');
const statusFilter = document.querySelector('#status-filter');
const tableBody = document.querySelector('#asset-table-body');
const emptyState = document.querySelector('#empty-state');
const visibleCount = document.querySelector('#visible-count');
const totalCount = document.querySelector('#total-count');
const modal = document.querySelector('#asset-modal');
const assetForm = document.querySelector('#asset-form');
const themeToggle = document.querySelector('[data-theme-toggle]');

if (themeToggle) {
    const themeStorageKey = 'axora-theme';
    const savedTheme = localStorage.getItem(themeStorageKey);
    const activeTheme = savedTheme === 'dark' ? 'dark' : 'light';

    function setTheme(theme) {
        const isDark = theme === 'dark';

        document.documentElement.dataset.theme = theme;
        themeToggle.setAttribute('aria-label', `Switch to ${isDark ? 'light' : 'dark'} mode`);
        themeToggle.setAttribute('aria-pressed', String(isDark));
        themeToggle.title = `Switch to ${isDark ? 'light' : 'dark'} mode`;
    }

    setTheme(activeTheme);
    themeToggle.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';

        localStorage.setItem(themeStorageKey, nextTheme);
        setTheme(nextTheme);
    });
}

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const passwordInput = document.getElementById(button.getAttribute('aria-controls'));
        const isVisible = passwordInput.type === 'text';

        passwordInput.type = isVisible ? 'password' : 'text';
        button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
        button.setAttribute('aria-pressed', String(!isVisible));
        button.querySelector('[data-eye-open]').hidden = !isVisible;
        button.querySelector('[data-eye-closed]').hidden = isVisible;
    });
});

function filterAssets() {
    if (!tableBody) return;

    const query = searchInput.value.trim().toLowerCase();
    const status = statusFilter.value;
    let visible = 0;

    tableBody.querySelectorAll('tr').forEach((row) => {
        const matchesQuery = row.textContent.toLowerCase().includes(query);
        const matchesStatus = !status || row.dataset.status === status;
        const isVisible = matchesQuery && matchesStatus;
        row.hidden = !isVisible;
        visible += Number(isVisible);
    });

    visibleCount.textContent = String(visible);
    emptyState.hidden = visible !== 0;
}

function closeModal() {
    modal.hidden = true;
}

function openAssetEditor(button) {
    const editing = Boolean(button);
    const method = assetForm.elements.namedItem('_method');
    const assetId = assetForm.elements.namedItem('asset_id');

    document.querySelector('[data-asset-form-success]')?.setAttribute('hidden', '');
    assetForm.querySelectorAll('option[data-edit-option]').forEach((option) => option.remove());
    assetForm.reset();
    assetForm.action = editing
        ? modal.dataset.updateUrl.replace('__ASSET__', button.dataset.id)
        : assetForm.dataset.createUrl;
    method.disabled = !editing;
    assetId.value = editing ? button.dataset.id : '';
    document.querySelector('#modal-title').textContent = editing ? 'Update asset details' : 'Add a new asset';
    document.querySelector('[data-modal-description]').textContent = editing
        ? 'Update the asset information below. To change its status, use the Status & condition section.'
        : 'Enter the details below to add an item to your registry.';
    document.querySelector('[data-submit-label]').textContent = editing ? 'Save changes' : 'Add asset';
    document.querySelector('[data-status-note]').hidden = !editing;
    document.querySelector('[data-status-field]').hidden = editing;

    if (editing) {
        ['category', 'location'].forEach((fieldName) => {
            const id = button.dataset[`${fieldName}Id`];
            const select = assetForm.elements.namedItem(`${fieldName}_id`);
            if (id && !select.querySelector(`option[value="${CSS.escape(id)}"]`)) {
                const option = new Option(
                    `${button.dataset[`${fieldName}Name`]}${button.dataset[`${fieldName}Active`] === 'true' ? '' : ' (inactive)'}`,
                    id,
                    true,
                    true,
                );
                option.dataset.editOption = 'true';
                select.add(option);
            }
        });
        Object.entries(button.dataset).forEach(([key, value]) => {
            const fieldName = key.replace(/[A-Z]/g, (letter) => `_${letter.toLowerCase()}`);
            const field = assetForm.elements.namedItem(fieldName);
            if (field && key !== 'id') field.value = value;
        });
        assetForm.elements.namedItem('_method').disabled = false;
    } else {
        document.querySelector('[data-status-field]').hidden = false;
    }

    modal.hidden = false;
    assetForm.querySelector('input[name="name"]')?.focus();
}

if (assetForm && !assetForm.elements.namedItem('_method').disabled) {
    const assetId = assetForm.elements.namedItem('asset_id').value;
    assetForm.action = modal.dataset.updateUrl.replace('__ASSET__', assetId);
    document.querySelector('[data-status-field]').hidden = true;
    document.querySelector('#modal-title').textContent = 'Update asset details';
    document.querySelector('[data-modal-description]').textContent =
        'Update the asset information below. To change its status, use the Status & condition section.';
    document.querySelector('[data-submit-label]').textContent = 'Save changes';
    document.querySelector('[data-status-note]').hidden = false;
}

searchInput?.addEventListener('input', filterAssets);
statusFilter?.addEventListener('change', filterAssets);

document.querySelectorAll('[data-open-modal]').forEach((button) => {
    button.addEventListener('click', () => {
        openAssetEditor();
    });
});

document.querySelectorAll('[data-edit-asset]').forEach((button) => {
    button.addEventListener('click', () => openAssetEditor(button));
});

document.querySelectorAll('[data-close-modal]').forEach((button) => button.addEventListener('click', closeModal));

modal?.addEventListener('click', (event) => {
    if (event.target === modal) closeModal();
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && modal && !modal.hidden) closeModal();
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault();
        (document.querySelector('[data-global-search]') ?? searchInput)?.focus();
    }
});
