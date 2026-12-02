<?php
// Nạp ở đầu MỌI trang: kết nối CSDL, session, hàm dùng chung
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/logo.php';
require_once __DIR__ . '/mail.php';

ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
session_start();
date_default_timezone_set('Asia/Ho_Chi_Minh');

// ---------- Đường dẫn gốc (chạy được cả localhost/infocv/ lẫn php -S) ----------
$__root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$__doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? $__root) ?: $__root);
define('BASE_URL', rtrim(substr($__root, strlen($__doc)), '/'));
define('ROOT_DIR', $__root);
define('UPLOAD_DIR', ROOT_DIR . '/uploads');

// ---------- Kết nối PDO (prepared statement => chống SQL Injection) ----------
try {
    $db = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    // Giờ của MySQL theo giờ Việt Nam (giống PHP) => "hôm nay", "hôm qua", NOW() luôn khớp nhau
    $db->exec("SET time_zone = '+07:00'");
} catch (PDOException $ex) {
    http_response_code(500);
    exit('<h2 style="font-family:sans-serif">Không kết nối được cơ sở dữ liệu.</h2><p style="font-family:sans-serif">Hãy import file <b>database/infocv.sql</b> và kiểm tra thông tin trong <b>config.php</b>.</p>');
}

function q(string $sql, array $params = []): PDOStatement {
    global $db;
    $st = $db->prepare($sql);
    $st->execute($params);
    return $st;
}
function row(string $sql, array $p = []) { return q($sql, $p)->fetch(); }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

// ---------- Tiện ích ----------
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); } // chống XSS
function url(string $path = ''): string { return preg_match('#^https?://#i', $path) ? $path : BASE_URL . '/' . ltrim($path, '/'); }
function redirect(string $path) { header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path))); exit; }
// Quay lại trang trước (chỉ khi cùng tên miền – chống open redirect)
function back(string $fallback = 'index.php') {
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) { header('Location: ' . $ref); exit; }
    redirect($fallback);
}
function flash(string $type, string $msg) { $_SESSION['flash'][] = [$type, $msg]; }
function nl2p(string $s): string { return nl2br(e($s)); }
function get($k, $d = '') { return isset($_GET[$k]) ? trim((string)$_GET[$k]) : $d; }
function post($k, $d = '') { return isset($_POST[$k]) ? trim((string)$_POST[$k]) : $d; }

// ---------- CSRF ----------
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Yêu cầu không hợp lệ (CSRF). Vui lòng tải lại trang.');
    }
}

// ---------- Đăng nhập & phân quyền ----------
function user() {
    static $u = false;
    if ($u !== false) return $u;
    if (empty($_SESSION['uid'])) return $u = null;
    $u = row('SELECT * FROM dang_nhap WHERE ma_dang_nhap=? AND trang_thai="hoat_dong"', [$_SESSION['uid']]);
    if (!$u) { unset($_SESSION['uid']); return $u = null; }
    if ($u['vai_tro'] === 'ung_vien')       $u['hs'] = row('SELECT * FROM ung_vien WHERE ma_dang_nhap=?', [$u['ma_dang_nhap']]);
    if ($u['vai_tro'] === 'nha_tuyen_dung') $u['hs'] = row('SELECT * FROM nha_tuyen_dung WHERE ma_dang_nhap=?', [$u['ma_dang_nhap']]);
    if ($u['vai_tro'] === 'quan_tri')       $u['hs'] = row('SELECT * FROM quan_tri_vien WHERE ma_dang_nhap=?', [$u['ma_dang_nhap']]);
    return $u;
}
function is_role(string $r): bool { $u = user(); return $u && $u['vai_tro'] === $r; }
function require_login() {
    if (!user()) { flash('warn', 'Vui lòng đăng nhập để tiếp tục.'); redirect('dang-nhap.php?next=' . urlencode($_SERVER['REQUEST_URI'])); }
}
function require_role(string $r) {
    require_login();
    if (!is_role($r)) { http_response_code(403); flash('error', 'Bạn không có quyền truy cập trang này.'); redirect('index.php'); }
}
function display_name($u): string {
    if (!$u) return '';
    return $u['hs']['ho_ten'] ?? $u['hs']['ten_cong_ty'] ?? $u['email'];
}

