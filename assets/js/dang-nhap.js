document.addEventListener("DOMContentLoaded", function () {

    const matKhau =
        document.getElementById("matKhau");

    const hienMatKhau =
        document.getElementById("hienMatKhau");

    // Hiện và ẩn mật khẩu
    if (matKhau && hienMatKhau) {

        hienMatKhau.addEventListener("change", function () {

            if (this.checked) {

                matKhau.type = "text";

            } else {

                matKhau.type = "password";

            }

        });

    }

});