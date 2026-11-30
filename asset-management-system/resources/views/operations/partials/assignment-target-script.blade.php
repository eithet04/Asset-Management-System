@once
<script>
(() => {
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
    });
    const initialize = () => document.querySelectorAll('[name="assignment_type"]').forEach(updateAssignmentTarget);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
    else initialize();
})();
</script>
@endonce
