START TRANSACTION;

UPDATE phieudathang p
JOIN dathang_kehoach d ON d.MaPhieu = p.MaPhieu
JOIN yeucaudathang r ON r.MaYeuCau = p.MaPhieu AND r.MaKeHoach = d.MaKeHoach
SET p.TrangThai = 'Chờ duyệt', p.NgayGui = r.NgayGui, r.TrangThai = 'Chờ duyệt'
WHERE p.TrangThai = 'Chờ nhận hàng' AND r.TrangThai = 'Chờ nhận hàng';

UPDATE phieudathang p
JOIN dathang_kehoach d ON d.MaPhieu = p.MaPhieu
JOIN yeucaudathang r ON r.MaYeuCau = p.MaPhieu AND r.MaKeHoach = d.MaKeHoach
SET p.NgayGui = r.NgayGui
WHERE p.TrangThai IN ('Chờ duyệt', 'Chờ gửi', 'Đã gửi', 'Đã nhận hàng');

UPDATE phieudathang
SET TrangThai = 'Chờ nhận hàng', NgayGui = COALESCE(NgayGui, NgayLap)
WHERE TrangThai = 'Đã gửi';

COMMIT;
