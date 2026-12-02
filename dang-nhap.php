<?php
// FR03 – Đăng nhập (khoá tạm sau nhiều lần sai)
require 'includes/core.php';
if (user()) redirect('index.php');
$err = '';
$next = get('next', post('next'));
// Chỉ cho chuyển hướng trong site (chống open redirect)
if (!preg_match('#^/[^/\\\\]#', $next)) $next = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = mb_strtolower(post('email'));
    $acc = row('SELECT * FROM dang_nhap WHERE email=?', [$email]);
    if ($acc && $acc['khoa_den'] && strtotime($acc['khoa_den']) > time()) {
        $err = 'Tài khoản tạm khoá do đăng nhập sai nhiều lần. Thử lại sau ' . ceil((strtotime($acc['khoa_den']) - time()) / 60) . ' phút.';
    } elseif (!$acc || !password_verify($_POST['mat_khau'] ?? '', $acc['mat_khau'])) {
        if ($acc) {
            $n = $acc['so_lan_sai'] + 1;
            if ($n >= MAX_LOGIN_FAIL) q('UPDATE dang_nhap SET so_lan_sai=0, khoa_den=DATE_ADD(NOW(), INTERVAL ' . LOCK_MINUTES . ' MINUTE) WHERE ma_dang_nhap=?', [$acc['ma_dang_nhap']]);
            else q('UPDATE dang_nhap SET so_lan_sai=? WHERE ma_dang_nhap=?', [$n, $acc['ma_dang_nhap']]);
        }
        $err = 'Email hoặc mật khẩu không đúng.';
    } elseif ($acc['trang_thai'] === 'cho_kich_hoat') {
        $err = 'Tài khoản chưa được kích hoạt. Vui lòng mở email xác thực và bấm "Xác thực email".';
        $_SESSION['cho_xac_thuc'] = $acc['email'];
    } elseif ($acc['trang_thai'] !== 'hoat_dong') {
        $err = ($acc['trang_thai'] === 'da_xoa' ? 'Tài khoản đã bị vô hiệu hoá' : 'Tài khoản đã bị khoá') . ($acc['ly_do_khoa'] ? ': ' . $acc['ly_do_khoa'] : '') . '. Vui lòng liên hệ quản trị viên (webmaster@infocv.vn).';
    } else {
        if (password_needs_rehash($acc['mat_khau'], PASSWORD_DEFAULT)) q('UPDATE dang_nhap SET mat_khau=? WHERE ma_dang_nhap=?', [password_hash($_POST['mat_khau'], PASSWORD_DEFAULT), $acc['ma_dang_nhap']]);
        q('UPDATE dang_nhap SET so_lan_sai=0, khoa_den=NULL WHERE ma_dang_nhap=?', [$acc['ma_dang_nhap']]);
        session_regenerate_id(true);
        $_SESSION['uid'] = $acc['ma_dang_nhap'];
        if ($next) { header('Location: ' . $next); exit; }
        redirect(['ung_vien' => 'index.php', 'nha_tuyen_dung' => 'nha-tuyen-dung/index.php', 'quan_tri' => 'admin/index.php'][$acc['vai_tro']]);
    }
}
$title = 'Đăng nhập';
require 'includes/header.php';
?>
<div class="container"><div class="auth-wrap card">
  <h1 style="font-size:24px">Chào mừng bạn đã quay trở lại</h1>
  <p class="muted">Đăng nhập để ứng tuyển và quản lý hồ sơ của bạn.</p>
  <?php if ($err): ?><div class="alert alert-error" role="alert">✖ <?= e($err) ?></div><?php endif; ?>
  <?php if (!empty($_SESSION['cho_xac_thuc'])): ?>
  <form method="post" action="<?= url('gui-lai-xac-thuc.php') ?>" class="alert alert-info small resend-box"><?= csrf_field() ?>
    <input type="hidden" name="email" value="<?= e($_SESSION['cho_xac_thuc']) ?>">
    <span>📧 Chưa nhận được email xác thực cho <b><?= e($_SESSION['cho_xac_thuc']) ?></b>? Kiểm tra mục Spam hoặc</span>
    <button class="btn btn-outline btn-sm">Gửi lại email xác thực</button>
  </form>
  <?php endif; ?>
  <form method="post" class="mt">
    <?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="form-row"><label for="email">Email</label><input id="email" name="email" type="email" required value="<?= e(post('email')) ?>" autocomplete="email"></div>
    <div class="form-row"><label for="mk">Mật khẩu</label><input id="mk" name="mat_khau" type="password" required autocomplete="current-password"></div>
    <p class="text-right small" style="text-align:right;margin-top:-6px"><a href="<?= url('quen-mat-khau.php') ?>">Quên mật khẩu?</a></p>
    <button class="btn btn-accent btn-block">Đăng nhập</button>
  </form>
  <div class="divider">Hoặc đăng nhập bằng</div>
  <!-- Đăng nhập Google/Facebook (FR03): cần đăng ký OAuth App rồi cài thư viện – để sau -->
  <div class="social-row">
    <button class="btn btn-ghost" type="button" disabled title="Cần cấu hình Google OAuth">G&nbsp;Google</button>
    <button class="btn btn-ghost" type="button" disabled title="Cần cấu hình Facebook Login">f&nbsp;Facebook</button>
  </div>
  <p class="small" style="text-align:center;margin-top:14px">Chưa có tài khoản? <a href="<?= url('dang-ky.php') ?>">Đăng ký ngay</a></p>
  <?php if (defined('HIEN_TAI_KHOAN_DEMO') ? HIEN_TAI_KHOAN_DEMO : DEMO_MODE): ?>
  <?php $tk_ntd = rows('SELECT d.email, n.ten_cong_ty FROM dang_nhap d JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap WHERE d.trang_thai="hoat_dong" ORDER BY n.ma_nha_tuyen_dung'); ?>
  <div class="alert alert-info small demo-acc"><b>Tài khoản demo</b> (mật khẩu: 123456) – bấm vào email để điền nhanh
    <div>Ứng viên: <button type="button" data-fill="ungvien@gmail.com">ungvien@gmail.com</button></div>
    <div>Nhà tuyển dụng: <button type="button" data-fill="hr@fptsoftware.vn">hr@fptsoftware.vn</button></div>
    <div>Quản trị: <button type="button" data-fill="admin@infocv.vn">admin@infocv.vn</button></div>
    <?php if (count($tk_ntd) > 1): ?>
    <details><summary>Tài khoản của <?= count($tk_ntd) ?> công ty</summary>
      <ul><?php foreach ($tk_ntd as $t): ?><li><span><?= e($t['ten_cong_ty']) ?></span><button type="button" data-fill="<?= e($t['email']) ?>"><?= e($t['email']) ?></button></li><?php endforeach; ?></ul>
    </details>
    <?php endif; ?>
  </div>
  <script>document.querySelectorAll('[data-fill]').forEach(function (b) { b.addEventListener('click', function () {
    var f = document.querySelector('input[name=email]'), p = document.querySelector('input[name=mat_khau]');
    if (f) { f.value = b.getAttribute('data-fill'); (p || f).focus(); } }); });</script>
  <?php endif; ?>
</div></div>
<?php require 'includes/footer.php'; ?>
