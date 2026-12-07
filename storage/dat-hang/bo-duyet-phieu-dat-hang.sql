UPDATE phieudathang p
JOIN dathang_kehoach d ON d.MaPhieu = p.MaPhieu
JOIN yeucaudathang r ON r.MaYeuCau = p.MaPhieu AND r.MaKeHoach = d.MaKeHoach
SET p.TrangThai = 'Chờ gửi', r.TrangThai = 'Chờ gửi',
    p.NgayGui = COALESCE(p.NgayGui, r.NgayGui)
WHERE p.TrangThai = 'Chờ duyệt'
   OR (p.TrangThai = 'Chờ nhận hàng' AND r.TrangThai = 'Chờ nhận hàng');