// ---------- Nhãn hiển thị cho các ENUM ----------
const HINH_THUC = ['toan_thoi_gian' => 'Toàn thời gian', 'ban_thoi_gian' => 'Bán thời gian', 'thuc_tap' => 'Thực tập', 'tu_xa' => 'Làm từ xa'];
const KINH_NGHIEM = ['khong_yeu_cau' => 'Không yêu cầu', 'duoi_1_nam' => 'Dưới 1 năm', '1_3_nam' => '1 – 3 năm', '3_5_nam' => '3 – 5 năm', 'tren_5_nam' => 'Trên 5 năm'];
const HOC_VAN = ['khong_yeu_cau' => 'Không yêu cầu bằng cấp', 'thpt' => 'Tốt nghiệp THPT', 'trung_cap' => 'Trung cấp trở lên', 'cao_dang' => 'Cao đẳng trở lên', 'dai_hoc' => 'Đại học trở lên'];
// Văn bản nhiều dòng => danh sách gạch đầu dòng (mỗi dòng 1 ý; bỏ ký tự - • * ở đầu dòng nếu có)
function ds_gach(?string $s): string {
    $dong = array_filter(array_map(fn($x) => trim(preg_replace('/^\s*[-•*+]\s*/u', '', $x)), preg_split('/\R/u', (string)$s)));
    if (!$dong) return '';
    return '<ul class="jd-list">' . implode('', array_map(fn($x) => '<li>' . e($x) . '</li>', $dong)) . '</ul>';
}
// Mẫu CV: khoá => [tên, mô tả, [màu], [nhãn]]
const CV_MAU_DS = [
  'tieu-chuan'     => ['Tiêu chuẩn', 'Một cột, ảnh góc trái, thời gian rõ ràng. Hợp mọi ngành.', ['#1F2933', '#374151', '#0D3B66', '#7F1D1D'], ['ATS', 'Đơn giản']],
  'it-kinh-nghiem' => ['Tiêu chuẩn (ít kinh nghiệm)', 'Làm nổi bật học vấn, hoạt động. Hợp sinh viên, mới ra trường.', ['#475569', '#0F766E', '#0369A1', '#9A3412'], ['ATS', 'Đơn giản', 'Sinh viên']],
  'thanh-lich'     => ['Thanh lịch', 'Ảnh lớn, kinh nghiệm dạng dòng thời gian. Hợp quản lý, dịch vụ.', ['#B91C1C', '#4338CA', '#15803D', '#B45309'], ['Chuyên nghiệp', 'Hiện đại']],
  'chuyen-nghiep'  => ['Chuyên nghiệp', 'Đầu trang đậm màu, cột bên liên hệ. Hợp tài chính, kế toán.', ['#0D3B66', '#1F2933', '#0F766E', '#7C3AED'], ['Chuyên nghiệp']],
  'hien-dai'       => ['Hiện đại', 'Cột trái màu nổi bật. Hợp marketing, thiết kế, kinh doanh.', ['#C2410C', '#BE185D', '#0F766E', '#4338CA'], ['Hiện đại', 'Sáng tạo']],
  'toi-gian'       => ['Tối giản', 'Trắng – đen, nhiều khoảng trống, dễ đọc khi in. Hợp CNTT.', ['#1F2933', '#0D3B66', '#0F766E', '#9A3412'], ['ATS', 'Tối giản']],
];
const QUY_MO = ['1-9' => '1 – 9 nhân viên', '10-24' => '10 – 24 nhân viên', '25-99' => '25 – 99 nhân viên', '100-499' => '100 – 499 nhân viên', '500-1000' => '500 – 1000 nhân viên', '1000+' => 'Trên 1000 nhân viên'];
const CHUYEN_MUC = ['ky_nang_cv' => 'Kỹ năng viết CV', 'phong_van' => 'Kinh nghiệm phỏng vấn', 'nghe_nghiep' => 'Phát triển nghề nghiệp',
                    'thi_truong' => 'Thị trường lao động', 'tin_tuyen_dung' => 'Tin tuyển dụng', 'tin_nganh' => 'Tin ngành nghề'];
