# Các thay đổi database so với ERD gốc (ERDN8.mwb)

Dùng để cập nhật lại ERD trong Workbench và viết vào báo cáo.
Cách nhanh nhất để có ERD mới: Workbench > **File > Import > Reverse Engineer MySQL Create Script…** > chọn `infocv.sql` > kéo các bảng vào diagram.

## Lỗi trong ERD cũ đã sửa

| # | Vấn đề trong ERD cũ | Cách sửa |
|---|---|---|
| 1 | `don_ung_tuyen` lưu cả `ma_ung_vien` lẫn `ma_cv`, nên có thể nộp CV của người khác | `cv` thêm `UNIQUE(ma_cv, ma_ung_vien)`; `don_ung_tuyen` dùng **khoá ngoại kép** `(ma_cv, ma_ung_vien) → cv(ma_cv, ma_ung_vien)`. MySQL tự chặn dữ liệu sai. PHP cũng kiểm tra thêm một lần |
| 2 | `danh_gia` đánh giá **việc làm**, trong khi FR12 yêu cầu đánh giá **công ty** | Đổi `ma_viec_lam` thành `ma_nha_tuyen_dung`; thêm `CHECK so_sao 1–5` và cột `trang_thai` (để admin ẩn) |
| 3 | `ung_vien` và `nha_tuyen_dung` có khoá ngoại `ma_quan_tri`, tức mỗi tài khoản thuộc 1 admin | Bỏ cột này, vì admin quản lý tất cả (FR18, FR19) |
| 4 | `viec_lam` thiếu các cột mà bộ lọc FR04 cần | Thêm `ma_dia_diem`, `ma_cap_bac`, `hinh_thuc`, `kinh_nghiem`, `so_luong`, `yeu_cau`, `quyen_loi`, `ngay_dang`, `luot_xem`, `noi_bat_den`, `dia_chi_lam_viec` |
| 5 | Địa điểm là ô chữ tự do; không có bảng cấp bậc (FR21) | Thêm bảng `dia_diem` và `cap_bac` |
| 6 | `nha_tuyen_dung` thiếu thông tin cho FR06/FR14 | Thêm `logo`, `anh_bia`, `quy_mo`, `linh_vuc`, `gioi_thieu`, `da_xac_minh` |
| 7 | `ung_vien` thiếu thông tin cho FR09 | Thêm `hoc_van`, `kinh_nghiem`, `ky_nang`, `cong_khai`, `anh_dai_dien`, `vi_tri_mong_muon` |
| 8 | `dang_nhap` không có chỗ lưu xác thực email, quên mật khẩu, khoá tạm | Thêm `token_xac_thuc`, `token_dat_lai`, `han_token_dat_lai`, `so_lan_sai`, `khoa_den`, `ngay_tao` |
| 9 | Còn sót schema rỗng `mydb` | Bỏ |
| 10 | `bao_cao` chỉ cho ứng viên báo cáo | Đổi sang `ma_dang_nhap`, để mọi người dùng đã đăng nhập đều báo cáo được (FR08) |
| 11 | `danh_muc.ma_quan_tri` NOT NULL nên xoá admin sẽ lỗi | Cho phép NULL, `ON DELETE SET NULL` (tương tự với `tin_tuc`, `quang_cao`) |

## Bảng mới (chức năng có trong đặc tả nhưng ERD chưa có)

| Bảng | Dùng cho |
|---|---|
| `binh_luan` | FR12: bình luận bài viết / việc làm |
| `theo_doi_cong_ty` | FR13: theo dõi công ty |
| `dang_ky_nhan_tin` | FR13, FR24: đăng ký nhận việc làm qua email |
| `thong_bao` | Thông báo trong web (🔔) |
| `dia_diem`, `cap_bac` | FR04, FR21 |
| `luot_truy_cap` | FR23 + số lượt truy cập ở footer |

## Bổ sung sau (theo góp ý giao diện)

| Thay đổi | Dùng cho |
|---|---|
| `viec_lam` thêm `thu_nhap`, `thoi_gian_lam_viec`, `hoc_van`, `tu_khoa` | Trang chi tiết việc làm kiểu TopCV: mục Thu nhập, Thời gian làm việc, khối Tổng quan (thẻ học vấn, chuyên môn) |
| Bảng mới `cv_online` (nội dung CV dạng JSON, mẫu, màu) | Chức năng **Tạo CV online** |
| `cv.duong_dan_file` cho phép NULL, thêm `cv.ma_cv_online` (khoá ngoại → `cv_online`) | CV tạo online cũng là 1 dòng trong `cv` ⇒ dùng ứng tuyển như CV tải lên, khoá ngoại kép của `don_ung_tuyen` vẫn giữ nguyên |
| `luot_truy_cap` | Đếm lượt truy cập thật theo ngày |
| `luot_truy_cap` thêm `so_khach`, `luot_xem_trang`; bảng mới `luot_truy_cap_gio`, `truc_tuyen` | Lượt truy cập chính xác theo phiên (30 phút), số người xem, số trang xem, biểu đồ theo giờ, số người **đang trực tuyến** |
| `binh_luan` thêm `ma_binh_luan_cha` (khoá ngoại tới chính bảng `binh_luan`, `ON DELETE CASCADE`) | Hỏi đáp có luồng: ứng viên hỏi trên trang việc làm, nhà tuyển dụng trả lời ngay dưới câu hỏi; trang **Hỏi đáp ứng viên** cho NTD |
| `danh_gia` thêm `phan_hoi`, `ngay_phan_hoi` | Công ty phản hồi đánh giá của ứng viên |
| `bao_cao`: `ma_viec_lam` cho phép NULL, thêm `ma_binh_luan`, `ma_danh_gia` (khoá ngoại, `ON DELETE CASCADE`), lý do thêm `ngon_tu`, `pha_dam` | Báo cáo bình luận / đánh giá phá đám cho quản trị viên (đúng 1 đối tượng – kiểm tra trong PHP) |
| `dang_nhap` thêm `han_token_xac_thuc`, `ly_do_khoa` | Link xác thực email hết hạn sau 24 giờ; lý do QTV khoá / vô hiệu hoá tài khoản (hiện khi đăng nhập, gửi email) |
| Bảng mới `email_da_gui` | Nhật ký email hệ thống (xác thực, đặt lại mật khẩu, phản hồi hồ sơ, khoá tài khoản) |
| `tin_tuc.chuyen_muc` thêm `tin_tuyen_dung`, `tin_nganh` | Tách **Tin tức** (thị trường, tuyển dụng, ngành nghề – hiện ở trang chủ) với **Cẩm nang** (menu) |
| Bỏ bảng `goi_tin`, `giao_dich` | Nhóm bỏ chức năng gói tin & thanh toán (FR17). Tin nổi bật do quản trị viên đặt ở trang Duyệt tin (cột `viec_lam.noi_bat_den` giữ nguyên) |

## Ghi chú

- Bảng `quang_cao` vẫn giữ như ERD gốc. Nhớ **bổ sung chức năng quảng cáo vào bản đặc tả** (hiện đặc tả chưa nhắc tới).
- Tổng cộng **25 bảng** (bỏ 2 bảng gói tin/giao dịch, thêm 2 bảng đếm truy cập, 1 bảng nhật ký email).
