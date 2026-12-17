-- =====================================================================
-- HE THONG BAN LAPTOP ONLINE (PHP + MySQL)
-- Nhom: Thu, Dat, Chi
-- Yeu cau: MySQL 8.0+ (hoac MariaDB 10.5+), XAMPP
-- Cach nhap: phpMyAdmin > Import, hoac: mysql -u root < laptop_shop_full.sql
-- =====================================================================

DROP DATABASE IF EXISTS laptop_shop;
CREATE DATABASE laptop_shop
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laptop_shop;

-- =====================================================================
-- 1. BANG
-- =====================================================================

CREATE TABLE loai_laptop (
  ma_loai   CHAR(5)      NOT NULL,
  ten_loai  VARCHAR(100) NOT NULL,
  PRIMARY KEY (ma_loai),
  UNIQUE KEY uq_ten_loai (ten_loai)
) ENGINE=InnoDB;

CREATE TABLE thanh_vien (
  ten_dang_nhap  VARCHAR(50)  NOT NULL,
  mat_khau       VARCHAR(255) NOT NULL,           -- luu password_hash() cua PHP
  ho_ten         VARCHAR(100) NOT NULL,
  gioi_tinh      VARCHAR(10),
  ngay_sinh      DATE,
  so_dien_thoai  VARCHAR(15),
  dia_chi        VARCHAR(255),
  hinh_dai_dien  VARCHAR(255),
  vai_tro        VARCHAR(20)  NOT NULL DEFAULT 'khach_hang',
  PRIMARY KEY (ten_dang_nhap),
  CONSTRAINT ck_vai_tro CHECK (vai_tro IN ('khach_hang', 'quan_tri'))
) ENGINE=InnoDB;

CREATE TABLE laptop (
  ma_laptop       INT           NOT NULL AUTO_INCREMENT,
  ma_loai         CHAR(5)       NOT NULL,
  ten_laptop      VARCHAR(200)  NOT NULL,
  hang_san_xuat   VARCHAR(100)  NOT NULL,
  cpu             VARCHAR(100),
  ram             VARCHAR(50),
  o_cung          VARCHAR(100),
  card_do_hoa     VARCHAR(100),
  man_hinh        VARCHAR(100),
  mo_ta           TEXT,
  hinh_anh        VARCHAR(255),
  bao_hanh        INT           NOT NULL DEFAULT 12,   -- don vi: thang
  gia_ban         DECIMAL(15,0) NOT NULL,
  so_luong        INT           NOT NULL DEFAULT 0,
  PRIMARY KEY (ma_laptop),
  KEY idx_laptop_loai (ma_loai),
  KEY idx_laptop_hang (hang_san_xuat),
  KEY idx_laptop_gia (gia_ban),
  CONSTRAINT fk_laptop_loai FOREIGN KEY (ma_loai)
    REFERENCES loai_laptop (ma_loai),
  CONSTRAINT ck_laptop_gia CHECK (gia_ban >= 0),
  CONSTRAINT ck_laptop_sl  CHECK (so_luong >= 0),
  CONSTRAINT ck_laptop_bh  CHECK (bao_hanh >= 0)
) ENGINE=InnoDB;

CREATE TABLE gio_hang (
  ma_gio_hang          INT         NOT NULL AUTO_INCREMENT,
  ten_dang_nhap        VARCHAR(50) NOT NULL,
  ngay_dat             DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  trang_thai           VARCHAR(20) NOT NULL DEFAULT 'cho_duyet',
  quan_tri_vien_duyet  VARCHAR(50),
  ngay_duyet           DATETIME,
  ly_do_khong_duyet    VARCHAR(255),
  PRIMARY KEY (ma_gio_hang),
  KEY idx_gh_khach (ten_dang_nhap),
  KEY idx_gh_trangthai (trang_thai),
  KEY idx_gh_ngayduyet (ngay_duyet),
  CONSTRAINT fk_gh_khach FOREIGN KEY (ten_dang_nhap)
    REFERENCES thanh_vien (ten_dang_nhap),
  CONSTRAINT fk_gh_admin FOREIGN KEY (quan_tri_vien_duyet)
    REFERENCES thanh_vien (ten_dang_nhap),
  CONSTRAINT ck_gh_trangthai CHECK
    (trang_thai IN ('cho_duyet', 'da_duyet', 'khong_duyet', 'da_huy'))
) ENGINE=InnoDB;