// Nhóm chuyên mục: "Cẩm nang" (kiến thức đi làm) và "Tin tức" (thị trường, tuyển dụng, ngành nghề – hiện ở trang chủ)
const NHOM_TIN = ['cam_nang' => ['Cẩm nang', ['ky_nang_cv', 'phong_van', 'nghe_nghiep']], 'tin_tuc' => ['Tin tức', ['thi_truong', 'tin_tuyen_dung', 'tin_nganh']]];
const LY_DO_BC = ['lua_dao' => 'Có dấu hiệu lừa đảo', 'noi_dung_sai_su_that' => 'Nội dung sai sự thật', 'thong_tin_nhay_cam' => 'Thông tin nhạy cảm', 'khac' => 'Lý do khác'];
const TT_VIEC = ['cho_duyet' => 'Chờ duyệt', 'dang_tuyen' => 'Đang tuyển', 'da_dong' => 'Đã đóng / ẩn', 'bi_tu_choi' => 'Bị từ chối'];
// Lý do khi báo cáo BÌNH LUẬN / ĐÁNH GIÁ (khác với báo cáo tin tuyển dụng)
const LY_DO_BC_ND = ['ngon_tu' => 'Ngôn từ thô tục, xúc phạm', 'pha_dam' => 'Phá đám, spam, quảng cáo', 'noi_dung_sai_su_that' => 'Nội dung sai sự thật', 'thong_tin_nhay_cam' => 'Lộ thông tin cá nhân', 'khac' => 'Lý do khác'];
const LY_DO_BC_ALL = LY_DO_BC + LY_DO_BC_ND;
const TT_BC = ['cho_xu_ly' => 'Chờ xử lý', 'dang_xem_xet' => 'Đang xem xét', 'da_xu_ly' => 'Đã xử lý', 'bac_bo' => 'Bác bỏ'];
// Trạng thái hồ sơ: màu + biểu tượng + chữ (không chỉ dựa vào màu – bài Quy tắc thiết kế mục 2)
const TT_DON = [
    'da_nop'      => ['Đã nộp', 'blue', '➤'],
    'da_xem'      => ['Đã xem', 'gray', '👁'],
    'phong_van'   => ['Mời phỏng vấn', 'green', '✔'],
    'trung_tuyen' => ['Trúng tuyển', 'green', '★'],
    'tu_choi'     => ['Từ chối', 'red', '✖'],
];
function badge_don(string $tt): string {
    [$t, $c, $i] = TT_DON[$tt] ?? [$tt, 'gray', '•'];
    return "<span class=\"badge badge-$c\"><span aria-hidden=\"true\">$i</span> $t</span>";
}
function badge_viec(string $tt): string {
    $c = ['cho_duyet' => 'orange', 'dang_tuyen' => 'green', 'da_dong' => 'gray', 'bi_tu_choi' => 'red'][$tt] ?? 'gray';
    return '<span class="badge badge-' . $c . '">' . e(TT_VIEC[$tt] ?? $tt) . '</span>';
}

function luong($min, $max): string {
    $f = fn($x) => rtrim(rtrim(number_format($x / 1000000, 1, ',', '.'), '0'), ',');
    if (!$min && !$max) return 'Thoả thuận';
    if ($min && $max && $min == $max) return $f($min) . ' triệu';
    if ($min && $max) return $f($min) . ' – ' . $f($max) . ' triệu';
    if ($min) return 'Từ ' . $f($min) . ' triệu';
    return 'Đến ' . $f($max) . ' triệu';
}
function ngay($d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }
function truoc($d): string {
    $s = time() - strtotime($d);
    if ($s < 3600) return max(1, intdiv($s, 60)) . ' phút trước';
    if ($s < 86400) return intdiv($s, 3600) . ' giờ trước';
    if ($s < 86400 * 30) return intdiv($s, 86400) . ' ngày trước';
    return ngay($d);
}
function con_lai($han): string {
    $d = (int)floor((strtotime($han . ' 23:59:59') - time()) / 86400);
    return $d < 0 ? 'Đã hết hạn' : ($d === 0 ? 'Hết hạn hôm nay' : "Còn $d ngày");
}

