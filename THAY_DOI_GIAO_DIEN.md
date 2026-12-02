# Thay đổi giao diện InfoCV (bản v5 – 01/12/2026)

Nội dung các trang **giữ nguyên**. Bản này đổi bố cục, thêm hiệu ứng động và làm theo 6 yêu cầu của nhóm.

## 1. Bố cục trang chủ mới (từ trên xuống)

| # | Khối | Có gì mới |
|---|---|---|
| 1 | **Đầu trang** | Nền xanh có các đốm màu chuyển động nhẹ. Tiêu đề giữ nguyên chữ cũ, phần "việc làm mới nhất" có màu chuyển động; dòng nhỏ phía trên tự đổi tên ngành đang tuyển nhiều. Số liệu tự đếm tăng dần. Có gợi ý "Được tìm nhiều" lấy từ từ khoá thật của các tin. Bên phải là **banner quảng cáo của nhà tuyển dụng**: tự chuyển, có nút trước/sau và thanh tiến trình, vuốt được trên điện thoại. |
| 2 | **Logo nhà tuyển dụng chạy ngang** | Logo của tất cả công ty chạy vòng tròn, dừng lại khi rê chuột. |
| 3 | Việc làm nổi bật | Thẻ việc làm nổi lên khi rê chuột, nhãn HOT nhấp nháy nhẹ. |
| 4 | **Nhà tuyển dụng nổi bật** (mới) | Thẻ công ty có ảnh bìa, logo, số việc đang tuyển, người theo dõi, điểm đánh giá, số người cần tuyển, lương cao nhất. Ba công ty đầu có huy hiệu TOP 1–3 lấp lánh. Rê chuột thì thẻ nghiêng 3D theo con trỏ, ảnh bìa phóng to, logo nảy lên, nút "Xem N việc đang tuyển" trượt ra. |
| 5 | **InfoCV hôm nay** | Lượt truy cập **thật**, tự cập nhật mỗi 15 giây. Biểu đồ có 2 chế độ: theo giờ trong ngày / theo ngày. Banner bên trái là **quảng cáo cho trang nhà tuyển dụng cụ thể**. |
| 6 | **Bảng xếp hạng việc làm được săn đón** (thay "Trạm việc làm") | Thiết kế mới hoàn toàn, không còn giống TopCV (bỏ huy chương, bỏ ô đếm ngược màu cam). Bên trái là biểu tượng ngọn lửa có sóng lan toả, vòng tròn đếm ngược tới lần tính lại. Bên phải là danh sách xếp hạng 1, 2, 3… (hạng 1–3 màu vàng/bạc/đồng), mỗi dòng có thanh điểm chạy dài theo điểm tương tác. Hai nhóm đổi tên thành **🔥 Dẫn đầu** và **⚡ Đang lên**. Cách tính điểm giữ nguyên. |
| 7 | Khám phá theo ngành nghề (mới) | 12 ngành, mỗi ô có số việc đang tuyển thật. Rê chuột thì ô đổi nền xanh. |
| 8 | Cẩm nang nghề nghiệp | Ảnh phóng to nhẹ khi rê chuột. |
| 9 | Khối dành cho nhà tuyển dụng | Có vòng sóng chuyển động. Bỏ dòng "Gói tin nổi bật". |

Trên toàn trang web:
- Thanh menu mờ kính, thu gọn khi cuộn. Gạch chân menu chạy ra khi rê chuột.
- Nút cam có vệt sáng lướt qua.
- Các khối hiện dần lên khi cuộn tới.
- Footer có dải màu chạy.
- Máy bật chế độ "Giảm chuyển động" thì các hiệu ứng tự tắt.

## 2. Bỏ gói tin & thanh toán
- Xoá `nha-tuyen-dung/goi-tin.php` và mục "Gói tin & thanh toán" / "Mua gói tin" trong menu.
- Xoá bảng `goi_tin`, `giao_dich` trong `database/infocv.sql`.
- Trang Thống kê của quản trị thay ô "Doanh thu gói tin" bằng ô "Tin nổi bật đang chạy".
- **Tin nổi bật** do quản trị viên đặt tại **Quản trị → Duyệt tin**, trong tab "Đang tuyển". Nút "★ Đặt nổi bật 30 ngày" và "☆ Bỏ nổi bật" nằm ở đó.