CREATE TABLE chi_tiet_gio_hang (
  ma_gio_hang  INT           NOT NULL,
  ma_laptop    INT           NOT NULL,
  so_luong     INT           NOT NULL,
  don_gia      DECIMAL(15,0) NOT NULL,       -- gia tai thoi diem dat
  PRIMARY KEY (ma_gio_hang, ma_laptop),
  KEY idx_ct_laptop (ma_laptop),
  CONSTRAINT fk_ct_gio_hang FOREIGN KEY (ma_gio_hang)
    REFERENCES gio_hang (ma_gio_hang) ON DELETE CASCADE,
  CONSTRAINT fk_ct_laptop FOREIGN KEY (ma_laptop)
    REFERENCES laptop (ma_laptop),
  CONSTRAINT ck_ct_sl  CHECK (so_luong > 0),
  CONSTRAINT ck_ct_gia CHECK (don_gia >= 0)
) ENGINE=InnoDB;

CREATE TABLE nhap_kho (
  ma_nhap        INT         NOT NULL AUTO_INCREMENT,
  ma_laptop      INT         NOT NULL,
  ten_dang_nhap  VARCHAR(50) NOT NULL,        -- quan tri vien thuc hien
  so_luong_nhap  INT         NOT NULL,
  ngay_nhap      DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_nhap),
  KEY idx_nk_laptop (ma_laptop),
  KEY idx_nk_admin (ten_dang_nhap),
  CONSTRAINT fk_nk_laptop FOREIGN KEY (ma_laptop)
    REFERENCES laptop (ma_laptop),
  CONSTRAINT fk_nk_admin FOREIGN KEY (ten_dang_nhap)
    REFERENCES thanh_vien (ten_dang_nhap),
  CONSTRAINT ck_nk_sl CHECK (so_luong_nhap > 0)
) ENGINE=InnoDB;

CREATE TABLE tin_nhan (
  ma_tin_nhan    INT         NOT NULL AUTO_INCREMENT,
  nguoi_gui      VARCHAR(50) NOT NULL,
  nguoi_nhan     VARCHAR(50) NOT NULL,
  noi_dung       TEXT        NOT NULL,
  thoi_gian_gui  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_tin_nhan),
  KEY idx_tn_gui_nhan (nguoi_gui, nguoi_nhan, thoi_gian_gui),
  KEY idx_tn_nhan (nguoi_nhan),
  CONSTRAINT fk_tn_gui  FOREIGN KEY (nguoi_gui)  REFERENCES thanh_vien (ten_dang_nhap),
  CONSTRAINT fk_tn_nhan FOREIGN KEY (nguoi_nhan) REFERENCES thanh_vien (ten_dang_nhap),
  CONSTRAINT ck_tn_khac CHECK (nguoi_gui <> nguoi_nhan)
) ENGINE=InnoDB;

-- =====================================================================
-- 2. DU LIEU MAU
-- Mat khau cua ca 3 tai khoan mau la: password
-- (trong PHP dung password_hash() khi dang ky, password_verify() khi dang nhap)
-- =====================================================================

INSERT INTO loai_laptop (ma_loai, ten_loai) VALUES
('GAMIN', 'Laptop gaming'),
('VANPH', 'Laptop văn phòng'),
('DOHOA', 'Laptop đồ họa'),
('MONGN', 'Laptop mỏng nhẹ'),
('SINHV', 'Laptop sinh viên');

