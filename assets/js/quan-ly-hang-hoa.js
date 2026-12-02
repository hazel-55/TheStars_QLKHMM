"use strict";

document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("hanghoa-form");
    const nutLuu = document.getElementById("hanghoa-save");
    const nutHuy = document.getElementById("hanghoa-cancel");
    const formXoa = document.getElementById("hanghoa-delete-form");

    if (form && nutLuu && nutHuy) {
        const noiDungNutLuu = nutLuu.textContent;
        const tenHang = document.getElementById("TenHang");
        const donViTinh = document.getElementById("DonViTinh");

        function layDuLieuForm() {
            return JSON.stringify(Array.from(new FormData(form).entries()));
        }

        const duLieuBanDau = layDuLieuForm();

        function kiemTraDuLieu() {
            tenHang.setCustomValidity("");
            donViTinh.setCustomValidity("");

            if (tenHang.value.trim() === "") {
                tenHang.setCustomValidity("Vui lòng nhập tên hàng hóa.");
            }

            if (donViTinh.value.trim() === "") {
                donViTinh.setCustomValidity("Vui lòng nhập đơn vị tính.");
            }
        }

        tenHang.addEventListener("input", kiemTraDuLieu);
        donViTinh.addEventListener("input", kiemTraDuLieu);

        form.addEventListener("submit", function (event) {
            kiemTraDuLieu();

            if (!form.reportValidity()) {
                event.preventDefault();
                return;
            }

            nutLuu.disabled = true;
            nutLuu.textContent = "Đang lưu...";
            form.setAttribute("aria-busy", "true");
        });

        nutHuy.addEventListener("click", function (event) {
            const daThayDoi = layDuLieuForm() !== duLieuBanDau;

            if (
                daThayDoi &&
                !window.confirm("Bạn muốn hủy các thay đổi chưa lưu?")
            ) {
                event.preventDefault();
            }
        });

        window.addEventListener("pageshow", function () {
            nutLuu.disabled = false;
            nutLuu.textContent = noiDungNutLuu;
            form.removeAttribute("aria-busy");
        });
    }

    if (formXoa) {
        const nutXoa = formXoa.querySelector("button[type='submit']");

        formXoa.addEventListener("submit", function () {
            if (nutXoa) {
                nutXoa.disabled = true;
                nutXoa.textContent = "Đang xóa...";
            }
        });

        window.addEventListener("pageshow", function () {
            if (nutXoa) {
                nutXoa.disabled = false;
                nutXoa.textContent = "Xác nhận xóa";
            }
        });
    }
});