## 3. Lượt truy cập chính xác, không có số mặc định
- Database **không có** số lượt truy cập mẫu. Mọi con số đều đếm từ lúc web chạy.
- **1 lượt truy cập** là 1 phiên xem web, giống cách Google Analytics tính.
  - Phiên kết thúc khi không thao tác 30 phút.
  - F5 hay chuyển trang trong cùng một phiên không làm tăng số lượt.
- Đếm thêm:
  - **người xem trong ngày**: mỗi trình duyệt chỉ tính 1 lần/ngày;
  - **lượt xem trang**: mỗi lần mở 1 trang;
  - **đang trực tuyến**: số phiên có hoạt động trong 5 phút gần nhất.
- Những gì không được tính:
  - bot và công cụ thu thập;
  - trình duyệt tải trước trang;
  - lần gửi form;
  - API cập nhật số liệu;
  - lần tải CV.
- Giờ của MySQL được đặt theo giờ Việt Nam (`SET time_zone = '+07:00'`) cho khớp với PHP. Nhờ vậy "hôm nay" và "hôm qua" luôn đúng ngày.
- Biểu đồ chỉ vẽ từ ngày bắt đầu có số liệu, không vẽ thêm các ngày 0 trước đó.
- Trang chủ và footer tự hỏi máy chủ mỗi 15 giây qua `thong-ke-truy-cap.php`. Con số nào thay đổi sẽ nháy màu.

## 4. Thêm 8 nhà tuyển dụng nổi bật (hư cấu)
Có 8 công ty mới:
- Hàng không Cánh Én
- Bán lẻ Mai Vàng
- Năng lượng Nắng Xanh
- Bệnh viện An Khang
- Giáo dục NewMind
- Sáng tạo Pixel Lab
- Du lịch Biển Ngọc
- Ô tô điện Lạc Hồng

Đi kèm có:
- logo và ảnh bìa do nhóm tự vẽ;
- 20 tin tuyển dụng đầy đủ nội dung;
- 4 ngành mới: Y tế, Du lịch – Khách sạn, Giáo dục, Kỹ thuật;
- một số lượt theo dõi công ty mẫu.

Tài khoản của 8 công ty, tất cả dùng mật khẩu `123456`:
- tuyendung@canhenair.example
- hr@maivangmart.example
- careers@nangxanh.example
- nhansu@ankhang.example
- tuyendung@newmind.example
- hello@pixellab.example
- hr@bienngoc.example
- careers@lachongev.example

## 5. Banner quảng cáo cho trang nhà tuyển dụng cụ thể
Bấm vào banner nào cũng mở đúng trang công ty đó. Số vị trí và mức lương ghi trên banner lấy đúng theo tin trong database.
- **Banner đầu trang chủ** (vị trí mới "Trang chủ – banner đầu trang 1200×750"):
  - Cánh Én
  - Lạc Hồng EV
  - Pixel Lab
  - Sao Việt
- **Banner trong khối InfoCV hôm nay** (vị trí "Thanh bên"):
  - Mai Vàng
  - Biển Ngọc
  - An Khang
  - NewMind
  - Nắng Xanh

  Khối này vẫn giữ 3 banner cũ.

Quản trị viên thêm, ẩn hoặc xoá banner tại **Quản trị → Quảng cáo**.

## 6. Cập nhật database
Database có thay đổi, nên cần **import lại `database/infocv.sql`**. File tự xoá database cũ rồi tạo lại.
Cách làm: phpMyAdmin → Import → chọn file → Go.

Các file đã đổi: `index.php`, `assets/css/style.css`, `assets/js/main.js`, `includes/core.php`, `includes/header.php`, `includes/footer.php`, `includes/dash-nav.php`, `admin/index.php`, `admin/duyet-tin.php`, `admin/quang-cao.php`, `trang.php`, `tai-cv.php`, `database/infocv.sql`.
File mới: `thong-ke-truy-cap.php`, ảnh trong `uploads/logo/`, `uploads/anh/`, `assets/img/quang-cao/`.

---

# Bản v6 (01/12/2026)

