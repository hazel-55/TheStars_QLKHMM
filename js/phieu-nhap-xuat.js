for (const input of document.querySelectorAll('[data-pnx-quantity]')) {
    const thongBao = document.getElementById(input.getAttribute('aria-describedby'));
    input.addEventListener('input', () => {
        const soLuong = input.value;
        const hopLe = soLuong === '' || (/^[0-9]{1,10}$/.test(soLuong) && Number(soLuong) > 0 && Number(soLuong) <= 2147483647);
        input.setAttribute('aria-invalid', String(!hopLe));
        thongBao.textContent = hopLe ? '' : 'Nhập số lượng thực tế là số nguyên dương tối đa 2147483647.';
    });
}

for (const select of document.querySelectorAll('[data-pnx-stock]')) {
    const location = document.getElementById(select.dataset.pnxLocation);
    const stock = document.getElementById(select.dataset.pnxStock);
    select.addEventListener('change', () => {
        const option = select.selectedOptions[0];
        stock.textContent = option?.dataset.stock ?? '—';
        if (location) {
            location.textContent = option?.dataset.location || 'Chưa có biến thể';
        }
    });
}

document.querySelector('[data-pnx-print]')?.addEventListener('click', () => window.print());
