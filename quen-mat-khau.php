<?php
// FR03 – Quên mật khẩu: gửi link đặt lại (hết hạn sau 30 phút)
require 'includes/core.php';
$demo_link = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $acc = row('SELECT * FROM dang_nhap WHERE email=? AND trang_thai IN ("hoat_dong","cho_kich_hoat")', [mb_strtolower(post('email'))]);
    if ($acc) {
        $token = bin2hex(random_bytes(32));
        q('UPDATE dang_nhap SET token_dat_lai=?, han_token_dat_lai=DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE ma_dang_nhap=?', [hash('sha256', $token), $acc['ma_dang_nhap']]);
        $link = link_tuyet_doi('dat-lai-mat-khau.php?token=' . $token);
        $html = '<p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản <b>' . e($acc['email']) . '</b>.</p><p>Bấm nút bên dưới để tạo mật khẩu mới. Liên kết có hiệu lực trong <b>30 phút</b>.</p>'
              . '<p style="font-size:13px;color:#7B8794">Nếu bạn không yêu cầu, hãy bỏ qua email này – mật khẩu của bạn không thay đổi.</p>';
        $ok = gui_mail($acc['email'], 'Đặt lại mật khẩu tài khoản InfoCV', mau_email('Đặt lại mật khẩu', $html, $link, 'Đặt lại mật khẩu'), 'dat_lai_mk');
        if (!$ok) $demo_link = $link;
    }
    // Luôn báo giống nhau để không lộ email nào đã đăng ký
    flash('info', 'Nếu email tồn tại trong hệ thống, chúng tôi đã gửi liên kết đặt lại mật khẩu (hiệu lực 30 phút).' . (DEMO_MODE && $demo_link ? '<br><small>[DEMO – chưa gửi được email] <a href="' . e($demo_link) . '">Bấm để đặt lại mật khẩu</a></small>' : ''));
    redirect('quen-mat-khau.php');
}
$title = 'Quên mật khẩu';
require 'includes/header.php';
?>
<div class="container"><div class="auth-wrap card">
  <h1 style="font-size:24px">Quên mật khẩu</h1>
  <p class="muted">Nhập email đã đăng ký, chúng tôi sẽ gửi liên kết để bạn tạo mật khẩu mới.</p>
  <form method="post"><?= csrf_field() ?>
    <div class="form-row"><label for="email">Email</label><input id="email" name="email" type="email" required></div>
    <button class="btn btn-accent btn-block">Gửi liên kết</button>
  </form>
  <p class="small" style="text-align:center;margin-top:14px"><a href="<?= url('dang-nhap.php') ?>">‹ Quay lại đăng nhập</a></p>
</div></div>
<?php require 'includes/footer.php'; ?>
