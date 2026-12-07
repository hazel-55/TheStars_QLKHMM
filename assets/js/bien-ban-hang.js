document.querySelectorAll('[data-bbh-filters]').forEach((filters) => {
    const tableId = filters.dataset.bbhFilters;
    const rows = document.getElementById(tableId).rows;
    const fields = Array.from(filters.querySelectorAll('[data-bbh-field]'));
    const empty = document.querySelector('[data-bbh-empty="' + tableId + '"]');

    // Phân trang chung của nhóm (assets/js/pagination.js) nếu trang có thanh phân trang cho bảng này.
    const filterRows = document.getElementById(tableId + '-pages') && typeof phanTrangDong === 'function'
        ? phanTrangDong(tableId + '-pages', Array.from(rows))
        : null;
    const match = (row) => fields.every((field) => {
        const key = field.dataset.bbhField;
        const value = field.value.trim().toLocaleLowerCase('vi');
        const source = key === 'search' ? row.textContent : (row.dataset[key] || '');
        const normalized = source.toLocaleLowerCase('vi');
        return !value || (field.type === 'search' ? normalized.includes(value) : normalized === value);
    });

    // Lọc ngay khi gõ, hoặc bấm Tìm / Enter.
    const apply = () => {
        if (!rows.length) {
            // Bảng không có dữ liệu: giữ nguyên thông báo "chưa có hồ sơ" do server in ra.
            if (empty) empty.hidden = false;
            return;
        }
        let visible = 0;
        if (filterRows) {
            visible = filterRows(match);
        } else {
            for (const row of rows) {
                row.hidden = !match(row);
                if (!row.hidden) {
                    visible++;
                }
            }
        }
        if (empty) {
            empty.textContent = tableId === 'bbh-stock' ? 'Không có hàng hóa phù hợp.' : 'Không có biên bản phù hợp.';
            empty.hidden = visible > 0;
        }
    };

    filters.addEventListener('input', apply);
    filters.querySelector('[data-bbh-search]')?.addEventListener('click', apply);
    filters.querySelector('[data-bbh-reset]')?.addEventListener('click', () => {
        fields.forEach((field) => { field.value = ''; });
        apply();
    });
    filters.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && event.target.matches('input')) {
            event.preventDefault();
            apply();
        }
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

// Biên bản hoàn trả: chọn đơn hàng thì tự điền khách hàng và tự hiện toàn bộ hàng + số lượng của đơn.
(() => {
    const rows = document.getElementById('bbh-ht-rows');
    const don = document.getElementById('bbh-don');
    if (!rows || !don) {
        return;
    }
    const cell = (child, className) => {
        const td = document.createElement('td');
        if (className) {
            td.className = className;
        }
        td.append(...[].concat(child));
        return td;
    };
    const hidden = (name, value) => Object.assign(document.createElement('input'), { type: 'hidden', name, value });

    don.addEventListener('change', () => {
        const data = (window.BBH_DON || {})[don.value] || { khachHang: '', hang: {} };
        document.getElementById('bbh-khach').value = data.khachHang;
        const entries = Object.entries(data.hang);
        if (!entries.length) {
            const tr = document.createElement('tr');
            tr.className = 'bbh-ht-empty';
            const td = cell(don.value ? 'Đơn hàng này chưa có hàng hóa.' : 'Chọn đơn hàng để hiện danh sách hàng.', 'muted');
            td.colSpan = 3;
            tr.append(td);
            rows.replaceChildren(tr);
            return;
        }
        rows.replaceChildren(...entries.map(([ma, h], i) => {
            const tr = document.createElement('tr');
            tr.append(
                cell([hidden(`ht[${i}][bienThe]`, ma), ma]),
                cell(h.ten),
                cell([hidden(`ht[${i}][sl]`, h.daMua), `${h.daMua} ${h.donVi}`], 'num')
            );
            return tr;
        }));
    });
})();
