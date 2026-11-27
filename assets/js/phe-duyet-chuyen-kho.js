const approveTransferForm = document.getElementById('pdck-approve');

if (approveTransferForm) {
    approveTransferForm.addEventListener('submit', (event) => {
        if (!window.confirm('Xác nhận phê duyệt phiếu yêu cầu chuyển kho này?')) {
            event.preventDefault();
        }
    });
}
