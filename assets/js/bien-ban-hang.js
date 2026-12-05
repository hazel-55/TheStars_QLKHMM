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

// Biên bản hoàn trả: thêm / xóa dòng hàng, hiện tên hàng khi chọn mã.
(() => {
    const rows = document.getElementById('bbh-ht-rows');
    const template = document.getElementById('bbh-ht-template');
    if (!rows || !template) {
        return;
    }
    const names = window.BBH_TEN_HANG || {};
    let next = Number(rows.dataset.next || rows.rows.length);

    const don = document.getElementById('bbh-don');
    // Tên hàng lấy theo đơn đang chọn (cùng biến thể ở đơn khác có số lượng đã mua khác).
    const tenHang = (ma) => {
        const hangDon = ((window.BBH_DON || {})[don?.value] || {}).hang || {};
        if (!ma || hangDon[ma]) {
            return hangDon[ma] || '';
        }
        return don?.value ? (names[ma] ? names[ma] + ' — ' : '') + 'không có trong đơn này' : (names[ma] || '');
    };
    const capNhatTen = (input) => {
        const label = input.parentElement.querySelector('.bbh-ht-name');
        if (label) {
            label.textContent = tenHang(input.value.trim());
        }
    };
    rows.addEventListener('input', (event) => {
        if (event.target.matches('input[list]')) {
            capNhatTen(event.target);
        }
    });
    rows.addEventListener('click', (event) => {
        if (event.target.matches('[data-bbh-ht-remove]')) {
            event.target.closest('tr').remove();
            if (!rows.rows.length) {
                document.getElementById('bbh-ht-add').click();
            }
        }
    });
    // Chọn đơn hàng: tự điền khách hàng và chỉ gợi ý hàng có trong đơn.
    const list = document.getElementById('bbh-thanhpham');
    don?.addEventListener('change', () => {
        const data = (window.BBH_DON || {})[don.value] || { khachHang: '', hang: {} };
        document.getElementById('bbh-khach').value = data.khachHang;
        list.replaceChildren(...Object.entries(data.hang).map(([ma, ten]) => {
            const option = document.createElement('option');
            option.value = ma;
            option.textContent = ten;
            return option;
        }));
        rows.querySelectorAll('input[list]').forEach(capNhatTen);
    });

    document.getElementById('bbh-ht-add').addEventListener('click', () => {
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', String(next++)));
        rows.lastElementChild.querySelector('input').focus();
    });
})();
