document.addEventListener("DOMContentLoaded", function () {

    const btnDangXuat =
        document.getElementById("btnDangXuat");

    const btnHuyDangXuat =
        document.getElementById("btnHuyDangXuat");

    const modalDangXuat =
        document.getElementById("modalDangXuat");

    if (
        !btnDangXuat ||
        !btnHuyDangXuat ||
        !modalDangXuat
    ) {
        return;
    }

    // Hiển thị thông báo xác nhận đăng xuất
    btnDangXuat.addEventListener("click", function () {

        modalDangXuat.classList.add("active");

        btnHuyDangXuat.focus();

    });

    // Hủy thao tác đăng xuất
    btnHuyDangXuat.addEventListener("click", function () {

        modalDangXuat.classList.remove("active");

        btnDangXuat.focus();

    });

    // Đóng khi nhấn bên ngoài hộp thoại
    modalDangXuat.addEventListener("click", function (event) {

        if (event.target === modalDangXuat) {

            modalDangXuat.classList.remove("active");

            btnDangXuat.focus();

        }

    });

    // Đóng khi nhấn phím Escape
    document.addEventListener("keydown", function (event) {

        if (
            event.key === "Escape" &&
            modalDangXuat.classList.contains("active")
        ) {

            modalDangXuat.classList.remove("active");

            btnDangXuat.focus();

        }

    });

});