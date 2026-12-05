/* UC Lập yêu cầu chuyển kho
 * - Kho nhập chỉ được chọn kho CÙNG LOẠI với kho xuất và khác kho xuất.
 * - Bảng chọn hàng chỉ lấy hàng đang có tồn trong kho xuất (tìm kiếm + phân trang phía server).
 * - Tồn kho xuất = soLuongTon (không dùng soLuongGiuCho).
 */
const body = document.querySelector('#lines'),
    source = document.querySelector('#source'),
    destination = document.querySelector('#destination');

let serial = 0;

function make(tag, text, cls) {
    const el = document.createElement(tag);
    if (text !== undefined && text !== null) el.textContent = text;
    if (cls) el.className = cls;
    return el;
}

const fmt = n => Number(n ?? 0).toLocaleString('vi-VN', { maximumFractionDigits: 3 });
const variantText = p => [p.mauSac, p.kichThuoc].filter(Boolean).join(' / ') || '—';

/* ---------- Ràng buộc kho xuất / kho nhập ---------- */
function syncDestination() {
    if (!source || !destination) return;
    const src = source.selectedOptions[0];
    const loai = src?.dataset.loai ?? '';
    let firstValid = null;

    for (const opt of destination.options) {
        if (!opt.value) continue;
        const ok = opt.value !== source.value && opt.dataset.loai === loai;
        opt.disabled = !ok;
        opt.hidden = !ok;
        if (ok && !firstValid) firstValid = opt;
    }

    const cur = destination.selectedOptions[0];
    if (!CK.readonly && (!cur || !cur.value || cur.disabled)) {
        destination.value = firstValid ? firstValid.value : '';
    }

    const name = document.querySelector('#srcName');
    if (name) name.textContent = src ? src.textContent.trim() : '';
}

/* ---------- Bảng hàng đã chọn ---------- */
function selectedIds() {
    return body ? [...body.querySelectorAll('input[data-role=id]')].map(x => x.value) : [];
}

function refresh() {
    if (!body) return;

    for (const row of body.rows) {
        const qty = row.querySelector('input[type=number]');
        if (!qty) continue;
        const available = Number(row.dataset.available ?? 0);
        // Số lượng luôn là số nguyên (CSDL dùng kiểu INT).
        qty.min = '1';
        qty.step = '1';

        let error = '';
        if (!CK.readonly) {
            const value = Number(qty.value);
            if (available <= 0) {
                error = 'Số lượng chuyển không hợp lệ: hàng này không còn trong kho xuất.';
            } else if (qty.value !== '') {
                if (value <= 0) error = 'Số lượng chuyển không hợp lệ: phải lớn hơn 0.';
                else if (!Number.isInteger(value)) error = 'Số lượng chuyển không hợp lệ: phải nhập số nguyên.';
                else if (value > available) error = 'Số lượng chuyển không hợp lệ: vượt tồn kho xuất (còn ' + fmt(available) + ').';
            }
            qty.max = String(available);
            qty.setCustomValidity(error);
        }
        row.classList.toggle('over', !CK.readonly && error !== '');
    }

    const count = body.rows.length;
    const summary = document.querySelector('#summary');
    if (summary) summary.textContent = count;

    const hint = document.querySelector('#emptyHint');
    if (hint) {
        hint.textContent = count
            ? count + ' dòng hàng'
            : (CK.readonly ? 'Phiếu không có dòng hàng.' : 'Chưa chọn hàng — tìm và bấm “+ Chọn” ở bảng phía trên.');
    }

    markPicked();
}

