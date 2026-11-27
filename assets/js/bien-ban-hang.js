document.querySelectorAll('[data-bbh-filters]').forEach((filters) => {
    const tableId = filters.dataset.bbhFilters;
    const rows = document.getElementById(tableId).rows;
    const fields = Array.from(filters.querySelectorAll('[data-bbh-field]'));
    const empty = document.querySelector('[data-bbh-empty="' + tableId + '"]');

    filters.addEventListener('input', () => {
        let visible = 0;
        for (const row of rows) {
            row.hidden = !fields.every((field) => {
                const key = field.dataset.bbhField;
                const value = field.value.trim().toLocaleLowerCase('vi');
                const source = key === 'search' ? row.textContent : (row.dataset[key] || '');
                const normalized = source.toLocaleLowerCase('vi');
                return !value || (field.type === 'search' ? normalized.includes(value) : normalized === value);
            });
            if (!row.hidden) {
                visible++;
            }
        }
        empty.hidden = visible > 0;
    });
});

document.getElementById('bbh-form')?.addEventListener('submit', (event) => {
    const action = event.submitter?.value;
    if (action === 'cancel' && !window.confirm('Hủy bản nháp này?')) {
        event.preventDefault();
        return;
    }
    if (action === 'send' && !window.confirm('Gửi biên bản để xử lý?')) {
        event.preventDefault();
    }
});

document.querySelectorAll('#bbh-stock tr').forEach((row) => {
    const checkbox = row.querySelector('input[type="checkbox"]');
    const fields = row.querySelectorAll('input:not([type="checkbox"]), select');
    const update = () => fields.forEach((field) => { field.disabled = !checkbox.checked; });
    checkbox.addEventListener('change', update);
    update();
});
