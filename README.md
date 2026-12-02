# InfoCV – Website cổng thông tin việc làm

Nhóm 8 – Lớp 012012103105 – Môn Lập trình web.
Công nghệ: HTML/CSS/JS + PHP 8 (PDO) + MySQL/MariaDB. Không dùng framework.

## 1. Cài đặt bằng XAMPP

1. Chép thư mục `infocv` vào `C:\xampp\htdocs\`.
2. Mở XAMPP, bấm Start cho **Apache** và **MySQL**.
3. Vào http://localhost/phpmyadmin, chọn **Import**, chọn file `database/infocv.sql`, bấm **Go**.
   (File tự tạo database `cong_thong_tin_viec_lam` kèm dữ liệu mẫu.)
4. Mở http://localhost/infocv/
5. Nếu MySQL có mật khẩu, hoặc chạy cổng khác 3306, sửa trong `config.php`.

Yêu cầu: PHP ≥ 8.0, MySQL ≥ 8.0.16 hoặc MariaDB ≥ 10.4. XAMPP 8.x là đủ.

## 1b. Đưa lên GitHub

Đẩy toàn bộ thư mục `infocv` lên một repo GitHub để nộp mã nguồn. File `.gitignore` đã loại sẵn cache và file người dùng tải lên.
GitHub chỉ lưu mã nguồn, không chạy được PHP/MySQL, nên khi demo thì tải repo về và chạy bằng XAMPP như mục 1.

## 2. Tài khoản demo (mật khẩu chung: `123456`)

| Vai trò | Email |
|---|---|
| Ứng viên | ungvien@gmail.com |
| Nhà tuyển dụng | hr@fptsoftware.vn (Sao Việt) – tài khoản các công ty khác ở bảng dưới |
| Quản trị viên | admin@infocv.vn |

Tài khoản nhà tuyển dụng của từng công ty (mật khẩu đều là `123456`; trang Đăng nhập cũng có danh sách này, bấm vào email để điền nhanh):

| Công ty | Email |
|---|---|
| Phần mềm Sao Việt | hr@fptsoftware.vn |
| Thực phẩm Xanh | tuyendung@vinamilk.vn |
| Ngân hàng Phương Nam Số | hr@techcombank.vn |
| Saigon Logistics | jobs@saigonlogistics.vn |
| Hàng không Cánh Én | tuyendung@canhenair.example |
| Bán lẻ Mai Vàng | hr@maivangmart.example |
| Năng lượng Nắng Xanh | careers@nangxanh.example |
| Bệnh viện An Khang | nhansu@ankhang.example |
| Giáo dục Tri Thức Mới (NewMind) | tuyendung@newmind.example |
| Sáng tạo Pixel Lab | hello@pixellab.example |
| Du lịch Biển Ngọc | hr@bienngoc.example |
| Ô tô điện Lạc Hồng | careers@lachongev.example |

Dữ liệu mẫu có sẵn 58 đánh giá công ty (trong đó 1 đánh giá phá đám đang bị Sao Việt báo cáo) (mỗi công ty 4–5 đánh giá, trung bình 4,0 – 4,6 sao) do 7 ứng viên mẫu viết; các ứng viên chỉ dùng để đánh giá có email đuôi `@example.com`.

Tài khoản đăng ký mới cần mật khẩu ≥ 8 ký tự, gồm cả chữ và số.

## 3. Cấu trúc thư mục

```
infocv/
├── config.php               Cấu hình CSDL, giới hạn upload, DEMO_MODE
├── includes/                core.php (kết nối, hàm dùng chung, bảo mật), header, footer, job-card, dash-nav
├── assets/css/style.css     Toàn bộ giao diện (màu, font theo bài Quy tắc thiết kế)
├── assets/js/main.js        Menu, xác nhận xoá, kiểm tra form/tệp
├── assets/img/              ẢNH NHÓM TỰ BỎ VÀO – xem DANH_SACH_HINH_ANH.md
├── uploads/                 Ảnh/CV người dùng tải lên (uploads/cv bị chặn truy cập trực tiếp)
├── database/infocv.sql      Tạo bảng + dữ liệu mẫu
├── *.php                    Trang cho khách: trang chủ, việc làm, công ty, tin tức, đăng nhập/đăng ký…
├── ung-vien/                Khu vực ứng viên
├── nha-tuyen-dung/          Khu vực nhà tuyển dụng
└── admin/                   Khu vực quản trị
```

## 4. Chức năng ↔ mã FR trong đặc tả

| FR | Chức năng | File |
|---|---|---|
| FR01 | Trang chủ | index.php |
| FR02 | Đăng ký + xác thực email (gửi email thật qua SMTP, link hiệu lực 24 giờ, gửi lại email xác thực) | dang-ky.php, xac-thuc.php, gui-lai-xac-thuc.php, includes/mail.php |
| FR03 | Đăng nhập/đăng xuất, quên mật khẩu | dang-nhap.php, dang-xuat.php, quen-mat-khau.php, dat-lai-mat-khau.php |
| FR04 | Tìm kiếm, lọc, sắp xếp | viec-lam.php |
| FR05 | Chi tiết việc làm | viec-lam-chi-tiet.php |
| FR06 | Thông tin công ty | cong-ty.php, cong-ty-chi-tiet.php |
| FR07 | Cẩm nang (menu) + Tin tức thị trường / tuyển dụng / ngành nghề (trang chủ) | tin-tuc.php, tin-tuc-chi-tiet.php |
| FR08 | Báo cáo tin đáng ngờ | bao-cao.php |
| FR09 | Hồ sơ, CV, đổi mật khẩu | ung-vien/ho-so.php, ung-vien/cv.php, doi-mat-khau.php |
| (thêm) | Mẫu CV: **6 mẫu CV hoàn chỉnh** (Tiêu chuẩn, Tiêu chuẩn ít kinh nghiệm, Thanh lịch, Chuyên nghiệp, Hiện đại, Tối giản) – Xem mẫu / Dùng mẫu này để chỉnh; **Tạo CV online** có ảnh đại diện (tải ảnh, dùng ảnh hồ sơ, ẩn/hiện), xem trước trực tiếp, lưu, dùng ứng tuyển, In / Lưu PDF | mau-cv.php, tao-cv.php, assets/js/cv.js |
| FR10 | Ứng tuyển, lịch sử, trạng thái | ung-vien/nop-don.php, ung-vien/ung-tuyen.php |
| FR11 | Lưu việc làm | ung-vien/luu-viec.php, ung-vien/da-luu.php |
| FR12 | Đánh giá công ty, bình luận | cong-ty-chi-tiet.php, binh-luan.php |
| FR13 | Theo dõi công ty, chuông thông báo (khung xổ xuống) | ung-vien/theo-doi.php, thong-bao.php |
| (thêm) | Hỏi đáp trên tin tuyển dụng: ứng viên hỏi, NTD nhận thông báo, trả lời, báo cáo nội dung phá đám | binh-luan.php, viec-lam-chi-tiet.php, nha-tuyen-dung/hoi-dap.php |
| (thêm) | NTD xem & phản hồi đánh giá công ty, báo cáo đánh giá phá đám | nha-tuyen-dung/danh-gia.php, bao-cao.php |
| FR22 | QTV kiểm duyệt: tách nguồn bình luận, lọc / nhóm theo thời gian, tự đánh dấu từ ngữ không phù hợp, tài khoản cần chú ý, xử lý báo cáo bình luận & đánh giá | admin/binh-luan.php, admin/bao-cao.php |
| FR14 | Hồ sơ công ty | nha-tuyen-dung/cong-ty.php |
| FR15 | Đăng, sửa, ẩn, xoá, gia hạn tin | nha-tuyen-dung/tin-dang.php, tin-dang-form.php |
| FR16 | Quản lý ứng viên: xem hồ sơ, tải CV, đổi trạng thái, **gửi email phản hồi** cho ứng viên | nha-tuyen-dung/ho-so-ung-tuyen.php, tai-cv.php |
| (bỏ) | FR17 Gói tin, thanh toán – đã bỏ theo yêu cầu của nhóm. Tin nổi bật do quản trị viên đặt ở trang Duyệt tin | admin/duyet-tin.php |
| FR18–19 | Quản lý ứng viên, NTD | admin/nguoi-dung.php |
| FR19 | Quản lý người dùng: xem chi tiết, khoá / mở khoá (kèm lý do, gửi email), vô hiệu hoá tài khoản không hợp lệ, xác minh công ty, ẩn nội dung vi phạm | admin/nguoi-dung.php, admin/nguoi-dung-chi-tiet.php |
| FR20 | Duyệt tin: xem, duyệt, từ chối, gỡ tin vi phạm, tạm ẩn / hiển thị lại, đặt nổi bật (QTV không sửa nội dung tin) | admin/duyet-tin.php |
| FR21 | Danh mục ngành nghề / địa điểm / cấp bậc: thêm, sửa, xoá, sắp thứ tự cấp bậc; tin tức | admin/danh-muc.php, admin/tin-tuc.php |
| (thêm) | Email hệ thống: nhật ký email đã gửi, gửi email thử | admin/email.php |
| (thêm) | Ứng viên xem lại đánh giá & bình luận đã viết | ung-vien/danh-gia-binh-luan.php |
| FR22 | Bình luận, đánh giá, báo cáo | admin/binh-luan.php, admin/bao-cao.php |
| FR23 | Thống kê | admin/index.php |
| (bỏ) | FR24 Bản tin việc làm – nhóm đã bỏ mục "Gửi bản tin" trong trang quản trị | – |

## 5. Bảo mật đã làm (mục 3 – Yêu cầu phi chức năng)

- **SQL Injection:** mọi truy vấn dùng PDO prepared statement.
- **XSS:** mọi dữ liệu xuất ra trang đều qua `e()` = `htmlspecialchars`.
- **CSRF:** mọi form POST có token, kiểm tra bằng `check_csrf()`.
- **Mật khẩu:** băm bằng `password_hash` (bcrypt, tự thêm salt).
- **Khoá tài khoản:** sai mật khẩu 5 lần thì khoá 15 phút.
- **Upload:** kiểm tra loại tệp thật bằng `finfo` (không tin đuôi file) và dung lượng (CV ≤ 5MB, ảnh ≤ 500KB); đổi tên tệp ngẫu nhiên; chặn chạy PHP trong `uploads/`.
- **CV:** không truy cập trực tiếp được; tải qua `tai-cv.php`, có kiểm tra quyền.
- **Phân quyền:** mỗi trang gọi `require_role()`.
- **Cookie phiên:** HttpOnly; đổi session id sau khi đăng nhập.

## 6. Phần còn ở mức demo

- **Gửi email (FR02, FR03, FR16):** gửi thật qua SMTP (không cần thư viện). Mặc định chưa cấu hình ⇒ email chỉ được lưu ở trang **📧 Email hệ thống** của quản trị viên, và (khi `DEMO_MODE = true`) link xác thực / đặt lại mật khẩu hiện ngay trên màn hình để vẫn demo được.
  Gửi thật bằng Gmail: bật Xác minh 2 bước ⇒ tạo **Mật khẩu ứng dụng** ⇒ tạo file `config.local.php` cạnh `config.php`:
  ```php
  <?php
  define('SMTP_HOST', 'smtp.gmail.com');
  define('SMTP_USER', 'tenban@gmail.com');
  define('SMTP_PASS', 'mật khẩu ứng dụng 16 ký tự');
  ```
  Rồi vào **Quản trị → 📧 Email hệ thống → Gửi email thử** để kiểm tra. File `config.local.php` đã có trong `.gitignore` (không đẩy mật khẩu lên GitHub).
- **Đăng nhập Google/Facebook (FR03):** đã có nút nhưng đang tắt, vì cần đăng ký OAuth App.
- **Thanh toán (FR17):** giả lập, bấm là thành công ngay.
