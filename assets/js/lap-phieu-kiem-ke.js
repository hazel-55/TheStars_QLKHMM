'use strict';

(() => {
  const form = document.querySelector('#kiemke-form');
  if (!form) return;

  const byId = id => document.getElementById(id);
  const normalize = text => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd');
  const read = value => {
    const match = value.trim().match(/^([0-9]{1,15}|[0-9]{1,3}(?: [0-9]{3}){1,4})(?:\.([0-9]{1,3}))?$/);
    return match ? BigInt(match[1].replace(/ /g, '')) * 1000n + BigInt((match[2] || '').padEnd(3, '0')) : null;
  };
  const readWhole = value => {
    const amount = read(value);
    return amount !== null && amount % 1000n === 0n && amount <= 2147483647000n ? amount : null;
  };
  const format = n => {
    const magnitude = n < 0n ? -n : n;
    const whole = String(magnitude / 1000n).replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    const fraction = String(magnitude % 1000n).padStart(3, '0').replace(/0+$/, '');
    return (n < 0n ? '−' : '') + whole + (fraction ? '.' + fraction : '');
  };

  const rows = [...form.querySelectorAll('.kk-item-row')].map(tr => {
    const fields = Object.fromEntries([...tr.querySelectorAll('[data-field]')].map(input => [input.dataset.field, input]));
    return {
      tr, fields, key: tr.dataset.key, search: normalize(tr.dataset.search),
      stock: read(tr.dataset.stock), selection: tr.querySelector('.kk-select'), files: [],
      actual: fields.soLuongThucTe, destroyed: fields.soLuongHangLoiTieuHuy,
      dialog: tr.querySelector('dialog'), file: tr.querySelector('.kk-file'),
      evidence: tr.querySelector('.kk-evidence'), evidenceButton: tr.querySelector('.kk-evidence-button'),
      explainButton: tr.querySelector('[data-open="explain"]'), missingBadge: tr.querySelector('.kk-missing'),
      fileCount: tr.querySelector('.kk-file-count'), remaining: tr.querySelector('.kk-remaining'),
      difference: tr.querySelector('.kk-difference'), summary: tr.querySelector('.kk-line-summary'),
      pendingFiles: tr.querySelector('.kk-pending-files'), pendingUrls: [],
      clearFiles: tr.querySelector('[data-clear-files]'),
    };
  });
  const search = byId('kk-search');
  const filter = byId('kk-filter');
  const paginate = phanTrangDong('kk-pagination', rows.map(row => row.tr));
  let matches = [];
  const buttons = [...form.querySelectorAll('button[type="submit"]')];
  const errorBox = byId('kk-form-error');
  const errors = new Map();
  let revealedRow = null;
  let errorId = 0;
  let validateForSend = false;
  let busy = false;
  const explanationFields = ['lyDoChenhLech', 'lyDoTieuHuy', 'hinhThucTieuHuy', 'noiDungGiaiTrinh'];

  function updateRow(row) {
    const { fields } = row;
    const readQuantity = row.actual.readOnly ? read : readWhole;
    row.a = readQuantity(row.actual.value);
    row.d = readQuantity(row.destroyed.value);
    row.checked = row.selection.checked && row.a !== null;
    const valid = row.checked && row.d !== null && row.d <= row.a && row.stock !== null;
    row.delta = valid ? row.a - row.d - row.stock : null;
    row.missingField = valid && (
      (row.delta !== 0n && !fields.lyDoChenhLech.value.trim() && 'lyDoChenhLech')
      || (row.d > 0n && !fields.lyDoTieuHuy.value.trim() && 'lyDoTieuHuy')
      || (row.d > 0n && !fields.hinhThucTieuHuy.value.trim() && 'hinhThucTieuHuy')
      || ((row.delta !== 0n || row.d > 0n) && !fields.noiDungGiaiTrinh.value.trim() && 'noiDungGiaiTrinh')
    );
    row.tr.classList.toggle('is-selected', row.selection.checked);
    row.missingBadge.hidden = !row.missingField || row.actual.readOnly;
    row.remaining.textContent = valid ? format(row.a - row.d) : '—';
    row.difference.textContent = valid ? format(row.delta) : '—';
    row.difference.classList.toggle('kk-pos', valid && row.delta > 0n);
    row.difference.classList.toggle('kk-neg', valid && row.delta < 0n);
    row.summary.textContent = 'Tồn chốt: ' + (row.stock === null ? '—' : format(row.stock)) + ' · Thực đếm: ' + (row.a === null ? '—' : format(row.a))
      + ' · Tiêu hủy: ' + (row.d === null ? '—' : format(row.d)) + ' · Chênh lệch: ' + row.difference.textContent;
  }

  function updateProgress() {
    const checked = rows.filter(row => row.checked).length;
    byId('metric-count').textContent = checked;
    byId('metric-unchecked').textContent = rows.length - checked;
    byId('metric-missing').textContent = rows.filter(row => row.missingField && !row.actual.readOnly).length;
  }

  function filteredRows() {
    const term = normalize(search.value.trim());
    return rows.filter(row => row.search.includes(term) && (
      filter.value === '' || (filter.value === 'unchecked' && !row.checked)
      || (filter.value === 'delta' && row.delta !== null && row.delta !== 0n)
      || (filter.value === 'destroyed' && row.selection.checked && row.d > 0n)
      || (filter.value === 'missing' && row.missingField && !row.actual.readOnly)
    ));
  }

  function renderPage(target = null) {
    const filtered = new Set(filteredRows());
    if (target) revealedRow = filtered.has(target) ? null : target;
    matches = rows.filter(row => filtered.has(row) || row === revealedRow);
    const matchedElements = new Set(matches.map(row => row.tr));
    const count = paginate(element => matchedElements.has(element), target?.tr);
    byId('kk-empty').hidden = count > 0;
  }

  const resetPage = () => { revealedRow = null; renderPage(); };
  search.addEventListener('input', resetPage);
  filter.addEventListener('change', resetPage);

  function showDialog(row, opener, focus) {
    row.opener = opener;
    if (!row.dialog.open) {
      const deleteButton = row.dialog.querySelector('[data-delete-explanation]');
      if (deleteButton) deleteButton.hidden = !explanationFields.some(key => row.fields[key].value.trim());
      row.snapshot = {
        fields: Object.entries(row.fields).filter(([, field]) => row.dialog.contains(field))
          .map(([key, field]) => [key, field.value]),
        files: row.files,
      };
      row.dialog.showModal();
    }
    focus?.focus();
  }

  function updateFiles(row) {
    const files = row.files;
    for (const url of row.pendingUrls) URL.revokeObjectURL(url);
    row.pendingUrls = [];
    row.fileCount.textContent = Number(row.evidence.dataset.saved) + files.length;
    row.clearFiles.hidden = files.length === 0;
    row.pendingFiles.replaceChildren(...files.map(file => {
      const li = document.createElement('li');
      if (['image/jpeg', 'image/png', 'application/pdf'].includes(file.type)) {
        const link = document.createElement('a');
        link.href = URL.createObjectURL(file);
        row.pendingUrls.push(link.href);
        link.textContent = file.name;
        link.target = '_blank';
        link.rel = 'noopener';
        li.append(link);
      } else {
        li.textContent = file.name;
      }
      return li;
    }));
  }

  for (const row of rows) {
    const refresh = (changedField = null) => {
      updateRow(row);
      updateProgress();
      refreshErrors(row, changedField);
    };
    row.selection.addEventListener('change', () => refresh(row.selection));
    const normalChoice = row.tr.querySelector('[data-condition-normal]');
    const condition = row.fields.tinhTrangHangHoa;
    normalChoice?.addEventListener('change', () => {
      condition.value = normalChoice.checked ? 'Bình thường' : '';
      condition.dispatchEvent(new Event('input', { bubbles: true }));
    });
    condition.addEventListener('input', () => {
      if (normalChoice) normalChoice.checked = condition.value.trim() === 'Bình thường';
    });
    row.tr.addEventListener('input', event => {
      if (event.target.matches('[data-field]') && !row.dialog.contains(event.target) && !event.target.readOnly) {
        row.selection.checked = true;
        refresh(event.target);
      }
    });
    row.file?.addEventListener('change', () => {
      row.files = [...row.file.files];
      updateFiles(row);
    });
    row.clearFiles?.addEventListener('click', () => {
      row.files = [];
      row.file.value = '';
      updateFiles(row);
      row.file.focus();
    });
    row.evidenceButton.addEventListener('click', () => showDialog(row, row.evidenceButton, row.file ?? row.evidence.querySelector('a')));
    row.explainButton.addEventListener('click', () => showDialog(row, row.explainButton, row.fields.lyDoChenhLech));
    const finishDialog = confirm => {
      if (!row.snapshot) return;
      const { fields, files } = row.snapshot;
      const filesChanged = row.files !== files;
      if (confirm) {
        if ((filesChanged && row.files.length) || fields.some(([key, value]) =>
          key !== 'loaiMinhChung' && row.fields[key].value !== value && row.fields[key].value.trim())) {
          row.selection.checked = true;
        }
        if (filesChanged) removeError(row.file);
        for (const [key, before] of fields) {
          if (row.fields[key].value !== before && errors.get(row.fields[key])?.server
              && !rowProblems(row, validateForSend).has(row.fields[key])) removeError(row.fields[key]);
        }
      } else {
        for (const [key, value] of fields) row.fields[key].value = value;
        row.files = files;
      }
      row.snapshot = null;
      if (row.file) {
        row.file.value = '';
        updateFiles(row);
      }
      row.dialog.close();
      refresh();
      row.opener?.focus();
    };
    row.dialog.querySelector('[data-close]').addEventListener('click', () => finishDialog(false));
    row.dialog.querySelector('[data-cancel]')?.addEventListener('click', () => finishDialog(false));
    row.dialog.querySelector('[data-confirm]')?.addEventListener('click', () => finishDialog(true));
    row.dialog.querySelector('[data-delete-explanation]')?.addEventListener('click', () => {
      if (!window.confirm('Xóa giải trình của dòng ' + row.key + '? Thay đổi sẽ được ghi khi bạn lưu phiếu.')) return;
      finishDialog(false);
      for (const key of explanationFields) row.fields[key].value = '';
      refresh();
    });
    row.dialog.addEventListener('cancel', event => {
      event.preventDefault();
      finishDialog(false);
    });
    for (const input of [row.actual, row.destroyed]) {
      const initialValue = readWhole(input.value);
      if (initialValue !== null) input.value = format(initialValue);
      input.addEventListener('blur', () => {
        const value = readWhole(input.value);
        if (!input.readOnly && value !== null) input.value = format(value);
      });
    }
    const focusNextCount = event => {
      if (event.key !== 'Enter' || event.isComposing) return;
      event.preventDefault();
      if (row.actual.readOnly) return;
      const index = matches.indexOf(row);
      const next = index >= 0 ? matches[index + 1] : null;
      if (next) {
        renderPage(next);
        next.actual.focus();
        next.actual.select();
      }
    };
    row.actual.addEventListener('keydown', focusNextCount);
    normalChoice?.addEventListener('keydown', focusNextCount);
    updateRow(row);
  }

  function goToError(row, field) {
    if (row) renderPage(row);
    if (row?.dialog.contains(field)) {
      row.tr.scrollIntoView({ block: 'center', inline: 'nearest' });
      showDialog(row, field === row.file ? row.evidenceButton : row.explainButton, field);
      field.scrollIntoView({ block: 'nearest' });
    } else {
      field.scrollIntoView({ block: 'center', inline: 'nearest' });
      field.focus({ preventScroll: true });
    }
  }

  function updateErrorBox() {
    if (errorBox) errorBox.hidden = !errors.size;
  }

  function removeError(field) {
    const entry = errors.get(field);
    if (!entry) return;
    entry.note?.remove();
    entry.item.remove();
    if (field) {
      field.removeAttribute('aria-invalid');
      field.removeAttribute('aria-describedby');
    }
    errors.delete(field);
    updateErrorBox();
  }

  function showError(message, row = null, field = null, server = false) {
    removeError(field);
    const item = document.createElement('li');
    let note;
    if (field) {
      note = document.createElement('span');
      note.className = 'kk-field-error';
      note.id = 'kk-field-error-' + ++errorId;
      note.textContent = message;
      field.after(note);
      field.setAttribute('aria-invalid', 'true');
      field.setAttribute('aria-describedby', note.id);
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = (row ? row.key + ' · ' : '') + message;
      button.addEventListener('click', () => goToError(row, field));
      item.append(button);
    } else item.textContent = message;
    errorBox.querySelector('ul').append(item);
    errors.set(field, { item, note, server });
    updateErrorBox();
  }

  function rowProblems(row, send) {
    const issues = new Map();
    if (!row.selection.checked) return issues;
    const { fields, actual, destroyed, a, d, delta } = row;
    if (a === null && (send || actual.value.trim())) {
      issues.set(actual, actual.value.trim() ? 'Nhập số thực đếm nguyên từ 0 đến 2.147.483.647.' : 'Nhập số lượng thực đếm.');
    }
    if (d === null) issues.set(destroyed, 'Nhập số tiêu hủy nguyên từ 0 đến 2.147.483.647.');
    else if (d > 0n && (a === null || d > a)) issues.set(destroyed, 'Số tiêu hủy không được vượt số thực đếm.');
    if (!send) return issues;
    if (!fields.tinhTrangHangHoa.value.trim()) issues.set(fields.tinhTrangHangHoa, 'Nhập tình trạng hàng hóa.');
    if (delta === null) return issues;
    if (delta !== 0n && !fields.lyDoChenhLech.value.trim()) issues.set(fields.lyDoChenhLech, 'Nhập lý do chênh lệch.');
    if (d > 0n && !fields.lyDoTieuHuy.value.trim()) issues.set(fields.lyDoTieuHuy, 'Nhập lý do tiêu hủy.');
    if (d > 0n && !fields.hinhThucTieuHuy.value.trim()) issues.set(fields.hinhThucTieuHuy, 'Nhập hình thức tiêu hủy.');
    if ((delta !== 0n || d > 0n) && !fields.noiDungGiaiTrinh.value.trim()) {
      issues.set(fields.noiDungGiaiTrinh, 'Nhập nội dung giải trình.');
    }
    return issues;
  }

  const explanation = form.elements.giaiTrinhTongThe;
  const needsExplanation = () => rows.some(row => row.delta !== null && (row.delta !== 0n || row.d > 0n));
  function refreshErrors(row, changedField = null) {
    const issues = rowProblems(row, validateForSend);
    for (const field of [...Object.values(row.fields), row.file, row.selection]) {
      const entry = errors.get(field);
      if (!field || !entry) continue;
      const problem = issues.get(field);
      if (problem && !entry.server) {
        entry.note.textContent = problem;
        entry.item.firstChild.textContent = row.key + ' · ' + problem;
      } else if (!problem && (!entry.server || !row.selection.checked || field === changedField)) {
        removeError(field);
      }
    }
    if (explanation.value.trim() || !needsExplanation()) removeError(explanation);
  }

  form.addEventListener('input', event => {
    if (event.target === explanation || event.target === form.elements.ghiChu) {
      if (event.target === explanation && !event.target.value.trim()) return;
      removeError(event.target);
    }
  });

  const rowsByKey = new Map(rows.map(row => [row.key, row]));

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (busy || !event.submitter) return;
    const send = event.submitter.value === 'gui';
    const selected = rows.filter(row => row.selection.checked);
    validateForSend = send;
    for (const field of errors.keys()) removeError(field);
    if (send && !selected.length) return showError('Chọn ít nhất một mặt hàng để gửi duyệt.');
    for (const row of selected) {
      for (const [field, message] of rowProblems(row, send)) showError(message, row, field);
    }
    if (send && needsExplanation() && !explanation.value.trim()) {
      showError('Nhập biên bản giải trình tổng thể.', null, explanation);
    }
    if (errors.size) return;

    const data = new FormData(form);
    data.set('hanhDong', event.submitter.value);
    const items = Object.create(null);
    let fileCount = 0;
    let fileBytes = 0;
    for (const row of selected) {
      const files = row.files;
      fileCount += files.length;
      if (fileCount > Number(form.dataset.fileCount)) {
        return showError('Mỗi lần lưu tối đa ' + form.dataset.fileCount + ' tệp. Hãy lưu nháp với ít tệp hơn rồi mở lại để thêm tiếp.', row, row.file);
      }
      items[row.key] = Object.fromEntries(Object.entries(row.fields).map(([key, field]) => [key, field.value]));
      Object.assign(items[row.key], { selected: 1, phienBanTonLucChot: row.tr.dataset.version,
        tonLucHienThi: row.tr.dataset.stock, fileCount: files.length });
      for (const file of files) {
        if (!file.size || file.size > Number(form.dataset.fileLimit)) {
          return showError(row.key + ' · Tệp ' + file.name + ' trống hoặc vượt giới hạn '
            + (Number(form.dataset.fileLimit) / 1048576) + ' MB/tệp.', row, row.file);
        }
        fileBytes += file.size;
        data.append('evidence[' + row.key + '][]', file);
      }
    }
    const packed = JSON.stringify(items);
    const postLimit = Number(form.dataset.postLimit);
    if (postLimit > 0 && fileBytes + new TextEncoder().encode(packed).length >= postLimit) {
      return showError('Phiếu và tệp đính kèm vượt giới hạn tải lên. Hãy lưu nháp với ít tệp hơn, rồi mở lại để thêm tiếp.');
    }
    if (send && !window.confirm('Gửi phiếu tới Ban giám đốc? Sau khi gửi sẽ không thể sửa phiếu.')) return;
    data.set('itemsJson', packed);
    data.set('rowCount', String(selected.length));

    busy = true;
    for (const button of buttons) button.disabled = true;
    try {
      const request = new Request(window.location.href, {
        method: 'POST', body: data, headers: { 'X-Kiem-Ke-Form': '1' },
      });
      if (postLimit > 0 && (await request.clone().blob()).size > postLimit) {
        return showError('Phiếu và tệp đính kèm vượt giới hạn tải lên. Hãy lưu nháp với ít tệp hơn, rồi mở lại để thêm tiếp.');
      }
      const response = await fetch(request);
      if (response.redirected) throw new Error('Phiên đăng nhập đã hết hoặc thay đổi. Hãy đăng nhập lại ở tab khác rồi thử lại.');
      if (response.status === 413) throw new Error('Phiếu và tệp đính kèm vượt giới hạn tải lên.');
      if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('Máy chủ chưa xác nhận lưu phiếu.');
      const result = await response.json();
      if (response.ok && result.redirect) {
        window.location.assign(result.redirect);
        return;
      }
      const message = result.error || 'Không thể lưu phiếu kiểm kê.';
      const row = rowsByKey.get(result.sku);
      const field = row
        ? (result.field === 'file' ? row.file : result.field === 'selection' ? row.selection : row.fields[result.field])
        : (!result.sku && ['giaiTrinhTongThe', 'ghiChu'].includes(result.field) ? form.elements[result.field] : null);
      showError(message, row, field, true);
    } catch (error) {
      showError(error.message + ' Dữ liệu và tệp vẫn còn trên trang này.');
    } finally {
      busy = false;
      for (const button of buttons) button.disabled = false;
    }
  });

  renderPage();
  updateProgress();
  for (const button of buttons) button.disabled = false;
})();
