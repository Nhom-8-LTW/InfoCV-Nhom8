<?php
define('KHONG_DEM_LUOT', true);   // tải file, không phải xem trang
// Tải CV có kiểm tra quyền: chủ CV, NTD đã nhận đơn bằng CV đó, hoặc quản trị viên.
// (Thư mục uploads/cv bị chặn truy cập trực tiếp bằng .htaccess)
require 'includes/core.php';
require_login();
$u = user();
$cv = row('SELECT c.*, uv.ho_ten FROM cv c JOIN ung_vien uv ON uv.ma_ung_vien=c.ma_ung_vien WHERE c.ma_cv=?', [(int)get('id')]);
$ok = $cv && (
    is_role('quan_tri')
    || (is_role('ung_vien') && $u['hs']['ma_ung_vien'] == $cv['ma_ung_vien'])
    || (is_role('nha_tuyen_dung') && val('SELECT 1 FROM don_ung_tuyen d JOIN viec_lam v ON v.ma_viec_lam=d.ma_viec_lam WHERE d.ma_cv=? AND v.ma_nha_tuyen_dung=?', [$cv['ma_cv'], $u['hs']['ma_nha_tuyen_dung']]))
);
$path = $cv && $cv['duong_dan_file'] ? realpath(UPLOAD_DIR . '/' . $cv['duong_dan_file']) : false;
$online = $cv && $cv['ma_cv_online'] ? row('SELECT * FROM cv_online WHERE ma_cv_online=?', [$cv['ma_cv_online']]) : null;
if (!$ok || (!$online && (!$path || !str_starts_with($path, realpath(UPLOAD_DIR))))) { http_response_code(404); exit('Không tìm thấy CV hoặc bạn không có quyền xem.'); }
// NTD mở CV của đơn "Đã nộp" => tự chuyển "Đã xem" và báo ứng viên
if (is_role('nha_tuyen_dung')) {
    foreach (rows('SELECT d.ma_don, v.tieu_de, uv.ma_dang_nhap FROM don_ung_tuyen d JOIN viec_lam v ON v.ma_viec_lam=d.ma_viec_lam JOIN ung_vien uv ON uv.ma_ung_vien=d.ma_ung_vien
                   WHERE d.ma_cv=? AND v.ma_nha_tuyen_dung=? AND d.trang_thai="da_nop"', [$cv['ma_cv'], $u['hs']['ma_nha_tuyen_dung']]) as $d) {
        q('UPDATE don_ung_tuyen SET trang_thai="da_xem" WHERE ma_don=?', [$d['ma_don']]);
        notify($d['ma_dang_nhap'], 'Nhà tuyển dụng đã xem hồ sơ "' . $d['tieu_de'] . '" của bạn', 'ung-vien/ung-tuyen.php');
    }
}
// CV tạo online => hiển thị trang CV (dựng bằng assets/js/cv.js), có nút In / Lưu PDF
if ($online) {
    $uvr = row('SELECT anh_dai_dien FROM ung_vien WHERE ma_ung_vien=?', [$cv['ma_ung_vien']]);
    $anh = !empty($uvr['anh_dai_dien']) && is_file(UPLOAD_DIR . '/' . $uvr['anh_dai_dien']) ? url('uploads/' . $uvr['anh_dai_dien']) : '';
    $mau = preg_replace('/[^a-z-]/', '', $online['mau']);
    $mau_sac = preg_match('/^#[0-9A-Fa-f]{6}$/', $online['mau_sac']) ? $online['mau_sac'] : '#0D3B66';
    ?><!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($online['tieu_de'] . ' – ' . $cv['ho_ten']) ?> | InfoCV</title><meta name="robots" content="noindex">
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&display=swap&subset=vietnamese" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= filemtime(ROOT_DIR . '/assets/css/style.css') ?>"></head>
<body class="cv-view"><div class="cv-view-bar no-print"><span><b><?= e($cv['ho_ten']) ?></b> · <?= e($online['tieu_de']) ?> <span class="badge badge-blue">CV tạo trên InfoCV</span></span>
<button class="btn btn-accent btn-sm" onclick="window.print()">🖨 In / Lưu PDF</button></div>
<div class="cv-view-wrap"><div class="cvb-preview" id="cvbPreview"><div class="cvb-scale" id="cvbScale"><article class="cv-page cv-<?= e($mau) ?>" id="cvPage" style="--c:<?= e($mau_sac) ?>"></article></div></div></div>
<script type="application/json" id="cvData"><?= json_encode(['data' => json_decode($online['du_lieu'], true) ?: [], 'anh' => $anh, 'mau' => $mau], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script>window.INFOCV_BASE = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= url('assets/js/cv.js') ?>?v=<?= filemtime(ROOT_DIR . '/assets/js/cv.js') ?>"></script>
<script>(function(){var x=JSON.parse(document.getElementById('cvData').textContent),p=document.getElementById('cvPage'),b=document.getElementById('cvbPreview'),s=document.getElementById('cvbScale');
p.innerHTML=InfoCV.renderCV(x.data,{anh:x.anh,mau:x.mau});var f=function(){InfoCV.fitPreview(b,s,p)};f();addEventListener('resize',f);if(document.fonts)document.fonts.ready.then(f);})();</script>
</body></html><?php
    exit;
}
$ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
// Xoá mọi thứ đã nằm trong bộ đệm đầu ra (khoảng trắng, cảnh báo PHP...) để file gửi đi đúng từng byte
while (ob_get_level() > 0) ob_end_clean();
header('Content-Type: ' . ($ext === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
header('Content-Disposition: ' . ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="CV-' . (preg_replace('/[^A-Za-z0-9_-]/', '', str_replace(' ', '-', bo_dau($cv['ho_ten']))) ?: 'ung-vien') . '.' . $ext . '"');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
header('Cache-Control: private, no-transform');
readfile($path);
