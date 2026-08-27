-- =====================================================================
-- Website bán tivi — CSDL bài kiểm tra giữa kỳ
-- 3 bảng: san_pham, hoa_don, chi_tiet_don_hang
--
-- Chạy: mở phpMyAdmin -> tab Import -> chọn file này -> Go
-- Hoặc: mysql -u root -p < database/tivi_db.sql
-- =====================================================================

DROP DATABASE IF EXISTS tivi_db;
CREATE DATABASE tivi_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tivi_db;

-- ---------------------------------------------------------------------
-- 1. san_pham — danh mục tivi
--
-- `gia` để BIGINT chứ không DECIMAL/FLOAT: tiền VND không có phần lẻ,
-- và số thực làm tròn sai khi cộng dồn giỏ hàng (0.1 + 0.2 != 0.3).
-- Đơn vị lưu là ĐỒNG, không phải nghìn đồng.
-- ---------------------------------------------------------------------
CREATE TABLE san_pham (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    ma_sp          VARCHAR(20)      NOT NULL UNIQUE COMMENT 'Mã sản phẩm hiển thị cho khách',
    ten_sp         VARCHAR(200)     NOT NULL,
    thuong_hieu    VARCHAR(50)      NOT NULL,
    kich_thuoc     INT UNSIGNED     NOT NULL COMMENT 'Đường chéo, đơn vị inch',
    do_phan_giai   VARCHAR(20)      NOT NULL COMMENT 'HD / Full HD / 4K / 8K',
    gia            BIGINT UNSIGNED  NOT NULL COMMENT 'Giá niêm yết, đơn vị VND',
    giam_gia       TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Phần trăm giảm, 0-100',
    so_luong_ton   INT UNSIGNED     NOT NULL DEFAULT 0,
    hinh_anh       VARCHAR(255)     DEFAULT NULL COMMENT 'Tên file trong assets/img',
    mo_ta          TEXT,
    trang_thai     TINYINT          NOT NULL DEFAULT 1 COMMENT '1 = đang bán, 0 = ẩn',
    ngay_tao       DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_thuong_hieu (thuong_hieu),
    INDEX idx_trang_thai (trang_thai)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 2. hoa_don — mỗi lần khách bấm "Đặt hàng" sinh 1 dòng
-- ---------------------------------------------------------------------
CREATE TABLE hoa_don (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    ma_hd        VARCHAR(20)     NOT NULL UNIQUE COMMENT 'Mã đơn tra cứu, vd HD20260827001',
    ho_ten       VARCHAR(100)    NOT NULL,
    dien_thoai   VARCHAR(20)     NOT NULL,
    email        VARCHAR(100)    DEFAULT NULL,
    dia_chi      VARCHAR(255)    NOT NULL,
    ghi_chu      TEXT,
    tong_tien    BIGINT UNSIGNED NOT NULL COMMENT 'Tổng đã chốt tại thời điểm đặt',
    trang_thai   ENUM('CHO_XU_LY','DA_XAC_NHAN','DA_GIAO','DA_HUY')
                                 NOT NULL DEFAULT 'CHO_XU_LY',
    ngay_dat     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_ngay_dat (ngay_dat)
) ENGINE = InnoDB;

-- ---------------------------------------------------------------------
-- 3. chi_tiet_don_hang — các dòng sản phẩm của một hóa đơn
--
-- `don_gia` là ẢNH CHỤP giá lúc mua, KHÔNG join lấy san_pham.gia khi in
-- lại đơn cũ: shop đổi giá hay chạy khuyến mại thì hóa đơn đã in phải
-- giữ nguyên số tiền khách đã trả.
-- `thanh_tien` cũng lưu sẵn để báo cáo không phải nhân lại mỗi lần đọc.
-- ---------------------------------------------------------------------
CREATE TABLE chi_tiet_don_hang (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    hoa_don_id   INT             NOT NULL,
    san_pham_id  INT             NOT NULL,
    so_luong     INT UNSIGNED    NOT NULL,
    don_gia      BIGINT UNSIGNED NOT NULL COMMENT 'Giá 1 cái tại thời điểm đặt',
    thanh_tien   BIGINT UNSIGNED NOT NULL COMMENT 'so_luong * don_gia',

    CONSTRAINT fk_ctdh_hoa_don
        FOREIGN KEY (hoa_don_id) REFERENCES hoa_don (id) ON DELETE CASCADE,
    CONSTRAINT fk_ctdh_san_pham
        FOREIGN KEY (san_pham_id) REFERENCES san_pham (id),

    INDEX idx_hoa_don (hoa_don_id)
) ENGINE = InnoDB;

-- =====================================================================
-- Dữ liệu mẫu
-- =====================================================================
INSERT INTO san_pham
    (ma_sp, ten_sp, thuong_hieu, kich_thuoc, do_phan_giai, gia, giam_gia, so_luong_ton, hinh_anh, mo_ta)
VALUES
    ('TV001', 'Smart TV Samsung 55 inch Crystal UHD 4K',   'Samsung', 55, '4K',      13990000, 10, 12, 'tv001.svg',
     'Tấm nền Crystal UHD, bộ xử lý Crystal 4K, hệ điều hành Tizen, 3 cổng HDMI.'),
    ('TV002', 'Smart TV LG 43 inch Full HD',               'LG',      43, 'Full HD',  7490000,  5, 20, 'tv002.svg',
     'Màn hình Full HD, webOS, điều khiển Magic Remote, tiết kiệm điện.'),
    ('TV003', 'Google TV Sony 65 inch 4K OLED',            'Sony',    65, '4K',      42900000, 15,  4, 'tv003.svg',
     'Tấm nền OLED, bộ xử lý Cognitive Processor XR, Acoustic Surface Audio.'),
    ('TV004', 'Smart TV TCL 50 inch 4K',                   'TCL',     50, '4K',       8290000,  8, 15, 'tv004.svg',
     'Viền mỏng, Dolby Audio, Google TV, hỗ trợ điều khiển giọng nói.'),
    ('TV005', 'Smart TV Casper 32 inch HD',                'Casper',  32, 'HD',       3690000,  0, 30, 'tv005.svg',
     'Kích thước gọn cho phòng ngủ, HD Ready, 2 cổng HDMI.'),
    ('TV006', 'Smart TV Samsung 75 inch Neo QLED 8K',      'Samsung', 75, '8K',      89900000, 20,  2, 'tv006.svg',
     'Neo QLED 8K, Quantum Matrix Pro, âm thanh vòm OTS Pro.'),
    ('TV007', 'Smart TV LG 55 inch OLED evo',              'LG',      55, '4K',      32900000, 12,  6, 'tv007.svg',
     'OLED evo, tần số quét 120Hz, phù hợp chơi game và xem phim.'),
    ('TV008', 'Google TV Sony 43 inch Full HD',            'Sony',    43, 'Full HD', 10490000,  0,  9, 'tv008.svg',
     'Bộ xử lý X1, Triluminos Pro, Google TV tích hợp sẵn.');

-- Một hóa đơn mẫu để trang quản lý có dữ liệu xem ngay
INSERT INTO hoa_don (ma_hd, ho_ten, dien_thoai, email, dia_chi, ghi_chu, tong_tien, trang_thai)
VALUES ('HD20260827001', 'Nguyễn Văn An', '0912345678', 'an.nguyen@example.com',
        '12 Nguyễn Trãi, Thanh Xuân, Hà Nội', 'Giao giờ hành chính', 19081000, 'CHO_XU_LY');

INSERT INTO chi_tiet_don_hang (hoa_don_id, san_pham_id, so_luong, don_gia, thanh_tien)
VALUES (1, 1, 1, 12591000, 12591000),   -- TV001 sau giảm 10%
       (1, 5, 1,  3690000,  3690000),   -- TV005 không giảm
       (1, 2, 1,  7115500,  7115500);   -- TV002 sau giảm 5%

-- Cập nhật lại tổng cho khớp 3 dòng chi tiết ở trên
UPDATE hoa_don
SET tong_tien = (SELECT SUM(thanh_tien) FROM chi_tiet_don_hang WHERE hoa_don_id = 1)
WHERE id = 1;