INSERT INTO thanh_vien
(ten_dang_nhap, mat_khau, ho_ten, gioi_tinh, ngay_sinh, so_dien_thoai, dia_chi, vai_tro) VALUES
('admin',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'Quản trị viên', 'Nam', '1999-01-01', '0900000000', 'Trà Vinh', 'quan_tri'),
('khach01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'Nguyễn Văn An', 'Nam', '2002-05-12', '0911111111', 'Phường 1, Trà Vinh', 'khach_hang'),
('khach02', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'Trần Thị Bình', 'Nữ', '2001-09-30', '0922222222', 'Càng Long, Trà Vinh', 'khach_hang');

INSERT INTO laptop
(ma_loai, ten_laptop, hang_san_xuat, cpu, ram, o_cung, card_do_hoa, man_hinh, mo_ta, hinh_anh, bao_hanh, gia_ban, so_luong) VALUES
('GAMIN', 'ASUS ROG Strix G15', 'ASUS', 'AMD Ryzen 7 6800H', '16GB DDR5', '512GB SSD NVMe', 'RTX 3060 6GB', '15.6" FHD 144Hz',
 'Laptop gaming hiệu năng cao, tản nhiệt tốt.', 'asus-rog-g15.jpg', 24, 28990000, 10),
('GAMIN', 'Lenovo Legion 5', 'Lenovo', 'Intel Core i7-12700H', '16GB DDR5', '512GB SSD NVMe', 'RTX 3050 Ti 4GB', '15.6" FHD 165Hz',
 'Bàn phím TrueStrike, màn hình tần số quét cao.', 'legion-5.jpg', 24, 26490000, 8),
('VANPH', 'Dell Inspiron 15 3520', 'Dell', 'Intel Core i5-1235U', '8GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe', '15.6" FHD',
 'Bền bỉ, phù hợp làm việc văn phòng hằng ngày.', 'dell-inspiron-15.jpg', 12, 14990000, 20),
('VANPH', 'Acer Aspire 5', 'Acer', 'Intel Core i5-1235U', '8GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe', '15.6" FHD IPS',
 'Giá tốt, màn hình IPS, pin ổn định.', 'acer-aspire-5.jpg', 12, 13990000, 15),
('MONGN', 'Apple MacBook Air M2', 'Apple', 'Apple M2 8 nhân', '8GB', '256GB SSD', 'GPU 8 nhân', '13.6" Liquid Retina',
 'Thiết kế mỏng nhẹ, pin lâu, không quạt tản nhiệt.', 'macbook-air-m2.jpg', 12, 25990000, 6),
('MONGN', 'LG Gram 14', 'LG', 'Intel Core i7-1360P', '16GB LPDDR5', '512GB SSD NVMe', 'Intel Iris Xe', '14" WUXGA IPS',
 'Chỉ nặng khoảng 1kg, vỏ hợp kim magie.', 'lg-gram-14.jpg', 12, 31990000, 4),
('DOHOA', 'MSI Creator M16', 'MSI', 'Intel Core i7-12650H', '16GB DDR5', '1TB SSD NVMe', 'RTX 3060 6GB', '16" QHD+ 165Hz',
 'Màn hình màu chuẩn cho thiết kế và dựng phim.', 'msi-creator-m16.jpg', 24, 39990000, 3),
('SINHV', 'Acer Aspire 3 A315', 'Acer', 'AMD Ryzen 5 7520U', '8GB LPDDR5', '256GB SSD NVMe', 'AMD Radeon Graphics', '15.6" FHD',
 'Mức giá dễ tiếp cận cho sinh viên.', 'acer-aspire-3.jpg', 12, 10990000, 25);

-- 20 laptop bổ sung (mã laptop 9 đến 28)
INSERT INTO laptop
(ma_loai, ten_laptop, hang_san_xuat, cpu, ram, o_cung, card_do_hoa, man_hinh, mo_ta, hinh_anh, bao_hanh, gia_ban, so_luong) VALUES
('GAMIN', 'Acer Nitro 5 Tiger AN515', 'Acer', 'Intel Core i5-12500H', '16GB DDR4', '512GB SSD NVMe', 'RTX 3050 4GB', '15.6" FHD 144Hz',
 'Laptop gaming phổ thông, tản nhiệt hai quạt.', 'acer-nitro-5.jpg', 24, 21990000, 12),
('GAMIN', 'HP Victus 16', 'HP', 'AMD Ryzen 5 7640HS', '16GB DDR5', '512GB SSD NVMe', 'RTX 4050 6GB', '16.1" FHD 144Hz',
 'Màn hình lớn 16 inch, thiết kế kín đáo.', 'hp-victus-16.jpg', 12, 24990000, 9),
('GAMIN', 'MSI Katana 15', 'MSI', 'Intel Core i7-13620H', '16GB DDR5', '1TB SSD NVMe', 'RTX 4060 8GB', '15.6" FHD 144Hz',
 'Hiệu năng mạnh, bàn phím có đèn nền.', 'msi-katana-15.jpg', 24, 32990000, 7),
('GAMIN', 'Gigabyte G5 KF', 'Gigabyte', 'Intel Core i5-12500H', '16GB DDR4', '512GB SSD NVMe', 'RTX 4060 8GB', '15.6" FHD 144Hz',
 'Card đồ họa RTX 40 series ở mức giá dễ tiếp cận.', 'gigabyte-g5.jpg', 24, 25990000, 6),
('GAMIN', 'Lenovo LOQ 15IRX9', 'Lenovo', 'Intel Core i5-13450HX', '16GB DDR5', '512GB SSD NVMe', 'RTX 4050 6GB', '15.6" FHD 144Hz',
 'Dòng gaming mới của Lenovo, nâng cấp RAM và ổ cứng dễ dàng.', 'lenovo-loq-15.jpg', 24, 23990000, 10),
('GAMIN', 'ASUS TUF Gaming F15', 'ASUS', 'Intel Core i5-12500H', '16GB DDR4', '512GB SSD NVMe', 'RTX 3050 4GB', '15.6" FHD 144Hz',
 'Đạt chuẩn độ bền quân sự MIL-STD-810H.', 'asus-tuf-f15.jpg', 24, 19990000, 11),
('VANPH', 'HP 15s-fq5', 'HP', 'Intel Core i5-1235U', '8GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe', '15.6" FHD',
 'Thiết kế gọn, phù hợp học tập và làm việc.', 'hp-15s.jpg', 12, 14490000, 18),
('VANPH', 'Lenovo IdeaPad Slim 3', 'Lenovo', 'AMD Ryzen 5 7530U', '16GB DDR4', '512GB SSD NVMe', 'AMD Radeon Graphics', '15.6" FHD',
 'RAM 16GB, đa nhiệm mượt trong tầm giá.', 'lenovo-ideapad-slim-3.jpg', 12, 13990000, 14),
('VANPH', 'ASUS Vivobook 15 X1504', 'ASUS', 'Intel Core i5-1335U', '16GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe', '15.6" FHD IPS',
 'Màn hình viền mỏng, bàn phím có số.', 'asus-vivobook-15.jpg', 12, 15990000, 16),
('VANPH', 'Dell Vostro 3520', 'Dell', 'Intel Core i5-1235U', '8GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe', '15.6" FHD 120Hz',
 'Dòng doanh nghiệp nhỏ, bền bỉ, có cổng mạng LAN.', 'dell-vostro-3520.jpg', 12, 15490000, 12),
('VANPH', 'HP ProBook 450 G10', 'HP', 'Intel Core i5-1335U', '16GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe', '15.6" FHD IPS',
 'Vỏ kim loại, bảo mật vân tay, phù hợp doanh nghiệp.', 'hp-probook-450.jpg', 12, 20990000, 8),
('VANPH', 'Lenovo ThinkPad E14 Gen 5', 'Lenovo', 'Intel Core i5-1335U', '16GB DDR4', '512GB SSD NVMe', 'Intel Iris Xe', '14" WUXGA IPS',
 'Bàn phím ThinkPad nổi tiếng, độ bền cao.', 'thinkpad-e14.jpg', 12, 21990000, 7),
('MONGN', 'ASUS Zenbook 14 OLED', 'ASUS', 'Intel Core Ultra 5 125H', '16GB LPDDR5X', '512GB SSD NVMe', 'Intel Arc Graphics', '14" 2.8K OLED 120Hz',
 'Màn hình OLED sắc nét, vỏ nhôm mỏng nhẹ.', 'asus-zenbook-14.jpg', 24, 24990000, 6),
('MONGN', 'Apple MacBook Air M3 13 inch', 'Apple', 'Apple M3 8 nhân', '8GB', '256GB SSD', 'GPU 8 nhân', '13.6" Liquid Retina',
 'Chip M3 mạnh mẽ, thời lượng pin cả ngày.', 'macbook-air-m3.jpg', 12, 27990000, 5),
('MONGN', 'HP Pavilion Aero 13', 'HP', 'AMD Ryzen 7 7735U', '16GB LPDDR5', '512GB SSD NVMe', 'AMD Radeon Graphics', '13.3" WUXGA IPS',
 'Chỉ khoảng 1kg, màn hình tỉ lệ 16:10.', 'hp-pavilion-aero-13.jpg', 12, 22990000, 6),
('DOHOA', 'ASUS Vivobook Pro 16X OLED', 'ASUS', 'Intel Core i9-13980HX', '32GB DDR5', '1TB SSD NVMe', 'RTX 4060 8GB', '16" 3.2K OLED 120Hz',
 'Màn hình OLED phủ màu rộng cho thiết kế chuyên nghiệp.', 'asus-vivobook-pro-16x.jpg', 24, 54990000, 2),
('DOHOA', 'Lenovo Yoga Pro 9i 16', 'Lenovo', 'Intel Core i9-13905H', '32GB LPDDR5X', '1TB SSD NVMe', 'RTX 4060 8GB', '16" 3.2K Mini LED 165Hz',
 'Màn hình Mini LED độ sáng cao, loa âm thanh tốt.', 'lenovo-yoga-pro-9i.jpg', 24, 59990000, 2),
('DOHOA', 'Apple MacBook Pro 14 M3 Pro', 'Apple', 'Apple M3 Pro 11 nhân', '18GB', '512GB SSD', 'GPU 14 nhân', '14.2" Liquid Retina XDR',
 'Dựng phim, thiết kế đồ họa mượt mà, pin bền.', 'macbook-pro-14-m3-pro.jpg', 12, 49990000, 3),
('SINHV', 'Lenovo IdeaPad 1 15ALC7', 'Lenovo', 'AMD Ryzen 5 5500U', '8GB DDR4', '256GB SSD NVMe', 'AMD Radeon Graphics', '15.6" FHD',
 'Giá mềm, đáp ứng tốt nhu cầu học tập cơ bản.', 'lenovo-ideapad-1.jpg', 12, 9990000, 20),
('SINHV', 'ASUS Vivobook Go 14', 'ASUS', 'Intel Core i3-N305', '8GB LPDDR5', '256GB SSD NVMe', 'Intel UHD Graphics', '14" FHD',
 'Nhỏ gọn, pin lâu, dễ mang theo đến lớp.', 'asus-vivobook-go-14.jpg', 12, 8990000, 22);

-- Gio hang mau (thoi gian tinh theo NOW() de thong ke tuan/thang luon co du lieu)
INSERT INTO gio_hang
(ma_gio_hang, ten_dang_nhap, ngay_dat, trang_thai, quan_tri_vien_duyet, ngay_duyet, ly_do_khong_duyet) VALUES
(1, 'khach01', NOW(),                              'cho_duyet',   NULL,    NULL, NULL),
(2, 'khach01', DATE_SUB(NOW(), INTERVAL 2 DAY),    'da_duyet',    'admin', DATE_SUB(NOW(), INTERVAL 47 HOUR), NULL),
(3, 'khach02', DATE_SUB(NOW(), INTERVAL 1 DAY),    'da_duyet',    'admin', DATE_SUB(NOW(), INTERVAL 23 HOUR), NULL),
(4, 'khach02', DATE_SUB(NOW(), INTERVAL 3 DAY),    'khong_duyet', 'admin', DATE_SUB(NOW(), INTERVAL 71 HOUR), 'Địa chỉ giao hàng chưa rõ ràng'),
(5, 'khach01', DATE_SUB(NOW(), INTERVAL 4 DAY),    'da_huy',      NULL,    NULL, NULL),
(6, 'khach02', DATE_SUB(NOW(), INTERVAL 10 DAY),   'da_duyet',    'admin', DATE_SUB(NOW(), INTERVAL 239 HOUR), NULL),
(7, 'khach01', DATE_SUB(NOW(), INTERVAL 40 DAY),   'da_duyet',    'admin', DATE_SUB(NOW(), INTERVAL 959 HOUR), NULL);

INSERT INTO chi_tiet_gio_hang (ma_gio_hang, ma_laptop, so_luong, don_gia) VALUES
(1, 3, 1, 14990000),
(2, 1, 1, 28990000),
(3, 3, 2, 14990000),
(3, 8, 1, 10990000),
(4, 5, 1, 25990000),
(5, 4, 1, 13990000),
(6, 5, 1, 25990000),
(7, 2, 1, 26490000);

INSERT INTO nhap_kho (ma_laptop, ten_dang_nhap, so_luong_nhap, ngay_nhap) VALUES
(1, 'admin', 10, DATE_SUB(NOW(), INTERVAL 60 DAY)),
(2, 'admin', 8,  DATE_SUB(NOW(), INTERVAL 60 DAY)),
(3, 'admin', 20, DATE_SUB(NOW(), INTERVAL 55 DAY)),
(5, 'admin', 6,  DATE_SUB(NOW(), INTERVAL 50 DAY));

INSERT INTO tin_nhan (nguoi_gui, nguoi_nhan, noi_dung, thoi_gian_gui) VALUES
('khach01', 'admin',   'Cho mình hỏi máy Dell Inspiron còn hàng không?', DATE_SUB(NOW(), INTERVAL 2 HOUR)),
('admin',   'khach01', 'Dạ máy còn hàng, bạn có thể đặt ngay trên website ạ.', DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- =====================================================================
-- 3. VIEW THONG KE (chi tinh gio hang da duyet)
-- =====================================================================

-- Doanh thu theo tuan (tuan bat dau tu thu Hai)
CREATE VIEW v_doanh_thu_tuan AS
SELECT YEARWEEK(g.ngay_duyet, 1)          AS tuan,
       MIN(DATE(g.ngay_duyet))            AS ngay_dau_ghi_nhan,
       COUNT(DISTINCT g.ma_gio_hang)      AS so_don,
       SUM(ct.so_luong * ct.don_gia)      AS doanh_thu
FROM gio_hang g
JOIN chi_tiet_gio_hang ct ON ct.ma_gio_hang = g.ma_gio_hang
WHERE g.trang_thai = 'da_duyet'
GROUP BY YEARWEEK(g.ngay_duyet, 1);

-- Doanh thu theo thang
CREATE VIEW v_doanh_thu_thang AS
SELECT YEAR(g.ngay_duyet)                 AS nam,
       MONTH(g.ngay_duyet)                AS thang,
       COUNT(DISTINCT g.ma_gio_hang)      AS so_don,
       SUM(ct.so_luong * ct.don_gia)      AS doanh_thu
FROM gio_hang g
JOIN chi_tiet_gio_hang ct ON ct.ma_gio_hang = g.ma_gio_hang
WHERE g.trang_thai = 'da_duyet'
GROUP BY YEAR(g.ngay_duyet), MONTH(g.ngay_duyet);

-- Doanh thu theo quy
CREATE VIEW v_doanh_thu_quy AS
SELECT YEAR(g.ngay_duyet)                 AS nam,
       QUARTER(g.ngay_duyet)              AS quy,
       COUNT(DISTINCT g.ma_gio_hang)      AS so_don,
       SUM(ct.so_luong * ct.don_gia)      AS doanh_thu
FROM gio_hang g
JOIN chi_tiet_gio_hang ct ON ct.ma_gio_hang = g.ma_gio_hang
WHERE g.trang_thai = 'da_duyet'
GROUP BY YEAR(g.ngay_duyet), QUARTER(g.ngay_duyet);

-- Khung gio (theo tung gio) ban duoc nhieu san pham nhat
-- Dung: SELECT * FROM v_ban_chay_theo_gio ORDER BY so_san_pham DESC LIMIT 1;
CREATE VIEW v_ban_chay_theo_gio AS
SELECT HOUR(g.ngay_duyet)                 AS gio,
       SUM(ct.so_luong)                   AS so_san_pham,
       SUM(ct.so_luong * ct.don_gia)      AS doanh_thu
FROM gio_hang g
JOIN chi_tiet_gio_hang ct ON ct.ma_gio_hang = g.ma_gio_hang
WHERE g.trang_thai = 'da_duyet'
GROUP BY HOUR(g.ngay_duyet);

-- Top 5 san pham ban chay nhat trong tuan hien tai
CREATE VIEW v_top5_ban_chay_tuan AS
SELECT l.ma_laptop,
       l.ten_laptop,
       SUM(ct.so_luong)                   AS so_luong_ban,
       SUM(ct.so_luong * ct.don_gia)      AS doanh_thu
FROM gio_hang g
JOIN chi_tiet_gio_hang ct ON ct.ma_gio_hang = g.ma_gio_hang
JOIN laptop l             ON l.ma_laptop    = ct.ma_laptop
WHERE g.trang_thai = 'da_duyet'
  AND YEARWEEK(g.ngay_duyet, 1) = YEARWEEK(NOW(), 1)
GROUP BY l.ma_laptop, l.ten_laptop
ORDER BY so_luong_ban DESC
LIMIT 5;

-- Tong tien tung gio hang (tien cho trang gio hang va trang duyet)
CREATE VIEW v_tong_tien_gio_hang AS
SELECT g.ma_gio_hang,
       g.ten_dang_nhap,
       g.ngay_dat,
       g.trang_thai,
       SUM(ct.so_luong * ct.don_gia)      AS tong_tien
FROM gio_hang g
LEFT JOIN chi_tiet_gio_hang ct ON ct.ma_gio_hang = g.ma_gio_hang
GROUP BY g.ma_gio_hang, g.ten_dang_nhap, g.ngay_dat, g.trang_thai;

-- =====================================================================
-- 4. STORED PROCEDURE (nghiep vu quan trong, chay trong giao dich)
-- Goi tu PHP: CALL sp_duyet_gio_hang(?, ?)
-- Loi nghiep vu duoc nem ra bang SIGNAL, PHP bat bang PDOException
-- =====================================================================

DELIMITER $$

-- Khach hang huy gio hang (chi khi dang cho duyet)
CREATE PROCEDURE sp_huy_gio_hang(IN p_ma_gio_hang INT, IN p_ten_dang_nhap VARCHAR(50))
BEGIN
  DECLARE v_trang_thai VARCHAR(20) DEFAULT NULL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT trang_thai INTO v_trang_thai
  FROM gio_hang
  WHERE ma_gio_hang = p_ma_gio_hang AND ten_dang_nhap = p_ten_dang_nhap
  FOR UPDATE;

  IF v_trang_thai IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không tìm thấy giỏ hàng';
  END IF;
  IF v_trang_thai <> 'cho_duyet' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ được hủy giỏ hàng khi đang chờ duyệt';
  END IF;

  UPDATE gio_hang SET trang_thai = 'da_huy' WHERE ma_gio_hang = p_ma_gio_hang;
  COMMIT;
END$$

-- Quan tri vien duyet 1 gio hang (PHP goi lap lai de duyet nhieu gio cung luc)
CREATE PROCEDURE sp_duyet_gio_hang(IN p_ma_gio_hang INT, IN p_admin VARCHAR(50))
BEGIN
  DECLARE v_trang_thai VARCHAR(20) DEFAULT NULL;
  DECLARE v_thieu INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  IF NOT EXISTS (SELECT 1 FROM thanh_vien
                 WHERE ten_dang_nhap = p_admin AND vai_tro = 'quan_tri') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ quản trị viên mới được duyệt giỏ hàng';
  END IF;

  SELECT trang_thai INTO v_trang_thai
  FROM gio_hang WHERE ma_gio_hang = p_ma_gio_hang FOR UPDATE;

  IF v_trang_thai IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không tìm thấy giỏ hàng';
  END IF;
  IF v_trang_thai <> 'cho_duyet' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Giỏ hàng này không còn ở trạng thái chờ duyệt';
  END IF;

  -- Khoa cac dong laptop va kiem tra ton kho
  SELECT COUNT(*) INTO v_thieu
  FROM chi_tiet_gio_hang ct
  JOIN laptop l ON l.ma_laptop = ct.ma_laptop
  WHERE ct.ma_gio_hang = p_ma_gio_hang AND l.so_luong < ct.so_luong
  FOR UPDATE;

  IF v_thieu > 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không đủ hàng trong kho để duyệt giỏ hàng này';
  END IF;

  UPDATE laptop l
  JOIN chi_tiet_gio_hang ct ON ct.ma_laptop = l.ma_laptop
  SET l.so_luong = l.so_luong - ct.so_luong
  WHERE ct.ma_gio_hang = p_ma_gio_hang;

  UPDATE gio_hang
  SET trang_thai = 'da_duyet',
      quan_tri_vien_duyet = p_admin,
      ngay_duyet = NOW(),
      ly_do_khong_duyet = NULL
  WHERE ma_gio_hang = p_ma_gio_hang;

  COMMIT;
END$$

-- Quan tri vien khong duyet (bat buoc co ly do)
CREATE PROCEDURE sp_khong_duyet_gio_hang(
  IN p_ma_gio_hang INT, IN p_admin VARCHAR(50), IN p_ly_do VARCHAR(255))
BEGIN
  DECLARE v_trang_thai VARCHAR(20) DEFAULT NULL;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  IF NOT EXISTS (SELECT 1 FROM thanh_vien
                 WHERE ten_dang_nhap = p_admin AND vai_tro = 'quan_tri') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ quản trị viên mới được xử lý giỏ hàng';
  END IF;
  IF p_ly_do IS NULL OR TRIM(p_ly_do) = '' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Phải nhập lý do khi không duyệt giỏ hàng';
  END IF;

  SELECT trang_thai INTO v_trang_thai
  FROM gio_hang WHERE ma_gio_hang = p_ma_gio_hang FOR UPDATE;

  IF v_trang_thai IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không tìm thấy giỏ hàng';
  END IF;
  IF v_trang_thai <> 'cho_duyet' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Giỏ hàng này không còn ở trạng thái chờ duyệt';
  END IF;

  UPDATE gio_hang
  SET trang_thai = 'khong_duyet',
      quan_tri_vien_duyet = p_admin,
      ngay_duyet = NOW(),
      ly_do_khong_duyet = TRIM(p_ly_do)
  WHERE ma_gio_hang = p_ma_gio_hang;

  COMMIT;
END$$

-- Nhap kho: ghi phieu nhap va cong don so luong cho mau laptop da co
CREATE PROCEDURE sp_nhap_kho(
  IN p_ma_laptop INT, IN p_admin VARCHAR(50), IN p_so_luong INT)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  IF NOT EXISTS (SELECT 1 FROM thanh_vien
                 WHERE ten_dang_nhap = p_admin AND vai_tro = 'quan_tri') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Chỉ quản trị viên mới được nhập kho';
  END IF;
  IF p_so_luong IS NULL OR p_so_luong <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Số lượng nhập phải lớn hơn 0';
  END IF;
  IF NOT EXISTS (SELECT 1 FROM laptop WHERE ma_laptop = p_ma_laptop) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Không tìm thấy mẫu laptop';
  END IF;

  INSERT INTO nhap_kho (ma_laptop, ten_dang_nhap, so_luong_nhap)
  VALUES (p_ma_laptop, p_admin, p_so_luong);

  UPDATE laptop SET so_luong = so_luong + p_so_luong WHERE ma_laptop = p_ma_laptop;

  COMMIT;
END$$

DELIMITER ;

-- =====================================================================
-- 5. CAU LENH KIEM TRA NHANH (bo comment de chay thu)
-- =====================================================================
-- SELECT * FROM v_tong_tien_gio_hang;
-- SELECT * FROM v_doanh_thu_thang;
-- SELECT * FROM v_ban_chay_theo_gio ORDER BY so_san_pham DESC LIMIT 1;
-- SELECT * FROM v_top5_ban_chay_tuan;
-- CALL sp_duyet_gio_hang(1, 'admin');
-- CALL sp_khong_duyet_gio_hang(1, 'admin', 'Khách hàng không liên lạc được');
-- CALL sp_nhap_kho(3, 'admin', 5);
