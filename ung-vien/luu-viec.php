<?php
// FR11 – Lưu / bỏ lưu việc làm
require '../includes/core.php';
check_csrf();
require_role('ung_vien');
$uv = user()['hs']['ma_ung_vien'];
$vl = (int)post('id');
if (val('SELECT 1 FROM viec_lam_da_luu WHERE ma_ung_vien=? AND ma_viec_lam=?', [$uv, $vl])) {
    q('DELETE FROM viec_lam_da_luu WHERE ma_ung_vien=? AND ma_viec_lam=?', [$uv, $vl]);
    flash('info', 'Đã bỏ lưu việc làm.');
} elseif (val('SELECT 1 FROM viec_lam WHERE ma_viec_lam=? AND trang_thai="dang_tuyen"', [$vl])) {
    q('INSERT INTO viec_lam_da_luu (ma_ung_vien, ma_viec_lam) VALUES (?,?)', [$uv, $vl]);
    flash('success', 'Đã lưu việc làm. Xem lại tại mục <a href="' . url('ung-vien/da-luu.php') . '">Việc đã lưu</a>.');
}
back();
