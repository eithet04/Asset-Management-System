@once
<script>
(() => {
    function updateAssetChoices() {
        const dialog = document.getElementById('assign-asset');
        if (!dialog) return;
        const search = dialog.querySelector('[data-asset-search]');
        const term = search.value.trim().toLocaleLowerCase();
        const choices = dialog.querySelectorAll('[data-asset-option]');
        const selectedList = dialog.querySelector('[data-asset-selected-list]');
        const selectedItems = selectedList.querySelector('ul');
        selectedItems.replaceChildren();
        let visible = 0;
        let selected = 0;
        choices.forEach((choice) => {
            const matches = choice.textContent.toLocaleLowerCase().includes(term);
            choice.hidden = !matches;
            choice.style.display = matches ? 'block' : 'none';
            if (matches) visible++;
            if (choice.querySelector('input[type="checkbox"]').checked) {
                selected++;
                const item = document.createElement('li');
                item.textContent = choice.textContent.trim();
                selectedItems.append(item);
            }
        });
        dialog.querySelector('[data-asset-no-results]').hidden = visible !== 0 || choices.length === 0;
        dialog.querySelector('[data-asset-selected-count]').textContent = `${selected} asset${selected === 1 ? '' : 's'} selected`;
        selectedList.hidden = selected === 0;
    }
    function updateAssignmentTarget(field) {
        const type = field.value.toLowerCase();
        field.form?.querySelectorAll('[data-assignment-target]').forEach((group) => {
            const active = group.dataset.assignmentTarget === type;
            group.hidden = !active;
            group.querySelectorAll('select').forEach((input) => {
                input.disabled = !active;
                input.required = active;
                if (!active) input.value = '';
            });
        });
    }
    document.addEventListener('change', (event) => {
        if (event.target.name === 'assignment_type') updateAssignmentTarget(event.target);
        if (event.target.matches('#assign-asset [name="asset_ids[]"]')) updateAssetChoices();
    });
    document.addEventListener('input', (event) => {
        if (event.target.matches('#assign-asset [data-asset-search]')) updateAssetChoices();
    });
    const initialize = () => {
        document.querySelectorAll('[name="assignment_type"]').forEach(updateAssignmentTarget);
        updateAssetChoices();
    };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();
</script>
@endonce
