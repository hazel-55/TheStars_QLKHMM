'use strict';

for (const filters of document.querySelectorAll('[data-bbh-filters]')) {
    const id = filters.dataset.bbhFilters;
    const body = document.getElementById(id);
    const empty = document.querySelector('[data-bbh-empty="' + id + '"]');
    const fields = Array.from(filters.querySelectorAll('[data-bbh-field]'));
    const filterRows = phanTrangDong(id + '-pages', Array.from(body.rows));

    function applyFilters() {
        const count = filterRows(row => fields.every(field => {
            const value = field.value.trim().toLocaleLowerCase('vi');
            if (!value) return true;
            const key = field.dataset.bbhField;
            if (key === 'search') return row.textContent.toLocaleLowerCase('vi').includes(value);
            const actual = (row.dataset[key] || '').toLocaleLowerCase('vi');
            return key === 'vitri' ? actual.includes(value) : actual === value;
        }));
        empty.hidden = count > 0;
    }

    filters.addEventListener('input', applyFilters);
    applyFilters();
}
