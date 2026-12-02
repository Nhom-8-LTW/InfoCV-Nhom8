# Danh sách hình ảnh – InfoCV

Mọi chỗ cần hình trên web **đã có hình**. Bảng dưới cho biết từng file nằm ở đâu, để nhóm thay bằng hình khác nếu muốn.
Thay hình thì **giữ nguyên tên file** (hoặc đổi trong database), web sẽ tự dùng hình mới.

Tất cả hình do nhóm tự làm (vẽ bằng HTML/SVG), không lấy ảnh hay logo của ai khác.

## 1. Nhận diện InfoCV – `assets/img/`

| File | Hiện ở đâu | Quy cách |
|---|---|---|
| `logo-nen-sang.svg` | Bản gốc của nhóm, dùng cho báo cáo, slide, nền trắng | SVG 240×58 |
| `logo.svg` | Bản đổi màu cho nền tối (header, footer – trên web logo vẽ trong `includes/logo.php`) | SVG 240×58 |
| `favicon.svg`, `favicon.png` | Tab trình duyệt | 32×32 / 64×64 |
| `banner-home.svg` | Trang chủ, bên phải ô tìm kiếm | SVG minh hoạ (bảng việc làm, kính lúp) |
| `empty-search.svg` | Trang Việc làm khi không có kết quả | SVG |
| `404.svg` | Trang chi tiết việc làm khi tin không tồn tại | SVG |

## 2. Quảng cáo – `assets/img/quang-cao/`

### 2a. Banner đầu trang chủ (1200×750, vị trí "Trang chủ") – quảng cáo mẫu cho trang nhà tuyển dụng

| File | Nội dung | Bấm vào sẽ tới |
|---|---|---|
| `hero-canh-en-airlines.jpg` | Hàng không Cánh Én tuyển dụng lớn 2026 | Trang công ty Cánh Én |
| `hero-lac-hong-ev.jpg` | Ô tô điện Lạc Hồng – Nhà tuyển dụng hàng đầu | Trang công ty Lạc Hồng EV |
| `hero-pixel-lab.jpg` | Pixel Lab đang tuyển gấp | Trang công ty Pixel Lab |
| `hero-sao-viet.jpg` | Phần mềm Sao Việt tuyển lập trình viên | Trang công ty Sao Việt |
| `hero-saigon-logistics.jpg` | Saigon Logistics – cơ hội nghề nghiệp ngành Logistics | Trang công ty Saigon Logistics |

### 2b. Banner khối "InfoCV hôm nay" và cột phải trang việc làm (600×500, hiển thị 300×250, vị trí "Thanh bên")

| File | Nội dung | Bấm vào sẽ tới |
|---|---|---|
| `ben-mai-vang-mart.jpg` | Mai Vàng Mart đang tuyển | Trang công ty Mai Vàng |
| `ben-bien-ngoc-resort.jpg` | Biển Ngọc Resort & Spa đang tuyển | Trang công ty Biển Ngọc |
| `dang-tin-mien-phi.jpg` | Đăng tin tuyển dụng miễn phí – chỉ hiện khi chưa có banner nào | Trang dành cho NTD |

Hiện ở: **trang chủ** (banner đầu trang tự chuyển mỗi 5,5 giây, banner "InfoCV hôm nay" mỗi 4,5 giây) và **cột phải trang chi tiết việc làm**.
Quản trị viên thêm, ẩn hoặc xoá banner tại **Quản trị → Quảng cáo** (vị trí "Trang chủ – banner đầu trang 1200×750" hoặc "Thanh bên 300×250").
Các banner trên là **quảng cáo mẫu** của công ty hư cấu, bố cục kiểu banner tuyển dụng (logo, tiêu đề, địa điểm, nút "Ứng tuyển ngay", minh hoạ theo ngành vẽ bằng SVG – không dùng ảnh thật); số vị trí, mức lương trên banner lấy đúng theo tin trong `infocv.sql`.

## 3. Công ty mẫu – `uploads/` (dữ liệu mẫu, gán trong `infocv.sql`)

