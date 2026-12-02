<?php
// API trả số liệu truy cập THẬT (JSON) để trang chủ và footer tự cập nhật mỗi 15 giây, không cần tải lại trang.
// Gọi API này KHÔNG được tính là một lượt xem trang.
define('KHONG_DEM_LUOT', true);
require 'includes/core.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
// Vẫn ghi nhận phiên đang mở trang (để số "đang trực tuyến" đúng khi người xem để trang mở lâu)
if (preg_match('/^[a-f0-9]{32}$/', $_COOKIE['ic_phien'] ?? '')) {
    q('UPDATE truc_tuyen SET lan_cuoi=NOW() WHERE ma_phien=?', [$_COOKIE['ic_phien']]);
}
echo json_encode(so_lieu_truy_cap());