// ---------- HÌNH ẢNH ----------
// Có file thật => in <img>. Chưa có => in khung giữ chỗ có ghi chú (xem DANH_SACH_HINH_ANH.md)
function anh(?string $file, string $ghi_chu, string $class = '', string $alt = ''): string {
    if ($file) {
        foreach (['uploads/', 'assets/img/'] as $dir) {
            if (is_file(ROOT_DIR . '/' . $dir . $file)) {
                return '<img src="' . e(url($dir . $file)) . '" alt="' . e($alt ?: $ghi_chu) . '" class="' . e($class) . '" loading="lazy">';
            }
        }
    }
    return '<div class="ph ' . e($class) . '" role="img" aria-label="' . e($alt ?: $ghi_chu) . '"><span>🖼 ' . e($ghi_chu) . '</span></div>';
}
// Ảnh bìa công ty: chưa tải => ảnh bìa mặc định của InfoCV
function bia_cty(array $c, string $class = ''): string {
    $f = !empty($c['anh_bia']) && is_file(UPLOAD_DIR . '/' . $c['anh_bia']) ? $c['anh_bia'] : 'bia-mac-dinh.jpg';
    return anh($f, 'ẢNH BÌA CÔNG TY 16:9', $class, 'Ảnh bìa ' . $c['ten_cong_ty']);
}
// Ảnh bài viết: chưa tải => ảnh mặc định "Cẩm nang nghề nghiệp"
function anh_tin(array $t, string $class = ''): string {
    $f = !empty($t['anh_bia']) && is_file(UPLOAD_DIR . '/' . $t['anh_bia']) ? $t['anh_bia'] : 'tin-mac-dinh.jpg';
    return anh($f, 'ẢNH BÀI VIẾT 800×450', $class, $t['tieu_de']);
}
// Ảnh đại diện người dùng: chưa tải => vòng tròn chữ cái đầu của tên
function avatar(?string $file, string $ten, int $size = 96): string {
    if ($file && is_file(UPLOAD_DIR . '/' . $file)) return '<img src="' . e(url('uploads/' . $file)) . '" alt="Ảnh đại diện" class="avatar" style="width:' . $size . 'px;height:' . $size . 'px">';
    $parts = preg_split('/\s+/u', trim($ten));
    $ini = mb_strtoupper(mb_substr(end($parts) ?: '?', 0, 1));
    return '<span class="avatar avatar-auto" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . round($size * .42) . 'px" role="img" aria-label="Ảnh đại diện">' . e($ini) . '</span>';
}

// Logo công ty: chưa có logo => ô chữ viết tắt + ghi chú
function logo_cty(array $c, string $class = 'logo-md'): string {
    if (!empty($c['logo']) && is_file(UPLOAD_DIR . '/' . $c['logo'])) {
        return '<img src="' . e(url('uploads/' . $c['logo'])) . '" alt="Logo ' . e($c['ten_cong_ty']) . '" class="logo-cty ' . $class . '" loading="lazy">';
    }
    // Chưa tải logo => TỰ TẠO LOGO: chữ viết tắt trên nền màu riêng (màu cố định theo tên công ty)
    $ten = trim(preg_replace('/^((Công ty|Ngân hàng|Tập đoàn|TNHH|CP|TMCP|Cổ phần|JSC|MTV)\s+)+/iu', '', $c['ten_cong_ty']));
    $ten = trim(preg_replace('/\s+(JSC|Co\.?,? ?Ltd\.?|Corp\.?|Group)$/iu', '', $ten)) ?: $c['ten_cong_ty'];
    $words = preg_split('/\s+/u', $ten);
    $ini = mb_strtoupper(mb_substr($words[0] ?? '?', 0, 1) . mb_substr($words[1] ?? '', 0, 1));
    $mau = [['#1D4ED8', '#0B2A6F'], ['#0F766E', '#14B8A6'], ['#16A34A', '#65A30D'], ['#B91C1C', '#7F1D1D'], ['#7C3AED', '#4C1D95'],
            ['#EA580C', '#9A3412'], ['#0369A1', '#0EA5E9'], ['#BE185D', '#831843'], ['#334155', '#0F172A'], ['#CA8A04', '#854D0E']];
    [$m1, $m2] = $mau[crc32($c['ten_cong_ty']) % count($mau)];
    return '<div class="logo-cty logo-auto ' . $class . '" role="img" aria-label="Logo ' . e($c['ten_cong_ty']) . '" title="Logo tự tạo – nhà tuyển dụng có thể tải logo thật ở Hồ sơ công ty"'
         . ' style="--m1:' . $m1 . ';--m2:' . $m2 . '"><b>' . e($ini) . '</b></div>';
}