| Công ty | Logo `uploads/logo/` | Ảnh bìa `uploads/anh/` |
|---|---|---|
| Phần mềm Sao Việt | `demo-sao-viet.png` | `demo-bia-sao-viet.jpg` |
| Ngân hàng Phương Nam Số | `demo-phuong-nam-so.png` | `demo-bia-phuong-nam-so.jpg` |
| Thực phẩm Xanh | `demo-thuc-pham-xanh.png` | `demo-bia-thuc-pham-xanh.jpg` |
| Saigon Logistics | `demo-saigon-logistics.png` | `demo-bia-saigon-logistics.jpg` |
| Hàng không Cánh Én | `demo-canh-en-airlines.png` | `demo-bia-canh-en-airlines.jpg` |
| Bán lẻ Mai Vàng | `demo-mai-vang-mart.png` | `demo-bia-mai-vang-mart.jpg` |
| Năng lượng Nắng Xanh | `demo-nang-xanh-energy.png` | `demo-bia-nang-xanh-energy.jpg` |
| Bệnh viện An Khang | `demo-an-khang-hospital.png` | `demo-bia-an-khang-hospital.jpg` |
| Giáo dục NewMind | `demo-newmind-academy.png` | `demo-bia-newmind-academy.jpg` |
| Sáng tạo Pixel Lab | `demo-pixel-lab.png` | `demo-bia-pixel-lab.jpg` |
| Du lịch Biển Ngọc | `demo-bien-ngoc-resort.png` | `demo-bia-bien-ngoc-resort.jpg` |
| Ô tô điện Lạc Hồng | `demo-lac-hong-ev.png` | `demo-bia-lac-hong-ev.jpg` |

Bản SVG gốc của 4 logo đầu nằm ở `assets/img/logo-cong-ty-mau/`. Cả 12 công ty đều là **công ty hư cấu**, logo do nhóm tự vẽ.
Nếu thêm công ty thật, hãy để **chính nhà tuyển dụng tải logo của họ lên** (Hồ sơ công ty – FR14), không tự chép logo thương hiệu của công ty khác.

## 4. Bài viết mẫu – `uploads/anh/` (800×450)

`demo-tin-loi-cv.jpg`, `demo-tin-gioi-thieu.jpg`, `demo-tin-it-2026.jpg`

## 5. Khi người dùng chưa tải hình – web tự lấp chỗ trống

| Thiếu gì | Web tự hiện |
|---|---|
| Logo công ty | **Logo tự tạo**: 2 chữ cái đầu trên nền màu riêng (cố định theo tên công ty) |
| Ảnh bìa công ty | `assets/img/bia-mac-dinh.jpg` (ảnh bìa mặc định của InfoCV) |
| Ảnh bài viết | `assets/img/tin-mac-dinh.jpg` ("Cẩm nang nghề nghiệp") |
| Ảnh đại diện ứng viên | Vòng tròn cam với chữ cái đầu của tên |
| Không có banner quảng cáo nào | Banner "Đăng tin tuyển dụng miễn phí" |

## 6. Khác

- **Bản đồ** ở trang công ty: nhúng Google Maps theo địa chỉ công ty (không cần API key, cần có mạng).
- **Biểu tượng ngọn lửa + sóng** ở khối "Bảng xếp hạng việc làm được săn đón": vẽ bằng SVG ngay trong `index.php` (có hiệu ứng động).
- **Icon ngành nghề** (khối Khám phá theo ngành nghề, bộ lọc, Mẫu CV…): dùng emoji, không cần file.


## Ảnh minh hoạ trong mẫu CV

| File | Dùng ở đâu | Ghi chú |
|---|---|---|
| assets/img/cv-mau/avatar-1.svg … avatar-6.svg | Ảnh đại diện trong 6 CV mẫu (trang Mẫu CV, khi bấm "Dùng mẫu này") | Hình minh hoạ vẽ bằng SVG, nhân vật hư cấu – không dùng ảnh người thật. Khi người dùng tải ảnh của mình lên, ảnh được thu nhỏ 360×360 và lưu kèm CV. |