function addLine(p, focus = false) {
    if (!body) return;
    if (selectedIds().includes(p.maBienThe)) return;
    if (body.rows.length >= 100) {
        alert('Mỗi phiếu tối đa 100 dòng hàng.');
        return;
    }

    const n = serial++,
        tr = make('tr');
    tr.dataset.available = p.available ?? 0;
    tr.dataset.unit = p.donViTinh ?? '';

    const idCell = make('td', p.maBienThe, 'code'),
        hid = make('input');
    hid.type = 'hidden';
    hid.name = `rows[${n}][maBienThe]`;
    hid.value = p.maBienThe;
    hid.dataset.role = 'id';
    hid.disabled = CK.readonly;
    idCell.append(hid);

    const nameCell = make('td');
    nameCell.append(make('div', p.tenHangHoa ?? '', 'name'));
    if (p.maHang) nameCell.append(make('small', p.maHang, 'muted'));

    tr.append(
        idCell,
        nameCell,
        make('td', variantText(p)),
        make('td', p.donViTinh || '—'),
        make('td', fmt(p.available), 'num available')
    );

    const qt = make('td'),
        qty = make('input');
    qty.type = 'number';
    qty.name = `rows[${n}][soLuongChuyen]`;
    qty.required = true;
    qty.value = p.soLuongChuyen ?? '';
    qty.disabled = CK.readonly;
    qty.placeholder = 'SL';
    qty.setAttribute('aria-label', 'Số lượng chuyển ' + p.maBienThe);
    qty.oninput = refresh;
    qt.append(qty);

    const nt = make('td'),
        note = make('input');
    note.name = `rows[${n}][ghiChu]`;
    note.value = p.ghiChu ?? '';
    note.maxLength = 255;
    note.placeholder = 'Ghi chú';
    note.disabled = CK.readonly;
    note.setAttribute('aria-label', 'Ghi chú ' + p.maBienThe);
    nt.append(note);

    const dt = make('td');
    if (!CK.readonly) {
        const del = make('button', '×', 'remove');
        del.type = 'button';
        del.title = 'Bỏ dòng này';
        del.setAttribute('aria-label', 'Xóa dòng ' + p.maBienThe);
        del.onclick = () => {
            tr.remove();
            refresh();
        };
        dt.append(del);
    }

    tr.append(qt, nt, dt);
    body.append(tr);
    refresh();
    if (focus) qty.focus();
}

/* ---------- Bảng chọn hàng trong kho xuất ---------- */
const picker = {
    body: document.querySelector('#pickBody'),
    search: document.querySelector('#pickSearch'),
    info: document.querySelector('#pickInfo'),
    pageLabel: document.querySelector('#pickPage'),
    prev: document.querySelector('#pickPrev'),
    next: document.querySelector('#pickNext'),
    page: 1,
    pageSize: 10,
    total: 0,
    items: [],
    seq: 0,
    timer: null
};

function pickMessage(text) {
    picker.body.replaceChildren();
    const tr = make('tr'),
        td = make('td', text, 'empty');
    td.colSpan = 6;
    tr.append(td);
    picker.body.append(tr);
}

function markPicked() {
    if (!picker.body) return;
    const ids = new Set(selectedIds());
    for (const tr of picker.body.rows) {
        const btn = tr.querySelector('button');
        if (!btn) continue;
        const picked = ids.has(tr.dataset.id);
        btn.disabled = picked;
        btn.textContent = picked ? '✓ Đã chọn' : '+ Chọn';
        tr.classList.toggle('picked', picked);
    }
}

function renderPicker() {
    picker.body.replaceChildren();
    if (!picker.items.length) {
        pickMessage(picker.search.value.trim()
            ? 'Không tìm thấy hàng phù hợp trong kho xuất.'
            : 'Kho xuất hiện không có hàng tồn.');
    }

    for (const p of picker.items) {
        const tr = make('tr');
        tr.dataset.id = p.maBienThe;

        const nameCell = make('td');
        nameCell.append(make('div', p.tenHangHoa, 'name'), make('small', p.maHang, 'muted'));

        const btnCell = make('td'),
            btn = make('button', '+ Chọn', 'pick');
        btn.type = 'button';
        btn.onclick = e => {
            e.stopPropagation();
            addLine(p, true);
        };
        btnCell.append(btn);

        tr.append(
            make('td', p.maBienThe, 'code'),
            nameCell,
            make('td', variantText(p)),
            make('td', p.donViTinh || '—'),
            make('td', fmt(p.available), 'num available'),
            btnCell
        );
        tr.onclick = () => addLine(p, true);
        picker.body.append(tr);
    }

    const pages = Math.max(1, Math.ceil(picker.total / picker.pageSize));
    picker.pageLabel.textContent = `Trang ${picker.page} / ${pages}`;
    picker.prev.disabled = picker.page <= 1;
    picker.next.disabled = picker.page >= pages;
    picker.info.textContent = `${picker.total.toLocaleString('vi-VN')} biến thể có tồn`;
    markPicked();
}

