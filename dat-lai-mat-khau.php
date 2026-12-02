<?php
require 'includes/core.php';
$tk = get('token', post('token'));
$acc = $tk ? row('SELECT * FROM dang_nhap WHERE token_dat_lai=? AND han_token_dat_lai > NOW()', [hash('sha256', $tk)]) : null;
if (!$acc) { flash('error', 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.'); redirect('quen-mat-khau.php'); }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $mk = $_POST['mat_khau'] ?? '';
    if (strlen($mk) < 8 || !preg_match('/[A-Za-z]/', $mk) || !preg_match('/\d/', $mk)) $err = 'Mật khẩu tối thiểu 8 ký tự, gồm cả chữ và số.';
    elseif ($mk !== ($_POST['mat_khau2'] ?? '')) $err = 'Mật khẩu nhập lại không khớp.';
    else {
        q('UPDATE dang_nhap SET mat_khau=?, token_dat_lai=NULL, han_token_dat_lai=NULL, so_lan_sai=0, khoa_den=NULL,
           trang_thai=IF(trang_thai="cho_kich_hoat","hoat_dong",trang_thai) WHERE ma_dang_nhap=?', [password_hash($mk, PASSWORD_DEFAULT), $acc['ma_dang_nhap']]);
        flash('success', 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập.');
        redirect('dang-nhap.php');
    }
}
$title = 'Đặt lại mật khẩu';
require 'includes/header.php';
?>
<div class="container"><div class="auth-wrap card">
  <h1 style="font-size:24px">Tạo mật khẩu mới</h1>
  <?php if ($err): ?><div class="alert alert-error">✖ <?= e($err) ?></div><?php endif; ?>
  <form method="post" data-check-password class="mt"><?= csrf_field() ?><input type="hidden" name="token" value="<?= e($tk) ?>">
    <div class="form-row"><label>Mật khẩu mới</label><input name="mat_khau" type="password" required minlength="8" autocomplete="new-password"></div>
    <div class="form-row"><label>Nhập lại mật khẩu</label><input name="mat_khau2" type="password" required minlength="8" autocomplete="new-password"></div>
    <button class="btn btn-accent btn-block">Lưu mật khẩu</button>
  </form>
</div></div>
<?php require 'includes/footer.php'; ?>