| # | Thay đổi | File |
|---|---|---|
| 1 | **Database:** bỏ các ràng buộc `CHECK` viết ở cuối bảng mà phpMyAdmin báo ⚠/✖ (dù vẫn chạy được). `so_sao` giữ `CHECK` ngay trên cột; lương tối thiểu ≤ tối đa và ngày quảng cáo đã được kiểm tra trong PHP. Kiểm tra lại bằng bộ phân tích SQL của phpMyAdmin: 0 lỗi. | `database/infocv.sql` |
| 2 | Trang chủ bỏ hết các nút "Xem tất cả việc làm →", "Tất cả công ty →", "Tất cả ngành →", "Xem tất cả →". | `index.php` |
| 3 | **Chuông thông báo** bấm vào hiện khung xổ xuống (6 thông báo mới nhất, số chưa đọc, nút "Đánh dấu đã đọc"). Chỉ khi bấm "Xem tất cả thông báo" mới sang trang `thong-bao.php`. | `includes/header.php`, `assets/js/main.js`, `assets/css/style.css` |
| 4 | **Banner đầu trang chủ**: 5 banner tuyển dụng mới của Sao Việt, Cánh Én, Lạc Hồng EV, Pixel Lab, Saigon Logistics (logo, tiêu đề, địa điểm, nút "Ứng tuyển ngay", minh hoạ theo ngành). Vuốt hoặc bấm ‹ › để chuyển. Bỏ 2 ô số liệu nổi đè lên banner. | `assets/img/quang-cao/hero-*.jpg`, `index.php` |
| 5 | **Banner khối "InfoCV hôm nay"**: còn 2 banner Mai Vàng Mart và Biển Ngọc Resort, cùng kiểu thiết kế. | `assets/img/quang-cao/ben-*.jpg` |
| 7 | **Import bằng MySQL Workbench (MySQL 8):** thêm `SET SQL_SAFE_UPDATES = 0;` đầu file (hết lỗi 1175 ở các lệnh UPDATE dữ liệu mẫu) và đổi `TINYINT(1)` thành `TINYINT` (hết cảnh báo 1681). Đã import thử trên MySQL 8.0 và MariaDB 10.11: 0 lỗi, 0 cảnh báo. | `database/infocv.sql` |
| 8 | **CV mẫu** `uploads/cv/mau-cv.pdf` (CV "Lập trình viên PHP" của Nguyễn Văn An) giờ là CV hoàn chỉnh 1 trang A4, khớp với hồ sơ trong database. | `uploads/cv/mau-cv.pdf` |
| 9 | **Đánh giá:** cả 12 công ty đều có 4–5 đánh giá, điểm trung bình 4,0 – 4,6 sao. Khối đánh giá được chuyển xuống cuối file SQL (sau khi đã thêm 8 công ty mới). | `database/infocv.sql` |
| 10 | **Nhà tuyển dụng nổi bật** thành băng trượt: hiện 4 công ty (máy tính), bấm ‹ › / chấm trang, kéo chuột hoặc vuốt để xem tiếp; hiển thị cả 12 công ty. | `index.php`, `assets/js/main.js`, `assets/css/style.css` |
| 11 | **Sửa lỗi "Failed to load PDF document" trên XAMPP:** `tai-cv.php` không dùng `iconv()` nữa (trên Windows hay báo Notice với chữ có dấu, Notice bị in lẫn vào file PDF) mà dùng hàm `bo_dau()` mới trong `includes/core.php`; xoá bộ đệm đầu ra trước khi gửi file. | `tai-cv.php`, `includes/core.php` |
| 12 | Menu ứng viên bỏ mục **Tạo CV online** (đã có nút trong Quản lý CV). Trang Đăng nhập có danh sách tài khoản của cả 12 công ty, bấm vào email để điền nhanh. | `includes/dash-nav.php`, `dang-nhap.php` |
| 13 | **Hỏi đáp ứng viên cho NTD:** ứng viên hỏi ở trang việc làm ⇒ NTD nhận thông báo 🔔, thấy huy hiệu số câu chưa trả lời ở menu và nhắc trên Bảng điều khiển. Trang mới **💬 Hỏi đáp ứng viên**: lọc Chưa trả lời / Đã trả lời / Đã ẩn / Tất cả và theo từng tin; trả lời, ẩn/hiện, xoá. Câu trả lời hiện ngay dưới câu hỏi (nhãn "Nhà tuyển dụng"), ứng viên được báo khi có trả lời và có thể hỏi thêm. Database: `binh_luan` thêm cột `ma_binh_luan_cha`; có 12 hỏi đáp mẫu. | `binh-luan.php`, `viec-lam-chi-tiet.php`, `nha-tuyen-dung/hoi-dap.php` (mới), `includes/dash-nav.php`, `nha-tuyen-dung/index.php`, `database/infocv.sql` |
| 14 | **QTV – Kiểm duyệt nội dung** (`admin/binh-luan.php`): tách *Ứng viên hỏi & bình luận* / *Công ty trả lời* / *⚠ Cần kiểm tra* / *🚩 Bị báo cáo*; lọc theo thời gian (hôm nay, 7, 30 ngày), trạng thái, từ khoá; danh sách **nhóm theo Hôm nay / Hôm qua / 7 ngày / 30 ngày / Cũ hơn**; mỗi dòng có link **↗ Xem bình luận gốc**, câu trả lời có trích câu hỏi gốc; tự **tô đỏ từ ngữ thô tục, xúc phạm, cáo buộc lừa đảo, spam (zalo, số điện thoại, link)**; khối **Tài khoản cần chú ý** (số nội dung bị đánh dấu, số lần bị báo cáo, khoá / mở khoá nhanh). | `admin/binh-luan.php`, `includes/core.php` (`kiem_tra_tu_ngu()`) |
| 15 | **Báo cáo vi phạm** nhận thêm báo cáo **bình luận** và **đánh giá**: xem nội dung bị báo cáo, chọn Ẩn / Xoá nội dung, khoá tài khoản người viết; người báo cáo và người viết đều được thông báo. | `bao-cao.php`, `admin/bao-cao.php`, bảng `bao_cao` |
| 16 | **NTD – ⭐ Đánh giá công ty** (trang mới): điểm trung bình, phân bố sao (bấm để lọc), lọc Chưa / Đã phản hồi / Đã báo cáo; **phản hồi công khai** (sửa, xoá phản hồi), ứng viên được báo khi có phản hồi; **🚩 Báo cáo** đánh giá phá đám. Phản hồi hiện dưới đánh giá ở trang công ty và cột phải trang việc làm. NTD nhận thông báo khi có đánh giá mới. | `nha-tuyen-dung/danh-gia.php`, `cong-ty-chi-tiet.php`, `viec-lam-chi-tiet.php`, bảng `danh_gia` (`phan_hoi`, `ngay_phan_hoi`) |
| 17 | **NTD – Hỏi đáp**: không còn nút Ẩn / Xoá nội dung của ứng viên (chặn cả phía máy chủ), thay bằng **🚩 Báo cáo** gửi QTV; chỉ xoá được câu trả lời của chính mình. | `nha-tuyen-dung/hoi-dap.php` |
| 6 | Ứng viên: bỏ mục **Thông báo việc làm** (menu và trang `ung-vien/nhan-tin.php`). | `includes/dash-nav.php`, `includes/header.php` |

