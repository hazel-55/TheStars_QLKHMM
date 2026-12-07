document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // TÌM KIẾM DANH MỤC
    // =====================================

    const timKiem =
        document.getElementById("timKiemDanhMuc");

    const danhSach =
        document.getElementById("danhSachDanhMuc");

    // Chuẩn hóa chuỗi tìm kiếm
    function chuanHoa(chuoi) {

        return chuoi
            .normalize("NFD")
            .replace(/[\u0300-\u036f]/g, "")
            .replace(/đ/g, "d")
            .replace(/Đ/g, "D")
            .toLowerCase()
            .trim();

    }

    if (timKiem && danhSach) {
        const locLoaiDanhMuc = document.getElementById("locLoaiDanhMuc");
        const khongCoDanhMucPhuHop = document.getElementById("khongCoDanhMucPhuHop");
        const rows = Array.from(danhSach.rows).filter(row => row.cells.length > 1);
        const locDong = phanTrangDong("dm-pagination", rows);

        function capNhatDanhSach() {

            const tuKhoa = chuanHoa(timKiem.value);
            const loaiDanhMuc = locLoaiDanhMuc.value;

            const soDongPhuHop = locDong(function (row) {

                const ma = row.cells[0]?.textContent || "";

                const ten = row.cells[1]?.textContent || "";

                const noiDung = chuanHoa(
                    ma + " " + ten
                );

                return noiDung.includes(tuKhoa)
                    && (!loaiDanhMuc || row.dataset.loaiDanhMuc === loaiDanhMuc);

            });

            if (khongCoDanhMucPhuHop) {
                khongCoDanhMucPhuHop.hidden = soDongPhuHop > 0;
            }
        }

        timKiem.addEventListener("input", capNhatDanhSach);
        locLoaiDanhMuc.addEventListener("change", capNhatDanhSach);
        capNhatDanhSach();

    }

    // =====================================
    // XÁC NHẬN XÓA DANH MỤC
    // =====================================

    const danhSachFormXoa =
        document.querySelectorAll(".form-xoa");

    danhSachFormXoa.forEach(function (form) {

        form.addEventListener("submit", function (event) {

            const tenDanhMuc =
                form.dataset.ten || "danh mục này";

            const xacNhan = confirm(
                'Bạn có chắc chắn muốn xóa "' +
                tenDanhMuc +
                '" không?'
            );

            if (!xacNhan) {

                event.preventDefault();

                return;

            }

            const button = form.querySelector("button");

            if (button) {

                button.disabled = true;

                button.textContent = "Đang xóa...";

            }

        });

    });

    // =====================================
    // KIỂM TRA BIỂU MẪU
    // =====================================

    const form =
        document.getElementById("formDanhMuc");

    const btnLuu =
        document.getElementById("btnLuuDanhMuc");

    if (form && btnLuu) {

        form.addEventListener("submit", function (event) {

            const danhSachInput =
                form.querySelectorAll("[required]");

            for (const input of danhSachInput) {

                if (input.value.trim() === "") {

                    event.preventDefault();

                    alert(
                        "Vui lòng nhập đầy đủ thông tin."
                    );

                    input.focus();

                    return;

                }

            }

            const sucChua =
                document.getElementById("SucChua");

            if (sucChua) {

                const giaTri = Number(sucChua.value);

                if (
                    !Number.isFinite(giaTri) ||
                    giaTri <= 0
                ) {

                    event.preventDefault();

                    alert(
                        "Sức chứa phải lớn hơn 0."
                    );

                    sucChua.focus();

                    return;

                }

            }

            // Ngăn gửi biểu mẫu nhiều lần
            btnLuu.disabled = true;

            btnLuu.textContent = "Đang lưu...";

        });

    }

    // Khôi phục nút khi quay lại trang

    window.addEventListener("pageshow", function () {

        if (btnLuu) {

            btnLuu.disabled = false;

            btnLuu.textContent = "Lưu";

        }

        danhSachFormXoa.forEach(function (form) {

            const button = form.querySelector("button");

            if (button) {

                button.disabled = false;

                button.textContent = "Xóa";

            }

        });

    });

});
