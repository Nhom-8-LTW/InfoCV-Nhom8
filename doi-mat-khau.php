<?php
// FR09 – Đổi mật khẩu (mọi vai trò)
require 'includes/core.php';
require_login();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $mk = $_POST['mat_khau'] ?? '';
    if (!password_verify($_POST['mat_khau_cu'] ?? '', user()['mat_khau'])) $err = 'Mật khẩu hiện tại không đúng.';
    elseif (strlen($mk) < 8 || !preg_match('/[A-Za-z]/', $mk) || !preg_match('/\d/', $mk)) $err = 'Mật khẩu mới tối thiểu 8 ký tự, gồm cả chữ và số.';
    elseif ($mk !== ($_POST['mat_khau2'] ?? '')) $err = 'Mật khẩu nhập lại không khớp.';
    else {
        q('UPDATE dang_nhap SET mat_khau=? WHERE ma_dang_nhap=?', [password_hash($mk, PASSWORD_DEFAULT), user()['ma_dang_nhap']]);
        session_regenerate_id(true);
        flash('success', 'Đổi mật khẩu thành công.');
        redirect('doi-mat-khau.php');
    }
}
$title = 'Đổi mật khẩu';
require 'includes/header.php';
?>
<div class="container"><div class="auth-wrap card">
  <h1 style="font-size:24px">Đổi mật khẩu</h1>
  <?php if ($err): ?><div class="alert alert-error">✖ <?= e($err) ?></div><?php endif; ?>
  <form method="post" data-check-password class="mt"><?= csrf_field() ?>
    <div class="form-row"><label>Mật khẩu hiện tại</label><input name="mat_khau_cu" type="password" required autocomplete="current-password"></div>
    <div class="form-row"><label>Mật khẩu mới</label><input name="mat_khau" type="password" required minlength="8" autocomplete="new-password"></div>
    <div class="form-row"><label>Nhập lại mật khẩu mới</label><input name="mat_khau2" type="password" required minlength="8" autocomplete="new-password"></div>
    <button class="btn btn-accent btn-block">Cập nhật</button>
  </form>
</div></div>
<?php require 'includes/footer.php'; ?>
