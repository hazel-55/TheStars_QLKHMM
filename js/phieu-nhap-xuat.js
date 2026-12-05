const formPhieu = document.querySelector('[data-pnx-draft]');

if (formPhieu) {
    const trangThai = formPhieu.querySelector('[data-pnx-status]');
    let dangLuu = Promise.resolve();

    formPhieu.elements.ghichu.addEventListener('change', () => {
        const data = new URLSearchParams(new FormData(formPhieu));
        data.set('thaotac', 'tudong');
        dangLuu = dangLuu.then(async () => {
            try {
                const response = await fetch(formPhieu.action, { method: 'POST', body: data, keepalive: true });
                trangThai.textContent = response.ok ? 'Đã lưu nháp.' : 'Chưa lưu được bản nháp.';
            } catch {
                trangThai.textContent = 'Chưa lưu được bản nháp.';
            }
        });
    });
}

document.querySelector('[data-pnx-print]')?.addEventListener('click', () => window.print());