// ---------- Upload an toàn ----------
function upload(string $field, string $sub, array $allow, int $max): ?string {
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Tải tệp lên thất bại.');
    if ($f['size'] > $max) throw new RuntimeException('Tệp vượt quá dung lượng cho phép (' . round($max / 1024) . ' KB).');
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!isset($allow[$mime])) throw new RuntimeException('Định dạng tệp không được hỗ trợ.');
    $name = $sub . '/' . bin2hex(random_bytes(12)) . '.' . $allow[$mime];   // tên ngẫu nhiên, không dùng tên gốc
    if (!is_dir(UPLOAD_DIR . '/' . $sub)) mkdir(UPLOAD_DIR . '/' . $sub, 0755, true);
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) throw new RuntimeException('Không lưu được tệp.');
    return $name;
}
const IMG_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const CV_TYPES  = ['application/pdf' => 'pdf', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'];

// ---------- Thông báo ----------
function notify(int $ma_dang_nhap, string $noi_dung, string $lien_ket = '') {
    // Cắt về 255 ký tự cho vừa cột thong_bao.noi_dung (tên dài + tiêu đề dài => lỗi "Data too long")
    q('INSERT INTO thong_bao (ma_dang_nhap, noi_dung, lien_ket) VALUES (?,?,?)', [$ma_dang_nhap, mb_substr($noi_dung, 0, 255), $lien_ket]);
}

// Bỏ dấu tiếng Việt (không dùng iconv: iconv trên Windows/XAMPP hay báo Notice với chữ có dấu,
// Notice đó bị in lẫn vào file tải về => PDF hỏng "Failed to load PDF document")
function bo_dau(string $s): string {
    static $map = null;
    if ($map === null) {
        $map = [];
        $nhom = ['a' => 'àáạảãâầấậẩẫăằắặẳẵ', 'e' => 'èéẹẻẽêềếệểễ', 'i' => 'ìíịỉĩ', 'o' => 'òóọỏõôồốộổỗơờớợởỡ',
                 'u' => 'ùúụủũưừứựửữ', 'y' => 'ỳýỵỷỹ', 'd' => 'đ'];
        foreach ($nhom as $k => $chu) foreach (mb_str_split($chu) as $c) { $map[$c] = $k; $map[mb_strtoupper($c)] = strtoupper($k); }
    }
    return strtr($s, $map);
}

// ---------- Phát hiện từ ngữ không phù hợp (bình luận, hỏi đáp, đánh giá) ----------
// Chỉ ĐÁNH DẤU để quản trị viên xem xét, không tự chặn (tránh chặn nhầm). Khớp theo nguyên từ, không phân biệt hoa thường.
const TU_NHAY_CAM = [
    'tuc' => ['Thô tục', ['đm', 'dm', 'đmm', 'dmm', 'đcm', 'dcm', 'đkm', 'cmm', 'cmn', 'vcl', 'vkl', 'vl', 'vãi lồn', 'vãi l', 'lồn', 'cặc', 'buồi', 'đéo', 'địt', 'đụ', 'đụ má', 'đĩ', 'cc', 'clgt', 'quần què', 'chó má', 'mẹ mày', 'con mẹ mày', 'dit me', 'du ma', 'vai lon', 'con me may']],
    'xuc_pham' => ['Xúc phạm', ['ngu', 'ngu học', 'ngu như bò', 'óc chó', 'đần', 'đần độn', 'thằng điên', 'con điên', 'khốn nạn', 'mất dạy', 'súc vật', 'rác rưởi', 'đồ chó', 'cút', 'cái chợ', 'oc cho', 'khon nan', 'mat day', 'suc vat']],
    'lua_dao' => ['Cáo buộc lừa đảo', ['lừa đảo', 'lừa tiền', 'đa cấp', 'scam', 'việc nhẹ lương cao', 'lua dao']],
    'spam' => ['Spam / quảng cáo', ['zalo', 'telegram', 'inbox', 'ib', 'kết bạn', 'kiếm tiền online', 'cộng tác viên online', 'http', 'https', 'www']],
];
function _tnc_regex(): array {
    static $re = null;
    if ($re === null) {
        $re = [];
        foreach (TU_NHAY_CAM as $k => [, $ds]) {
            usort($ds, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));   // cụm dài khớp trước
            $re[$k] = '/(?<![\p{L}\p{N}])(' . implode('|', array_map(fn($w) => preg_quote($w, '/'), $ds)) . ')(?![\p{L}\p{N}])/iu';
        }
        $re['sdt'] = '/(?<!\d)(?:\+?84|0)(?:[\s.-]?\d){9}(?!\d)/u';   // số điện thoại => spam
    }
    return $re;
}
// Trả về ['muc' => nhóm nặng nhất, 'nhan' => nhãn, 'tu' => [các từ khớp]] hoặc null nếu sạch
function kiem_tra_tu_ngu(?string $text): ?array {
    if ($text === null || trim($text) === '') return null;
    $tu = []; $muc = null;
    foreach (_tnc_regex() as $k => $re) {
        if (preg_match_all($re, $text, $m)) {
            $tu = array_merge($tu, $m[0]);
            $muc ??= ($k === 'sdt' ? 'spam' : $k);
        }
    }
    if (!$tu) return null;
    return ['muc' => $muc, 'nhan' => TU_NHAY_CAM[$muc][0], 'tu' => array_values(array_unique(array_map('mb_strtolower', $tu)))];
}
// Hiển thị nội dung (đã chống XSS) và tô đỏ các từ bị đánh dấu
function to_sang_tu_ngu(?string $text): string {
    $html = e($text ?? '');
    foreach (_tnc_regex() as $re) $html = preg_replace($re, '<mark class="flag-word">$0</mark>', $html);
    return nl2br($html);
}
function nhan_tu_ngu(?array $kq): string {
    if (!$kq) return '';
    return '<span class="flag-badge flag-' . $kq['muc'] . '" title="Từ bị đánh dấu: ' . e(implode(', ', $kq['tu'])) . '">⚠ ' . e($kq['nhan']) . '</span>';
}

