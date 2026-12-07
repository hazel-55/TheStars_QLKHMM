for (const input of document.querySelectorAll('[data-pnx-quantity]')) {
    const thongBao = document.getElementById(input.getAttribute('aria-describedby'));
    input.addEventListener('input', () => {
        const soLuong = input.value;
        const hopLe = soLuong === '' || (/^[0-9]{1,10}$/.test(soLuong) && Number(soLuong) > 0 && Number(soLuong) <= 2147483647);
        input.setAttribute('aria-invalid', String(!hopLe));
        thongBao.textContent = hopLe ? '' : 'Nhập số lượng thực tế là số nguyên dương tối đa 2147483647.';
    });
}

document.querySelector('[data-pnx-print]')?.addEventListener('click', () => window.print());
