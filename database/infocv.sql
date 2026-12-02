-- =====================================================================
--  InfoCV – Website cổng thông tin việc làm (Nhóm 8 – Lớp 012012103105)
--  Database: cong_thong_tin_viec_lam  (MySQL 8 / MariaDB 10.4+)
--  Bản đã sửa so với ERD gốc (ERDN8.mwb). Các chỗ sửa được đánh dấu [SỬA].
--  Import: phpMyAdmin > Import > chọn file này   (hoặc: mysql -u root -p < infocv.sql)
--  Đưa lại vào Workbench: File > Import > Reverse Engineer MySQL Create Script...
-- =====================================================================

-- [SỬA] Bỏ schema rỗng "mydb" còn sót trong file .mwb
SET NAMES utf8mb4;
-- Tắt "safe update mode" của MySQL Workbench trong lúc import
-- (các lệnh UPDATE dữ liệu mẫu bên dưới lọc theo tiêu đề, không theo khoá chính => Workbench báo lỗi 1175)
SET SQL_SAFE_UPDATES = 0;
DROP DATABASE IF EXISTS cong_thong_tin_viec_lam;
CREATE DATABASE cong_thong_tin_viec_lam CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cong_thong_tin_viec_lam;

-- ---------------------------------------------------------------------
-- Tài khoản dùng chung cho 3 vai trò
-- [SỬA] thêm cột phục vụ xác thực email, quên mật khẩu, khoá khi sai nhiều lần
-- ---------------------------------------------------------------------
CREATE TABLE dang_nhap (
  ma_dang_nhap      INT AUTO_INCREMENT PRIMARY KEY,
  email             VARCHAR(150) NOT NULL UNIQUE,
  mat_khau          VARCHAR(255) NOT NULL,                 -- password_hash() (bcrypt, đã có salt)
  vai_tro           ENUM('ung_vien','nha_tuyen_dung','quan_tri') NOT NULL,
  trang_thai        ENUM('cho_kich_hoat','hoat_dong','bi_khoa','da_xoa') NOT NULL DEFAULT 'cho_kich_hoat',
  token_xac_thuc    VARCHAR(64)  NULL,                     -- [SỬA] FR02 xác thực email
  han_token_xac_thuc DATETIME   NULL,                     -- [THÊM] link xác thực hết hạn sau 24 giờ
  ly_do_khoa        VARCHAR(255) NULL,                     -- [THÊM] FR19: lý do quản trị viên khoá / xoá tài khoản
  token_dat_lai     VARCHAR(64)  NULL,                     -- [SỬA] FR03 quên mật khẩu
  han_token_dat_lai DATETIME     NULL,
  so_lan_sai        TINYINT UNSIGNED NOT NULL DEFAULT 0,   -- [SỬA] khoá tạm khi sai nhiều lần
  khoa_den          DATETIME     NULL,
  ngay_tao          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE quan_tri_vien (
  ma_quan_tri  INT AUTO_INCREMENT PRIMARY KEY,
  ma_dang_nhap INT NOT NULL UNIQUE,
  ho_ten       VARCHAR(100) NOT NULL,
  CONSTRAINT fk_qtv_dn FOREIGN KEY (ma_dang_nhap) REFERENCES dang_nhap(ma_dang_nhap) ON DELETE CASCADE
) ENGINE=InnoDB;

-- [SỬA] Bỏ cột ma_quan_tri trong ung_vien: admin quản lý TẤT CẢ ứng viên (FR18),
--       không phải mỗi ứng viên gắn với 1 admin.
-- [SỬA] Thêm học vấn, kinh nghiệm, kỹ năng, công khai/riêng tư (FR09)
CREATE TABLE ung_vien (
  ma_ung_vien   INT AUTO_INCREMENT PRIMARY KEY,
  ma_dang_nhap  INT NOT NULL UNIQUE,
  ho_ten        VARCHAR(100) NOT NULL,
  so_dien_thoai VARCHAR(20)  NULL,
  ngay_sinh     DATE         NULL,
  dia_chi       VARCHAR(255) NULL,
  anh_dai_dien  VARCHAR(255) NULL,
  vi_tri_mong_muon VARCHAR(150) NULL,
  hoc_van       TEXT NULL,
  kinh_nghiem   TEXT NULL,
  ky_nang       TEXT NULL,
  cong_khai     TINYINT NOT NULL DEFAULT 0,
  CONSTRAINT fk_uv_dn FOREIGN KEY (ma_dang_nhap) REFERENCES dang_nhap(ma_dang_nhap) ON DELETE CASCADE
) ENGINE=InnoDB;

-- [SỬA] Bỏ ma_quan_tri (FR19). Thêm logo, ảnh bìa, giới thiệu, quy mô (FR06, FR14)
CREATE TABLE nha_tuyen_dung (
  ma_nha_tuyen_dung INT AUTO_INCREMENT PRIMARY KEY,
  ma_dang_nhap  INT NOT NULL UNIQUE,
  ten_cong_ty   VARCHAR(150) NOT NULL,
  so_dien_thoai VARCHAR(20)  NULL,
  dia_chi       VARCHAR(255) NULL,
  website       VARCHAR(255) NULL,
  logo          VARCHAR(255) NULL,
  anh_bia       VARCHAR(255) NULL,
  quy_mo        ENUM('1-9','10-24','25-99','100-499','500-1000','1000+') NULL,
  linh_vuc      VARCHAR(150) NULL,
  gioi_thieu    TEXT NULL,
  da_xac_minh   TINYINT NOT NULL DEFAULT 0,
  CONSTRAINT fk_ntd_dn FOREIGN KEY (ma_dang_nhap) REFERENCES dang_nhap(ma_dang_nhap) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Danh mục (FR21): ngành nghề, địa điểm, cấp bậc
-- [SỬA] Tách địa điểm & cấp bậc thành bảng riêng để lọc chính xác (FR04)
-- ---------------------------------------------------------------------
CREATE TABLE danh_muc (            -- = ngành nghề (giữ tên bảng như ERD gốc)
  ma_danh_muc  INT AUTO_INCREMENT PRIMARY KEY,
  ten_danh_muc VARCHAR(100) NOT NULL UNIQUE,
  bieu_tuong   VARCHAR(50)  NULL,   -- tên icon (xem DANH_SACH_HINH_ANH.md)
  ma_quan_tri  INT NULL,            -- [SỬA] cho phép NULL: xoá admin không làm mất danh mục
  CONSTRAINT fk_dm_qtv FOREIGN KEY (ma_quan_tri) REFERENCES quan_tri_vien(ma_quan_tri) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE dia_diem (
  ma_dia_diem  INT AUTO_INCREMENT PRIMARY KEY,
  ten_dia_diem VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE cap_bac (
  ma_cap_bac  INT AUTO_INCREMENT PRIMARY KEY,
  ten_cap_bac VARCHAR(100) NOT NULL UNIQUE,
  thu_tu      TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Việc làm
-- [SỬA] Thêm địa điểm, cấp bậc, hình thức, kinh nghiệm (FR04), yêu cầu, quyền lợi (FR05),
--       ngày đăng, lượt xem (FR15), nổi bật (FR17)
-- ---------------------------------------------------------------------
CREATE TABLE viec_lam (
  ma_viec_lam       INT AUTO_INCREMENT PRIMARY KEY,
  ma_nha_tuyen_dung INT NOT NULL,
  ma_danh_muc       INT NOT NULL,
  ma_dia_diem       INT NOT NULL,
  ma_cap_bac        INT NOT NULL,
  tieu_de           VARCHAR(200) NOT NULL,
  mo_ta             TEXT NOT NULL,
  yeu_cau           TEXT NULL,
  quyen_loi         TEXT NULL,
  thu_nhap          TEXT NULL,                  -- chi tiết thu nhập (lương cứng, thưởng, hoa hồng…)
  thoi_gian_lam_viec VARCHAR(255) NULL,
  hoc_van           ENUM('khong_yeu_cau','thpt','trung_cap','cao_dang','dai_hoc') NOT NULL DEFAULT 'khong_yeu_cau',
  tu_khoa           VARCHAR(255) NULL,          -- chuyên môn/kỹ năng, cách nhau bằng dấu phẩy (hiện dạng thẻ)
  luong_toi_thieu   DECIMAL(12,0) NULL,      -- NULL cả 2 = "Thoả thuận"
  luong_toi_da      DECIMAL(12,0) NULL,
  hinh_thuc         ENUM('toan_thoi_gian','ban_thoi_gian','thuc_tap','tu_xa') NOT NULL DEFAULT 'toan_thoi_gian',
  kinh_nghiem       ENUM('khong_yeu_cau','duoi_1_nam','1_3_nam','3_5_nam','tren_5_nam') NOT NULL DEFAULT 'khong_yeu_cau',
  so_luong          SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  dia_chi_lam_viec  VARCHAR(255) NULL,
  han_nop           DATE NOT NULL,
  ngay_dang         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  luot_xem          INT UNSIGNED NOT NULL DEFAULT 0,
  noi_bat_den       DATE NULL,              -- tin VIP/nổi bật đến ngày nào
  trang_thai        ENUM('cho_duyet','dang_tuyen','da_dong','bi_tu_choi') NOT NULL DEFAULT 'cho_duyet',
  CONSTRAINT fk_vl_ntd FOREIGN KEY (ma_nha_tuyen_dung) REFERENCES nha_tuyen_dung(ma_nha_tuyen_dung) ON DELETE CASCADE,
  CONSTRAINT fk_vl_dm  FOREIGN KEY (ma_danh_muc) REFERENCES danh_muc(ma_danh_muc),
  CONSTRAINT fk_vl_dd  FOREIGN KEY (ma_dia_diem) REFERENCES dia_diem(ma_dia_diem),
  CONSTRAINT fk_vl_cb  FOREIGN KEY (ma_cap_bac)  REFERENCES cap_bac(ma_cap_bac),
  -- Lương tối thiểu <= tối đa: kiểm tra trong PHP (nha-tuyen-dung/tin-dang-form.php)
  INDEX idx_viec_lam_tim_kiem (trang_thai, han_nop, ma_danh_muc, ma_dia_diem),
  FULLTEXT INDEX ft_viec_lam (tieu_de, mo_ta)
) ENGINE=InnoDB;

CREATE TABLE duyet_tin (
  ma_duyet    INT AUTO_INCREMENT PRIMARY KEY,
  ma_viec_lam INT NOT NULL,
  ma_quan_tri INT NOT NULL,
  ket_qua     ENUM('duyet','tu_choi') NOT NULL,
  ly_do       VARCHAR(255) NULL,
  ngay_duyet  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_duyet_vl  FOREIGN KEY (ma_viec_lam) REFERENCES viec_lam(ma_viec_lam) ON DELETE CASCADE,
  CONSTRAINT fk_duyet_qtv FOREIGN KEY (ma_quan_tri) REFERENCES quan_tri_vien(ma_quan_tri)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- CV & đơn ứng tuyển
-- [SỬA] cv có UNIQUE(ma_cv, ma_ung_vien) để don_ung_tuyen tham chiếu bằng khoá ngoại KÉP.
--       => MySQL tự chặn trường hợp nộp CV của người khác.
-- ---------------------------------------------------------------------
CREATE TABLE cv (
  ma_cv          INT AUTO_INCREMENT PRIMARY KEY,
  ma_ung_vien    INT NOT NULL,
  tieu_de        VARCHAR(150) NOT NULL,
  duong_dan_file VARCHAR(255) NULL,            -- CV tải lên (PDF/DOCX); NULL nếu là CV tạo online
  ma_cv_online   INT NULL UNIQUE,              -- [MỚI] CV tạo bằng trình soạn CV online
  ngay_tai_len   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cv_ung_vien (ma_cv, ma_ung_vien),
  CONSTRAINT fk_cv_uv FOREIGN KEY (ma_ung_vien) REFERENCES ung_vien(ma_ung_vien) ON DELETE CASCADE
) ENGINE=InnoDB;

-- [MỚI] CV tạo online: lưu nội dung dạng JSON, hiển thị bằng mẫu (chuyen-nghiep / hien-dai / toi-gian)
CREATE TABLE cv_online (
  ma_cv_online  INT AUTO_INCREMENT PRIMARY KEY,
  ma_ung_vien   INT NOT NULL,
  tieu_de       VARCHAR(150) NOT NULL,
  mau           VARCHAR(30) NOT NULL DEFAULT 'chuyen-nghiep',
  mau_sac       CHAR(7) NOT NULL DEFAULT '#0D3B66',
  du_lieu       LONGTEXT NOT NULL,              -- JSON: họ tên, liên hệ, học vấn[], kinh nghiệm[], kỹ năng[]…
  ngay_tao      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_cap_nhat DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cvo_uv FOREIGN KEY (ma_ung_vien) REFERENCES ung_vien(ma_ung_vien) ON DELETE CASCADE
) ENGINE=InnoDB;
ALTER TABLE cv ADD CONSTRAINT fk_cv_online FOREIGN KEY (ma_cv_online) REFERENCES cv_online(ma_cv_online) ON DELETE CASCADE;

CREATE TABLE don_ung_tuyen (
  ma_don         INT AUTO_INCREMENT PRIMARY KEY,
  ma_ung_vien    INT NOT NULL,
  ma_viec_lam    INT NOT NULL,
  ma_cv          INT NOT NULL,
  thu_gioi_thieu TEXT NULL,
  trang_thai     ENUM('da_nop','da_xem','phong_van','trung_tuyen','tu_choi') NOT NULL DEFAULT 'da_nop',
  ngay_nop       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ngay_cap_nhat  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mot_don_moi_tin (ma_ung_vien, ma_viec_lam),      -- FR10 không ứng tuyển trùng
  CONSTRAINT fk_don_vl FOREIGN KEY (ma_viec_lam) REFERENCES viec_lam(ma_viec_lam) ON DELETE CASCADE,
  -- [SỬA] khoá ngoại kép: CV phải thuộc đúng ứng viên nộp đơn
  CONSTRAINT fk_don_cv_uv FOREIGN KEY (ma_cv, ma_ung_vien) REFERENCES cv(ma_cv, ma_ung_vien) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE viec_lam_da_luu (
  ma_ung_vien INT NOT NULL,
  ma_viec_lam INT NOT NULL,
  ngay_luu    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_ung_vien, ma_viec_lam),
  CONSTRAINT fk_luu_uv FOREIGN KEY (ma_ung_vien) REFERENCES ung_vien(ma_ung_vien) ON DELETE CASCADE,
  CONSTRAINT fk_luu_vl FOREIGN KEY (ma_viec_lam) REFERENCES viec_lam(ma_viec_lam) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- [SỬA] FR12: đánh giá CÔNG TY (ERD gốc đánh giá việc làm)
-- ---------------------------------------------------------------------
CREATE TABLE danh_gia (
  ma_danh_gia       INT AUTO_INCREMENT PRIMARY KEY,
  ma_ung_vien       INT NOT NULL,
  ma_nha_tuyen_dung INT NOT NULL,
  so_sao            TINYINT NOT NULL CHECK (so_sao BETWEEN 1 AND 5),
  nhan_xet          TEXT NULL,
  trang_thai        ENUM('hien','an') NOT NULL DEFAULT 'hien',
  ngay_danh_gia     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  phan_hoi          TEXT NULL,       -- [THÊM] phản hồi của công ty cho đánh giá này
  ngay_phan_hoi     DATETIME NULL,
  UNIQUE KEY uq_mot_danh_gia_moi_cong_ty (ma_ung_vien, ma_nha_tuyen_dung),
  CONSTRAINT fk_dg_uv  FOREIGN KEY (ma_ung_vien) REFERENCES ung_vien(ma_ung_vien) ON DELETE CASCADE,
  CONSTRAINT fk_dg_ntd FOREIGN KEY (ma_nha_tuyen_dung) REFERENCES nha_tuyen_dung(ma_nha_tuyen_dung) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tin tức – cẩm nang
-- ---------------------------------------------------------------------
CREATE TABLE tin_tuc (
  ma_tin_tuc  INT AUTO_INCREMENT PRIMARY KEY,
  ma_quan_tri INT NULL,
  chuyen_muc  ENUM('ky_nang_cv','phong_van','nghe_nghiep','thi_truong','tin_tuyen_dung','tin_nganh') NOT NULL DEFAULT 'nghe_nghiep',  -- 3 mục đầu: Cẩm nang; 3 mục sau: Tin tức
  tieu_de     VARCHAR(200) NOT NULL,
  tom_tat     VARCHAR(300) NULL,
  noi_dung    TEXT NOT NULL,
  anh_bia     VARCHAR(255) NULL,
  luot_xem    INT UNSIGNED NOT NULL DEFAULT 0,
  trang_thai  ENUM('nhap','dang','an') NOT NULL DEFAULT 'nhap',
  ngay_dang   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_tt_qtv FOREIGN KEY (ma_quan_tri) REFERENCES quan_tri_vien(ma_quan_tri) ON DELETE SET NULL
) ENGINE=InnoDB;

-- [SỬA] FR12: bình luận bài viết / việc làm (chưa có trong ERD gốc)
CREATE TABLE binh_luan (
  ma_binh_luan INT AUTO_INCREMENT PRIMARY KEY,
  ma_dang_nhap INT NOT NULL,
  ma_tin_tuc   INT NULL,
  ma_viec_lam  INT NULL,
  ma_binh_luan_cha INT NULL,   -- [THÊM] NULL = câu hỏi; có giá trị = câu trả lời cho bình luận đó (hỏi đáp có luồng)
  noi_dung     TEXT NOT NULL,
  trang_thai   ENUM('hien','an') NOT NULL DEFAULT 'hien',
  ngay_tao     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  -- Mỗi bình luận thuộc đúng 1 đối tượng (tin tức HOẶC việc làm) – kiểm tra trong PHP
  -- (MySQL không cho CHECK trên cột có khoá ngoại ON DELETE CASCADE)
  CONSTRAINT fk_bl_dn FOREIGN KEY (ma_dang_nhap) REFERENCES dang_nhap(ma_dang_nhap) ON DELETE CASCADE,
  CONSTRAINT fk_bl_tt FOREIGN KEY (ma_tin_tuc)  REFERENCES tin_tuc(ma_tin_tuc) ON DELETE CASCADE,
  CONSTRAINT fk_bl_vl FOREIGN KEY (ma_viec_lam) REFERENCES viec_lam(ma_viec_lam) ON DELETE CASCADE,
  CONSTRAINT fk_bl_cha FOREIGN KEY (ma_binh_luan_cha) REFERENCES binh_luan(ma_binh_luan) ON DELETE CASCADE,   -- xoá câu hỏi => xoá luôn câu trả lời
  INDEX idx_bl_viec (ma_viec_lam, ma_binh_luan_cha, trang_thai)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Báo cáo tin đáng ngờ (FR08, FR22)
-- [SỬA] ma_dang_nhap thay cho ma_ung_vien: mọi người dùng đăng nhập đều báo cáo được
-- ---------------------------------------------------------------------
-- [THÊM] Nhật ký email hệ thống gửi đi (xác thực tài khoản, đặt lại mật khẩu, phản hồi hồ sơ ứng tuyển)
CREATE TABLE email_da_gui (
  ma_email    INT AUTO_INCREMENT PRIMARY KEY,
  nguoi_nhan  VARCHAR(191) NOT NULL,
  tieu_de     VARCHAR(200) NOT NULL,
  noi_dung    MEDIUMTEXT NOT NULL,
  loai        VARCHAR(30) NOT NULL DEFAULT 'khac',      -- xac_thuc | dat_lai_mk | phan_hoi_ho_so | khac
  trang_thai  ENUM('da_gui','loi','chua_cau_hinh') NOT NULL,
  loi         VARCHAR(255) NULL,
  ngay_gui    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_email_ngay (ngay_gui)
) ENGINE=InnoDB;

CREATE TABLE bao_cao (
  ma_bao_cao    INT AUTO_INCREMENT PRIMARY KEY,
  ma_dang_nhap  INT NOT NULL,
  -- [SỬA] Báo cáo 1 trong 3 đối tượng: tin tuyển dụng, bình luận/hỏi đáp, hoặc đánh giá công ty
  --       (đúng 1 cột có giá trị – kiểm tra trong PHP, file bao-cao.php)
  ma_viec_lam   INT NULL,
  ma_binh_luan  INT NULL,
  ma_danh_gia   INT NULL,
  ma_quan_tri   INT NULL,
  ly_do         ENUM('lua_dao','noi_dung_sai_su_that','thong_tin_nhay_cam','ngon_tu','pha_dam','khac') NOT NULL,
  noi_dung      TEXT NOT NULL,
  trang_thai    ENUM('cho_xu_ly','dang_xem_xet','da_xu_ly','bac_bo') NOT NULL DEFAULT 'cho_xu_ly',
  ngay_bao_cao  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ghi_chu_xu_ly VARCHAR(255) NULL,
  ngay_xu_ly    DATETIME NULL,
  UNIQUE KEY uq_mot_bao_cao_moi_tin (ma_dang_nhap, ma_viec_lam),
  UNIQUE KEY uq_mot_bao_cao_moi_bl (ma_dang_nhap, ma_binh_luan),
  UNIQUE KEY uq_mot_bao_cao_moi_dg (ma_dang_nhap, ma_danh_gia),
  INDEX idx_bao_cao_xu_ly (trang_thai),
  CONSTRAINT fk_bc_dn  FOREIGN KEY (ma_dang_nhap) REFERENCES dang_nhap(ma_dang_nhap) ON DELETE CASCADE,
  CONSTRAINT fk_bc_vl  FOREIGN KEY (ma_viec_lam) REFERENCES viec_lam(ma_viec_lam) ON DELETE CASCADE,
  CONSTRAINT fk_bc_bl  FOREIGN KEY (ma_binh_luan) REFERENCES binh_luan(ma_binh_luan) ON DELETE CASCADE,
  CONSTRAINT fk_bc_dg  FOREIGN KEY (ma_danh_gia) REFERENCES danh_gia(ma_danh_gia) ON DELETE CASCADE,
  CONSTRAINT fk_bc_qtv FOREIGN KEY (ma_quan_tri) REFERENCES quan_tri_vien(ma_quan_tri) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- [SỬA] FR13: theo dõi công ty, đăng ký nhận việc làm, thông báo
-- ---------------------------------------------------------------------
CREATE TABLE theo_doi_cong_ty (
  ma_ung_vien       INT NOT NULL,
  ma_nha_tuyen_dung INT NOT NULL,
  ngay_theo_doi     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (ma_ung_vien, ma_nha_tuyen_dung),
  CONSTRAINT fk_td_uv  FOREIGN KEY (ma_ung_vien) REFERENCES ung_vien(ma_ung_vien) ON DELETE CASCADE,
  CONSTRAINT fk_td_ntd FOREIGN KEY (ma_nha_tuyen_dung) REFERENCES nha_tuyen_dung(ma_nha_tuyen_dung) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE dang_ky_nhan_tin (
  ma_dang_ky  INT AUTO_INCREMENT PRIMARY KEY,
  ma_ung_vien INT NOT NULL,
  tu_khoa     VARCHAR(100) NULL,
  ma_danh_muc INT NULL,
  ma_dia_diem INT NULL,
  tan_suat    ENUM('hang_ngay','hang_tuan') NOT NULL DEFAULT 'hang_tuan',
  ngay_tao    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_dk_uv FOREIGN KEY (ma_ung_vien) REFERENCES ung_vien(ma_ung_vien) ON DELETE CASCADE,
  CONSTRAINT fk_dk_dm FOREIGN KEY (ma_danh_muc) REFERENCES danh_muc(ma_danh_muc) ON DELETE SET NULL,
  CONSTRAINT fk_dk_dd FOREIGN KEY (ma_dia_diem) REFERENCES dia_diem(ma_dia_diem) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE thong_bao (
  ma_thong_bao INT AUTO_INCREMENT PRIMARY KEY,
  ma_dang_nhap INT NOT NULL,
  noi_dung     VARCHAR(255) NOT NULL,
  lien_ket     VARCHAR(255) NULL,
  da_doc       TINYINT NOT NULL DEFAULT 0,
  ngay_tao     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tb_chua_doc (ma_dang_nhap, da_doc),
  CONSTRAINT fk_tb_dn FOREIGN KEY (ma_dang_nhap) REFERENCES dang_nhap(ma_dang_nhap) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Quảng cáo / banner (giữ từ ERD gốc – nhớ BỔ SUNG vào bản đặc tả)
CREATE TABLE quang_cao (
  ma_quang_cao       INT AUTO_INCREMENT PRIMARY KEY,
  ma_quan_tri        INT NULL,
  tieu_de            VARCHAR(150) NOT NULL,
  hinh_anh           VARCHAR(255) NOT NULL,
  duong_dan_lien_ket VARCHAR(255) NULL,
  vi_tri             ENUM('trang_chu','thanh_ben','chi_tiet_viec') NOT NULL,
  ngay_bat_dau       DATE NOT NULL,
  ngay_ket_thuc      DATE NOT NULL,
  trang_thai         ENUM('hien_thi','tam_an','het_han') NOT NULL DEFAULT 'hien_thi',
  -- Ngày bắt đầu <= ngày kết thúc: kiểm tra trong PHP (admin/quang-cao.php)
  CONSTRAINT fk_qc_qtv FOREIGN KEY (ma_quan_tri) REFERENCES quan_tri_vien(ma_quan_tri) ON DELETE SET NULL
) ENGINE=InnoDB;

-- [SỬA] FR23: đếm lượt truy cập THẬT (footer + trang chủ + thống kê). KHÔNG có dữ liệu mẫu.
--   so_luot        = số lượt truy cập (phiên, hết phiên sau 30 phút không thao tác)
--   so_khach       = số trình duyệt khác nhau trong ngày
--   luot_xem_trang = tổng số trang được mở
CREATE TABLE luot_truy_cap (
  ngay           DATE PRIMARY KEY,
  so_luot        INT UNSIGNED NOT NULL DEFAULT 0,
  so_khach       INT UNSIGNED NOT NULL DEFAULT 0,
  luot_xem_trang INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Lượt truy cập theo từng giờ trong ngày (biểu đồ "Hôm nay theo giờ")
CREATE TABLE luot_truy_cap_gio (
  ngay    DATE NOT NULL,
  gio     TINYINT UNSIGNED NOT NULL,
  so_luot INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (ngay, gio)
) ENGINE=InnoDB;

-- Phiên đang xem web (đếm "đang trực tuyến" = hoạt động trong 5 phút gần nhất)
CREATE TABLE truc_tuyen (
  ma_phien CHAR(32) PRIMARY KEY,
  lan_cuoi DATETIME NOT NULL,
  INDEX idx_tt_lan_cuoi (lan_cuoi)
) ENGINE=InnoDB;


-- =====================================================================
--  DỮ LIỆU MẪU  (mật khẩu mọi tài khoản mẫu: 123456)
-- =====================================================================
SET @pw = '$2y$10$TS.RHVVKHuTF/75UTt2pVueVkOSPYdMJW9IJS59xYSkELLi64HFBC';

INSERT INTO dang_nhap (ma_dang_nhap, email, mat_khau, vai_tro, trang_thai) VALUES
 (1,'admin@infocv.vn',@pw,'quan_tri','hoat_dong'),
 (2,'hr@fptsoftware.vn',@pw,'nha_tuyen_dung','hoat_dong'),
 (3,'tuyendung@vinamilk.vn',@pw,'nha_tuyen_dung','hoat_dong'),
 (4,'hr@techcombank.vn',@pw,'nha_tuyen_dung','hoat_dong'),
 (5,'jobs@saigonlogistics.vn',@pw,'nha_tuyen_dung','hoat_dong'),
 (6,'ungvien@gmail.com',@pw,'ung_vien','hoat_dong'),
 (7,'minhanh@gmail.com',@pw,'ung_vien','hoat_dong'),
 -- Ứng viên mẫu chỉ dùng để có sẵn đánh giá công ty (email hư cấu, đuôi example.com)
 (8,'hoangphuc@example.com',@pw,'ung_vien','hoat_dong'),
 (9,'thutrang@example.com',@pw,'ung_vien','hoat_dong'),
 (10,'quockhanh@example.com',@pw,'ung_vien','hoat_dong'),
 (11,'ngochan@example.com',@pw,'ung_vien','hoat_dong'),
 (12,'thanhtam@example.com',@pw,'ung_vien','hoat_dong');

INSERT INTO quan_tri_vien (ma_quan_tri, ma_dang_nhap, ho_ten) VALUES (1,1,'Quản trị InfoCV');

-- Tên công ty mẫu là hư cấu (đổi tên nếu cần)
INSERT INTO nha_tuyen_dung (ma_nha_tuyen_dung, ma_dang_nhap, ten_cong_ty, so_dien_thoai, dia_chi, website, quy_mo, linh_vuc, gioi_thieu, da_xac_minh) VALUES
 (1,2,'Công ty TNHH Phần mềm Sao Việt','028 3812 0001','Tòa nhà A, Quận 7, TP.HCM','https://saoviet.example','500-1000','Công nghệ thông tin','Sao Việt phát triển phần mềm cho khách hàng trong và ngoài nước, môi trường trẻ, nhiều cơ hội đào tạo.',1),
 (2,3,'Công ty CP Thực phẩm Xanh','028 3812 0002','KCN Tân Bình, TP.HCM','https://thucphamxanh.example','1000+','Sản xuất – FMCG','Doanh nghiệp sản xuất thực phẩm với hệ thống phân phối toàn quốc.',1),
 (3,4,'Ngân hàng TMCP Phương Nam Số','024 3812 0003','Hoàn Kiếm, Hà Nội','https://phuongnamso.example','1000+','Tài chính – Ngân hàng','Ngân hàng số định hướng khách hàng trẻ, đẩy mạnh chuyển đổi số.',1),
 (4,5,'Saigon Logistics JSC','028 3812 0004','Quận 2, TP.HCM','https://sglogistics.example','100-499','Vận tải – Logistics','Dịch vụ kho vận, giao nhận và chuỗi cung ứng.',0);

-- Logo cho 4 công ty mẫu (logo do nhóm tự thiết kế – công ty hư cấu; file nằm trong uploads/logo/)
UPDATE nha_tuyen_dung SET logo='logo/demo-sao-viet.png' WHERE ma_nha_tuyen_dung=1;
UPDATE nha_tuyen_dung SET logo='logo/demo-thuc-pham-xanh.png' WHERE ma_nha_tuyen_dung=2;
UPDATE nha_tuyen_dung SET logo='logo/demo-phuong-nam-so.png' WHERE ma_nha_tuyen_dung=3;
UPDATE nha_tuyen_dung SET logo='logo/demo-saigon-logistics.png' WHERE ma_nha_tuyen_dung=4;
-- Ảnh bìa công ty mẫu (uploads/anh/)
UPDATE nha_tuyen_dung SET anh_bia='anh/demo-bia-sao-viet.jpg' WHERE ma_nha_tuyen_dung=1;
UPDATE nha_tuyen_dung SET anh_bia='anh/demo-bia-thuc-pham-xanh.jpg' WHERE ma_nha_tuyen_dung=2;
UPDATE nha_tuyen_dung SET anh_bia='anh/demo-bia-phuong-nam-so.jpg' WHERE ma_nha_tuyen_dung=3;
UPDATE nha_tuyen_dung SET anh_bia='anh/demo-bia-saigon-logistics.jpg' WHERE ma_nha_tuyen_dung=4;

INSERT INTO ung_vien (ma_ung_vien, ma_dang_nhap, ho_ten, so_dien_thoai, ngay_sinh, dia_chi, vi_tri_mong_muon, hoc_van, kinh_nghiem, ky_nang, cong_khai) VALUES
 (1,6,'Nguyễn Văn An','0901000001','2004-05-12','TP.HCM','Lập trình viên PHP','ĐH Giao thông Vận tải TP.HCM – CNTT (2022–2026)','Thực tập sinh web 3 tháng tại công ty phần mềm','HTML, CSS, JavaScript, PHP, MySQL',1),
 (2,7,'Trần Minh Anh','0901000002','2003-09-01','Hà Nội','Nhân viên Marketing','ĐH Kinh tế – Marketing','1 năm làm content marketing','Viết nội dung, SEO, Canva',0),
 (3,8,'Lê Hoàng Phúc',NULL,NULL,'TP.HCM','Kỹ sư phần mềm',NULL,NULL,NULL,0),
 (4,9,'Phạm Thu Trang',NULL,NULL,'Hà Nội','Chuyên viên tài chính',NULL,NULL,NULL,0),
 (5,10,'Võ Quốc Khánh',NULL,NULL,'TP.HCM','Nhân viên kho vận',NULL,NULL,NULL,0),
 (6,11,'Đặng Ngọc Hân',NULL,NULL,'Bình Dương','Nhân viên QC',NULL,NULL,NULL,0),
 (7,12,'Bùi Thanh Tâm',NULL,NULL,'Đà Nẵng','Nhân viên kinh doanh',NULL,NULL,NULL,0);

INSERT INTO danh_muc (ma_danh_muc, ten_danh_muc, bieu_tuong, ma_quan_tri) VALUES
 (1,'Công nghệ thông tin','code',1),(2,'Kinh doanh – Bán hàng','briefcase',1),(3,'Marketing – Truyền thông','megaphone',1),
 (4,'Kế toán – Tài chính','calculator',1),(5,'Nhân sự – Hành chính','users',1),(6,'Vận tải – Logistics','truck',1),
 (7,'Sản xuất','factory',1),(8,'Thiết kế – Sáng tạo','palette',1);

INSERT INTO dia_diem (ma_dia_diem, ten_dia_diem) VALUES
 (1,'TP. Hồ Chí Minh'),(2,'Hà Nội'),(3,'Đà Nẵng'),(4,'Bình Dương'),(5,'Cần Thơ'),(6,'Đồng Nai'),(7,'Hải Phòng'),(8,'Toàn quốc');

INSERT INTO cap_bac (ma_cap_bac, ten_cap_bac, thu_tu) VALUES
 (1,'Thực tập sinh',1),(2,'Nhân viên',2),(3,'Trưởng nhóm',3),(4,'Trưởng phòng',4),(5,'Giám đốc',5);

INSERT INTO viec_lam (ma_viec_lam, ma_nha_tuyen_dung, ma_danh_muc, ma_dia_diem, ma_cap_bac, tieu_de, mo_ta, yeu_cau, quyen_loi, luong_toi_thieu, luong_toi_da, hinh_thuc, kinh_nghiem, so_luong, dia_chi_lam_viec, han_nop, ngay_dang, luot_xem, noi_bat_den, trang_thai) VALUES
 (1,1,1,1,2,'Lập trình viên PHP (Laravel)','Phát triển và bảo trì các hệ thống web cho khách hàng.\nPhối hợp với nhóm thiết kế và kiểm thử.','Tốt nghiệp CNTT hoặc tương đương.\nThành thạo PHP, MySQL; biết Laravel là lợi thế.','Lương tháng 13, thưởng dự án.\nBảo hiểm đầy đủ, 12 ngày phép.',15000000,25000000,'toan_thoi_gian','1_3_nam',3,'Quận 7, TP.HCM',DATE_ADD(CURDATE(),INTERVAL 30 DAY),NOW() - INTERVAL 1 DAY,152,DATE_ADD(CURDATE(),INTERVAL 15 DAY),'dang_tuyen'),
 (2,1,1,1,1,'Thực tập sinh Front-end (HTML/CSS/JS)','Tham gia dựng giao diện web theo thiết kế Figma.','Sinh viên năm 3–4 ngành CNTT.\nBiết HTML, CSS, JavaScript cơ bản.','Hỗ trợ 4 triệu/tháng, có mentor kèm.',4000000,4000000,'thuc_tap','khong_yeu_cau',5,'Quận 7, TP.HCM',DATE_ADD(CURDATE(),INTERVAL 20 DAY),NOW() - INTERVAL 2 DAY,310,DATE_ADD(CURDATE(),INTERVAL 10 DAY),'dang_tuyen'),
 (3,2,2,1,2,'Nhân viên kinh doanh kênh siêu thị','Chăm sóc hệ thống siêu thị khu vực được phân công.','Giao tiếp tốt, có xe máy.','Lương cứng + hoa hồng, phụ cấp xăng xe.',10000000,18000000,'toan_thoi_gian','duoi_1_nam',10,'Tân Bình, TP.HCM',DATE_ADD(CURDATE(),INTERVAL 25 DAY),NOW() - INTERVAL 3 DAY,98,NULL,'dang_tuyen'),
 (4,3,4,2,2,'Chuyên viên phân tích tài chính','Phân tích báo cáo tài chính, hỗ trợ ra quyết định tín dụng.','Tốt nghiệp Tài chính/Kế toán, tiếng Anh tốt.','Thu nhập cạnh tranh, khám sức khoẻ hằng năm.',20000000,30000000,'toan_thoi_gian','1_3_nam',2,'Hoàn Kiếm, Hà Nội',DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 1 DAY,75,DATE_ADD(CURDATE(),INTERVAL 20 DAY),'dang_tuyen'),
 (5,3,3,2,3,'Trưởng nhóm Digital Marketing','Lập kế hoạch và triển khai chiến dịch marketing số.','3 năm kinh nghiệm, từng quản lý nhóm.','Thưởng KPI, du lịch hằng năm.',NULL,NULL,'toan_thoi_gian','3_5_nam',1,'Hoàn Kiếm, Hà Nội',DATE_ADD(CURDATE(),INTERVAL 15 DAY),NOW() - INTERVAL 5 DAY,60,NULL,'dang_tuyen'),
 (6,4,6,1,2,'Nhân viên điều phối vận tải','Điều phối xe, theo dõi lộ trình giao hàng.','Cẩn thận, biết Excel.','Lương ổn định, làm giờ hành chính.',9000000,12000000,'toan_thoi_gian','khong_yeu_cau',4,'Quận 2, TP.HCM',DATE_ADD(CURDATE(),INTERVAL 30 DAY),NOW() - INTERVAL 4 DAY,40,NULL,'dang_tuyen'),
 (7,2,5,4,2,'Nhân viên hành chính nhân sự','Quản lý hồ sơ nhân sự, chấm công, tính lương.','Biết luật lao động cơ bản.','Môi trường ổn định, xe đưa đón.',9000000,13000000,'toan_thoi_gian','1_3_nam',1,'Thuận An, Bình Dương',DATE_ADD(CURDATE(),INTERVAL 18 DAY),NOW() - INTERVAL 6 DAY,33,NULL,'dang_tuyen'),
 (8,1,8,3,2,'UI/UX Designer','Thiết kế giao diện ứng dụng web và mobile.','Thành thạo Figma, có portfolio.','Làm việc hybrid, máy MacBook.',14000000,22000000,'tu_xa','1_3_nam',1,'Đà Nẵng',DATE_ADD(CURDATE(),INTERVAL 22 DAY),NOW() - INTERVAL 2 DAY,120,NULL,'dang_tuyen'),
 (9,4,6,1,1,'Thực tập sinh Xuất nhập khẩu','Hỗ trợ chứng từ xuất nhập khẩu.','Sinh viên năm cuối ngành Logistics/Ngoại thương.','Phụ cấp 3 triệu/tháng.',3000000,3000000,'thuc_tap','khong_yeu_cau',2,'Quận 2, TP.HCM',DATE_ADD(CURDATE(),INTERVAL 12 DAY),NOW(),5,NULL,'cho_duyet');

INSERT INTO duyet_tin (ma_viec_lam, ma_quan_tri, ket_qua) VALUES (1,1,'duyet'),(2,1,'duyet'),(3,1,'duyet'),(4,1,'duyet'),(5,1,'duyet'),(6,1,'duyet'),(7,1,'duyet'),(8,1,'duyet');

-- Thêm tin mẫu để mỗi chuyên mục trên trang chủ có đủ tin
INSERT INTO viec_lam (ma_viec_lam, ma_nha_tuyen_dung, ma_danh_muc, ma_dia_diem, ma_cap_bac, tieu_de, mo_ta, yeu_cau, quyen_loi, luong_toi_thieu, luong_toi_da, hinh_thuc, kinh_nghiem, so_luong, dia_chi_lam_viec, han_nop, ngay_dang, luot_xem, noi_bat_den, trang_thai) VALUES
 (10,1,1,1,2,'Lập trình viên Mobile (Flutter)','Thực hiện các công việc liên quan đến vị trí lập trình viên mobile (flutter) theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',14000000,24000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 30 DAY),NOW() - INTERVAL 3 DAY - INTERVAL 10 HOUR,170,NULL,'dang_tuyen'),
 (11,1,1,3,3,'Trưởng nhóm Kiểm thử phần mềm (QA Lead)','Thực hiện các công việc liên quan đến vị trí trưởng nhóm kiểm thử phần mềm (qa lead) theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',25000000,35000000,'toan_thoi_gian','3_5_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 31 DAY),NOW() - INTERVAL 4 DAY - INTERVAL 11 HOUR,7,NULL,'dang_tuyen'),
 (12,3,4,2,2,'Kế toán tổng hợp','Thực hiện các công việc liên quan đến vị trí kế toán tổng hợp theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',12000000,16000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 32 DAY),NOW() - INTERVAL 2 DAY - INTERVAL 12 HOUR,44,NULL,'dang_tuyen'),
 (13,2,4,1,2,'Kế toán công nợ','Thực hiện các công việc liên quan đến vị trí kế toán công nợ theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',9000000,12000000,'toan_thoi_gian','duoi_1_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 33 DAY),NOW() - INTERVAL 3 DAY - INTERVAL 13 HOUR,81,NULL,'dang_tuyen'),
 (14,4,4,1,1,'Thực tập sinh Kế toán','Thực hiện các công việc liên quan đến vị trí thực tập sinh kế toán theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',3000000,3000000,'thuc_tap','khong_yeu_cau',2,NULL,DATE_ADD(CURDATE(),INTERVAL 34 DAY),NOW() - INTERVAL 5 DAY - INTERVAL 14 HOUR,118,NULL,'dang_tuyen'),
 (15,3,2,2,2,'Chuyên viên tư vấn khách hàng cá nhân','Thực hiện các công việc liên quan đến vị trí chuyên viên tư vấn khách hàng cá nhân theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',12000000,20000000,'toan_thoi_gian','duoi_1_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 35 DAY),NOW() - INTERVAL 15 HOUR,155,NULL,'dang_tuyen'),
 (16,4,2,1,2,'Nhân viên kinh doanh dịch vụ Logistics','Thực hiện các công việc liên quan đến vị trí nhân viên kinh doanh dịch vụ logistics theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',10000000,25000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 36 DAY),NOW() - INTERVAL 2 DAY - INTERVAL 16 HOUR,192,NULL,'dang_tuyen'),
 (17,1,2,1,2,'Nhân viên kinh doanh phần mềm','Thực hiện các công việc liên quan đến vị trí nhân viên kinh doanh phần mềm theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',12000000,22000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 37 DAY),NOW() - INTERVAL 4 DAY - INTERVAL 17 HOUR,29,NULL,'dang_tuyen'),
 (18,2,3,1,2,'Nhân viên Content Marketing','Thực hiện các công việc liên quan đến vị trí nhân viên content marketing theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',9000000,13000000,'toan_thoi_gian','duoi_1_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 38 DAY),NOW() - INTERVAL 2 DAY - INTERVAL 18 HOUR,66,NULL,'dang_tuyen'),
 (19,1,3,1,1,'Thực tập sinh Social Media','Thực hiện các công việc liên quan đến vị trí thực tập sinh social media theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',3000000,4000000,'thuc_tap','khong_yeu_cau',2,NULL,DATE_ADD(CURDATE(),INTERVAL 39 DAY),NOW() - INTERVAL 3 DAY - INTERVAL 19 HOUR,103,NULL,'dang_tuyen'),
 (20,3,3,2,2,'Chuyên viên SEO','Thực hiện các công việc liên quan đến vị trí chuyên viên seo theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',13000000,18000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 6 DAY - INTERVAL 20 HOUR,140,NULL,'dang_tuyen'),
 (21,3,5,2,2,'Chuyên viên tuyển dụng (Recruiter)','Thực hiện các công việc liên quan đến vị trí chuyên viên tuyển dụng (recruiter) theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',11000000,16000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 41 DAY),NOW() - INTERVAL 21 HOUR,177,NULL,'dang_tuyen'),
 (22,1,5,1,1,'Thực tập sinh Nhân sự','Thực hiện các công việc liên quan đến vị trí thực tập sinh nhân sự theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',3000000,3000000,'thuc_tap','khong_yeu_cau',2,NULL,DATE_ADD(CURDATE(),INTERVAL 42 DAY),NOW() - INTERVAL 2 DAY - INTERVAL 22 HOUR,14,NULL,'dang_tuyen'),
 (23,4,5,1,2,'Nhân viên hành chính văn phòng','Thực hiện các công việc liên quan đến vị trí nhân viên hành chính văn phòng theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',8000000,10000000,'toan_thoi_gian','khong_yeu_cau',2,NULL,DATE_ADD(CURDATE(),INTERVAL 43 DAY),NOW() - INTERVAL 5 DAY - INTERVAL 23 HOUR,51,NULL,'dang_tuyen'),
 (24,1,8,1,2,'Graphic Designer','Thực hiện các công việc liên quan đến vị trí graphic designer theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',10000000,15000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 44 DAY),NOW() - INTERVAL 24 HOUR,88,NULL,'dang_tuyen'),
 (25,2,8,1,2,'Thiết kế bao bì sản phẩm','Thực hiện các công việc liên quan đến vị trí thiết kế bao bì sản phẩm theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',12000000,18000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 45 DAY),NOW() - INTERVAL 3 DAY - INTERVAL 25 HOUR,125,NULL,'dang_tuyen'),
 (26,1,8,3,1,'Thực tập sinh Thiết kế UI','Thực hiện các công việc liên quan đến vị trí thực tập sinh thiết kế ui theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',3000000,4000000,'thuc_tap','khong_yeu_cau',2,NULL,DATE_ADD(CURDATE(),INTERVAL 46 DAY),NOW() - INTERVAL 6 DAY - INTERVAL 26 HOUR,162,NULL,'dang_tuyen'),
 (27,4,6,6,2,'Nhân viên kho vận','Thực hiện các công việc liên quan đến vị trí nhân viên kho vận theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',8000000,11000000,'toan_thoi_gian','khong_yeu_cau',2,NULL,DATE_ADD(CURDATE(),INTERVAL 47 DAY),NOW() - INTERVAL 27 HOUR,199,NULL,'dang_tuyen'),
 (28,4,6,1,3,'Trưởng nhóm điều phối giao hàng','Thực hiện các công việc liên quan đến vị trí trưởng nhóm điều phối giao hàng theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',15000000,20000000,'toan_thoi_gian','3_5_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 48 DAY),NOW() - INTERVAL 3 DAY - INTERVAL 28 HOUR,36,NULL,'dang_tuyen'),
 (29,2,6,4,2,'Tài xế giao hàng xe tải','Thực hiện các công việc liên quan đến vị trí tài xế giao hàng xe tải theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',10000000,14000000,'toan_thoi_gian','1_3_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 49 DAY),NOW() - INTERVAL 5 DAY - INTERVAL 29 HOUR,73,NULL,'dang_tuyen'),
 (30,2,7,4,2,'Kỹ thuật viên vận hành máy','Thực hiện các công việc liên quan đến vị trí kỹ thuật viên vận hành máy theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',9000000,13000000,'toan_thoi_gian','duoi_1_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 50 DAY),NOW() - INTERVAL 30 HOUR,110,NULL,'dang_tuyen'),
 (31,2,7,6,3,'Trưởng ca sản xuất','Thực hiện các công việc liên quan đến vị trí trưởng ca sản xuất theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',15000000,20000000,'toan_thoi_gian','3_5_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 51 DAY),NOW() - INTERVAL 2 DAY - INTERVAL 31 HOUR,147,NULL,'dang_tuyen'),
 (32,2,7,4,2,'Nhân viên QC – Kiểm soát chất lượng','Thực hiện các công việc liên quan đến vị trí nhân viên qc – kiểm soát chất lượng theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',9000000,12000000,'toan_thoi_gian','duoi_1_nam',2,NULL,DATE_ADD(CURDATE(),INTERVAL 52 DAY),NOW() - INTERVAL 4 DAY - INTERVAL 32 HOUR,184,NULL,'dang_tuyen'),
 (33,2,7,6,1,'Thực tập sinh Công nghệ thực phẩm','Thực hiện các công việc liên quan đến vị trí thực tập sinh công nghệ thực phẩm theo phân công của quản lý.\nBáo cáo kết quả công việc hằng tuần.','Tốt nghiệp chuyên ngành phù hợp.\nChăm chỉ, cẩn thận, có tinh thần học hỏi.','Lương thưởng theo năng lực, bảo hiểm đầy đủ.\nMôi trường trẻ, được đào tạo.',3000000,3000000,'thuc_tap','khong_yeu_cau',2,NULL,DATE_ADD(CURDATE(),INTERVAL 53 DAY),NOW() - INTERVAL 6 DAY - INTERVAL 33 HOUR,21,NULL,'dang_tuyen');
INSERT INTO duyet_tin (ma_viec_lam, ma_quan_tri, ket_qua) SELECT ma_viec_lam, 1, 'duyet' FROM viec_lam WHERE ma_viec_lam >= 10;

-- =====================================================================
--  NỘI DUNG CHI TIẾT TIN TUYỂN DỤNG (mỗi dòng = 1 gạch đầu dòng trên web)
-- =====================================================================
UPDATE viec_lam SET dia_chi_lam_viec='Tầng 8, Tòa nhà A, Quận 7, TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30 (nghỉ trưa 1 tiếng), nghỉ Thứ 7, Chủ nhật', hoc_van='dai_hoc', tu_khoa='PHP, Laravel, MySQL, REST API, Git',
  mo_ta='Phát triển, bảo trì các hệ thống web cho khách hàng trong và ngoài nước bằng PHP/Laravel
Thiết kế cơ sở dữ liệu MySQL, tối ưu truy vấn cho hệ thống có lượng truy cập lớn
Xây dựng RESTful API phục vụ ứng dụng web và mobile
Phối hợp với đội Front-end, Designer và QA để hoàn thiện sản phẩm theo đúng tiến độ
Tham gia review code, viết unit test, viết tài liệu kỹ thuật
Nghiên cứu, đề xuất công nghệ mới để cải thiện chất lượng sản phẩm',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học chuyên ngành CNTT hoặc tương đương
Có từ 1 năm kinh nghiệm lập trình PHP, đã làm dự án thực tế với Laravel
Nắm vững OOP, MVC, thành thạo MySQL; biết Redis, Queue là lợi thế
Sử dụng Git thành thạo, quen làm việc theo Scrum/Agile
Đọc hiểu tài liệu tiếng Anh chuyên ngành
Chủ động, cẩn thận, có tinh thần làm việc nhóm',
  thu_nhap='Lương: 15 – 25 triệu VND/tháng, thương lượng theo năng lực
Thưởng dự án khi hoàn thành đúng hạn
Xét tăng lương 2 lần/năm (tháng 6 và tháng 12)',
  quyen_loi='Lương tháng 13 và thưởng dự án theo kết quả đánh giá 2 lần/năm
Bảo hiểm xã hội, y tế, thất nghiệp đóng trên 100% lương; bảo hiểm sức khoẻ cao cấp sau thử việc
12 ngày phép năm, tăng thêm 1 ngày cho mỗi 2 năm gắn bó
Ngân sách đào tạo 6 triệu/năm cho khoá học, chứng chỉ chuyên môn
Được cấp laptop làm việc, làm hybrid 2 ngày/tuần sau thử việc
Du lịch công ty hằng năm, team building hằng quý, sinh nhật, ngày lễ có quà'
WHERE ma_viec_lam=1;
UPDATE viec_lam SET dia_chi_lam_viec='Tầng 8, Tòa nhà A, Quận 7, TP. Hồ Chí Minh', thoi_gian_lam_viec='Tối thiểu 4 buổi/tuần (sáng 8:00 – 12:00 hoặc chiều 13:30 – 17:30), linh hoạt theo lịch học', hoc_van='dai_hoc', tu_khoa='HTML, CSS, JavaScript, Responsive, Figma',
  mo_ta='Cắt giao diện web từ bản thiết kế Figma thành HTML/CSS chuẩn, hiển thị tốt trên điện thoại
Viết JavaScript xử lý tương tác: form, menu, popup, gọi API
Sửa lỗi giao diện, kiểm tra hiển thị trên nhiều trình duyệt
Tham gia buổi review code hằng tuần cùng mentor
Được giao một module nhỏ trong dự án thật để làm từ đầu đến cuối',
  yeu_cau='Sinh viên năm 3, năm 4 ngành CNTT, Kỹ thuật phần mềm hoặc ngành liên quan
Nắm được HTML, CSS, JavaScript cơ bản; biết Flexbox, Grid
Có sản phẩm cá nhân hoặc đồ án môn học (gửi kèm link GitHub là lợi thế)
Làm tối thiểu 4 buổi/tuần, cam kết thực tập từ 3 tháng
Ham học hỏi, chịu khó tìm hiểu tài liệu',
  thu_nhap='Hỗ trợ thực tập: 4 triệu VND/tháng
Thưởng thêm khi hoàn thành tốt module được giao',
  quyen_loi='Có mentor kèm 1-1, review code hằng tuần
Được xác nhận thực tập và nhận xét để nộp cho trường
Cơ hội trở thành nhân viên chính thức sau kỳ thực tập
Được dùng laptop công ty khi làm tại văn phòng
Tham gia các buổi chia sẻ kỹ thuật nội bộ, team building cùng công ty'
WHERE ma_viec_lam=2;
UPDATE viec_lam SET dia_chi_lam_viec='KCN Tân Bình, Quận Tân Phú, TP. Hồ Chí Minh (đi thị trường khu vực được phân công)', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30; Thứ 7: 8:00 – 12:00 (2 Thứ 7/tháng)', hoc_van='cao_dang', tu_khoa='Bán hàng kênh MT, Siêu thị, Chăm sóc khách hàng, FMCG',
  mo_ta='Quản lý, chăm sóc hệ thống siêu thị (Co.opmart, Bách Hoá, Lotte…) trong khu vực được phân công
Theo dõi tồn kho, lên đơn đặt hàng, đảm bảo hàng luôn có trên kệ
Triển khai chương trình khuyến mãi, trưng bày sản phẩm theo tiêu chuẩn của công ty
Làm việc với bộ phận thu mua của siêu thị về giá, chương trình, công nợ
Báo cáo doanh số, tình hình thị trường và đối thủ cạnh tranh hằng tuần
Đề xuất giải pháp tăng doanh số tại từng điểm bán',
  yeu_cau='Tốt nghiệp Trung cấp trở lên, ưu tiên ngành Kinh tế, Quản trị kinh doanh
Có kinh nghiệm bán hàng ngành hàng tiêu dùng (FMCG) là lợi thế; chưa có kinh nghiệm sẽ được đào tạo
Giao tiếp tốt, chịu được áp lực doanh số
Có xe máy, điện thoại thông minh, sẵn sàng đi thị trường
Sử dụng Excel cơ bản để làm báo cáo',
  thu_nhap='Thu nhập: 10 – 18 triệu VND/tháng
Lương cứng: 7 – 8 triệu VND + hoa hồng theo doanh số
Thưởng vượt chỉ tiêu theo tháng và quý',
  quyen_loi='Phụ cấp xăng xe 1 triệu/tháng, điện thoại 300.000đ/tháng
Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=3;
UPDATE viec_lam SET dia_chi_lam_viec='Tòa nhà Phương Nam Số, Quận Hoàn Kiếm, Hà Nội', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:00, Thứ 7 làm buổi sáng cách tuần', hoc_van='dai_hoc', tu_khoa='Phân tích tài chính, Thẩm định tín dụng, Excel, Báo cáo tài chính',
  mo_ta='Phân tích báo cáo tài chính của khách hàng doanh nghiệp để phục vụ thẩm định tín dụng
Lập mô hình dự báo dòng tiền, đánh giá khả năng trả nợ và rủi ro của khoản vay
Viết tờ trình thẩm định, đề xuất hạn mức và điều kiện cấp tín dụng
Theo dõi tình hình tài chính của khách hàng sau giải ngân, cảnh báo sớm rủi ro
Phối hợp với chuyên viên quan hệ khách hàng trong quá trình xử lý hồ sơ
Thực hiện các báo cáo phân tích ngành theo yêu cầu của quản lý',
  yeu_cau='Tốt nghiệp Đại học chuyên ngành Tài chính, Ngân hàng, Kế toán, Kiểm toán
Có 1 – 3 năm kinh nghiệm phân tích tài chính, thẩm định tín dụng hoặc kiểm toán
Thành thạo Excel (hàm tài chính, PivotTable); biết Power BI là lợi thế
Tiếng Anh tốt (đọc hiểu báo cáo, viết email); có chứng chỉ CFA/ACCA là lợi thế
Tư duy phân tích tốt, cẩn thận, trung thực',
  thu_nhap='Lương: 20 – 30 triệu VND/tháng (gross)
Thưởng hiệu quả công việc theo quý
Lương tháng 13 và thưởng cuối năm theo kết quả kinh doanh',
  quyen_loi='Thu nhập cạnh tranh, lương tháng 13 và thưởng hiệu quả kinh doanh cuối năm
Bảo hiểm sức khoẻ cao cấp cho nhân viên và người thân
Ưu đãi lãi suất vay vốn, phí giao dịch dành cho nhân viên ngân hàng
Chương trình đào tạo nội bộ bài bản, cơ hội luân chuyển giữa các khối
15 ngày phép năm, khám sức khoẻ định kỳ
Môi trường làm việc chuyên nghiệp, văn phòng trung tâm thành phố'
WHERE ma_viec_lam=4;
UPDATE viec_lam SET dia_chi_lam_viec='Tòa nhà Phương Nam Số, Quận Hoàn Kiếm, Hà Nội', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:00, Thứ 7 làm buổi sáng cách tuần', hoc_van='dai_hoc', tu_khoa='Digital Marketing, Facebook Ads, Google Ads, Quản lý đội nhóm, Phân tích dữ liệu',
  mo_ta='Lập kế hoạch Digital Marketing năm/quý cho các sản phẩm ngân hàng số (tài khoản, thẻ, vay tiêu dùng)
Quản lý đội 5 – 6 người gồm Content, Performance (Ads), Designer
Triển khai, tối ưu các chiến dịch quảng cáo Google Ads, Facebook Ads, TikTok Ads
Theo dõi chỉ số CPA, CAC, tỷ lệ chuyển đổi; báo cáo hiệu quả với Giám đốc khối
Phối hợp với khối Sản phẩm và CNTT để tối ưu hành trình mở tài khoản trên app
Làm việc với agency, đối tác truyền thông',
  yeu_cau='Tốt nghiệp Đại học chuyên ngành Marketing, Kinh tế, Truyền thông
Có từ 3 năm kinh nghiệm Digital Marketing, trong đó ít nhất 1 năm quản lý đội nhóm
Thành thạo các nền tảng quảng cáo và công cụ đo lường (GA4, Looker Studio)
Ưu tiên ứng viên từng làm ngành tài chính – ngân hàng, fintech
Kỹ năng lãnh đạo, giao tiếp, trình bày tốt',
  thu_nhap='Mức lương: Thoả thuận theo năng lực và kinh nghiệm
Thưởng KPI theo quý dựa trên hiệu quả chiến dịch
Lương tháng 13 và thưởng cuối năm',
  quyen_loi='Thu nhập cạnh tranh, lương tháng 13 và thưởng hiệu quả kinh doanh cuối năm
Bảo hiểm sức khoẻ cao cấp cho nhân viên và người thân
Ưu đãi lãi suất vay vốn, phí giao dịch dành cho nhân viên ngân hàng
Chương trình đào tạo nội bộ bài bản, cơ hội luân chuyển giữa các khối
15 ngày phép năm, khám sức khoẻ định kỳ
Môi trường làm việc chuyên nghiệp, văn phòng trung tâm thành phố'
WHERE ma_viec_lam=5;
UPDATE viec_lam SET dia_chi_lam_viec='Kho Saigon Logistics, Phường An Phú, TP. Thủ Đức (Quận 2 cũ), TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30; Thứ 7: 8:00 – 12:00 (2 Thứ 7/tháng)', hoc_van='cao_dang', tu_khoa='Điều phối vận tải, Excel, Giao nhận, Logistics',
  mo_ta='Tiếp nhận đơn hàng, sắp xếp xe và tài xế phù hợp cho từng chuyến giao hàng
Lên lộ trình tối ưu, theo dõi xe qua hệ thống định vị GPS
Xử lý các tình huống phát sinh trên đường: kẹt xe, hư xe, khách đổi địa chỉ
Cập nhật trạng thái đơn hàng, báo cáo số chuyến, chi phí nhiên liệu hằng ngày
Phối hợp với kho và bộ phận chăm sóc khách hàng',
  yeu_cau='Tốt nghiệp Trung cấp trở lên; không yêu cầu kinh nghiệm, có đào tạo
Thành thạo Excel, nắm đường xá TP.HCM là lợi thế
Nhanh nhẹn, bình tĩnh xử lý tình huống, giao tiếp tốt qua điện thoại
Cẩn thận, chịu được áp lực giờ cao điểm',
  thu_nhap='Lương: 9 – 12 triệu VND/tháng
Thưởng KPI giao hàng đúng hẹn theo tháng',
  quyen_loi='Đóng BHXH, BHYT, BHTN đầy đủ theo quy định
Lương tháng 13, thưởng lễ Tết, thưởng KPI theo tháng
Phụ cấp xăng xe, điện thoại, cơm trưa
Được đào tạo nghiệp vụ logistics, xuất nhập khẩu thực tế
Môi trường trẻ, năng động, cơ hội lên vị trí trưởng nhóm
Du lịch hằng năm, liên hoan hằng quý'
WHERE ma_viec_lam=6;
UPDATE viec_lam SET dia_chi_lam_viec='Nhà máy Thực phẩm Xanh, TP. Thuận An, Bình Dương', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30; Thứ 7: 8:00 – 12:00 (2 Thứ 7/tháng)', hoc_van='cao_dang', tu_khoa='Hành chính nhân sự, Chấm công, Tính lương, BHXH, Luật lao động',
  mo_ta='Quản lý hồ sơ nhân sự, hợp đồng lao động của khoảng 400 công nhân viên nhà máy
Chấm công, tổng hợp tăng ca, tính lương hằng tháng
Làm thủ tục tăng/giảm BHXH, BHYT, giải quyết chế độ ốm đau, thai sản
Hỗ trợ tuyển dụng công nhân: đăng tin, sàng lọc, sắp xếp lịch phỏng vấn
Quản lý văn phòng phẩm, căng-tin, xe đưa đón, đồng phục
Tổ chức sự kiện nội bộ: sinh nhật, Trung thu, Tất niên',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học chuyên ngành Quản trị nhân lực, Luật, Hành chính
Có 1 – 3 năm kinh nghiệm hành chính nhân sự, ưu tiên làm trong nhà máy sản xuất
Nắm vững Bộ luật Lao động, quy định về BHXH
Thành thạo Excel, biết phần mềm chấm công, tính lương
Cẩn thận, bảo mật thông tin, giao tiếp tốt',
  thu_nhap='Lương: 9 – 13 triệu VND/tháng
Phụ cấp chức danh, phụ cấp chuyên cần',
  quyen_loi='Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Hỗ trợ cơm trưa tại căng-tin nhà máy và xe đưa đón theo tuyến
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=7;
UPDATE viec_lam SET dia_chi_lam_viec='Văn phòng Đà Nẵng, Quận Hải Châu, Đà Nẵng (làm từ xa toàn thời gian, lên văn phòng khi cần)', thoi_gian_lam_viec='Làm từ xa, giờ linh hoạt; họp nhóm online 9:30 hằng ngày từ Thứ 2 – Thứ 6', hoc_van='cao_dang', tu_khoa='UI/UX, Figma, Design System, Wireframe, User Research',
  mo_ta='Thiết kế giao diện web và mobile app cho khách hàng trong lĩnh vực thương mại điện tử, giáo dục
Nghiên cứu người dùng, vẽ user flow, wireframe trước khi lên giao diện chi tiết
Xây dựng và duy trì Design System (màu, chữ, component) trên Figma
Làm prototype để thử nghiệm với người dùng và trình bày với khách hàng
Phối hợp với lập trình viên đảm bảo sản phẩm làm ra đúng thiết kế',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học chuyên ngành Thiết kế, CNTT hoặc liên quan
Có 1 – 3 năm kinh nghiệm UI/UX, có portfolio thể hiện quy trình thiết kế
Thành thạo Figma (Auto Layout, Variants, Prototype)
Hiểu nguyên tắc thiết kế responsive, khả năng tiếp cận (accessibility)
Chủ động, tự quản lý công việc tốt khi làm từ xa',
  thu_nhap='Lương: 14 – 22 triệu VND/tháng
Thưởng dự án, lương tháng 13',
  quyen_loi='Làm từ xa 100%, được cấp MacBook làm việc
Hỗ trợ 500.000đ/tháng tiền internet
Lương tháng 13 và thưởng dự án theo kết quả đánh giá 2 lần/năm
Bảo hiểm xã hội, y tế, thất nghiệp đóng trên 100% lương; bảo hiểm sức khoẻ cao cấp sau thử việc
12 ngày phép năm, tăng thêm 1 ngày cho mỗi 2 năm gắn bó'
WHERE ma_viec_lam=8;
UPDATE viec_lam SET dia_chi_lam_viec='Kho Saigon Logistics, Phường An Phú, TP. Thủ Đức (Quận 2 cũ), TP. Hồ Chí Minh', thoi_gian_lam_viec='Tối thiểu 4 buổi/tuần (sáng 8:00 – 12:00 hoặc chiều 13:30 – 17:30), linh hoạt theo lịch học', hoc_van='dai_hoc', tu_khoa='Xuất nhập khẩu, Chứng từ, Hải quan, Logistics',
  mo_ta='Hỗ trợ chuẩn bị bộ chứng từ xuất nhập khẩu: hoá đơn, packing list, vận đơn, C/O
Theo dõi lịch tàu, cập nhật tình trạng lô hàng cho khách
Hỗ trợ khai báo hải quan điện tử dưới sự hướng dẫn của nhân viên chính thức
Lưu trữ, sắp xếp hồ sơ, nhập liệu vào hệ thống',
  yeu_cau='Sinh viên năm cuối ngành Logistics, Ngoại thương, Kinh doanh quốc tế
Tiếng Anh đọc hiểu chứng từ
Thành thạo Word, Excel
Cẩn thận, chăm chỉ, làm tối thiểu 4 buổi/tuần',
  thu_nhap='Hỗ trợ thực tập: 3 triệu VND/tháng',
  quyen_loi='Được hướng dẫn nghiệp vụ xuất nhập khẩu thực tế
Xác nhận thực tập, cơ hội làm chính thức
Phụ cấp cơm trưa'
WHERE ma_viec_lam=9;
UPDATE viec_lam SET dia_chi_lam_viec='Tầng 8, Tòa nhà A, Quận 7, TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30 (nghỉ trưa 1 tiếng), nghỉ Thứ 7, Chủ nhật', hoc_van='dai_hoc', tu_khoa='Flutter, Dart, Firebase, REST API, Mobile',
  mo_ta='Phát triển ứng dụng di động đa nền tảng (iOS, Android) bằng Flutter
Kết nối API, xử lý dữ liệu, quản lý state (Bloc/Provider/Riverpod)
Tích hợp Firebase: đăng nhập, thông báo đẩy, Analytics
Đưa ứng dụng lên App Store và Google Play, xử lý các phản hồi kiểm duyệt
Tối ưu hiệu năng, sửa lỗi theo báo cáo của QA và người dùng',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học CNTT
Có từ 1 năm kinh nghiệm Flutter, đã có ít nhất 1 app phát hành
Hiểu vòng đời ứng dụng mobile, kiến trúc Clean Architecture
Biết lập trình native (Kotlin/Swift) là lợi thế
Sử dụng Git thành thạo',
  thu_nhap='Lương: 14 – 24 triệu VND/tháng
Thưởng khi app phát hành đúng kế hoạch',
  quyen_loi='Lương tháng 13 và thưởng dự án theo kết quả đánh giá 2 lần/năm
Bảo hiểm xã hội, y tế, thất nghiệp đóng trên 100% lương; bảo hiểm sức khoẻ cao cấp sau thử việc
12 ngày phép năm, tăng thêm 1 ngày cho mỗi 2 năm gắn bó
Ngân sách đào tạo 6 triệu/năm cho khoá học, chứng chỉ chuyên môn
Được cấp laptop làm việc, làm hybrid 2 ngày/tuần sau thử việc
Du lịch công ty hằng năm, team building hằng quý, sinh nhật, ngày lễ có quà'
WHERE ma_viec_lam=10;
UPDATE viec_lam SET dia_chi_lam_viec='Văn phòng Đà Nẵng, Quận Hải Châu, Đà Nẵng', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30 (nghỉ trưa 1 tiếng), nghỉ Thứ 7, Chủ nhật', hoc_van='dai_hoc', tu_khoa='Kiểm thử phần mềm, Automation Test, Selenium, Quản lý đội nhóm, ISTQB',
  mo_ta='Quản lý đội kiểm thử 6 – 8 người cho các dự án web và mobile
Xây dựng chiến lược, kế hoạch kiểm thử; ước lượng công sức cho từng giai đoạn
Thiết lập quy trình kiểm thử tự động (Selenium/Playwright, Appium) và tích hợp CI/CD
Review test case, báo cáo chất lượng sản phẩm trước mỗi lần phát hành
Đào tạo, kèm cặp các thành viên mới trong đội
Làm việc trực tiếp với khách hàng về yêu cầu chất lượng',
  yeu_cau='Tốt nghiệp Đại học CNTT hoặc liên quan
Có từ 3 năm kinh nghiệm kiểm thử, ít nhất 1 năm ở vị trí trưởng nhóm
Thành thạo kiểm thử tự động, biết viết script bằng Java/Python/JavaScript
Có chứng chỉ ISTQB là lợi thế
Tiếng Anh giao tiếp tốt',
  thu_nhap='Lương: 25 – 35 triệu VND/tháng
Phụ cấp trưởng nhóm, thưởng dự án',
  quyen_loi='Lương tháng 13 và thưởng dự án theo kết quả đánh giá 2 lần/năm
Bảo hiểm xã hội, y tế, thất nghiệp đóng trên 100% lương; bảo hiểm sức khoẻ cao cấp sau thử việc
12 ngày phép năm, tăng thêm 1 ngày cho mỗi 2 năm gắn bó
Ngân sách đào tạo 6 triệu/năm cho khoá học, chứng chỉ chuyên môn
Được cấp laptop làm việc, làm hybrid 2 ngày/tuần sau thử việc
Du lịch công ty hằng năm, team building hằng quý, sinh nhật, ngày lễ có quà'
WHERE ma_viec_lam=11;
UPDATE viec_lam SET dia_chi_lam_viec='Tòa nhà Phương Nam Số, Quận Hoàn Kiếm, Hà Nội', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:00, Thứ 7 làm buổi sáng cách tuần', hoc_van='dai_hoc', tu_khoa='Kế toán tổng hợp, Báo cáo tài chính, Thuế, Excel',
  mo_ta='Hạch toán, kiểm tra chứng từ kế toán phát sinh hằng ngày
Lập báo cáo tài chính tháng, quý, năm theo chuẩn mực kế toán Việt Nam
Lập tờ khai thuế GTGT, TNDN, TNCN và quyết toán thuế
Đối chiếu số liệu với các phòng ban, xử lý chênh lệch
Phối hợp với kiểm toán nội bộ và kiểm toán độc lập',
  yeu_cau='Tốt nghiệp Đại học chuyên ngành Kế toán, Kiểm toán
Có 1 – 3 năm kinh nghiệm kế toán tổng hợp
Nắm vững luật thuế, chuẩn mực kế toán
Thành thạo Excel và phần mềm kế toán (MISA, FAST…)
Cẩn thận, trung thực, chịu được áp lực cuối kỳ',
  thu_nhap='Lương: 12 – 16 triệu VND/tháng
Thưởng quyết toán cuối năm',
  quyen_loi='Thu nhập cạnh tranh, lương tháng 13 và thưởng hiệu quả kinh doanh cuối năm
Bảo hiểm sức khoẻ cao cấp cho nhân viên và người thân
Ưu đãi lãi suất vay vốn, phí giao dịch dành cho nhân viên ngân hàng
Chương trình đào tạo nội bộ bài bản, cơ hội luân chuyển giữa các khối
15 ngày phép năm, khám sức khoẻ định kỳ
Môi trường làm việc chuyên nghiệp, văn phòng trung tâm thành phố'
WHERE ma_viec_lam=12;
UPDATE viec_lam SET dia_chi_lam_viec='KCN Tân Bình, Quận Tân Phú, TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30; Thứ 7: 8:00 – 12:00 (2 Thứ 7/tháng)', hoc_van='cao_dang', tu_khoa='Kế toán công nợ, Đối chiếu, Excel, MISA',
  mo_ta='Theo dõi công nợ phải thu của hệ thống nhà phân phối và siêu thị
Đối chiếu công nợ hằng tháng, gửi thông báo nhắc nợ
Phối hợp với bộ phận kinh doanh thu hồi công nợ quá hạn
Lập báo cáo tuổi nợ, đề xuất dự phòng nợ khó đòi
Nhập liệu chứng từ thu – chi vào phần mềm kế toán',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học Kế toán
Có kinh nghiệm dưới 1 năm hoặc sinh viên mới tốt nghiệp sẽ được đào tạo
Sử dụng Excel tốt (VLOOKUP, SUMIFS, PivotTable)
Cẩn thận, giao tiếp lịch sự qua điện thoại',
  thu_nhap='Lương: 9 – 12 triệu VND/tháng',
  quyen_loi='Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Hỗ trợ cơm trưa tại căng-tin nhà máy và xe đưa đón theo tuyến
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=13;
UPDATE viec_lam SET dia_chi_lam_viec='Kho Saigon Logistics, Phường An Phú, TP. Thủ Đức (Quận 2 cũ), TP. Hồ Chí Minh', thoi_gian_lam_viec='Tối thiểu 4 buổi/tuần (sáng 8:00 – 12:00 hoặc chiều 13:30 – 17:30), linh hoạt theo lịch học', hoc_van='dai_hoc', tu_khoa='Kế toán, Chứng từ, Excel',
  mo_ta='Sắp xếp, lưu trữ chứng từ kế toán
Nhập liệu hoá đơn mua vào, bán ra vào phần mềm
Hỗ trợ đối chiếu công nợ với khách hàng
Học cách lập tờ khai thuế dưới sự hướng dẫn của kế toán trưởng',
  yeu_cau='Sinh viên năm 3, năm 4 ngành Kế toán, Kiểm toán, Tài chính
Biết Excel cơ bản
Cẩn thận, chăm chỉ',
  thu_nhap='Hỗ trợ thực tập: 3 triệu VND/tháng',
  quyen_loi='Được làm việc với số liệu thật
Xác nhận thực tập
Phụ cấp cơm trưa
Cơ hội làm chính thức sau tốt nghiệp'
WHERE ma_viec_lam=14;
UPDATE viec_lam SET dia_chi_lam_viec='Chi nhánh Hoàn Kiếm, Hà Nội', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:00, Thứ 7 làm buổi sáng cách tuần', hoc_van='dai_hoc', tu_khoa='Tư vấn tài chính, Bán hàng, Chăm sóc khách hàng, Ngân hàng bán lẻ',
  mo_ta='Tư vấn sản phẩm ngân hàng cá nhân: mở tài khoản, thẻ tín dụng, vay tiêu dùng, tiết kiệm
Tìm kiếm và phát triển khách hàng mới qua kênh online, sự kiện, giới thiệu
Hướng dẫn khách hàng sử dụng ứng dụng ngân hàng số
Chăm sóc khách hàng hiện có, bán chéo sản phẩm
Hoàn thành chỉ tiêu kinh doanh được giao theo tháng',
  yeu_cau='Tốt nghiệp Đại học khối Kinh tế, Tài chính, Ngân hàng
Chưa có kinh nghiệm sẽ được đào tạo bài bản
Giao tiếp tự tin, thích công việc kinh doanh
Trung thực, có trách nhiệm',
  thu_nhap='Thu nhập: 12 – 20 triệu VND/tháng
Lương cứng 8 triệu + thưởng doanh số không giới hạn',
  quyen_loi='Thu nhập cạnh tranh, lương tháng 13 và thưởng hiệu quả kinh doanh cuối năm
Bảo hiểm sức khoẻ cao cấp cho nhân viên và người thân
Ưu đãi lãi suất vay vốn, phí giao dịch dành cho nhân viên ngân hàng
Chương trình đào tạo nội bộ bài bản, cơ hội luân chuyển giữa các khối
15 ngày phép năm, khám sức khoẻ định kỳ
Môi trường làm việc chuyên nghiệp, văn phòng trung tâm thành phố'
WHERE ma_viec_lam=15;
UPDATE viec_lam SET dia_chi_lam_viec='Kho Saigon Logistics, Phường An Phú, TP. Thủ Đức (Quận 2 cũ), TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30; Thứ 7: 8:00 – 12:00 (2 Thứ 7/tháng)', hoc_van='cao_dang', tu_khoa='Kinh doanh B2B, Logistics, Vận tải, Đàm phán',
  mo_ta='Tìm kiếm khách hàng doanh nghiệp có nhu cầu vận chuyển, lưu kho, xuất nhập khẩu
Báo giá, đàm phán và ký hợp đồng dịch vụ logistics
Phối hợp với bộ phận vận hành để đảm bảo dịch vụ đúng cam kết
Chăm sóc khách hàng hiện có, mở rộng thêm dịch vụ
Báo cáo kết quả kinh doanh hằng tuần',
  yeu_cau='Tốt nghiệp Cao đẳng trở lên
Có 1 – 3 năm kinh nghiệm kinh doanh, ưu tiên ngành logistics, vận tải
Kỹ năng đàm phán, thuyết phục tốt
Biết tiếng Anh giao tiếp là lợi thế',
  thu_nhap='Thu nhập: 10 – 25 triệu VND/tháng
Lương cứng 8 – 10 triệu + hoa hồng 3 – 5% trên lợi nhuận hợp đồng',
  quyen_loi='Đóng BHXH, BHYT, BHTN đầy đủ theo quy định
Lương tháng 13, thưởng lễ Tết, thưởng KPI theo tháng
Phụ cấp xăng xe, điện thoại, cơm trưa
Được đào tạo nghiệp vụ logistics, xuất nhập khẩu thực tế
Môi trường trẻ, năng động, cơ hội lên vị trí trưởng nhóm
Du lịch hằng năm, liên hoan hằng quý'
WHERE ma_viec_lam=16;
UPDATE viec_lam SET dia_chi_lam_viec='Tầng 8, Tòa nhà A, Quận 7, TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30 (nghỉ trưa 1 tiếng), nghỉ Thứ 7, Chủ nhật', hoc_van='dai_hoc', tu_khoa='Kinh doanh phần mềm, B2B, Tư vấn giải pháp, CRM',
  mo_ta='Tìm kiếm khách hàng doanh nghiệp có nhu cầu làm website, app, phần mềm quản lý
Tìm hiểu nhu cầu, phối hợp với đội kỹ thuật đưa ra giải pháp và báo giá
Trình bày giải pháp, đàm phán và ký hợp đồng
Quản lý thông tin khách hàng trên hệ thống CRM
Tham gia hội thảo, sự kiện công nghệ để mở rộng mạng lưới',
  yeu_cau='Tốt nghiệp Đại học, ưu tiên ngành CNTT, Kinh tế
Có 1 – 3 năm kinh nghiệm bán hàng B2B, ưu tiên lĩnh vực công nghệ
Hiểu biết cơ bản về quy trình làm phần mềm
Kỹ năng trình bày, đàm phán tốt',
  thu_nhap='Thu nhập: 12 – 22 triệu VND/tháng
Hoa hồng hấp dẫn theo giá trị hợp đồng',
  quyen_loi='Lương tháng 13 và thưởng dự án theo kết quả đánh giá 2 lần/năm
Bảo hiểm xã hội, y tế, thất nghiệp đóng trên 100% lương; bảo hiểm sức khoẻ cao cấp sau thử việc
12 ngày phép năm, tăng thêm 1 ngày cho mỗi 2 năm gắn bó
Ngân sách đào tạo 6 triệu/năm cho khoá học, chứng chỉ chuyên môn
Được cấp laptop làm việc, làm hybrid 2 ngày/tuần sau thử việc
Du lịch công ty hằng năm, team building hằng quý, sinh nhật, ngày lễ có quà'
WHERE ma_viec_lam=17;
UPDATE viec_lam SET dia_chi_lam_viec='Văn phòng Thực phẩm Xanh, KCN Tân Bình, Quận Tân Phú, TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30 (nghỉ trưa 1 tiếng), nghỉ Thứ 7, Chủ nhật', hoc_van='cao_dang', tu_khoa='Content Marketing, Copywriting, Facebook, SEO cơ bản, Canva',
  mo_ta='Viết nội dung cho fanpage, website, bao bì và các chiến dịch quảng cáo của thương hiệu
Lên ý tưởng bài viết, video ngắn về sản phẩm, công thức nấu ăn, dinh dưỡng
Phối hợp với designer làm hình ảnh, video
Theo dõi tương tác, đề xuất cải thiện nội dung',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học ngành Marketing, Báo chí, Truyền thông
Kinh nghiệm dưới 1 năm, có bài viết mẫu
Viết đúng chính tả, văn phong linh hoạt
Biết Canva, CapCut là lợi thế',
  thu_nhap='Lương: 9 – 13 triệu VND/tháng
Thưởng theo hiệu quả chiến dịch',
  quyen_loi='Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Hỗ trợ cơm trưa tại căng-tin nhà máy và xe đưa đón theo tuyến
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=18;
UPDATE viec_lam SET dia_chi_lam_viec='Tầng 8, Tòa nhà A, Quận 7, TP. Hồ Chí Minh', thoi_gian_lam_viec='Tối thiểu 4 buổi/tuần (sáng 8:00 – 12:00 hoặc chiều 13:30 – 17:30), linh hoạt theo lịch học', hoc_van='dai_hoc', tu_khoa='Social Media, Facebook, TikTok, Canva',
  mo_ta='Hỗ trợ quản lý fanpage, LinkedIn, TikTok của công ty
Lên lịch đăng bài, trả lời bình luận, tin nhắn
Thiết kế hình ảnh đơn giản bằng Canva
Tổng hợp số liệu tương tác hằng tuần',
  yeu_cau='Sinh viên năm 3, năm 4 ngành Marketing, Truyền thông
Năng động, yêu thích mạng xã hội
Biết Canva cơ bản',
  thu_nhap='Hỗ trợ thực tập: 3 – 4 triệu VND/tháng',
  quyen_loi='Có mentor hướng dẫn
Xác nhận thực tập
Cơ hội làm chính thức
Tham gia hoạt động nội bộ cùng công ty'
WHERE ma_viec_lam=19;
UPDATE viec_lam SET dia_chi_lam_viec='Tòa nhà Phương Nam Số, Quận Hoàn Kiếm, Hà Nội', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:00, Thứ 7 làm buổi sáng cách tuần', hoc_van='dai_hoc', tu_khoa='SEO, Google Search Console, Ahrefs, Content, Technical SEO',
  mo_ta='Nghiên cứu từ khoá, lên kế hoạch SEO cho website ngân hàng và blog tài chính
Tối ưu onpage, cấu trúc website, tốc độ tải trang
Phối hợp với đội Content viết bài chuẩn SEO
Theo dõi thứ hạng, lưu lượng truy cập, báo cáo hằng tháng
Xây dựng liên kết từ các trang uy tín',
  yeu_cau='Tốt nghiệp Đại học
Có 1 – 3 năm kinh nghiệm SEO, có dự án lên top thực tế
Thành thạo Google Search Console, GA4, Ahrefs/SEMrush
Hiểu HTML cơ bản',
  thu_nhap='Lương: 13 – 18 triệu VND/tháng',
  quyen_loi='Thu nhập cạnh tranh, lương tháng 13 và thưởng hiệu quả kinh doanh cuối năm
Bảo hiểm sức khoẻ cao cấp cho nhân viên và người thân
Ưu đãi lãi suất vay vốn, phí giao dịch dành cho nhân viên ngân hàng
Chương trình đào tạo nội bộ bài bản, cơ hội luân chuyển giữa các khối
15 ngày phép năm, khám sức khoẻ định kỳ
Môi trường làm việc chuyên nghiệp, văn phòng trung tâm thành phố'
WHERE ma_viec_lam=20;
UPDATE viec_lam SET dia_chi_lam_viec='Tòa nhà Phương Nam Số, Quận Hoàn Kiếm, Hà Nội', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:00, Thứ 7 làm buổi sáng cách tuần', hoc_van='dai_hoc', tu_khoa='Tuyển dụng, Phỏng vấn, Employer Branding, Nhân sự',
  mo_ta='Tuyển dụng các vị trí khối kinh doanh, vận hành và công nghệ của ngân hàng
Đăng tin, tìm kiếm ứng viên qua các kênh tuyển dụng, mạng xã hội, ngày hội việc làm
Sàng lọc hồ sơ, phỏng vấn sơ bộ, phối hợp với quản lý phỏng vấn chuyên môn
Đàm phán đề nghị nhận việc, hỗ trợ ứng viên làm thủ tục nhận việc
Tham gia xây dựng thương hiệu nhà tuyển dụng',
  yeu_cau='Tốt nghiệp Đại học
Có 1 – 3 năm kinh nghiệm tuyển dụng, ưu tiên tuyển số lượng lớn
Kỹ năng giao tiếp, đánh giá con người tốt
Biết dùng các nền tảng tuyển dụng phổ biến',
  thu_nhap='Lương: 11 – 16 triệu VND/tháng
Thưởng theo số lượng tuyển thành công',
  quyen_loi='Thu nhập cạnh tranh, lương tháng 13 và thưởng hiệu quả kinh doanh cuối năm
Bảo hiểm sức khoẻ cao cấp cho nhân viên và người thân
Ưu đãi lãi suất vay vốn, phí giao dịch dành cho nhân viên ngân hàng
Chương trình đào tạo nội bộ bài bản, cơ hội luân chuyển giữa các khối
15 ngày phép năm, khám sức khoẻ định kỳ
Môi trường làm việc chuyên nghiệp, văn phòng trung tâm thành phố'
WHERE ma_viec_lam=21;
UPDATE viec_lam SET dia_chi_lam_viec='Tầng 8, Tòa nhà A, Quận 7, TP. Hồ Chí Minh', thoi_gian_lam_viec='Tối thiểu 4 buổi/tuần (sáng 8:00 – 12:00 hoặc chiều 13:30 – 17:30), linh hoạt theo lịch học', hoc_van='dai_hoc', tu_khoa='Nhân sự, Tuyển dụng, Hành chính',
  mo_ta='Hỗ trợ đăng tin tuyển dụng, lọc hồ sơ ứng viên
Gọi điện mời phỏng vấn, sắp xếp lịch
Hỗ trợ tổ chức sự kiện nội bộ
Cập nhật hồ sơ nhân sự',
  yeu_cau='Sinh viên năm 3, năm 4 ngành Quản trị nhân lực, Quản trị kinh doanh
Giao tiếp tốt, chủ động
Biết Word, Excel',
  thu_nhap='Hỗ trợ thực tập: 3 triệu VND/tháng',
  quyen_loi='Học quy trình tuyển dụng thực tế
Xác nhận thực tập
Môi trường trẻ, thân thiện'
WHERE ma_viec_lam=22;
UPDATE viec_lam SET dia_chi_lam_viec='Kho Saigon Logistics, Phường An Phú, TP. Thủ Đức (Quận 2 cũ), TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30; Thứ 7: 8:00 – 12:00 (2 Thứ 7/tháng)', hoc_van='trung_cap', tu_khoa='Hành chính, Văn phòng, Lễ tân, Excel',
  mo_ta='Tiếp đón khách, nghe điện thoại, nhận và phân phát thư từ, bưu phẩm
Quản lý văn phòng phẩm, thiết bị văn phòng
Soạn thảo văn bản, lưu trữ hồ sơ
Hỗ trợ đặt vé, phòng cho nhân viên đi công tác',
  yeu_cau='Tốt nghiệp Trung cấp trở lên
Không yêu cầu kinh nghiệm
Thành thạo Word, Excel
Nhanh nhẹn, lịch sự',
  thu_nhap='Lương: 8 – 10 triệu VND/tháng',
  quyen_loi='Đóng BHXH, BHYT, BHTN đầy đủ theo quy định
Lương tháng 13, thưởng lễ Tết, thưởng KPI theo tháng
Phụ cấp xăng xe, điện thoại, cơm trưa
Được đào tạo nghiệp vụ logistics, xuất nhập khẩu thực tế
Môi trường trẻ, năng động, cơ hội lên vị trí trưởng nhóm
Du lịch hằng năm, liên hoan hằng quý'
WHERE ma_viec_lam=23;
UPDATE viec_lam SET dia_chi_lam_viec='Tầng 8, Tòa nhà A, Quận 7, TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30 (nghỉ trưa 1 tiếng), nghỉ Thứ 7, Chủ nhật', hoc_van='cao_dang', tu_khoa='Graphic Design, Photoshop, Illustrator, Branding',
  mo_ta='Thiết kế ấn phẩm truyền thông: banner, poster, brochure, bài đăng mạng xã hội
Thiết kế bộ nhận diện cho các sản phẩm phần mềm của khách hàng
Chỉnh sửa ảnh, làm video ngắn
Phối hợp với đội Marketing và Sales',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học ngành Thiết kế đồ hoạ
Có 1 – 3 năm kinh nghiệm, có portfolio
Thành thạo Photoshop, Illustrator; biết After Effects là lợi thế
Có thẩm mỹ tốt, cập nhật xu hướng',
  thu_nhap='Lương: 10 – 15 triệu VND/tháng',
  quyen_loi='Lương tháng 13 và thưởng dự án theo kết quả đánh giá 2 lần/năm
Bảo hiểm xã hội, y tế, thất nghiệp đóng trên 100% lương; bảo hiểm sức khoẻ cao cấp sau thử việc
12 ngày phép năm, tăng thêm 1 ngày cho mỗi 2 năm gắn bó
Ngân sách đào tạo 6 triệu/năm cho khoá học, chứng chỉ chuyên môn
Được cấp laptop làm việc, làm hybrid 2 ngày/tuần sau thử việc
Du lịch công ty hằng năm, team building hằng quý, sinh nhật, ngày lễ có quà'
WHERE ma_viec_lam=24;
UPDATE viec_lam SET dia_chi_lam_viec='Văn phòng Thực phẩm Xanh, KCN Tân Bình, Quận Tân Phú, TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30 (nghỉ trưa 1 tiếng), nghỉ Thứ 7, Chủ nhật', hoc_van='cao_dang', tu_khoa='Thiết kế bao bì, Illustrator, In ấn, Packaging',
  mo_ta='Thiết kế bao bì, nhãn mác cho các dòng sản phẩm mới
Làm file in chuẩn kỹ thuật, làm việc với nhà in
Cập nhật thông tin pháp lý trên nhãn theo quy định
Làm mockup 3D để trình bày',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học ngành Thiết kế
Có 1 – 3 năm kinh nghiệm thiết kế bao bì
Thành thạo Illustrator, hiểu kỹ thuật in offset, ống đồng
Cẩn thận, chính xác',
  thu_nhap='Lương: 12 – 18 triệu VND/tháng',
  quyen_loi='Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Hỗ trợ cơm trưa tại căng-tin nhà máy và xe đưa đón theo tuyến
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=25;
UPDATE viec_lam SET dia_chi_lam_viec='Văn phòng Đà Nẵng, Quận Hải Châu, Đà Nẵng', thoi_gian_lam_viec='Tối thiểu 4 buổi/tuần (sáng 8:00 – 12:00 hoặc chiều 13:30 – 17:30), linh hoạt theo lịch học', hoc_van='dai_hoc', tu_khoa='UI Design, Figma, Wireframe',
  mo_ta='Hỗ trợ thiết kế màn hình web và app trên Figma
Vẽ wireframe, chỉnh sửa giao diện theo góp ý
Tham gia buổi review thiết kế cùng đội',
  yeu_cau='Sinh viên năm 3, năm 4 ngành Thiết kế, CNTT
Biết Figma cơ bản, có sản phẩm cá nhân
Ham học hỏi',
  thu_nhap='Hỗ trợ thực tập: 3 – 4 triệu VND/tháng',
  quyen_loi='Có mentor kèm
Xác nhận thực tập
Cơ hội làm chính thức'
WHERE ma_viec_lam=26;
UPDATE viec_lam SET dia_chi_lam_viec='Kho Biên Hoà, Đồng Nai', thoi_gian_lam_viec='Làm theo ca xoay vòng (ca 1: 6:00 – 14:00, ca 2: 14:00 – 22:00), 6 ngày/tuần, nghỉ 1 ngày luân phiên', hoc_van='thpt', tu_khoa='Kho vận, Xuất nhập kho, Kiểm kê',
  mo_ta='Nhận hàng, kiểm đếm, sắp xếp hàng vào vị trí trong kho
Soạn hàng, đóng gói theo đơn
Kiểm kê hàng hoá định kỳ
Giữ kho sạch sẽ, an toàn',
  yeu_cau='Tốt nghiệp THPT trở lên
Không yêu cầu kinh nghiệm
Sức khoẻ tốt, chăm chỉ
Biết lái xe nâng là lợi thế',
  thu_nhap='Lương: 8 – 11 triệu VND/tháng
Phụ cấp ca đêm, tăng ca tính theo luật',
  quyen_loi='Đóng BHXH, BHYT, BHTN đầy đủ theo quy định
Lương tháng 13, thưởng lễ Tết, thưởng KPI theo tháng
Phụ cấp xăng xe, điện thoại, cơm trưa
Được đào tạo nghiệp vụ logistics, xuất nhập khẩu thực tế
Môi trường trẻ, năng động, cơ hội lên vị trí trưởng nhóm
Du lịch hằng năm, liên hoan hằng quý'
WHERE ma_viec_lam=27;
UPDATE viec_lam SET dia_chi_lam_viec='Kho Saigon Logistics, Phường An Phú, TP. Thủ Đức (Quận 2 cũ), TP. Hồ Chí Minh', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30; Thứ 7: 8:00 – 12:00 (2 Thứ 7/tháng)', hoc_van='cao_dang', tu_khoa='Quản lý đội nhóm, Điều phối, Giao hàng chặng cuối, KPI',
  mo_ta='Quản lý đội điều phối 8 người và khoảng 40 tài xế giao hàng
Lập kế hoạch giao hàng, phân bổ nguồn lực theo ngày
Theo dõi KPI giao hàng đúng hẹn, tỷ lệ hoàn hàng
Xử lý khiếu nại của khách hàng
Đào tạo nhân viên mới',
  yeu_cau='Tốt nghiệp Cao đẳng trở lên
Có từ 3 năm kinh nghiệm điều phối, quản lý giao hàng
Kỹ năng quản lý, giải quyết vấn đề
Thành thạo Excel',
  thu_nhap='Lương: 15 – 20 triệu VND/tháng
Thưởng KPI đội nhóm',
  quyen_loi='Đóng BHXH, BHYT, BHTN đầy đủ theo quy định
Lương tháng 13, thưởng lễ Tết, thưởng KPI theo tháng
Phụ cấp xăng xe, điện thoại, cơm trưa
Được đào tạo nghiệp vụ logistics, xuất nhập khẩu thực tế
Môi trường trẻ, năng động, cơ hội lên vị trí trưởng nhóm
Du lịch hằng năm, liên hoan hằng quý'
WHERE ma_viec_lam=28;
UPDATE viec_lam SET dia_chi_lam_viec='Nhà máy Thực phẩm Xanh, TP. Thuận An, Bình Dương', thoi_gian_lam_viec='Thứ 2 – Thứ 6: 8:00 – 17:30; Thứ 7: 8:00 – 12:00 (2 Thứ 7/tháng)', hoc_van='thpt', tu_khoa='Lái xe tải, Bằng C, Giao hàng',
  mo_ta='Lái xe tải giao hàng từ nhà máy đến nhà phân phối, siêu thị
Kiểm tra xe trước và sau mỗi chuyến
Ký nhận chứng từ giao hàng
Bảo quản hàng hoá trong quá trình vận chuyển',
  yeu_cau='Có bằng lái xe hạng C
Có 1 – 3 năm kinh nghiệm lái xe tải
Không vi phạm luật giao thông nghiêm trọng
Sức khoẻ tốt',
  thu_nhap='Lương: 10 – 14 triệu VND/tháng
Phụ cấp chuyến đi tỉnh',
  quyen_loi='Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Hỗ trợ cơm trưa tại căng-tin nhà máy và xe đưa đón theo tuyến
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=29;
UPDATE viec_lam SET dia_chi_lam_viec='Nhà máy Thực phẩm Xanh, TP. Thuận An, Bình Dương', thoi_gian_lam_viec='Làm theo ca xoay vòng (ca 1: 6:00 – 14:00, ca 2: 14:00 – 22:00), 6 ngày/tuần, nghỉ 1 ngày luân phiên', hoc_van='trung_cap', tu_khoa='Vận hành máy, Bảo trì, Sản xuất thực phẩm',
  mo_ta='Vận hành máy đóng gói, chiết rót theo quy trình
Kiểm tra thông số máy, ghi nhật ký vận hành
Vệ sinh, bảo dưỡng máy định kỳ
Báo cáo sự cố cho bộ phận bảo trì',
  yeu_cau='Tốt nghiệp Trung cấp kỹ thuật (Cơ khí, Điện)
Kinh nghiệm dưới 1 năm, có đào tạo
Chịu khó, tuân thủ an toàn',
  thu_nhap='Lương: 9 – 13 triệu VND/tháng
Phụ cấp ca, độc hại',
  quyen_loi='Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Hỗ trợ cơm trưa tại căng-tin nhà máy và xe đưa đón theo tuyến
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=30;
UPDATE viec_lam SET dia_chi_lam_viec='Nhà máy Thực phẩm Xanh – Chi nhánh Đồng Nai', thoi_gian_lam_viec='Làm theo ca xoay vòng (ca 1: 6:00 – 14:00, ca 2: 14:00 – 22:00), 6 ngày/tuần, nghỉ 1 ngày luân phiên', hoc_van='cao_dang', tu_khoa='Quản lý sản xuất, ISO 22000, HACCP, 5S',
  mo_ta='Quản lý ca sản xuất khoảng 50 công nhân
Đảm bảo sản lượng, chất lượng theo kế hoạch
Giám sát an toàn lao động, vệ sinh an toàn thực phẩm
Báo cáo sản lượng, hao hụt mỗi ca',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học Công nghệ thực phẩm, Cơ khí
Có từ 3 năm kinh nghiệm quản lý sản xuất
Hiểu ISO 22000, HACCP
Kỹ năng quản lý con người',
  thu_nhap='Lương: 15 – 20 triệu VND/tháng
Thưởng năng suất',
  quyen_loi='Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Hỗ trợ cơm trưa tại căng-tin nhà máy và xe đưa đón theo tuyến
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=31;
UPDATE viec_lam SET dia_chi_lam_viec='Nhà máy Thực phẩm Xanh, TP. Thuận An, Bình Dương', thoi_gian_lam_viec='Làm theo ca xoay vòng (ca 1: 6:00 – 14:00, ca 2: 14:00 – 22:00), 6 ngày/tuần, nghỉ 1 ngày luân phiên', hoc_van='cao_dang', tu_khoa='QC, Kiểm soát chất lượng, HACCP',
  mo_ta='Kiểm tra chất lượng nguyên liệu đầu vào và thành phẩm
Lấy mẫu, ghi chép kết quả kiểm tra
Phát hiện, báo cáo sản phẩm lỗi
Theo dõi điều kiện vệ sinh khu vực sản xuất',
  yeu_cau='Tốt nghiệp Cao đẳng/Đại học Công nghệ thực phẩm, Hoá, Sinh học
Kinh nghiệm dưới 1 năm, có đào tạo
Cẩn thận, trung thực',
  thu_nhap='Lương: 9 – 12 triệu VND/tháng',
  quyen_loi='Đóng đầy đủ BHXH, BHYT, BHTN theo quy định ngay khi ký hợp đồng chính thức
Lương tháng 13, thưởng Tết, thưởng lễ 30/4, 2/9; thưởng hiệu quả theo quý
Hỗ trợ cơm trưa tại căng-tin nhà máy và xe đưa đón theo tuyến
Khám sức khoẻ định kỳ hằng năm, quà sinh nhật, quà Trung thu cho con nhân viên
Giảm giá khi mua sản phẩm của công ty
Lộ trình thăng tiến rõ ràng, xét tăng lương 1 lần/năm'
WHERE ma_viec_lam=32;
UPDATE viec_lam SET dia_chi_lam_viec='Nhà máy Thực phẩm Xanh – Chi nhánh Đồng Nai', thoi_gian_lam_viec='Tối thiểu 4 buổi/tuần (sáng 8:00 – 12:00 hoặc chiều 13:30 – 17:30), linh hoạt theo lịch học', hoc_van='dai_hoc', tu_khoa='Công nghệ thực phẩm, R&D, Phòng thí nghiệm',
  mo_ta='Hỗ trợ phòng R&D thử nghiệm công thức sản phẩm mới
Phân tích mẫu tại phòng thí nghiệm
Ghi chép, tổng hợp số liệu thí nghiệm',
  yeu_cau='Sinh viên năm cuối ngành Công nghệ thực phẩm
Cẩn thận, ham học hỏi',
  thu_nhap='Hỗ trợ thực tập: 3 triệu VND/tháng',
  quyen_loi='Có xe đưa đón, cơm trưa
Xác nhận thực tập
Cơ hội làm chính thức'
WHERE ma_viec_lam=33;
UPDATE nha_tuyen_dung SET gioi_thieu='Công ty TNHH Phần mềm Sao Việt được thành lập năm 2012, chuyên phát triển phần mềm theo yêu cầu cho khách hàng trong nước, Nhật Bản và Singapore.

Lĩnh vực chính: website thương mại điện tử, ứng dụng di động, hệ thống quản lý doanh nghiệp (ERP, CRM) và giải pháp chuyển đổi số cho ngành giáo dục, bán lẻ.

Đội ngũ hơn 600 kỹ sư làm việc tại văn phòng TP. Hồ Chí Minh và Đà Nẵng, áp dụng quy trình Agile/Scrum và đạt chứng nhận ISO 27001 về bảo mật thông tin.

Văn hoá: trẻ, cởi mở, khuyến khích học hỏi – mỗi nhân viên có ngân sách đào tạo riêng, có câu lạc bộ thể thao, chia sẻ kỹ thuật hằng tháng.' WHERE ma_nha_tuyen_dung=1;
UPDATE nha_tuyen_dung SET gioi_thieu='Công ty Cổ phần Thực phẩm Xanh là doanh nghiệp sản xuất thực phẩm đóng gói với hơn 20 năm kinh nghiệm, sản phẩm có mặt tại hơn 30.000 điểm bán và các hệ thống siêu thị trên toàn quốc.

Công ty sở hữu nhà máy đạt chuẩn ISO 22000, HACCP tại Bình Dương và Đồng Nai, với hơn 1.500 cán bộ công nhân viên.

Sứ mệnh: mang đến bữa ăn ngon, an toàn và tiện lợi cho gia đình Việt.

Công ty chú trọng đào tạo nội bộ, có lộ trình thăng tiến rõ ràng từ công nhân lên tổ trưởng, trưởng ca và quản lý.' WHERE ma_nha_tuyen_dung=2;
UPDATE nha_tuyen_dung SET gioi_thieu='Ngân hàng TMCP Phương Nam Số định hướng trở thành ngân hàng số hàng đầu dành cho khách hàng trẻ, với hơn 3 triệu người dùng ứng dụng.

Ngân hàng cung cấp đầy đủ dịch vụ: tài khoản thanh toán, thẻ, tiết kiệm, vay tiêu dùng, cho vay doanh nghiệp vừa và nhỏ.

Hội sở đặt tại Hà Nội, hơn 80 chi nhánh và phòng giao dịch trên cả nước.

Môi trường làm việc chuyên nghiệp, đề cao sáng tạo và dữ liệu; nhân viên được đào tạo bài bản qua Học viện Phương Nam Số.' WHERE ma_nha_tuyen_dung=3;
UPDATE nha_tuyen_dung SET gioi_thieu='Saigon Logistics JSC cung cấp dịch vụ logistics trọn gói: vận tải nội địa, kho bãi, giao hàng chặng cuối và thủ tục xuất nhập khẩu.

Công ty có hệ thống kho hơn 20.000 m² tại TP. Thủ Đức và Đồng Nai, đội xe hơn 150 chiếc, phục vụ các khách hàng thương mại điện tử, bán lẻ và sản xuất.

Ứng dụng công nghệ quản lý kho (WMS) và theo dõi xe theo thời gian thực giúp khách hàng nắm tình trạng đơn hàng mọi lúc.

Môi trường trẻ, năng động, nhiều cơ hội phát triển cho người mới vào nghề logistics.' WHERE ma_nha_tuyen_dung=4;

INSERT INTO cv (ma_cv, ma_ung_vien, tieu_de, duong_dan_file) VALUES (1,1,'CV Lập trình viên PHP','cv/mau-cv.pdf');
INSERT INTO don_ung_tuyen (ma_ung_vien, ma_viec_lam, ma_cv, thu_gioi_thieu, trang_thai) VALUES (1,2,1,'Em là sinh viên năm cuối, mong được thực tập tại công ty.','da_xem');
INSERT INTO viec_lam_da_luu (ma_ung_vien, ma_viec_lam) VALUES (1,1),(1,8);

INSERT INTO tin_tuc (ma_quan_tri, chuyen_muc, tieu_de, tom_tat, noi_dung, trang_thai, ngay_dang, luot_xem) VALUES
 (1,'ky_nang_cv','5 lỗi thường gặp khi viết CV của sinh viên mới ra trường','Những lỗi nhỏ khiến CV bị loại ngay từ vòng đầu và cách khắc phục.','1. CV quá dài, không có trọng tâm.\n2. Dùng email thiếu chuyên nghiệp.\n3. Không ghi rõ kết quả đạt được.\n4. Sai chính tả.\n5. Dùng một CV cho mọi vị trí.\n\nHãy điều chỉnh CV theo từng tin tuyển dụng và giữ trong 1–2 trang.','dang',NOW() - INTERVAL 2 DAY,230),
 (1,'phong_van','Cách trả lời câu hỏi "Hãy giới thiệu về bản thân"','Gợi ý cấu trúc 3 phần giúp bạn tự tin trong 60 giây đầu phỏng vấn.','Hãy trả lời theo cấu trúc Hiện tại – Quá khứ – Tương lai: bạn đang làm gì, đã làm được gì liên quan đến vị trí, và vì sao bạn muốn gia nhập công ty.','dang',NOW() - INTERVAL 4 DAY,180),
 (1,'thi_truong','Xu hướng tuyển dụng ngành CNTT năm 2026','Các vị trí được tìm kiếm nhiều và kỹ năng nhà tuyển dụng đánh giá cao.','Nhu cầu tuyển lập trình viên web, kỹ sư dữ liệu và chuyên viên bảo mật tiếp tục tăng. Kỹ năng làm việc nhóm và tiếng Anh là lợi thế lớn.','dang',NOW() - INTERVAL 7 DAY,95);

-- Tin tức (thị trường, tuyển dụng, ngành nghề) – nội dung về các công ty mẫu trên InfoCV, số liệu lấy từ chính dữ liệu của web
INSERT INTO tin_tuc (ma_quan_tri, chuyen_muc, tieu_de, tom_tat, noi_dung, anh_bia, trang_thai, ngay_dang, luot_xem) VALUES
 (1,'tin_tuyen_dung','Cánh Én Airlines mở đợt tuyển 92 tiếp viên và kỹ sư bảo dưỡng','Đợt tuyển lớn nhất năm của hãng: tiếp viên, kỹ sư bảo dưỡng tàu bay và nhân viên mặt đất, nhận hồ sơ trực tuyến trên InfoCV.',
  'Công ty CP Hàng không Cánh Én vừa đăng 3 tin tuyển dụng với tổng cộng 92 chỉ tiêu, gồm tiếp viên hàng không, kỹ sư bảo dưỡng tàu bay và nhân viên phục vụ mặt đất tại sân bay Tân Sơn Nhất.\n\nỨng viên tiếp viên cần tốt nghiệp từ cao đẳng trở lên, giao tiếp tiếng Anh tốt; nữ cao từ 1m60, nam từ 1m70. Quy trình gồm sơ tuyển hồ sơ, kiểm tra tiếng Anh và phỏng vấn hội đồng; kết quả từng vòng được báo qua email.\n\nVị trí kỹ sư bảo dưỡng ưu tiên ứng viên có chứng chỉ B1/B2 hoặc tốt nghiệp ngành kỹ thuật hàng không; công ty tài trợ chi phí đào tạo chứng chỉ cho người mới.\n\nỨng viên có thể xem chi tiết và nộp hồ sơ trực tiếp tại trang công ty Cánh Én trên InfoCV, hoặc đặt câu hỏi ở mục Hỏi đáp của từng tin để được nhà tuyển dụng trả lời.',
  'anh/demo-tin-canh-en.jpg','dang', NOW() - INTERVAL 1 DAY, 214),
 (1,'tin_tuyen_dung','Lạc Hồng EV tuyển 172 nhân sự cho nhà máy ô tô điện tại Hải Phòng','Công nhân lắp ráp, kỹ sư R&D pin và nhân viên kiểm định chất lượng – lương đến 60 triệu đồng/tháng.',
  'Công ty CP Ô tô điện Lạc Hồng đang tuyển 172 nhân sự cho nhà máy tại KCN Đình Vũ (Hải Phòng), là nhà tuyển dụng có số chỉ tiêu lớn nhất trên InfoCV hiện nay.\n\nPhần lớn chỉ tiêu dành cho công nhân lắp ráp – không yêu cầu kinh nghiệm, được đào tạo an toàn lao động và tay nghề trước khi vào dây chuyền. Nhóm kỹ sư R&D về hệ thống pin và quản lý năng lượng có mức lương cao nhất, đến 60 triệu đồng/tháng.\n\nNgười lao động được hỗ trợ xe đưa đón, bữa ăn ca, khám sức khoẻ miễn phí trước khi nhận việc. Theo các đánh giá của ứng viên trên InfoCV, quy trình tuyển dụng của Lạc Hồng EV nhanh và rõ ràng.',
  'anh/demo-tin-lac-hong.jpg','dang', NOW() - INTERVAL 2 DAY, 187),
 (1,'thi_truong','Tháng 11 trên InfoCV: Kinh doanh – Bán hàng dẫn đầu số tin tuyển dụng','Tổng hợp từ 52 tin đang tuyển trên InfoCV: ngành nào cần nhiều người nhất, mức lương phổ biến ra sao.',
  'Tính đến cuối tháng 11, InfoCV có 52 tin tuyển dụng đang mở của 12 doanh nghiệp. Kinh doanh – Bán hàng là nhóm ngành có nhiều tin nhất (9 tin), tiếp theo là Thiết kế – Sáng tạo (6 tin), Vận tải – Logistics (6 tin), Marketing – Truyền thông và Sản xuất (mỗi ngành 5 tin).\n\nVề số người cần tuyển, các doanh nghiệp sản xuất và bán lẻ chiếm phần lớn nhờ nhu cầu công nhân, nhân viên cửa hàng. Các vị trí công nghệ thông tin ít chỉ tiêu hơn nhưng có mức lương cao, phổ biến từ 15 đến 35 triệu đồng/tháng.\n\nGợi ý cho ứng viên: dùng bộ lọc theo ngành nghề, địa điểm và mức lương ở trang Việc làm để thu hẹp kết quả; theo dõi công ty yêu thích để nhận thông báo khi có tin mới.\n\n(Số liệu tổng hợp từ dữ liệu tin đăng trên InfoCV.)',
  'anh/demo-tin-thang-11.jpg','dang', NOW() - INTERVAL 3 DAY, 342),
 (1,'tin_nganh','Ngành logistics cần thêm nhân sự biết dùng phần mềm quản lý kho','Kỹ năng WMS, Excel và tiếng Anh xuất nhập khẩu xuất hiện ngày càng nhiều trong mô tả công việc ngành logistics.',
  'Khi đọc các tin tuyển dụng ngành Vận tải – Logistics trên InfoCV, có thể thấy yêu cầu "biết sử dụng phần mềm quản lý kho (WMS)" xuất hiện ở hầu hết vị trí nhân viên kho và điều phối.\n\nBên cạnh đó, các vị trí chứng từ và xuất nhập khẩu thường yêu cầu Excel thành thạo và tiếng Anh đọc hiểu chứng từ. Nhiều doanh nghiệp như Saigon Logistics nhận thực tập sinh và đào tạo phần mềm ngay khi vào làm.\n\nLời khuyên cho sinh viên: ghi rõ các phần mềm đã dùng trong CV, kể cả khi chỉ học qua môn học hoặc thực tập; học thêm Excel (VLOOKUP, PivotTable) là lợi thế lớn khi ứng tuyển ngành này.',
  'anh/demo-tin-logistics.jpg','dang', NOW() - INTERVAL 4 DAY, 126);

-- Ảnh bài viết mẫu (uploads/anh/)
UPDATE tin_tuc SET anh_bia='anh/demo-tin-loi-cv.jpg' WHERE tieu_de LIKE '5 lỗi%';
UPDATE tin_tuc SET anh_bia='anh/demo-tin-gioi-thieu.jpg' WHERE tieu_de LIKE 'Cách trả lời%';
UPDATE tin_tuc SET anh_bia='anh/demo-tin-it-2026.jpg' WHERE tieu_de LIKE 'Xu hướng%';

INSERT INTO binh_luan (ma_dang_nhap, ma_tin_tuc, noi_dung) VALUES (6,1,'Bài viết rất hữu ích, cảm ơn admin!');

-- =====================================================================
--  [THÊM] 8 NHÀ TUYỂN DỤNG NỔI BẬT MỚI + 20 TIN TUYỂN DỤNG
--  Tên công ty, logo, ảnh bìa, banner quảng cáo đều HƯ CẤU, do nhóm tự thiết kế
--  (website đuôi .example). Logo: uploads/logo/  · Ảnh bìa: uploads/anh/
-- =====================================================================
INSERT INTO danh_muc (ma_danh_muc, ten_danh_muc, bieu_tuong, ma_quan_tri) VALUES
 (9,'Y tế – Dược','heart',1),(10,'Du lịch – Nhà hàng – Khách sạn','hotel',1),(11,'Giáo dục – Đào tạo','book',1),(12,'Kỹ thuật – Cơ khí – Điện','wrench',1);
INSERT INTO dang_nhap (ma_dang_nhap, email, mat_khau, vai_tro, trang_thai) VALUES
 (13,'tuyendung@canhenair.example',@pw,'nha_tuyen_dung','hoat_dong'),
 (14,'hr@maivangmart.example',@pw,'nha_tuyen_dung','hoat_dong'),
 (15,'careers@nangxanh.example',@pw,'nha_tuyen_dung','hoat_dong'),
 (16,'nhansu@ankhang.example',@pw,'nha_tuyen_dung','hoat_dong'),
 (17,'tuyendung@newmind.example',@pw,'nha_tuyen_dung','hoat_dong'),
 (18,'hello@pixellab.example',@pw,'nha_tuyen_dung','hoat_dong'),
 (19,'hr@bienngoc.example',@pw,'nha_tuyen_dung','hoat_dong'),
 (20,'careers@lachongev.example',@pw,'nha_tuyen_dung','hoat_dong');
INSERT INTO nha_tuyen_dung (ma_nha_tuyen_dung, ma_dang_nhap, ten_cong_ty, so_dien_thoai, dia_chi, website, logo, anh_bia, quy_mo, linh_vuc, gioi_thieu, da_xac_minh) VALUES
 (5,13,'Công ty CP Hàng không Cánh Én','028 3812 0005','Sân bay Tân Sơn Nhất, Quận Tân Bình, TP. Hồ Chí Minh','https://canhenair.example','logo/demo-canh-en-airlines.png','anh/demo-bia-canh-en-airlines.jpg','1000+','Hàng không – Vận tải','Hàng không Cánh Én khai thác 42 đường bay nội địa và quốc tế với đội tàu bay thân hẹp thế hệ mới, phục vụ hơn 8 triệu lượt khách mỗi năm.
Chúng tôi xây dựng văn hoá an toàn – thân thiện – đúng giờ, đầu tư mạnh vào đào tạo tiếp viên, phi công và kỹ sư tại Trung tâm Huấn luyện Cánh Én.
Năm 2026 Cánh Én mở thêm 6 đường bay mới và cần tuyển hơn 300 nhân sự ở nhiều vị trí.',1),
 (6,14,'Tập đoàn Bán lẻ Mai Vàng','028 3812 0006','Số 12 Nguyễn Văn Linh, Quận 7, TP. Hồ Chí Minh','https://maivangmart.example','logo/demo-mai-vang-mart.png','anh/demo-bia-mai-vang-mart.jpg','1000+','Bán lẻ – Hàng tiêu dùng','Mai Vàng Mart là chuỗi siêu thị mini với hơn 650 cửa hàng tại 20 tỉnh thành, phục vụ trung bình 400.000 khách hàng mỗi ngày.
Mai Vàng tạo môi trường làm việc gần nhà, ca làm linh hoạt cho sinh viên và lộ trình lên Cửa hàng trưởng sau 12–18 tháng.',1),
 (7,15,'Công ty CP Năng lượng Nắng Xanh','0236 3812 007','Khu Công nghệ cao Đà Nẵng, Huyện Hoà Vang, Đà Nẵng','https://nangxanh.example','logo/demo-nang-xanh-energy.png','anh/demo-bia-nang-xanh-energy.jpg','100-499','Năng lượng tái tạo','Nắng Xanh Energy thiết kế, thi công và vận hành hệ thống điện mặt trời mái nhà cho hơn 1.200 nhà máy, trường học và hộ gia đình.
Đội ngũ 300 kỹ sư trẻ, làm việc với công nghệ biến tần và lưu trữ năng lượng mới nhất.',1),
 (8,16,'Bệnh viện Đa khoa Quốc tế An Khang','028 3812 0008','Số 88 Điện Biên Phủ, Quận Bình Thạnh, TP. Hồ Chí Minh','https://ankhang.example','logo/demo-an-khang-hospital.png','anh/demo-bia-an-khang-hospital.jpg','500-1000','Y tế – Chăm sóc sức khoẻ','Bệnh viện Đa khoa Quốc tế An Khang có 350 giường bệnh, 24 chuyên khoa và đạt chứng nhận chất lượng quốc tế về an toàn người bệnh.
Nhân viên được đào tạo liên tục, hưởng chế độ khám chữa bệnh miễn phí cho bản thân và người thân.',1),
 (9,17,'Công ty CP Giáo dục Tri Thức Mới','024 3812 0009','Số 25 Trần Duy Hưng, Quận Cầu Giấy, Hà Nội','https://newmind.example','logo/demo-newmind-academy.png','anh/demo-bia-newmind-academy.jpg','100-499','Giáo dục – Đào tạo','NewMind Academy là hệ thống Anh ngữ và kỹ năng với 28 cơ sở tại Hà Nội, TP.HCM và Đà Nẵng, đào tạo hơn 25.000 học viên mỗi năm.
Giáo viên được hỗ trợ học chứng chỉ TESOL/CELTA, có giáo trình chuẩn và lịch dạy linh hoạt.',1),
 (10,18,'Công ty TNHH Sáng tạo Pixel Lab','028 3812 0010','Số 9 Lê Thánh Tôn, Quận 1, TP. Hồ Chí Minh','https://pixellab.example','logo/demo-pixel-lab.png','anh/demo-bia-pixel-lab.jpg','25-99','Thiết kế – Quảng cáo sáng tạo','Pixel Lab là studio thiết kế sản phẩm số và nội dung sáng tạo, đã thực hiện hơn 200 dự án ứng dụng, website và chiến dịch thương hiệu.
Văn phòng mở, giờ giấc linh hoạt, mỗi tháng có buổi chia sẻ thiết kế nội bộ.',1),
 (11,19,'Công ty CP Du lịch Biển Ngọc','0236 3812 011','Đường Võ Nguyên Giáp, Quận Ngũ Hành Sơn, Đà Nẵng','https://bienngoc.example','logo/demo-bien-ngoc-resort.png','anh/demo-bia-bien-ngoc-resort.jpg','500-1000','Du lịch – Khách sạn – Nhà hàng','Biển Ngọc Resort & Spa là khu nghỉ dưỡng 5 sao với 420 phòng, 6 nhà hàng và trung tâm hội nghị bên bãi biển Mỹ Khê.
Nhân viên được ăn ca, ở ký túc xá miễn phí, phí dịch vụ hằng tháng và cơ hội luân chuyển giữa các bộ phận.',1),
 (12,20,'Công ty CP Ô tô điện Lạc Hồng','0225 3812 012','KCN Đình Vũ, Quận Hải An, Hải Phòng','https://lachongev.example','logo/demo-lac-hong-ev.png','anh/demo-bia-lac-hong-ev.jpg','1000+','Sản xuất ô tô điện','Lạc Hồng EV sản xuất ô tô và xe máy điện với nhà máy 120 ha tại Hải Phòng, công suất 150.000 xe mỗi năm.
Kỹ sư được làm việc cùng chuyên gia quốc tế về pin, động cơ và phần mềm xe, có lộ trình đào tạo ở nước ngoài.',1);
INSERT INTO viec_lam (ma_viec_lam, ma_nha_tuyen_dung, ma_danh_muc, ma_dia_diem, ma_cap_bac, tieu_de, mo_ta, yeu_cau, quyen_loi, thu_nhap, thoi_gian_lam_viec, hoc_van, tu_khoa, luong_toi_thieu, luong_toi_da, hinh_thuc, kinh_nghiem, so_luong, dia_chi_lam_viec, han_nop, ngay_dang, luot_xem, noi_bat_den, trang_thai) VALUES
 (34,5,10,1,2,'Tiếp viên hàng không 2026','Đảm bảo an toàn và phục vụ hành khách trên chuyến bay nội địa, quốc tế
Hướng dẫn hành khách thực hiện quy trình an toàn bay
Phục vụ suất ăn, đồ uống và bán hàng miễn thuế trên tàu bay
Xử lý tình huống khẩn cấp theo quy trình đã được huấn luyện','Nam cao từ 1m70, nữ cao từ 1m60, ngoại hình cân đối, không có hình xăm lộ
Tốt nghiệp Cao đẳng trở lên, TOEIC từ 550 điểm
Sức khoẻ tốt, biết bơi
Giao tiếp tự tin, thân thiện, chịu được áp lực','Được đào tạo miễn phí 3 tháng tại Trung tâm Huấn luyện Cánh Én
Vé máy bay miễn phí cho bản thân và người thân hằng năm
Phụ cấp bay, phụ cấp lưu trú khi bay quốc tế
Bảo hiểm sức khoẻ cao cấp, đồng phục cao cấp','Lương: 18 – 30 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Làm theo lịch bay, tối thiểu 8 ngày nghỉ/tháng','cao_dang','Giao tiếp, Tiếng Anh, Phục vụ khách hàng, Sơ cứu',18000000,30000000,'toan_thoi_gian','khong_yeu_cau',50,'Trung tâm Huấn luyện Cánh Én, Quận Tân Bình, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 45 DAY),NOW() - INTERVAL 6 HOUR,412,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'dang_tuyen'),
 (35,5,12,1,2,'Kỹ sư bảo dưỡng tàu bay (B1/B2)','Thực hiện bảo dưỡng định kỳ và khắc phục hỏng hóc tàu bay A320/A321
Kiểm tra kỹ thuật trước chuyến bay, ký xác nhận tàu bay đủ điều kiện bay
Lập báo cáo kỹ thuật, cập nhật hồ sơ bảo dưỡng
Phối hợp với tổ lái và bộ phận khai thác','Tốt nghiệp Đại học chuyên ngành Kỹ thuật hàng không, Cơ khí, Điện – Điện tử
Có chứng chỉ B1/B2 hoặc đang học là lợi thế
Đọc hiểu tài liệu kỹ thuật bằng tiếng Anh
Cẩn thận, tuân thủ quy trình an toàn','Được tài trợ học chứng chỉ B1/B2 theo chuẩn EASA
Thưởng an toàn hằng quý, lương tháng 13
Phụ cấp ca đêm, ăn ca miễn phí
Vé máy bay miễn phí hằng năm','Lương: 25 – 45 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Làm theo ca 12 tiếng, 4 ngày làm – 4 ngày nghỉ','dai_hoc','Bảo dưỡng tàu bay, EASA Part-66, Tiếng Anh kỹ thuật, Cơ khí hàng không',25000000,45000000,'toan_thoi_gian','1_3_nam',12,'Xưởng bảo dưỡng Cánh Én, Sân bay Tân Sơn Nhất, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 30 HOUR,188,NULL,'dang_tuyen'),
 (36,5,6,1,2,'Nhân viên phục vụ mặt đất','Làm thủ tục check-in, ký gửi hành lý cho hành khách
Hướng dẫn hành khách ra cửa khởi hành, hỗ trợ hành khách cần trợ giúp đặc biệt
Giải đáp thắc mắc về chuyến bay, hành lý
Phối hợp xử lý chuyến bay chậm, huỷ','Tốt nghiệp Cao đẳng trở lên, TOEIC từ 450 điểm
Ngoại hình ưa nhìn, giọng nói rõ ràng
Chịu được áp lực, làm việc theo ca
Ưu tiên ứng viên có kinh nghiệm dịch vụ khách hàng','Đào tạo nghiệp vụ mặt đất 1 tháng có lương
Xe đưa đón ca đêm, ăn ca miễn phí
Vé máy bay ưu đãi cho bản thân và gia đình
Đóng bảo hiểm đầy đủ ngay khi ký hợp đồng','Lương: 9 – 13 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Làm theo ca xoay vòng (sáng – chiều – đêm)','cao_dang','Check-in, Giao tiếp, Tiếng Anh, Làm việc theo ca',9000000,13000000,'toan_thoi_gian','khong_yeu_cau',30,'Nhà ga T1, Sân bay Tân Sơn Nhất, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 35 DAY),NOW() - INTERVAL 52 HOUR,236,NULL,'dang_tuyen'),
 (37,6,2,1,3,'Cửa hàng trưởng (Quản lý siêu thị mini)','Quản lý toàn bộ hoạt động của 1 cửa hàng: nhân sự, hàng hoá, doanh thu
Lập kế hoạch bán hàng, đảm bảo chỉ tiêu doanh số tháng
Kiểm soát tồn kho, hạn sử dụng, trưng bày theo tiêu chuẩn
Đào tạo và xếp ca cho 8–12 nhân viên','Tốt nghiệp Cao đẳng trở lên
Có từ 1 năm kinh nghiệm quản lý cửa hàng bán lẻ, F&B hoặc siêu thị
Kỹ năng lãnh đạo, giải quyết vấn đề tốt
Sử dụng thành thạo Excel và phần mềm bán hàng','Thưởng doanh số tháng, thưởng quý theo kết quả kinh doanh
Được chọn cửa hàng gần nơi ở
Lộ trình lên Quản lý khu vực sau 2 năm
Giảm giá 10% khi mua sắm tại hệ thống','Lương: 14 – 20 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 2 – Chủ nhật, nghỉ 4 ngày/tháng, ca 8 tiếng','cao_dang','Quản lý cửa hàng, Bán lẻ, Quản lý nhân sự, Tồn kho',14000000,20000000,'toan_thoi_gian','1_3_nam',25,'Các cửa hàng Mai Vàng Mart tại TP. Hồ Chí Minh (được chọn gần nhà)',DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 8 HOUR,305,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'dang_tuyen'),
 (38,6,2,1,2,'Nhân viên bán hàng bán thời gian (sinh viên)','Tính tiền, thu ngân, tư vấn sản phẩm cho khách hàng
Sắp xếp, bổ sung hàng hoá lên kệ
Giữ gìn vệ sinh cửa hàng
Hỗ trợ kiểm kê hàng cuối tháng','Sinh viên hoặc người đi làm muốn làm thêm, từ 18 tuổi
Đăng ký tối thiểu 4 ca/tuần
Trung thực, nhanh nhẹn, vui vẻ
Không yêu cầu kinh nghiệm, được đào tạo từ đầu','Lương theo giờ 25.000 – 30.000 đồng (khoảng 4 – 6 triệu/tháng), nhận lương 2 lần/tháng
Đăng ký ca theo lịch học
Thưởng chuyên cần, thưởng lễ Tết
Giảm giá khi mua sắm tại hệ thống','Lương theo giờ 25.000 – 30.000 đồng, tổng thu nhập khoảng 4 – 6 triệu/tháng tuỳ số ca
Thưởng chuyên cần khi làm đủ ca đăng ký','Ca 4 tiếng linh hoạt: 6:00–10:00, 10:00–14:00, 14:00–18:00, 18:00–22:00','thpt','Bán hàng, Thu ngân, Giao tiếp, Sinh viên',4000000,6000000,'ban_thoi_gian','khong_yeu_cau',80,'Các cửa hàng Mai Vàng Mart tại TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 30 DAY),NOW() - INTERVAL 3 HOUR,520,NULL,'dang_tuyen'),
 (39,6,2,2,2,'Chuyên viên mua hàng ngành hàng tươi sống','Tìm kiếm, đánh giá và đàm phán với nhà cung cấp rau củ, thịt, hải sản
Theo dõi giá thị trường, lập kế hoạch mua hàng theo mùa vụ
Kiểm soát chất lượng hàng nhập, xử lý hàng lỗi
Phân tích doanh số ngành hàng, đề xuất sản phẩm mới','Tốt nghiệp Đại học Kinh tế, Thương mại, Công nghệ thực phẩm
Có từ 1 năm kinh nghiệm mua hàng trong bán lẻ hoặc FMCG
Kỹ năng đàm phán, phân tích số liệu tốt
Sẵn sàng đi công tác vùng nguyên liệu','Lương tháng 13 và thưởng hiệu quả công việc
Phụ cấp công tác, điện thoại
Bảo hiểm sức khoẻ cho nhân viên
Du lịch hằng năm','Lương: 15 – 22 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 2 – Thứ 6: 8:00 – 17:30, Thứ 7 làm buổi sáng','dai_hoc','Mua hàng, Đàm phán, Thực phẩm tươi sống, Excel',15000000,22000000,'toan_thoi_gian','1_3_nam',3,'Văn phòng miền Bắc, Quận Cầu Giấy, Hà Nội',DATE_ADD(CURDATE(),INTERVAL 38 DAY),NOW() - INTERVAL 70 HOUR,96,NULL,'dang_tuyen'),
 (40,7,12,3,2,'Kỹ sư thiết kế hệ thống điện mặt trời','Khảo sát và thiết kế hệ thống điện mặt trời mái nhà cho nhà máy, toà nhà
Tính toán sản lượng bằng PVsyst, lập bản vẽ AutoCAD
Lập dự toán vật tư, hỗ trợ đội thi công tại công trường
Nghiệm thu, bàn giao hệ thống cho khách hàng','Tốt nghiệp Đại học chuyên ngành Điện, Điện tử, Năng lượng
Có từ 1 năm kinh nghiệm thiết kế điện, ưu tiên mảng điện mặt trời
Thành thạo AutoCAD, biết PVsyst là lợi thế
Có thể đi công tác ngắn ngày','Thưởng dự án, lương tháng 13
Đào tạo chứng chỉ an toàn điện, làm việc trên cao
Phụ cấp công tác, xăng xe
Môi trường trẻ, cơ hội thăng tiến lên trưởng nhóm thiết kế','Lương: 16 – 26 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 2 – Thứ 6: 8:00 – 17:00','dai_hoc','Điện mặt trời, AutoCAD, PVsyst, Thiết kế điện',16000000,26000000,'toan_thoi_gian','1_3_nam',6,'Khu Công nghệ cao Đà Nẵng, Huyện Hoà Vang, Đà Nẵng',DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 20 HOUR,201,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'dang_tuyen'),
 (41,7,2,8,2,'Nhân viên kinh doanh dự án năng lượng','Tìm kiếm khách hàng doanh nghiệp có nhu cầu lắp điện mặt trời
Tư vấn giải pháp, tính toán hiệu quả đầu tư cho khách hàng
Phối hợp kỹ sư lập báo giá, đàm phán và ký hợp đồng
Chăm sóc khách hàng sau khi bàn giao hệ thống','Tốt nghiệp Cao đẳng trở lên, ưu tiên khối kỹ thuật hoặc kinh tế
Đam mê kinh doanh, giao tiếp tốt
Có xe máy, sẵn sàng đi gặp khách hàng
Chưa có kinh nghiệm sẽ được đào tạo sản phẩm','Lương cứng 8 – 12 triệu + hoa hồng hấp dẫn theo hợp đồng
Thưởng nóng khi ký hợp đồng lớn
Phụ cấp xăng xe, điện thoại
Đào tạo kỹ năng bán hàng giải pháp','Lương: 12 – 30 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 2 – Thứ 7, giờ giấc linh hoạt theo lịch gặp khách','cao_dang','Bán hàng B2B, Tư vấn giải pháp, Đàm phán, Năng lượng',12000000,30000000,'toan_thoi_gian','duoi_1_nam',10,'Làm việc tại TP. Hồ Chí Minh, Đà Nẵng hoặc Hà Nội',DATE_ADD(CURDATE(),INTERVAL 42 DAY),NOW() - INTERVAL 44 HOUR,143,NULL,'dang_tuyen'),
 (42,8,9,1,2,'Điều dưỡng đa khoa','Chăm sóc, theo dõi người bệnh theo y lệnh của bác sĩ
Thực hiện các thủ thuật điều dưỡng: tiêm, truyền, thay băng
Ghi chép hồ sơ bệnh án, bàn giao ca đầy đủ
Tư vấn, hướng dẫn người bệnh và người nhà','Tốt nghiệp Cao đẳng/Đại học Điều dưỡng
Có chứng chỉ hành nghề hoặc đang hoàn thiện
Tận tâm, kiên nhẫn, có trách nhiệm
Ưu tiên ứng viên biết tiếng Anh giao tiếp','Phụ cấp trực, phụ cấp độc hại theo quy định
Khám chữa bệnh miễn phí cho bản thân, giảm 50% cho người thân
Đào tạo chuyên môn liên tục, hỗ trợ học liên thông
Lương tháng 13, thưởng lễ Tết','Lương: 12 – 18 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Làm theo ca, trực theo lịch của khoa','cao_dang','Điều dưỡng, Chăm sóc người bệnh, Chứng chỉ hành nghề',12000000,18000000,'toan_thoi_gian','duoi_1_nam',20,'Bệnh viện An Khang, Quận Bình Thạnh, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 12 HOUR,268,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'dang_tuyen'),
 (43,8,9,1,2,'Dược sĩ nhà thuốc bệnh viện','Cấp phát thuốc theo đơn của bác sĩ, tư vấn cách dùng thuốc
Kiểm tra hạn dùng, bảo quản thuốc theo tiêu chuẩn GPP
Nhập xuất kho trên phần mềm quản lý
Báo cáo tồn kho định kỳ','Tốt nghiệp Cao đẳng/Đại học Dược
Nắm vững kiến thức dược lý, tiêu chuẩn GPP
Cẩn thận, chính xác
Có kinh nghiệm nhà thuốc là lợi thế','Khám sức khoẻ định kỳ, khám chữa bệnh miễn phí
Đào tạo cập nhật kiến thức dược
Thưởng lễ Tết, lương tháng 13
Môi trường bệnh viện quốc tế chuyên nghiệp','Lương: 11 – 16 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Làm theo ca: 7:00 – 15:00 hoặc 14:00 – 22:00','cao_dang','Dược, Tư vấn thuốc, Quản lý kho thuốc, GPP',11000000,16000000,'toan_thoi_gian','duoi_1_nam',4,'Nhà thuốc Bệnh viện An Khang, Quận Bình Thạnh, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 38 DAY),NOW() - INTERVAL 60 HOUR,120,NULL,'dang_tuyen'),
 (44,9,11,2,2,'Giáo viên tiếng Anh thiếu nhi','Giảng dạy tiếng Anh cho học viên 6–12 tuổi theo giáo trình của NewMind
Chuẩn bị bài giảng, hoạt động trò chơi trong lớp
Đánh giá tiến bộ, trao đổi với phụ huynh hằng tháng
Tham gia sinh hoạt chuyên môn, dự giờ','Tốt nghiệp Đại học Sư phạm Anh, Ngôn ngữ Anh hoặc tương đương
IELTS từ 7.0 hoặc tương đương
Yêu trẻ, phát âm chuẩn, năng động
Có TESOL/CELTA là lợi thế','Được tài trợ học chứng chỉ TESOL
Thưởng theo kết quả học viên, thưởng giữ chân học viên
Lịch dạy ổn định, nghỉ hè 2 tuần có lương
Bảo hiểm đầy đủ, du lịch hằng năm','Lương: 15 – 25 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Dạy chủ yếu buổi tối các ngày trong tuần và cuối tuần','dai_hoc','Tiếng Anh, Giảng dạy, IELTS, TESOL',15000000,25000000,'toan_thoi_gian','duoi_1_nam',15,'Các cơ sở NewMind Academy tại Hà Nội',DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 15 HOUR,233,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'dang_tuyen'),
 (45,9,2,1,2,'Chuyên viên tư vấn tuyển sinh','Tư vấn khoá học phù hợp cho học viên và phụ huynh
Gọi điện, nhắn tin chăm sóc khách hàng tiềm năng
Tổ chức kiểm tra đầu vào, xếp lớp cho học viên
Phối hợp tổ chức sự kiện, hội thảo tại trường học','Tốt nghiệp Cao đẳng trở lên
Giao tiếp tốt, ngoại hình ưa nhìn
Có kinh nghiệm tư vấn giáo dục hoặc bán hàng là lợi thế
Tiếng Anh cơ bản','Lương cứng + thưởng doanh số không giới hạn
Được học miễn phí các khoá tiếng Anh tại NewMind
Đào tạo kỹ năng tư vấn bài bản
Lộ trình lên Trưởng nhóm tư vấn','Lương: 9 – 20 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 3 – Chủ nhật: 13:00 – 21:00','cao_dang','Tư vấn, Bán hàng, Chăm sóc khách hàng, Giáo dục',9000000,20000000,'toan_thoi_gian','khong_yeu_cau',10,'NewMind Academy cơ sở Quận 3, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 35 DAY),NOW() - INTERVAL 36 HOUR,159,NULL,'dang_tuyen'),
 (46,10,8,1,2,'UI/UX Designer','Thiết kế giao diện ứng dụng mobile và website cho khách hàng
Nghiên cứu người dùng, vẽ user flow, wireframe và prototype
Xây dựng và duy trì design system cho từng dự án
Làm việc cùng lập trình viên để đảm bảo sản phẩm đúng thiết kế','Tốt nghiệp Đại học Thiết kế, Mỹ thuật, CNTT hoặc tương đương
Có từ 1 năm kinh nghiệm UI/UX, có portfolio
Thành thạo Figma, hiểu nguyên tắc thiết kế và khả năng sử dụng
Giao tiếp tốt, biết trình bày ý tưởng','Được cấp MacBook và màn hình làm việc
Ngân sách học khoá thiết kế 8 triệu/năm
Làm hybrid, giờ giấc linh hoạt
Thưởng dự án, team building hằng quý','Lương: 15 – 28 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 2 – Thứ 6: 9:00 – 18:00, làm hybrid 2 ngày/tuần','dai_hoc','Figma, UI Design, UX Research, Design System, Prototype',15000000,28000000,'toan_thoi_gian','1_3_nam',3,'Văn phòng Pixel Lab, Quận 1, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 10 HOUR,347,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'dang_tuyen'),
 (47,10,8,1,2,'Motion Designer (2D/3D)','Thiết kế chuyển động cho video quảng cáo, mạng xã hội và ứng dụng
Dựng animation 2D/3D theo kịch bản
Phối hợp với copywriter và art director trong chiến dịch
Tối ưu file xuất cho từng nền tảng','Tốt nghiệp Cao đẳng/Đại học chuyên ngành Thiết kế, Đa phương tiện
Thành thạo After Effects, biết Blender/Cinema 4D là lợi thế
Có portfolio các sản phẩm motion
Cảm thụ âm nhạc, nhịp điệu tốt','Thiết bị làm việc cấu hình cao
Thưởng theo chiến dịch
Được tham gia dự án cho thương hiệu lớn
Du lịch công ty, sinh nhật, ngày lễ có quà','Lương: 14 – 24 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 2 – Thứ 6: 9:00 – 18:00','cao_dang','After Effects, Blender, Motion Graphics, Video',14000000,24000000,'toan_thoi_gian','1_3_nam',2,'Văn phòng Pixel Lab, Quận 1, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 38 DAY),NOW() - INTERVAL 28 HOUR,174,NULL,'dang_tuyen'),
 (48,10,3,1,1,'Thực tập sinh Content Creator','Lên ý tưởng và viết nội dung cho fanpage, TikTok của khách hàng
Quay, dựng video ngắn đơn giản
Theo dõi xu hướng mạng xã hội, đề xuất nội dung mới
Hỗ trợ đội thiết kế chuẩn bị tài liệu','Sinh viên năm 3, năm 4 các ngành Marketing, Báo chí, Truyền thông
Viết tốt, sáng tạo, bắt kịp xu hướng
Biết dùng Canva, CapCut
Có thể thực tập tối thiểu 3 tháng','Phụ cấp thực tập 4 – 6 triệu/tháng
Có mentor hướng dẫn, được ký xác nhận thực tập
Cơ hội trở thành nhân viên chính thức
Được học hỏi quy trình agency chuyên nghiệp','Phụ cấp thực tập: 4 – 6 triệu VND/tháng','Tối thiểu 4 buổi/tuần, linh hoạt theo lịch học','khong_yeu_cau','Viết nội dung, TikTok, Canva, Mạng xã hội',4000000,6000000,'thuc_tap','khong_yeu_cau',4,'Văn phòng Pixel Lab, Quận 1, TP. Hồ Chí Minh',DATE_ADD(CURDATE(),INTERVAL 30 DAY),NOW() - INTERVAL 5 HOUR,289,NULL,'dang_tuyen'),
 (49,11,10,3,2,'Lễ tân khách sạn (Front Office)','Đón tiếp, làm thủ tục nhận phòng và trả phòng cho khách
Giải đáp thông tin dịch vụ, đặt tour, đặt xe cho khách
Xử lý yêu cầu và phản hồi của khách lưu trú
Phối hợp với bộ phận buồng phòng, nhà hàng','Tốt nghiệp Cao đẳng chuyên ngành Du lịch, Khách sạn, Ngoại ngữ
Tiếng Anh giao tiếp tốt, biết tiếng Hàn hoặc tiếng Trung là lợi thế
Ngoại hình ưa nhìn, thân thiện
Chưa có kinh nghiệm sẽ được đào tạo','Phí dịch vụ hằng tháng, thưởng lễ Tết
Ăn ca miễn phí, ký túc xá miễn phí cho nhân viên ở xa
Đồng phục, giặt ủi miễn phí
Ưu đãi nghỉ dưỡng trong chuỗi','Lương: 8 – 12 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Làm theo ca 8 tiếng xoay vòng, nghỉ 6 ngày/tháng','cao_dang','Lễ tân, Tiếng Anh, Opera PMS, Chăm sóc khách hàng',8000000,12000000,'toan_thoi_gian','khong_yeu_cau',8,'Biển Ngọc Resort & Spa, Quận Ngũ Hành Sơn, Đà Nẵng',DATE_ADD(CURDATE(),INTERVAL 36 DAY),NOW() - INTERVAL 18 HOUR,198,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'dang_tuyen'),
 (50,11,10,3,3,'Bếp phó nhà hàng Âu','Hỗ trợ Bếp trưởng điều hành bếp Âu phục vụ buffet và gọi món
Xây dựng thực đơn theo mùa, định lượng món ăn
Kiểm soát chất lượng nguyên liệu, chi phí thực phẩm
Đào tạo và phân công công việc cho đội bếp','Tốt nghiệp Trung cấp nghề Bếp trở lên
Có từ 3 năm kinh nghiệm bếp Âu tại khách sạn 4–5 sao
Nắm vững tiêu chuẩn HACCP
Kỹ năng quản lý đội nhóm','Phí dịch vụ, thưởng theo doanh thu nhà hàng
Ăn ca, ký túc xá miễn phí
Đào tạo cùng bếp trưởng quốc tế
Bảo hiểm sức khoẻ cao cấp','Lương: 18 – 25 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Làm theo ca, nghỉ 6 ngày/tháng','trung_cap','Ẩm thực Âu, Quản lý bếp, An toàn thực phẩm, HACCP',18000000,25000000,'toan_thoi_gian','3_5_nam',1,'Nhà hàng The Pearl – Biển Ngọc Resort, Đà Nẵng',DATE_ADD(CURDATE(),INTERVAL 40 DAY),NOW() - INTERVAL 48 HOUR,87,NULL,'dang_tuyen'),
 (51,12,12,7,2,'Kỹ sư cơ điện tử dây chuyền lắp ráp','Vận hành, bảo trì robot hàn và dây chuyền lắp ráp thân xe
Lập trình PLC, xử lý sự cố thiết bị tự động hoá
Đề xuất cải tiến để tăng năng suất, giảm lỗi
Phối hợp với chuyên gia nước ngoài trong lắp đặt thiết bị mới','Tốt nghiệp Đại học Cơ điện tử, Tự động hoá, Điện – Điện tử
Có từ 1 năm kinh nghiệm trong nhà máy sản xuất
Biết lập trình PLC Siemens/Mitsubishi
Tiếng Anh đọc hiểu tài liệu kỹ thuật','Đào tạo tại nước ngoài 3–6 tháng
Xe đưa đón, ăn ca miễn phí
Thưởng năng suất, lương tháng 13
Ưu đãi khi mua xe điện Lạc Hồng','Lương: 18 – 30 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 2 – Thứ 6: 8:00 – 17:00, có xe đưa đón từ trung tâm Hải Phòng','dai_hoc','Cơ điện tử, PLC, Robot công nghiệp, Bảo trì',18000000,30000000,'toan_thoi_gian','1_3_nam',20,'Nhà máy Lạc Hồng EV, KCN Đình Vũ, Hải Phòng',DATE_ADD(CURDATE(),INTERVAL 45 DAY),NOW() - INTERVAL 9 HOUR,276,DATE_ADD(CURDATE(),INTERVAL 30 DAY),'dang_tuyen'),
 (52,12,7,7,2,'Công nhân lắp ráp ô tô điện','Lắp ráp linh kiện, cụm chi tiết trên dây chuyền ô tô điện
Kiểm tra chất lượng công đoạn theo tiêu chuẩn
Giữ gìn vệ sinh, an toàn khu vực làm việc
Thực hiện 5S tại nhà máy','Nam/nữ từ 18 đến 35 tuổi, tốt nghiệp THPT
Sức khoẻ tốt, chịu khó
Không yêu cầu kinh nghiệm, được đào tạo
Sẵn sàng làm theo ca','Thưởng chuyên cần 500.000 đồng/tháng
Xe đưa đón, ăn ca miễn phí
Ký túc xá cho công nhân ở xa
Đóng bảo hiểm đầy đủ ngay khi ký hợp đồng','Lương: 9 – 13 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Làm theo ca, 6 ngày/tuần','thpt','Lắp ráp, Sản xuất, Làm việc theo ca',9000000,13000000,'toan_thoi_gian','khong_yeu_cau',150,'Nhà máy Lạc Hồng EV, KCN Đình Vũ, Hải Phòng',DATE_ADD(CURDATE(),INTERVAL 30 DAY),NOW() - INTERVAL 4 HOUR,452,NULL,'dang_tuyen'),
 (53,12,12,2,3,'Trưởng nhóm R&D pin xe điện','Dẫn dắt nhóm nghiên cứu phát triển cell pin và hệ thống quản lý pin (BMS)
Lên kế hoạch thử nghiệm, đánh giá an toàn và tuổi thọ pin
Làm việc với nhà cung cấp cell pin quốc tế
Báo cáo tiến độ cho Ban giám đốc kỹ thuật','Tốt nghiệp Đại học/Thạc sĩ ngành Điện hoá, Vật liệu, Điện – Điện tử
Có từ 5 năm kinh nghiệm R&D pin hoặc BMS, 2 năm quản lý nhóm
Tiếng Anh thành thạo
Kỹ năng quản lý dự án tốt','Thu nhập cạnh tranh, thưởng sáng chế
Cổ phiếu thưởng cho nhân sự chủ chốt
Công tác nước ngoài thường xuyên
Bảo hiểm sức khoẻ cao cấp cho cả gia đình','Lương: 40 – 60 triệu VND/tháng, thương lượng theo năng lực
Xét tăng lương định kỳ hằng năm','Thứ 2 – Thứ 6: 8:30 – 17:30','dai_hoc','Pin Lithium-ion, BMS, R&D, Quản lý dự án',40000000,60000000,'toan_thoi_gian','tren_5_nam',2,'Trung tâm R&D Lạc Hồng EV, Quận Nam Từ Liêm, Hà Nội',DATE_ADD(CURDATE(),INTERVAL 50 DAY),NOW() - INTERVAL 90 HOUR,64,NULL,'dang_tuyen');
INSERT INTO duyet_tin (ma_viec_lam, ma_quan_tri, ket_qua) SELECT ma_viec_lam, 1, 'duyet' FROM viec_lam WHERE ma_viec_lam >= 34;
INSERT INTO theo_doi_cong_ty (ma_ung_vien, ma_nha_tuyen_dung) VALUES (1,5),(1,10),(1,1),(2,6),(2,9),(2,10),(3,5),(3,12),(3,1),(4,3),(4,8),(4,5),(5,4),(5,12),(5,6),(6,2),(6,11),(6,8),(7,9),(7,11),(7,5),(2,3),(3,10),(6,12);

-- Banner quảng cáo: 4 banner đầu trang chủ + 5 banner khối "InfoCV hôm nay" là QUẢNG CÁO MẪU cho trang
-- của các nhà tuyển dụng cụ thể (bấm vào sẽ mở trang công ty). Ảnh nằm trong assets/img/quang-cao/
INSERT INTO quang_cao (ma_quan_tri, tieu_de, hinh_anh, duong_dan_lien_ket, vi_tri, ngay_bat_dau, ngay_ket_thuc) VALUES
 -- Banner đầu trang chủ (1200×750, 5 banner, vuốt qua lại được)
 (1,'Phần mềm Sao Việt tuyển lập trình viên','quang-cao/hero-sao-viet.jpg','cong-ty-chi-tiet.php?id=1','trang_chu',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 90 DAY)),
 (1,'Cánh Én Airlines tuyển 92 nhân sự','quang-cao/hero-canh-en-airlines.jpg','cong-ty-chi-tiet.php?id=5','trang_chu',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 90 DAY)),
 (1,'Lạc Hồng EV – Gia nhập đội ngũ xe điện Việt','quang-cao/hero-lac-hong-ev.jpg','cong-ty-chi-tiet.php?id=12','trang_chu',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 90 DAY)),
 (1,'Pixel Lab tìm Designer UI/UX','quang-cao/hero-pixel-lab.jpg','cong-ty-chi-tiet.php?id=10','trang_chu',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 90 DAY)),
 (1,'Saigon Logistics – Cơ hội nghề nghiệp ngành Logistics','quang-cao/hero-saigon-logistics.jpg','cong-ty-chi-tiet.php?id=4','trang_chu',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 90 DAY)),
 -- Banner khối "InfoCV hôm nay" / thanh bên (600×500, 2 banner)
 (1,'Mai Vàng Mart tuyển 108 nhân sự','quang-cao/ben-mai-vang-mart.jpg','cong-ty-chi-tiet.php?id=6','thanh_ben',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 90 DAY)),
 (1,'Biển Ngọc Resort & Spa đang tuyển','quang-cao/ben-bien-ngoc-resort.jpg','cong-ty-chi-tiet.php?id=11','thanh_ben',CURDATE(),DATE_ADD(CURDATE(),INTERVAL 90 DAY));

-- Đánh giá mẫu: 12 công ty, mỗi công ty 4–5 đánh giá, điểm trung bình 4,0 – 4,6 sao (nội dung hư cấu)
INSERT INTO danh_gia (ma_ung_vien, ma_nha_tuyen_dung, so_sao, nhan_xet, ngay_danh_gia) VALUES
 (1,1,5,'Quy trình phỏng vấn nhanh, HR thân thiện. Sau vòng kỹ thuật 2 ngày đã có kết quả, được phản hồi rõ điểm mạnh và điểm cần cải thiện.',NOW() - INTERVAL 2 DAY),
 (3,1,4,'Môi trường trẻ, team lead hỗ trợ nhiệt tình, có code review đầy đủ. Lương ổn so với thị trường, chỉ hơi nhiều OT vào cuối sprint.',NOW() - INTERVAL 5 DAY),
 (4,1,4,'Bài test kỹ thuật khá dài nhưng sát với công việc thật. Người phỏng vấn lịch sự, giải thích rõ lộ trình phát triển.',NOW() - INTERVAL 8 DAY),
 (6,1,5,'Văn phòng đẹp, có khu nghỉ trưa và pantry. Chế độ đào tạo cho người mới rất bài bản, có mentor kèm 2 tháng đầu.',NOW() - INTERVAL 11 DAY),
 (7,1,4,'Công việc đúng như mô tả, được làm với công nghệ mới. Mong công ty có thêm hoạt động gắn kết giữa các team.',NOW() - INTERVAL 14 DAY),
 (2,2,4,'Phỏng vấn 2 vòng gọn gàng, quản lý trực tiếp dễ nói chuyện. Phúc lợi tốt: bảo hiểm sức khoẻ, thưởng tháng 13, quà sản phẩm hàng tháng.',NOW() - INTERVAL 17 DAY),
 (5,2,5,'Nhà máy sạch sẽ, có xe đưa đón và bữa trưa miễn phí. Ca làm rõ ràng, tăng ca đều được tính lương đúng quy định.',NOW() - INTERVAL 20 DAY),
 (6,2,4,'Quy trình QC chuyên nghiệp, được đào tạo tiêu chuẩn ISO và HACCP. Đồng nghiệp hoà đồng, sếp ghi nhận đóng góp.',NOW() - INTERVAL 23 DAY),
 (7,2,4,'Công ty ổn định, lương trả đúng hạn. Ca đêm hơi vất vả nhưng phụ cấp ca đêm khá hợp lý.',NOW() - INTERVAL 26 DAY),
 (2,3,5,'Môi trường chuyên nghiệp, quy trình rõ ràng. Phỏng vấn có cả bài kiểm tra nghiệp vụ và vòng gặp trưởng phòng, ai cũng thân thiện.',NOW() - INTERVAL 29 DAY),
 (4,3,5,'Chính sách đãi ngộ rất tốt, có lộ trình thăng tiến minh bạch. Được hỗ trợ học phí chứng chỉ CFA/ACCA.',NOW() - INTERVAL 32 DAY),
 (3,3,3,'Áp lực chỉ tiêu khá cao, cuối quý thường về muộn. Bù lại thu nhập và thưởng xứng đáng với công sức.',NOW() - INTERVAL 35 DAY),
 (5,3,4,'HR phản hồi nhanh qua email, hướng dẫn hồ sơ chi tiết. Ngày đầu đi làm có onboarding đầy đủ.',NOW() - INTERVAL 38 DAY),
 (7,3,4,'Công việc ổn định, đồng nghiệp tốt. Thủ tục nội bộ hơi nhiều bước nhưng mọi thứ đều rõ ràng, minh bạch.',NOW() - INTERVAL 41 DAY),
 (5,4,4,'Công việc đúng mô tả, lương trả đúng hạn. Mùa cao điểm cuối năm tăng ca nhiều nhưng có thưởng thêm.',NOW() - INTERVAL 44 DAY),
 (6,4,4,'Quản lý kho thân thiện, được hướng dẫn sử dụng phần mềm WMS. Có thưởng theo năng suất khá hấp dẫn.',NOW() - INTERVAL 47 DAY),
 (4,4,5,'Phỏng vấn nhanh gọn, được nhận việc ngay trong tuần. Công ty có lộ trình rõ từ nhân viên lên trưởng nhóm.',NOW() - INTERVAL 5 DAY),
 (7,4,4,'Đội ngũ trẻ, năng động, sếp sẵn sàng lắng nghe ý kiến. Mình học được nhiều về vận hành chuỗi cung ứng.',NOW() - INTERVAL 8 DAY),
 (2,5,5,'Quy trình tuyển tiếp viên chuyên nghiệp: sơ tuyển, tiếng Anh, phỏng vấn hội đồng. Kết quả từng vòng đều báo qua email đúng hẹn.',NOW() - INTERVAL 11 DAY),
 (3,5,5,'Kỹ sư bảo dưỡng được đào tạo bài bản theo chuẩn quốc tế, công ty tài trợ chứng chỉ B1/B2. Thu nhập rất cạnh tranh.',NOW() - INTERVAL 14 DAY),
 (5,5,4,'Nhân viên mặt đất làm theo ca, có phụ cấp ca đêm và vé máy bay ưu đãi cho gia đình. Giờ cao điểm khá bận.',NOW() - INTERVAL 17 DAY),
 (6,5,4,'Môi trường kỷ luật nhưng thân thiện, đồng nghiệp hỗ trợ nhau nhiều. Đồng phục và chế độ bảo hiểm tốt.',NOW() - INTERVAL 20 DAY),
 (7,5,5,'Được bay nhiều chặng, đi nhiều nơi, học được rất nhiều kỹ năng giao tiếp. Rất đáng để trải nghiệm.',NOW() - INTERVAL 23 DAY),
 (2,6,4,'Làm bán thời gian rất linh hoạt, chọn ca theo lịch học. Quản lý cửa hàng dễ thương, hướng dẫn tận tình.',NOW() - INTERVAL 26 DAY),
 (4,6,4,'Chính sách cho cửa hàng trưởng rõ ràng, thưởng theo doanh số mỗi tháng. Có đào tạo quản lý trước khi nhận cửa hàng.',NOW() - INTERVAL 29 DAY),
 (5,6,5,'Được giảm giá khi mua hàng, có bữa ăn giữa ca. Đồng nghiệp vui vẻ, không khí làm việc thoải mái.',NOW() - INTERVAL 32 DAY),
 (6,6,3,'Cuối tuần và dịp lễ khá đông khách nên hơi mệt. Bù lại lương làm lễ được tính gấp đôi đầy đủ.',NOW() - INTERVAL 35 DAY),
 (7,6,4,'Tuyển dụng nhanh, phỏng vấn 15 phút là có kết quả. Phù hợp cho sinh viên muốn có thêm thu nhập.',NOW() - INTERVAL 38 DAY),
 (3,7,5,'Dự án điện mặt trời thực tế, được đi công trường cùng kỹ sư nhiều kinh nghiệm. Công ty đầu tư thiết bị an toàn đầy đủ.',NOW() - INTERVAL 41 DAY),
 (4,7,4,'Văn phòng ở khu công nghệ cao, không gian xanh. Lương ổn, có trợ cấp đi lại và nhà ở cho người ở xa.',NOW() - INTERVAL 44 DAY),
 (5,7,4,'Công việc có lúc phải đi tỉnh nhưng được hỗ trợ công tác phí đầy đủ. Sếp kỹ thuật giỏi và chịu chỉ dạy.',NOW() - INTERVAL 47 DAY),
 (6,7,5,'Công ty đang phát triển nhanh nên cơ hội thăng tiến rộng mở. Văn hoá cởi mở, khuyến khích đề xuất ý tưởng.',NOW() - INTERVAL 5 DAY),
 (2,8,5,'Bệnh viện hiện đại, quy trình chăm sóc người bệnh chuẩn quốc tế. Điều dưỡng mới được kèm cặp 1 kèm 1 trong 3 tháng.',NOW() - INTERVAL 8 DAY),
 (4,8,4,'Chế độ phúc lợi tốt, có khám sức khoẻ định kỳ và hỗ trợ học chuyên sâu. Trực đêm theo lịch rõ ràng.',NOW() - INTERVAL 11 DAY),
 (5,8,5,'Đồng nghiệp tận tâm, trưởng khoa rất tôn trọng nhân viên. Mình cảm thấy công việc có ý nghĩa mỗi ngày.',NOW() - INTERVAL 14 DAY),
 (6,8,4,'Dược sĩ làm việc với hệ thống kê đơn điện tử, ít sai sót. Khối lượng công việc vừa phải, lương thưởng ổn định.',NOW() - INTERVAL 17 DAY),
 (7,8,4,'Phỏng vấn chuyên môn kỹ nhưng thân thiện. Thời gian chờ kết quả khoảng 1 tuần, HR có gọi báo trước.',NOW() - INTERVAL 20 DAY),
 (2,9,4,'Trung tâm có giáo trình sẵn, giáo viên mới được dự giờ và tập huấn trước khi đứng lớp. Học viên ngoan, dễ thương.',NOW() - INTERVAL 23 DAY),
 (3,9,5,'Lịch dạy linh hoạt, lương theo giờ cao và trả đúng hạn. Có thưởng khi học viên đạt chứng chỉ.',NOW() - INTERVAL 26 DAY),
 (6,9,4,'Môi trường giáo dục chuyên nghiệp, đồng nghiệp chia sẻ tài liệu nhiều. Buổi tối và cuối tuần lịch dạy khá dày.',NOW() - INTERVAL 29 DAY),
 (7,9,4,'Tư vấn viên được đào tạo kỹ về khoá học, chỉ tiêu tuyển sinh hợp lý. Văn phòng gần trung tâm, đi lại tiện.',NOW() - INTERVAL 32 DAY),
 (3,10,5,'Studio sáng tạo, dự án đa dạng từ app đến thương hiệu. Được dùng máy cấu hình cao và phần mềm bản quyền.',NOW() - INTERVAL 35 DAY),
 (4,10,5,'Art Director góp ý rất có tâm, portfolio của mình tiến bộ rõ sau 6 tháng. Giờ làm linh hoạt, có ngày làm từ xa.',NOW() - INTERVAL 38 DAY),
 (5,10,4,'Không khí trẻ trung, nhiều hoạt động team building. Dự án gấp thì có tăng ca nhưng được nghỉ bù.',NOW() - INTERVAL 41 DAY),
 (6,10,4,'Thực tập sinh được giao việc thật, có trợ cấp và cơ hội lên chính thức. Quy trình phỏng vấn gồm bài test thiết kế nhỏ.',NOW() - INTERVAL 44 DAY),
 (7,10,5,'Văn phòng đẹp, đầy cảm hứng. Sếp tôn trọng ý tưởng của nhân viên, khuyến khích thử nghiệm cái mới.',NOW() - INTERVAL 47 DAY),
 (2,11,4,'Resort đẹp, làm việc bên biển rất thư giãn. Lễ tân được đào tạo kỹ năng chăm sóc khách quốc tế.',NOW() - INTERVAL 5 DAY),
 (3,11,5,'Bếp Âu trang bị hiện đại, bếp trưởng nhiều kinh nghiệm và chịu truyền nghề. Có phí dịch vụ chia hàng tháng.',NOW() - INTERVAL 8 DAY),
 (5,11,4,'Có ký túc xá cho nhân viên ở xa và bữa ăn theo ca. Mùa cao điểm hè khá bận rộn.',NOW() - INTERVAL 11 DAY),
 (6,11,3,'Công việc theo ca xoay vòng nên cần sắp xếp thời gian. Bù lại lương, thưởng và phí dịch vụ khá tốt.',NOW() - INTERVAL 14 DAY),
 (7,11,5,'Quản lý thân thiện, đồng nghiệp như gia đình. Được giảm giá phòng và spa cho người thân.',NOW() - INTERVAL 17 DAY),
 (3,12,4,'Nhà máy lắp ráp hiện đại, dây chuyền tự động hoá cao. Công nhân được đào tạo an toàn lao động kỹ lưỡng.',NOW() - INTERVAL 20 DAY),
 (4,12,4,'Kỹ sư được tiếp xúc công nghệ xe điện mới, có cơ hội đi đào tạo ở nước ngoài. Áp lực tiến độ khá cao.',NOW() - INTERVAL 23 DAY),
 (5,12,5,'Lương thưởng hấp dẫn, có xe đưa đón và bữa ăn ca. Chế độ bảo hiểm và phúc lợi đầy đủ theo luật.',NOW() - INTERVAL 26 DAY),
 (6,12,4,'Quy trình tuyển dụng nhanh, khám sức khoẻ miễn phí trước khi nhận việc. Môi trường kỷ luật, rõ ràng.',NOW() - INTERVAL 29 DAY),
 (7,12,4,'Đội R&D trẻ, nhiều người giỏi. Mình được học thêm về hệ thống pin và quản lý năng lượng.',NOW() - INTERVAL 32 DAY);

-- Hỏi đáp mẫu trên trang việc làm: ứng viên hỏi, nhà tuyển dụng trả lời (một số câu còn chờ trả lời)
INSERT INTO binh_luan (ma_binh_luan, ma_dang_nhap, ma_viec_lam, ma_binh_luan_cha, noi_dung, ngay_tao) VALUES
 (101, 8, 1, NULL, 'Công ty có cho làm hybrid không ạ? Em ở TP. Thủ Đức nên đi Quận 7 khá xa.', NOW() - INTERVAL 3 DAY),
 (102, 2, 1, 101, 'Chào bạn, team làm 4 ngày tại văn phòng và 1 ngày từ xa mỗi tuần. Công ty có hỗ trợ phí gửi xe và xăng xe hằng tháng nhé.', NOW() - INTERVAL 2 DAY),
 (103, 6, 1, NULL, 'Vị trí này có nhận sinh viên năm cuối chưa có bằng tốt nghiệp không ạ? Em sẽ tốt nghiệp vào tháng 6/2027.', NOW() - INTERVAL 5 HOUR),
 (104, 9, 2, NULL, 'Thực tập xong công ty có ký xác nhận thực tập cho trường không ạ?', NOW() - INTERVAL 1 DAY),
 (105, 11, 8, NULL, 'Bài test thiết kế làm tại nhà hay làm tại công ty ạ?', NOW() - INTERVAL 2 DAY),
 (106, 2, 8, 105, 'Bạn làm tại nhà trong 3 ngày, sau đó trình bày lại bài làm ở vòng phỏng vấn trực tiếp nhé.', NOW() - INTERVAL 1 DAY),
 (107, 7, 34, NULL, 'Chiều cao tối thiểu cho ứng viên nữ là bao nhiêu ạ?', NOW() - INTERVAL 4 DAY),
 (108, 13, 34, 107, 'Chào bạn, nữ từ 1m60 và nam từ 1m70. Bạn mang theo giấy khám sức khoẻ khi đến vòng sơ tuyển nhé.', NOW() - INTERVAL 3 DAY),
 (109, 10, 34, NULL, 'Có bắt buộc chứng chỉ TOEIC không ạ? Nếu có thì cần bao nhiêu điểm?', NOW() - INTERVAL 7 HOUR),
 (110, 12, 46, NULL, 'Portfolio gửi link Behance được không ạ, hay phải gửi file PDF?', NOW() - INTERVAL 2 DAY),
 (111, 18, 46, 110, 'Được bạn nhé, link Behance hoặc Dribbble đều ổn. Nhớ để chế độ công khai để team xem được.', NOW() - INTERVAL 1 DAY),
 (112, 6, 46, NULL, 'Công ty có làm thêm thứ 7 không ạ?', NOW() - INTERVAL 3 HOUR);
INSERT INTO thong_bao (ma_dang_nhap, noi_dung, lien_ket, da_doc, ngay_tao) VALUES
 (2, 'Nguyễn Văn An bình luận về tin "Lập trình viên PHP (Laravel)": Vị trí này có nhận sinh viên năm cuối…', 'nha-tuyen-dung/hoi-dap.php#bl-103', 0, NOW() - INTERVAL 5 HOUR),
 (2, 'Phạm Thu Trang bình luận về tin "Thực tập sinh Front-end (HTML/CSS/JS)": Thực tập xong công ty có ký xác nhận…', 'nha-tuyen-dung/hoi-dap.php#bl-104', 0, NOW() - INTERVAL 1 DAY),
 (13, 'Võ Quốc Khánh bình luận về tin "Tiếp viên hàng không 2026": Có bắt buộc chứng chỉ TOEIC không ạ?…', 'nha-tuyen-dung/hoi-dap.php#bl-109', 0, NOW() - INTERVAL 7 HOUR),
 (18, 'Nguyễn Văn An bình luận về tin "UI/UX Designer": Công ty có làm thêm thứ 7 không ạ?', 'nha-tuyen-dung/hoi-dap.php#bl-112', 0, NOW() - INTERVAL 3 HOUR),
 (8, 'Công ty TNHH Phần mềm Sao Việt đã trả lời câu hỏi của bạn về "Lập trình viên PHP (Laravel)"', 'viec-lam-chi-tiet.php?id=1#bl-101', 1, NOW() - INTERVAL 2 DAY);

-- Phản hồi của công ty cho một số đánh giá
UPDATE danh_gia SET phan_hoi='Cảm ơn Phúc đã góp ý! Cuối mỗi sprint công ty đều có ngày nghỉ bù, team cũng đang cải thiện cách ước lượng để giảm OT.', ngay_phan_hoi=NOW() - INTERVAL 1 DAY WHERE ma_ung_vien=3 AND ma_nha_tuyen_dung=1;
UPDATE danh_gia SET phan_hoi='Cảm ơn bạn đã dành thời gian chia sẻ. Chúc bạn luôn giữ được niềm vui với công việc!', ngay_phan_hoi=NOW() - INTERVAL 2 DAY WHERE ma_ung_vien=6 AND ma_nha_tuyen_dung=1;
UPDATE danh_gia SET phan_hoi='Cảm ơn góp ý của bạn. Từ tháng này phòng Nhân sự đã có thêm buổi giao lưu giữa các team mỗi quý.', ngay_phan_hoi=NOW() - INTERVAL 3 DAY WHERE ma_ung_vien=7 AND ma_nha_tuyen_dung=1;
UPDATE danh_gia SET phan_hoi='Cảm ơn bạn! Mùa hè resort có tuyển thêm nhân sự thời vụ để giảm tải cho các ca.', ngay_phan_hoi=NOW() - INTERVAL 4 DAY WHERE ma_ung_vien=6 AND ma_nha_tuyen_dung=11;

-- Nội dung có từ ngữ không phù hợp (để demo chức năng phát hiện & báo cáo – tài khoản hư cấu @example.com)
INSERT INTO binh_luan (ma_binh_luan, ma_dang_nhap, ma_viec_lam, ma_binh_luan_cha, noi_dung, ngay_tao) VALUES
 (113, 12, 34, NULL, 'Ai muốn việc nhẹ lương cao thì kết bạn zalo 0909123456 nhé, khỏi nộp hồ sơ mất công.', NOW() - INTERVAL 2 HOUR),
 (114, 10, 1, NULL, 'Hỏi mãi không ai trả lời, tuyển dụng kiểu gì mà chậm vl.', NOW() - INTERVAL 26 HOUR),
 (115, 12, 46, NULL, 'Công ty lừa đảo, ai vào làm là ngu!!!', NOW() - INTERVAL 9 DAY);
INSERT INTO danh_gia (ma_ung_vien, ma_nha_tuyen_dung, so_sao, nhan_xet, ngay_danh_gia) VALUES
 (2, 1, 2, 'Công ty như cái chợ, đồ lừa đảo. Ai nộp hồ sơ là ngu.', NOW() - INTERVAL 20 HOUR);
-- Báo cáo mẫu từ nhà tuyển dụng gửi quản trị viên (chờ xử lý)
INSERT INTO bao_cao (ma_dang_nhap, ma_danh_gia, ly_do, noi_dung, ngay_bao_cao) VALUES
 (2, (SELECT ma_danh_gia FROM danh_gia WHERE ma_ung_vien=2 AND ma_nha_tuyen_dung=1), 'ngon_tu', 'Ứng viên chưa từng phỏng vấn tại công ty, đánh giá dùng từ xúc phạm, mang tính phá đám.', NOW() - INTERVAL 18 HOUR);
INSERT INTO bao_cao (ma_dang_nhap, ma_binh_luan, ly_do, noi_dung, ngay_bao_cao) VALUES
 (13, 113, 'pha_dam', 'Bình luận quảng cáo việc làm qua Zalo, có dấu hiệu lừa đảo ứng viên.', NOW() - INTERVAL 1 HOUR);
INSERT INTO thong_bao (ma_dang_nhap, noi_dung, lien_ket, da_doc, ngay_tao) VALUES
 (1, 'Có 2 báo cáo mới về bình luận / đánh giá cần xử lý', 'admin/bao-cao.php', 0, NOW() - INTERVAL 1 HOUR),
 (2, 'Trần Minh Anh vừa đánh giá công ty 2★', 'nha-tuyen-dung/danh-gia.php', 1, NOW() - INTERVAL 20 HOUR);

-- Bật lại safe update mode cho Workbench
SET SQL_SAFE_UPDATES = 1;