// ---------- Phân trang ----------
// Số trang hợp lệ 1..tổng số trang (chặn ?trang=99999999999999999999 gây tràn số => lỗi SQL)
function trang_hien_tai(int $total, int $per): int {
    return min(max(1, (int)get('trang', 1)), max(1, (int)ceil($total / $per)));
}
function paginate(int $total, int $per, int $page): string {
    $pages = (int)ceil($total / $per);
    if ($pages <= 1) return '';
    $qs = $_GET;
    $h = '<nav class="pagination" aria-label="Phân trang">';
    for ($i = 1; $i <= $pages; $i++) {
        $qs['trang'] = $i;
        $h .= $i === $page ? "<span class=\"cur\">$i</span>" : '<a href="?' . e(http_build_query($qs)) . "\">$i</a>";
    }
    return $h . '</nav>';
}

// ---------- Đếm lượt truy cập THẬT (không có số khởi tạo sẵn) ----------
// Cách tính giống Google Analytics:
//  - 1 LƯỢT TRUY CẬP = 1 phiên xem web. Phiên kết thúc khi không thao tác 30 phút
//    (cookie ic_phien tự gia hạn mỗi lần xem trang). F5 / chuyển trang trong phiên KHÔNG tăng lượt.
//  - LƯỢT XEM TRANG = mỗi lần mở 1 trang.
//  - KHÁCH (người xem) trong ngày = mỗi trình duyệt chỉ tính 1 lần / ngày (cookie ic_ngay).
//  - ĐANG TRỰC TUYẾN = số phiên có hoạt động trong 5 phút gần nhất (bảng truc_tuyen).
// Không tính: bot/công cụ thu thập, trình duyệt tải trước (prefetch), request không phải GET,
// và các trang khai báo define('KHONG_DEM_LUOT', true) (API số liệu, tải file).
function dem_luot_truy_cap(): void {
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $la_bot = $ua === '' || preg_match('/bot|crawl|spider|slurp|curl|wget|python|headless|lighthouse|monitor|preview/i', $ua);
    $prefetch = in_array(strtolower($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? ''), ['prefetch', 'prerender']);
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || $la_bot || $prefetch || defined('KHONG_DEM_LUOT')) return;
    $hom_nay = date('Y-m-d');
    $phien = $_COOKIE['ic_phien'] ?? '';
    $phien_moi = !preg_match('/^[a-f0-9]{32}$/', $phien);
    if ($phien_moi) $phien = bin2hex(random_bytes(16));
    $khach_moi = ($_COOKIE['ic_ngay'] ?? '') !== $hom_nay;
    // Phiên kéo qua nửa đêm => tính là lượt mới của ngày mới
    if (!$phien_moi && $khach_moi) $phien_moi = true;
    q('INSERT INTO luot_truy_cap (ngay, so_luot, so_khach, luot_xem_trang) VALUES (?,?,?,1)
       ON DUPLICATE KEY UPDATE so_luot=so_luot+VALUES(so_luot), so_khach=so_khach+VALUES(so_khach), luot_xem_trang=luot_xem_trang+1',
       [$hom_nay, (int)$phien_moi, (int)$khach_moi]);
    if ($phien_moi) q('INSERT INTO luot_truy_cap_gio (ngay, gio, so_luot) VALUES (?,?,1) ON DUPLICATE KEY UPDATE so_luot=so_luot+1', [$hom_nay, (int)date('G')]);
    q('INSERT INTO truc_tuyen (ma_phien, lan_cuoi) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE lan_cuoi=NOW()', [$phien]);
    if (mt_rand(1, 50) === 1) q('DELETE FROM truc_tuyen WHERE lan_cuoi < NOW() - INTERVAL 1 DAY');
    $opt = ['path' => '/', 'httponly' => true, 'samesite' => 'Lax'];
    setcookie('ic_phien', $phien, $opt + ['expires' => time() + 1800]);
    if ($khach_moi) setcookie('ic_ngay', $hom_nay, $opt + ['expires' => strtotime('tomorrow')]);
    $_COOKIE['ic_phien'] = $phien; $_COOKIE['ic_ngay'] = $hom_nay;
}
// Số liệu truy cập dùng chung cho trang chủ, footer và API cập nhật trực tiếp
function so_lieu_truy_cap(): array {
    static $cache = null;
    if ($cache !== null) return $cache;
    $r = row('SELECT
        COALESCE(SUM(CASE WHEN ngay = CURDATE() THEN so_luot END),0) hom_nay,
        COALESCE(SUM(CASE WHEN ngay = CURDATE() THEN so_khach END),0) khach_hom_nay,
        COALESCE(SUM(CASE WHEN ngay = CURDATE() THEN luot_xem_trang END),0) xem_trang_hom_nay,
        COALESCE(SUM(CASE WHEN ngay = CURDATE() - INTERVAL 1 DAY THEN so_luot END),0) hom_qua,
        COALESCE(SUM(CASE WHEN ngay > CURDATE() - INTERVAL 7 DAY THEN so_luot END),0) tuan,
        COALESCE(SUM(so_luot),0) tong, COALESCE(SUM(luot_xem_trang),0) tong_xem_trang,
        MIN(ngay) tu_ngay FROM luot_truy_cap');
    foreach ($r as $k => $v) if ($k !== 'tu_ngay') $r[$k] = (int)$v;
    $r['truc_tuyen'] = (int)val('SELECT COUNT(*) FROM truc_tuyen WHERE lan_cuoi >= NOW() - INTERVAL 5 MINUTE');
    $r['gio'] = array_fill(0, 24, 0);
    foreach (rows('SELECT gio, so_luot FROM luot_truy_cap_gio WHERE ngay = CURDATE()') as $g) $r['gio'][(int)$g['gio']] = (int)$g['so_luot'];
    $r['cap_nhat'] = date('H:i:s');
    return $cache = $r;
}
dem_luot_truy_cap();
// Tin quá hạn nộp => tự đóng
q('UPDATE viec_lam SET trang_thai="da_dong" WHERE trang_thai="dang_tuyen" AND han_nop < CURDATE()');

// Câu SELECT việc làm dùng chung
const SQL_VIEC = 'SELECT v.*, n.ten_cong_ty, n.logo, n.da_xac_minh, d.ten_dia_diem, m.ten_danh_muc, c.ten_cap_bac
  FROM viec_lam v JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung
  JOIN dia_diem d ON d.ma_dia_diem=v.ma_dia_diem JOIN danh_muc m ON m.ma_danh_muc=v.ma_danh_muc
  JOIN cap_bac c ON c.ma_cap_bac=v.ma_cap_bac';

// FR12: chỉ ứng viên đã từng ứng tuyển vào công ty mới được đánh giá (chống đánh giá ảo)
function da_ung_tuyen_cty(int $ma_uv, int $ma_ntd): bool {
    return (bool)val('SELECT 1 FROM don_ung_tuyen d JOIN viec_lam v ON v.ma_viec_lam=d.ma_viec_lam WHERE d.ma_ung_vien=? AND v.ma_nha_tuyen_dung=? LIMIT 1', [$ma_uv, $ma_ntd]);
}
function saved_ids(): array {
    if (!is_role('ung_vien')) return [];
    return array_map('intval', array_column(rows('SELECT ma_viec_lam FROM viec_lam_da_luu WHERE ma_ung_vien=?', [user()['hs']['ma_ung_vien']]), 'ma_viec_lam'));
}