Cần **import lại `database/infocv.sql`** để có banner mới.


---

# Bản v7 (02/12/2026)

| # | Thay đổi | File |
|---|---|---|
| 1 | Trang chủ: ô tìm kiếm thay **Công ty** bằng **Địa điểm** (chỉ hiện nơi đang có việc, kèm số tin). | `index.php` |
| 2 | Trang chủ: khối Cẩm nang thay bằng **Tin tức mới** (Tin tuyển dụng, Thị trường lao động, Tin ngành nghề) + 4 bài tin mẫu có ảnh bìa. Trang Cẩm nang chia 2 nhóm 📘 Cẩm nang / 📰 Tin tức. | `index.php`, `tin-tuc.php`, `includes/core.php`, `uploads/anh/demo-tin-*.jpg` |
| 3 | Bộ lọc việc làm: chọn xong mới lọc khi bấm **Áp dụng bộ lọc** (nút dính đáy khung lọc, đổi màu khi có thay đổi) + nút **Xoá lọc**. | `viec-lam.php`, `assets/js/main.js` |
| 4 | **Gửi email thật qua SMTP** (Gmail): xác thực đăng ký (link 24 giờ, gửi lại email xác thực), đặt lại mật khẩu, NTD phản hồi hồ sơ (trạng thái + lời nhắn), khoá tài khoản. Trang QTV **📧 Email hệ thống** + gửi email thử. | `includes/mail.php`, `config.php`, `dang-ky.php`, `gui-lai-xac-thuc.php`, `xac-thuc.php`, `quen-mat-khau.php`, `nha-tuyen-dung/ho-so-ung-tuyen.php`, `admin/email.php` |
| 5 | Bấm **+ Tạo CV online** trong khung ứng tuyển ⇒ lưu CV xong **quay lại đúng khung ứng tuyển** của tin đó, CV vừa tạo được chọn sẵn. | `tao-cv.php`, `viec-lam-chi-tiet.php` |
| 6 | Ứng viên: mục mới **💬 Đánh giá & bình luận** (xem, sửa, xoá đánh giá / bình luận đã viết, kèm phản hồi của công ty). | `ung-vien/danh-gia-binh-luan.php` |
| 7 | NTD: mục "Hỏi đáp ứng viên" đổi thành **💬 Trả lời bình luận**. | `includes/dash-nav.php`, `nha-tuyen-dung/hoi-dap.php` |
| 8 | QTV – Người dùng: trang **chi tiết tài khoản** (hồ sơ, lịch sử ứng tuyển / tin đăng, vi phạm, báo cáo liên quan); khoá / vô hiệu hoá **bắt buộc nhập lý do** (gửi email, hiện khi đăng nhập), mở khoá, kích hoạt, gửi lại email xác thực, xác minh công ty, ẩn hồ sơ, ẩn hàng loạt nội dung vi phạm; danh sách có cột **Vi phạm** và lọc "chỉ tài khoản có vi phạm". | `admin/nguoi-dung.php`, `admin/nguoi-dung-chi-tiet.php` |
| 9 | QTV – Duyệt tin: **bỏ nút Sửa nội dung** (QTV không sửa tin của NTD); thêm **Tạm ẩn / Hiển thị lại**, "Gỡ tin vi phạm", xem trang tin. | `admin/duyet-tin.php`, `nha-tuyen-dung/tin-dang-form.php` |
| 10 | QTV – Danh mục: giao diện **Thêm / ✎ Sửa / 🗑 Xoá** rõ ràng cho ngành nghề, địa điểm, cấp bậc; không xoá được mục đang có tin; tìm kiếm; sắp thứ tự cấp bậc ↑↓. | `admin/danh-muc.php` |
| 11 | QTV – Kiểm duyệt: bỏ mục "Bị báo cáo" (đã có ở Báo cáo vi phạm, có link nhanh); gộp cột để bảng không tràn. | `admin/binh-luan.php` |

