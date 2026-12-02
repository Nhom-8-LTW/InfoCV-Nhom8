<?php
// FR08 – Báo cáo nội dung vi phạm gửi quản trị viên:
//   - tin tuyển dụng đáng ngờ (ma_viec_lam) – mọi người dùng đã đăng nhập
//   - bình luận / hỏi đáp (ma_binh_luan) hoặc đánh giá công ty (ma_danh_gia) – nhà tuyển dụng báo cáo nội dung
//     phá đám trên tin / công ty của mình (NTD KHÔNG tự xoá được nội dung của ứng viên)
require 'includes/core.php';
check_csrf();
require_login();
$me = user();
$vl = (int)post('ma_viec_lam') ?: null;
$bl = (int)post('ma_binh_luan') ?: null;
$dg = (int)post('ma_danh_gia') ?: null;
$ly_do = post('ly_do');
$nd = trim(mb_substr(post('noi_dung'), 0, 1000));
if (count(array_filter([$vl, $bl, $dg])) !== 1) { flash('error', 'Báo cáo không hợp lệ.'); back(); }   // đúng 1 đối tượng

if ($vl) {
    if (!isset(LY_DO_BC[$ly_do]) || $nd === '' || !val('SELECT 1 FROM viec_lam WHERE ma_viec_lam=? AND trang_thai IN ("dang_tuyen","da_dong")', [$vl])) { flash('error', 'Vui lòng nhập đầy đủ lý do và nội dung báo cáo.'); back(); }
    $doi_tuong = 'tin tuyển dụng #' . $vl;
} else {
    if (!isset(LY_DO_BC_ND[$ly_do])) { flash('error', 'Vui lòng chọn lý do báo cáo.'); back(); }
    if ($nd === '') $nd = LY_DO_BC_ND[$ly_do];
    if ($bl) {
        // Bình luận phải nằm trên tin của chính NTD đang báo cáo (quản trị viên thì tự xử lý, không cần báo cáo)
        $x = row('SELECT b.ma_dang_nhap, v.tieu_de FROM binh_luan b JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung
                  WHERE b.ma_binh_luan=? AND n.ma_dang_nhap=?', [$bl, $me['ma_dang_nhap']]);
        $doi_tuong = $x ? 'bình luận trên tin "' . $x['tieu_de'] . '"' : null;
    } else {
        $x = row('SELECT n.ten_cong_ty, uv.ma_dang_nhap FROM danh_gia g JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=g.ma_nha_tuyen_dung JOIN ung_vien uv ON uv.ma_ung_vien=g.ma_ung_vien
                  WHERE g.ma_danh_gia=? AND n.ma_dang_nhap=?', [$dg, $me['ma_dang_nhap']]);
        $doi_tuong = $x ? 'đánh giá về ' . $x['ten_cong_ty'] : null;
    }
    if (!$x) { flash('error', 'Bạn chỉ báo cáo được nội dung trên tin / công ty của mình.'); back(); }
    if ($x['ma_dang_nhap'] == $me['ma_dang_nhap']) { flash('error', 'Không thể báo cáo nội dung của chính bạn.'); back(); }
}
try {
    q('INSERT INTO bao_cao (ma_dang_nhap, ma_viec_lam, ma_binh_luan, ma_danh_gia, ly_do, noi_dung) VALUES (?,?,?,?,?,?)', [$me['ma_dang_nhap'], $vl, $bl, $dg, $ly_do, $nd]);
    foreach (rows('SELECT ma_dang_nhap FROM quan_tri_vien') as $a) notify($a['ma_dang_nhap'], 'Có báo cáo mới về ' . $doi_tuong, 'admin/bao-cao.php');
    flash('success', 'Đã gửi báo cáo. Quản trị viên sẽ xem xét và xử lý.');
} catch (PDOException $ex) {
    if ($ex->getCode() !== '23000') throw $ex;   // chỉ bắt lỗi trùng báo cáo
    flash('info', 'Bạn đã báo cáo nội dung này trước đó. Quản trị viên đang xử lý.');
}
back();
