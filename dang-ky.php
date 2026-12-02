<?php
// FR02 – Đăng ký (chọn vai trò ứng viên / nhà tuyển dụng, xác thực email)
require 'includes/core.php';
if (user()) redirect('index.php');
$err = []; $vai_tro = post('vai_tro', get('vai_tro', 'ung_vien'));
if (!in_array($vai_tro, ['ung_vien', 'nha_tuyen_dung'])) $vai_tro = 'ung_vien';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $ten = post('ten'); $email = mb_strtolower(post('email')); $mk = $_POST['mat_khau'] ?? ''; $sdt = post('so_dien_thoai');
    if (mb_strlen($ten) < 2) $err[] = $vai_tro === 'ung_vien' ? 'Vui lòng nhập họ tên.' : 'Vui lòng nhập tên công ty.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $err[] = 'Email không hợp lệ.';
    if (strlen($mk) < 8 || !preg_match('/[A-Za-z]/', $mk) || !preg_match('/\d/', $mk)) $err[] = 'Mật khẩu tối thiểu 8 ký tự, gồm cả chữ và số.';
    if ($mk !== ($_POST['mat_khau2'] ?? '')) $err[] = 'Mật khẩu nhập lại không khớp.';
    if ($sdt !== '' && !preg_match('/^0\d{9,10}$/', $sdt)) $err[] = 'Số điện thoại không hợp lệ (10–11 số, bắt đầu bằng 0).';
    if (empty($_POST['dong_y'])) $err[] = 'Bạn cần đồng ý với Điều khoản sử dụng.';
    if (!$err && val('SELECT 1 FROM dang_nhap WHERE email=?', [$email])) $err[] = 'Email này đã được đăng ký.';
    if (!$err) {
        global $db;
        $token = bin2hex(random_bytes(32));
        $db->beginTransaction();
        q('INSERT INTO dang_nhap (email, mat_khau, vai_tro, trang_thai, token_xac_thuc, han_token_xac_thuc) VALUES (?,?,?,"cho_kich_hoat",?, DATE_ADD(NOW(), INTERVAL 24 HOUR))', [$email, password_hash($mk, PASSWORD_DEFAULT), $vai_tro, hash('sha256', $token)]);
        $id = (int)$db->lastInsertId();
        if ($vai_tro === 'ung_vien') q('INSERT INTO ung_vien (ma_dang_nhap, ho_ten, so_dien_thoai) VALUES (?,?,?)', [$id, $ten, $sdt ?: null]);
        else q('INSERT INTO nha_tuyen_dung (ma_dang_nhap, ten_cong_ty, so_dien_thoai) VALUES (?,?,?)', [$id, $ten, $sdt ?: null]);
        $db->commit();
        // FR02: gửi email xác thực (SMTP). Gửi không được (chưa cấu hình / lỗi) + chế độ demo => hiện link trên màn hình
        $ok = gui_mail_xac_thuc(['email' => $email, 'vai_tro' => $vai_tro], $ten, $token);
        $_SESSION['cho_xac_thuc'] = $email;
        flash('success', $ok ? 'Đăng ký thành công! Chúng tôi đã gửi email xác thực đến <b>' . e($email) . '</b>. Vui lòng mở email và bấm <b>Xác thực email</b> để kích hoạt tài khoản (kiểm tra cả mục Spam).'
            : 'Đăng ký thành công! Vui lòng xác thực email để kích hoạt tài khoản.' . (DEMO_MODE ? '<br><small>[DEMO – chưa gửi được email' . (smtp_da_cau_hinh() ? ', máy chủ mail báo lỗi' : ', chưa cấu hình SMTP trong config.php') . '] Bấm vào đây để kích hoạt: <a href="' . e(link_tuyet_doi('xac-thuc.php?token=' . $token)) . '">xác thực email</a></small>' : ''));
        redirect('dang-nhap.php');
    }
}
$title = 'Đăng ký tài khoản';
require 'includes/header.php';
?>
<div class="container"><div class="auth-wrap card">
  <h1 style="font-size:24px">Chào mừng bạn đến với InfoCV</h1>
  <p class="muted">Cùng xây dựng một hồ sơ nổi bật và nhận được các cơ hội sự nghiệp lý tưởng.</p>
  <?php if ($err): ?><div class="alert alert-error" role="alert">✖ <?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
  <form method="post" data-check-password class="mt">
    <?= csrf_field() ?>
    <div class="role-pick" role="radiogroup" aria-label="Bạn là">
      <label><input type="radio" name="vai_tro" value="ung_vien"<?= $vai_tro === 'ung_vien' ? ' checked' : '' ?> onchange="document.getElementById('lbl-ten').textContent='Họ và tên'"><span>👤 Tôi là ứng viên</span></label>
      <label><input type="radio" name="vai_tro" value="nha_tuyen_dung"<?= $vai_tro === 'nha_tuyen_dung' ? ' checked' : '' ?> onchange="document.getElementById('lbl-ten').textContent='Tên công ty'"><span>🏢 Tôi là nhà tuyển dụng</span></label>
    </div>
    <div class="form-row"><label for="ten" id="lbl-ten"><?= $vai_tro === 'ung_vien' ? 'Họ và tên' : 'Tên công ty' ?></label><input id="ten" name="ten" type="text" required maxlength="150" value="<?= e(post('ten')) ?>"></div>
    <div class="form-row"><label for="email">Email</label><input id="email" name="email" type="email" required maxlength="150" value="<?= e(post('email')) ?>" autocomplete="email"></div>
    <div class="form-row"><label for="sdt">Số điện thoại <span class="muted">(không bắt buộc)</span></label><input id="sdt" name="so_dien_thoai" type="tel" pattern="0\d{9,10}" value="<?= e(post('so_dien_thoai')) ?>"></div>
    <div class="form-row"><label for="mk">Mật khẩu</label><input id="mk" name="mat_khau" type="password" required minlength="8" autocomplete="new-password"><div class="hint">Tối thiểu 8 ký tự, gồm cả chữ và số.</div></div>
    <div class="form-row"><label for="mk2">Nhập lại mật khẩu</label><input id="mk2" name="mat_khau2" type="password" required minlength="8" autocomplete="new-password"></div>
    <label class="opt small" style="display:flex;gap:8px;margin-bottom:14px"><input type="checkbox" name="dong_y" value="1" required> Tôi đồng ý với <a href="<?= url('trang.php?p=dieu-khoan') ?>" target="_blank">Điều khoản sử dụng</a> và <a href="<?= url('trang.php?p=bao-mat') ?>" target="_blank">Chính sách bảo mật</a></label>
    <button class="btn btn-accent btn-block">Đăng ký</button>
  </form>
  <p class="text-center small" style="text-align:center;margin-top:14px">Đã có tài khoản? <a href="<?= url('dang-nhap.php') ?>">Đăng nhập ngay</a></p>
</div></div>
<?php require 'includes/footer.php'; ?>