async function loadPicker(page = 1) {
    if (!picker.body || !source?.value) return;
    const seq = ++picker.seq;
    picker.page = page;
    picker.info.textContent = 'Đang tải…';

    const params = new URLSearchParams({
        maKho: source.value,
        q: picker.search.value.trim(),
        page,
        pageSize: picker.pageSize
    });

    try {
        const res = await fetch(CK.api + '?' + params, { credentials: 'same-origin' });
        const data = await res.json();
        if (seq !== picker.seq) return; // bỏ kết quả của lần gõ cũ
        if (!res.ok) throw new Error(data.error || 'Lỗi tải dữ liệu');
        picker.items = data.items;
        picker.total = data.total;
        picker.page = data.page;
        renderPicker();
    } catch (err) {
        if (seq !== picker.seq) return;
        picker.items = [];
        picker.total = 0;
        pickMessage(err.message || 'Không tải được danh sách hàng.');
        picker.info.textContent = '';
    }
}

/* ---------- Khởi tạo ---------- */
if (body) {
    syncDestination();
    for (const r of CK.rows) addLine(r);
    refresh();

    if (source && !CK.readonly) {
        let lastSource = source.value;
        source.addEventListener('change', () => {
            if (body.rows.length && !confirm(
                'Đổi kho xuất sẽ xóa ' + body.rows.length + ' dòng hàng đã chọn (hàng thuộc kho cũ). Tiếp tục?'
            )) {
                source.value = lastSource;
                return;
            }
            lastSource = source.value;
            body.replaceChildren();
            syncDestination();
            if (picker.search) picker.search.value = '';
            refresh();
            loadPicker(1);
        });
    }

    if (picker.body) {
        picker.search.addEventListener('input', () => {
            clearTimeout(picker.timer);
            picker.timer = setTimeout(() => loadPicker(1), 300);
        });
        picker.search.addEventListener('keydown', e => {
            if (e.key === 'Enter') {
                e.preventDefault(); // không submit form khi nhấn Enter trong ô tìm
                clearTimeout(picker.timer);
                loadPicker(1);
            }
        });
        picker.prev.onclick = () => loadPicker(picker.page - 1);
        picker.next.onclick = () => loadPicker(picker.page + 1);
        loadPicker(1);
    }

    // Enter trong ô số lượng / ghi chú không được submit form (tránh bấm nhầm Hủy phiếu).
    document.querySelector('#requestForm')?.addEventListener('keydown', e => {
        if (e.key === 'Enter' && e.target.matches('input')) e.preventDefault();
    });

    document.querySelector('#requestForm')?.addEventListener('submit', e => {
        if (e.submitter?.value === 'cancel') {
            if (!confirm('Hủy phiếu nháp này? Phiếu sẽ được giữ lại với trạng thái Đã hủy.')) {
                e.preventDefault();
            }
            return;
        }

        const srcOpt = source.selectedOptions[0],
            dstOpt = destination.selectedOptions[0];
        let message = '';

        if (!destination.value) {
            message = 'Chọn kho nhập cùng loại với kho xuất.';
        } else if (source.value === destination.value) {
            message = 'Kho xuất và kho nhập phải khác nhau.';
        } else if (srcOpt?.dataset.loai !== dstOpt?.dataset.loai) {
            message = 'Kho xuất và kho nhập phải cùng loại kho.';
        } else if (body.rows.length === 0) {
            message = 'Hãy chọn ít nhất một hàng hóa từ kho xuất.';
        }

        if (message) {
            e.preventDefault();
            alert(message);
            return;
        }

        if (e.submitter?.value === 'send' &&
            !confirm('Gửi phê duyệt? Sau khi gửi, bạn không thể sửa hoặc hủy phiếu.')) {
            e.preventDefault();
        }
    });
}

// Tìm kiếm yêu cầu chuyển kho
const historyBody = document.querySelector('#history');
if (historyBody) {
    const filterHistory = phanTrangDong('ck-pagination', Array.from(historyBody.rows));
    document.querySelector('#search').addEventListener('input', event => {
        const query = event.target.value.toLocaleLowerCase('vi').trim();
        const visible = filterHistory(row => row.textContent.toLocaleLowerCase('vi').includes(query));
        document.querySelector('#noResults').hidden = visible > 0 || !query;
    });
}

if (body && document.getElementById('ck-items-pages')) {
    phanTrangDong('ck-items-pages', Array.from(body.rows));
}
