INSERT INTO nguoidung(MaNguoiDung,HoTen,VaiTro) VALUES ('BKK','Ban thử','BKK'),('GD','Giám đốc thử','BGD'),('QL','Quản lý thử','QUAN_LY_KHO');
INSERT INTO kho(MaKho,TenKho,LoaiKho,TrangThai,SucChua,donViSucChua) VALUES ('A','Kho Alpha','Vải','Hoạt động',1000,'m3'),('B','Kho Beta','Vải','Hoạt động',1000,'m3');
INSERT INTO phancongquanlykho VALUES ('QL','A');
INSERT INTO hanghoa(MaHang,TenHang,DanhMuc,QuyCach,DonViTinh) VALUES ('H1','Vải thử','Vải','Cuộn','Mét'),('H2','Nút thử','Nút','Túi','Cái');
INSERT INTO bienthehanghoa(maBienThe,maHangHoa,mauSac,kichThuoc) VALUES ('V1','H1','Đỏ','S'),('V2','H1','Đỏ','L'),('N1','H2','Đen','S');
INSERT INTO tonkho(maKho,maBienThe,soLuongTon,phienBan) VALUES ('A','V1',100,1),('A','V2',20,1),('A','N1',4,1),('B','V1',70,1);
