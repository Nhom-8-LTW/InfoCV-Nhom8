<?php
// FR02 – Kích hoạt tài khoản qua link trong email xác thực (hiệu lực 24 giờ)
require 'includes/core.php';
$tk = get('token');
$acc = $tk ? row('SELECT * FROM dang_nhap WHERE token_xac_thuc=? AND trang_thai="cho_kich_hoat"', [hash('sha256', $tk)]) : null;
if ($acc && $acc['han_token_xac_thuc'] && strtotime($acc['han_token_xac_thuc']) < time()) {
    $_SESSION['cho_xac_thuc'] = $acc['email'];
    flash('error', 'Liên kết xác thực đã hết hạn (sau 24 giờ). Bấm "Gửi lại email xác thực" bên dưới để nhận liên kết mới.');
} elseif ($acc) {
    q('UPDATE dang_nhap SET trang_thai="hoat_dong", token_xac_thuc=NULL, han_token_xac_thuc=NULL WHERE ma_dang_nhap=?', [$acc['ma_dang_nhap']]);
    unset($_SESSION['cho_xac_thuc']);
    notify($acc['ma_dang_nhap'], 'Chào mừng bạn đến với InfoCV! Hãy hoàn thiện hồ sơ để được nhà tuyển dụng chú ý.', $acc['vai_tro'] === 'ung_vien' ? 'ung-vien/ho-so.php' : 'nha-tuyen-dung/cong-ty.php');
    flash('success', 'Xác thực email thành công, tài khoản đã được kích hoạt. Bạn có thể đăng nhập.');
} else {
    flash('error', 'Liên kết xác thực không hợp lệ hoặc đã được sử dụng.');
}
redirect('dang-nhap.php');