Cần **import lại `database/infocv.sql`**.

## v8 – Giữ nguyên vị trí sau khi thao tác + thông báo nổi

- **Không còn bị "về đầu trang rồi chạy xuống"** sau khi bấm Gửi đánh giá, Gửi câu hỏi / trả lời, Báo cáo, Theo dõi, Lưu việc, các nút duyệt / ẩn / khoá trong trang NTD và QTV, bấm tab, bấm thanh số sao… Trước khi gửi, `assets/js/main.js` ghi nhớ khối đang thao tác (phần tử có `id` gần nhất) và vị trí của nó trên màn hình; trang tải lại xong được đặt **ngay lập tức** về đúng chỗ đó, phần `#...` trên địa chỉ được bỏ đi để trình duyệt không tự cuộn.
- Cuộn mượt (`scroll-behavior: smooth`) chỉ bật **sau khi trang đã tải xong** (lớp `html.ready`) → mở link có `#` từ trang khác cũng nhảy thẳng tới chỗ, không còn hiệu ứng chạy từ đầu trang.
- **Thông báo nổi (toast)**: thông báo thành công / lỗi hiện dạng khung nổi ở góc phải dưới thanh menu (điện thoại: phía dưới màn hình), thấy ngay tại chỗ đang đứng; tự ẩn sau 6 giây, có nút ✕; thông báo có liên kết (vd link xác thực demo) thì giữ lại tới khi bấm ✕.
- Form tìm kiếm chuyển sang trang khác không bị ảnh hưởng. Muốn một form/link không giữ vị trí: thêm thuộc tính `data-no-keep`; muốn một link bất kỳ giữ vị trí: thêm `data-keep`.
- Không cần import lại database.
