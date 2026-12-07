START TRANSACTION;

UPDATE yeucaudathang
SET TrangThai = 'Chờ nhận hàng'
WHERE TrangThai = 'Chờ duyệt';

UPDATE phieudathang p
JOIN dathang_kehoach d ON d.MaPhieu = p.MaPhieu
JOIN yeucaudathang r ON r.MaYeuCau = p.MaPhieu AND r.MaKeHoach = d.MaKeHoach
SET p.TrangThai = 'Chờ nhận hàng'
WHERE p.TrangThai = 'Chờ duyệt';

COMMIT;
