<?php
// FR02 – Gửi lại email xác thực cho tài khoản chưa kích hoạt (tối đa 1 lần / 60 giây mỗi phiên)
require 'includes/core.php';
check_csrf();
$email = mb_strtolower(post('email'));
if (time() - ($_SESSION['gui_lai_luc'] ?? 0) < 60) { flash('error', 'Bạn vừa yêu cầu gửi lại. Vui lòng đợi 1 phút rồi thử lại.'); redirect('dang-nhap.php'); }
$_SESSION['gui_lai_luc'] = time();
$acc = row('SELECT d.*, COALESCE(uv.ho_ten, n.ten_cong_ty) ten FROM dang_nhap d LEFT JOIN ung_vien uv ON uv.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap
            WHERE d.email=? AND d.trang_thai="cho_kich_hoat"', [$email]);
$demo = '';
if ($acc) {
    $token = bin2hex(random_bytes(32));
    q('UPDATE dang_nhap SET token_xac_thuc=?, han_token_xac_thuc=DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE ma_dang_nhap=?', [hash('sha256', $token), $acc['ma_dang_nhap']]);
    if (!gui_mail_xac_thuc($acc, $acc['ten'] ?: $acc['email'], $token) && DEMO_MODE)
        $demo = '<br><small>[DEMO – chưa gửi được email] <a href="' . e(link_tuyet_doi('xac-thuc.php?token=' . $token)) . '">Bấm vào đây để xác thực</a></small>';
}
$_SESSION['cho_xac_thuc'] = $email;
// Không tiết lộ email có tồn tại hay không
flash('info', 'Nếu tài khoản <b>' . e($email) . '</b> đang chờ kích hoạt, chúng tôi đã gửi lại email xác thực (liên kết hiệu lực 24 giờ).' . $demo);
redirect('dang-nhap.php');
