'use strict';

function phanTrangDong(id, rows, hienDong = (row, visible) => { row.hidden = !visible; }) {
    const nav = document.getElementById(id);
    const pageSize = Number(nav.dataset.pageSize);
    rows.forEach(row => { row.dataset.paginationRow = ''; });
    let filtered = rows;
    let page = 1;

    function render(focusPage = false) {
        const total = Math.max(1, Math.ceil(filtered.length / pageSize));
        const offset = (page - 1) * pageSize;
        const visible = new Set(filtered.slice(offset, offset + pageSize));
        rows.forEach(row => hienDong(row, visible.has(row)));
        nav.replaceChildren();
        nav.hidden = total <= 1;
        if (total <= 1) return;

        function button(label, text, target, className = '') {
            const control = document.createElement('button');
            control.type = 'button';
            control.className = className;
            control.textContent = text;
            control.setAttribute('aria-label', label);
            control.addEventListener('click', () => {
                page = target;
                render(true);
            });
            return control;
        }

        if (page > 1) nav.append(button('Trang trước', '‹', page - 1, 'common-pagination-prev'));
        const pages = document.createElement('div');
        pages.className = 'common-pagination-pages';
        let previous = 0;
        const numbers = new Set([1, Math.max(1, page - 1), page, Math.min(total, page + 1), total]);
        for (const number of numbers) {
            if (number > previous + 1) {
                const gap = document.createElement('span');
                gap.textContent = '…';
                gap.setAttribute('aria-hidden', 'true');
                pages.append(gap);
            }
            const control = button('Trang ' + number, String(number), number);
            if (number === page) control.setAttribute('aria-current', 'page');
            pages.append(control);
            previous = number;
        }
        nav.append(pages);
        if (page < total) nav.append(button('Trang sau', '›', page + 1, 'common-pagination-next'));
        if (focusPage) nav.querySelector('[aria-current="page"]').focus({ preventScroll: true });
    }

    render();
    return (predicate, targetRow = null) => {
        filtered = rows.filter(predicate);
        const targetIndex = targetRow ? filtered.indexOf(targetRow) : -1;
        page = targetIndex < 0 ? 1 : Math.floor(targetIndex / pageSize) + 1;
        render();
        return filtered.length;
    };
}

for (const nav of document.querySelectorAll('[data-page-rows]')) {
    phanTrangDong(nav.id, Array.from(document.querySelectorAll(nav.dataset.pageRows)));
}
