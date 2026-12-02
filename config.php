<?php
// ==========================================================
//  CẤU HÌNH – sửa cho khớp máy của bạn (XAMPP mặc định: root / không mật khẩu)
// ==========================================================
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'cong_thong_tin_viec_lam');
define('DB_USER', 'root');
define('DB_PASS', '');

define('SITE_NAME', 'InfoCV');

// ---------- GỬI EMAIL THẬT QUA SMTP (xác thực đăng ký, đặt lại mật khẩu, phản hồi hồ sơ) ----------
// Cách dùng Gmail: bật Xác minh 2 bước cho tài khoản Gmail => tạo "Mật khẩu ứng dụng" (16 ký tự)
// rồi điền vào file config.local.php (KHÔNG đẩy file đó lên GitHub – đã có trong .gitignore), ví dụ:
//   <?php
//   define('SMTP_HOST', 'smtp.gmail.com');
//   define('SMTP_USER', 'tenban@gmail.com');
//   define('SMTP_PASS', 'abcd efgh ijkl mnop');
// Để trống SMTP_HOST = chưa cấu hình: email không được gửi, chỉ lưu vào trang "📧 Email hệ thống" của quản trị viên.
if (is_file(__DIR__ . '/config.local.php')) require __DIR__ . '/config.local.php';
defined('SMTP_HOST')      || define('SMTP_HOST', '');
defined('SMTP_PORT')      || define('SMTP_PORT', 587);
defined('SMTP_SECURE')    || define('SMTP_SECURE', 'tls');   // 'tls' (cổng 587) | 'ssl' (cổng 465) | '' (không mã hoá)
defined('SMTP_USER')      || define('SMTP_USER', '');
defined('SMTP_PASS')      || define('SMTP_PASS', '');
defined('SMTP_VERIFY')    || define('SMTP_VERIFY', true);     // kiểm tra chứng chỉ SSL của máy chủ mail
defined('MAIL_FROM')      || define('MAIL_FROM', '');          // trống = dùng SMTP_USER
defined('MAIL_FROM_NAME') || define('MAIL_FROM_NAME', 'InfoCV');

// Chế độ demo: nếu email KHÔNG gửi được (chưa cấu hình SMTP / lỗi), link xác thực và link đặt lại
// mật khẩu được hiện ngay trên màn hình để vẫn demo được. Khi chạy thật thì đặt false.
define('DEMO_MODE', true);

// Hiện ô "Tài khoản demo" (có cả tài khoản admin) ở trang đăng nhập.
// Chạy trên máy để demo: true. Đặt false nếu không muốn hiện ô này.
define('HIEN_TAI_KHOAN_DEMO', true);

// Giới hạn upload (Yêu cầu bảo mật – mục 3 đặc tả)
define('MAX_CV_SIZE', 5 * 1024 * 1024);     // CV: PDF/DOCX tối đa 5 MB
define('MAX_IMG_SIZE', 500 * 1024);         // Logo / ảnh: tối đa 500 KB (bài Quy tắc thiết kế)

// Khoá tài khoản tạm thời khi đăng nhập sai
define('MAX_LOGIN_FAIL', 5);
define('LOCK_MINUTES', 15);
