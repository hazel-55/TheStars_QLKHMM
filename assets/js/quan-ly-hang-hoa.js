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
        const loaiHang = document.getElementById("loaiHang");

        if (loaiHang) {
            const danhMuc = document.getElementById("maDanhMuc");
            const khoLuuTru = document.getElementById("khoLuuTru");
            const thongBaoKho = document.getElementById("thongBaoKhoLuuTru");

            function locDanhMucVaKho() {
                for (const option of danhMuc.options) {
                    if (!option.value) continue;
                    const phuHop = loaiHang.value !== "" && option.dataset.loaiHang === loaiHang.value;
                    option.hidden = option.disabled = !phuHop;
                    if (!phuHop && option.selected) danhMuc.value = "";
                }

                let coKhoPhuHop = false;
                for (const nhan of khoLuuTru.querySelectorAll("label[data-loai-hang]")) {
                    const phuHop = loaiHang.value !== "" && nhan.dataset.loaiHang === loaiHang.value;
                    const checkbox = nhan.querySelector("input");
                    nhan.hidden = checkbox.disabled = !phuHop;
                    if (!phuHop) checkbox.checked = false;
                    coKhoPhuHop ||= phuHop;
                }

                thongBaoKho.textContent = loaiHang.value
                    ? (coKhoPhuHop ? "" : "Chưa có kho phù hợp.")
                    : "Chọn loại hàng hóa để xem danh sách kho.";
                thongBaoKho.hidden = coKhoPhuHop;
            }

            loaiHang.addEventListener("change", locDanhMucVaKho);
            window.addEventListener("pageshow", locDanhMucVaKho);
            locDanhMucVaKho();
        }

        const danhSachBienThe = document.getElementById("danhSachBienTheMoi");
        const themBienThe = document.getElementById("themBienTheMoi");
        const mauBienThe = document.getElementById("mauBienTheMoi");

        if (danhSachBienThe && themBienThe && mauBienThe) {
            const khoLuuTru = document.getElementById("khoLuuTru");

            function capNhatBienThe() {
                const cacDong = danhSachBienThe.querySelectorAll(".hh-bien-the-row");
                const cacKho = new Set(Array.from(
                    khoLuuTru.querySelectorAll("input:checked:not(:disabled)"),
                    input => input.value
                ));
                cacDong.forEach(function (dong, viTri) {
                    dong.querySelector("legend").textContent = "Biến thể " + (viTri + 1);
                    for (const truong of dong.querySelectorAll("[data-truong]")) {
                        const hauTo = truong.tagName === "SELECT" ? "[]" : "";
                        truong.name = "bienThe[" + viTri + "][" + truong.dataset.truong + "]" + hauTo;
                    }
                    for (const nhan of dong.querySelectorAll("[data-kho-vi-tri]")) {
                        const chonViTri = nhan.querySelector("select");
                        nhan.hidden = chonViTri.disabled = !cacKho.has(nhan.dataset.khoViTri);
                        if (chonViTri.disabled) chonViTri.value = "";
                    }
                });
            }

            themBienThe.addEventListener("click", function () {
                const dong = mauBienThe.content.firstElementChild.cloneNode(true);
                mauBienThe.before(dong);
                capNhatBienThe();
                dong.querySelector("input").focus();
            });

            danhSachBienThe.addEventListener("click", function (event) {
                const nutXoa = event.target.closest(".hh-xoa-bien-the");
                if (!nutXoa) return;
                nutXoa.closest("fieldset").remove();
                capNhatBienThe();
                themBienThe.focus();
            });
            khoLuuTru.addEventListener("change", capNhatBienThe);
            loaiHang.addEventListener("change", capNhatBienThe);
            window.addEventListener("pageshow", capNhatBienThe);
            capNhatBienThe();
        }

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
