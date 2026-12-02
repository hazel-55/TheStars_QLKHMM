function hienThiThongTinKho(danhSachKho) {
  var selectKho = document.getElementById("maKho");
  var thongTinKho = document.getElementById("thongTinKho");
  var nhanVienKho = document.getElementById("nhanVienKho");
  var inputNhanVien = document.getElementById("maNhanVienKho");
  var selectViTri = document.getElementById("maViTriXuat");

  if (!selectKho || !thongTinKho || !nhanVienKho) {
    return;
  }

  var maKho = selectKho.value;

  // Chưa chọn kho
  if (maKho === "" || !danhSachKho[maKho]) {
    thongTinKho.textContent = "Chọn kho để hiển thị thông tin.";
    nhanVienKho.textContent = "Chọn kho để hiển thị nhân viên phụ trách.";

    if (inputNhanVien) {
      inputNhanVien.value = "";
    }

    if (selectViTri) {
      selectViTri.innerHTML = '<option value="">-- Chọn kho trước --</option>';
      selectViTri.disabled = true;
    }

    return;
  }

  var kho = danhSachKho[maKho];

  // Hiển thị thông tin kho
  thongTinKho.innerHTML =
    "<p><strong>Mã kho:</strong> " +
    kho.maKho +
    "</p>" +
    "<p><strong>Tên kho:</strong> " +
    kho.tenKho +
    "</p>" +
    "<p><strong>Danh mục hàng:</strong> " +
    kho.danhMucHang +
    "</p>" +
    "<p><strong>Sức chứa:</strong> " +
    (kho.sucChua || "Chưa cập nhật") +
    "</p>" +
    "<p><strong>Địa chỉ:</strong> " +
    (kho.diaChi || "Chưa cập nhật") +
    "</p>";

  // Hiển thị nhân viên được phân công cho kho
  if (kho.maNhanVienKho && kho.tenNhanVienKho) {
    nhanVienKho.innerHTML =
      "<p><strong>Mã nhân viên:</strong> " +
      kho.maNhanVienKho +
      "</p>" +
      "<p><strong>Họ tên:</strong> " +
      kho.tenNhanVienKho +
      "</p>";

    if (inputNhanVien) {
      inputNhanVien.value = kho.maNhanVienKho;
    }
  } else {
    nhanVienKho.textContent = "Kho chưa được phân công nhân viên phụ trách.";

    if (inputNhanVien) {
      inputNhanVien.value = "";
    }
  }

  // Hiển thị vị trí thuộc kho được chọn
  if (selectViTri) {
    selectViTri.innerHTML = "";

    var optionDau = document.createElement("option");
    optionDau.value = "";
    optionDau.textContent = "-- Chọn vị trí xuất --";

    selectViTri.appendChild(optionDau);

    if (!kho.viTri || kho.viTri.length === 0) {
      optionDau.textContent = "-- Kho chưa có vị trí hoạt động --";
      selectViTri.disabled = true;
    } else {
      for (var i = 0; i < kho.viTri.length; i++) {
        var option = document.createElement("option");

        option.value = kho.viTri[i].maViTri;
        option.textContent =
          kho.viTri[i].maViTri + " - " + kho.viTri[i].tenViTri;

        selectViTri.appendChild(option);
      }

      selectViTri.disabled = false;
    }
  }
}

function khoiTaoChonKho(danhSachKho) {
  var selectKho = document.getElementById("maKho");

  if (!selectKho) {
    return;
  }

  selectKho.addEventListener("change", function () {
    hienThiThongTinKho(danhSachKho);
  });

  hienThiThongTinKho(danhSachKho);
}

// Khởi tạo khi trang tải xong
document.addEventListener("DOMContentLoaded", function () {
  if (typeof danhSachKho !== "undefined") {
    khoiTaoChonKho(danhSachKho);
  }
});
