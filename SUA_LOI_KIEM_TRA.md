# Các lỗi đã sửa (13 mục) sau khi kiểm tra bản "InfoCV_Nhom8 mới" (01/12/2026)

Cách kiểm tra: chạy web trên Apache + PHP 8.3 + MariaDB; 39 kịch bản kiểm thử HTTP; công cụ dò 379 trang
(4 vai trò) để kiểm tra mọi ảnh, link và lỗi PHP; đọc soát chính tả ~1.900 chuỗi chữ hiển thị; Lighthouse.
Mỗi chỗ sửa có comment trong code. Chi tiết từng dòng: `thay-doi.diff`.

## A. Lỗi đã báo ở lần kiểm tra trước, bản mới vẫn còn

(Theo yêu cầu của nhóm: **không** chặn truy cập `database/`, `includes/`, file `.sql`, `.md` – giữ nguyên như bản gốc.)

| # | Mức | Lỗi | Sửa ở |
|---|---|---|---|
| 2 | Cao | `PDOException` là lớp con của `RuntimeException` → lỗi SQL hiện nguyên văn ra màn hình | `ung-vien/nop-don.php`, `ung-vien/cv.php`, `admin/quang-cao.php` |
| 3 | Cao | Tên ứng viên dài + tiêu đề tin dài → thông báo > 255 ký tự → đơn **đã lưu** nhưng ứng viên thấy báo lỗi | `notify()` trong `includes/core.php` |
| 4 | Trung bình | Ứng viên chưa ứng tuyển vẫn đánh giá được mọi công ty (đánh giá ảo) | `cong-ty-chi-tiet.php`, hàm `da_ung_tuyen_cty()` |
| 5 | Trung bình | Tiêu đề tin > 200 ký tự → lỗi 500 | `nha-tuyen-dung/tin-dang-form.php` |
| 6 | Trung bình | Lương âm vẫn lưu được; lương quá lớn → lỗi 500 | `nha-tuyen-dung/tin-dang-form.php` |
| 7 | Thấp | `?trang=99999999999999999999` → lỗi 500 | `trang_hien_tai()` + `viec-lam.php`, `tin-tuc.php`, `cong-ty.php` |
| 8 | Thấp | Gửi POST trực tiếp vẫn lưu / bình luận / báo cáo được tin chưa duyệt hoặc đã bị gỡ | `ung-vien/luu-viec.php`, `binh-luan.php`, `bao-cao.php` |

## B. Lỗi mới tìm thấy ở bản này

| # | Lỗi | Sửa ở |
|---|---|---|
| 9 | Biểu đồ **Lượt truy cập** ở trang chủ: rê chuột vào điểm hiện "18/11: 0 **việc làm**" (sai đơn vị) | `index.php` → "lượt truy cập" |
| 10 | Trang Quản trị → Quảng cáo, cột Vị trí hiện mã `thanh_ben` thay vì "Thanh bên" | `admin/quang-cao.php` |
| 11 | Đường dẫn không tồn tại hiện trang lỗi **tiếng Anh** của Apache ("Not Found… Apache/2.4 Server at…") | Thêm `404.php` + `.htaccess` (chỉ 1 dòng `ErrorDocument`) |
| 12 | Chữ thay thế (alt) của ảnh minh hoạ là chữ giữ chỗ "MINH HOẠ 404 (SVG)" → trình đọc màn hình đọc nguyên văn | `viec-lam-chi-tiet.php`, `viec-lam.php` |
| 13 | Ô "Biểu tượng" ở Quản trị → Danh mục ghi "Tên file icon trong assets/img/icons/" nhưng thư mục này không tồn tại và cột này không được dùng để hiển thị | `admin/danh-muc.php` (sửa chú thích) |
| 14 | Logo: nhãn cho trình đọc màn hình "Trang chủ InfoCV" không chứa chữ hiển thị "InfoCV Career Platform" (Lighthouse báo ở mọi trang) | `includes/header.php` |

## C. Đã kiểm tra – không có lỗi
- **Ảnh, logo:** 18 ảnh dùng trên web đều tải được, mở được, đúng kích thước; 7 file SVG hợp lệ; 4 logo công ty, 3 banner, ảnh bìa, ảnh bài viết hiển thị đúng trên máy tính và điện thoại.
- **Chính tả:** không thấy lỗi chính tả trong ~1.900 chuỗi chữ. Cách bỏ dấu thống nhất kiểu cũ (khoá, hoá, huỷ – 193 lần), chỉ lệch "Tòa nhà" (3 lần, trong dữ liệu mẫu).
- **Tạo CV online:** lưu, ảnh đại diện, ứng tuyển bằng CV online, NTD xem CV (đã chống XSS), người khác không xem/sửa được.

## D. Gợi ý thêm (chưa sửa)
- 18 đánh giá mẫu do các ứng viên `@example.com` viết nhưng họ chưa ứng tuyển công ty nào. Với quy tắc ở mục 4, đánh giá mẫu vẫn hiển thị bình thường; chỉ đánh giá **mới** mới cần ứng tuyển trước.
- Lighthouse Accessibility còn 92–98: vài chữ trên nền màu chưa đủ tương phản (trang chủ, Mẫu CV), nút chấm chuyển banner nhỏ, thứ tự tiêu đề (h2 → h4).
- Số liệu viết chưa thống nhất: "500 – 1000 nhân viên" nhưng "1.500 cán bộ", "20.000 m²".
- Địa chỉ mẫu còn dùng quận/huyện và "TP. Thủ Đức" – từ 01/7/2025 đã bỏ cấp huyện; dữ liệu hư cấu nên không bắt buộc sửa.

> Nhớ **import lại** `database/infocv.sql` nếu đã import bản cũ (file SQL không đổi ở bản sửa này, nhưng nên import lại để dữ liệu sạch).
