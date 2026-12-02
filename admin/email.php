<?php
// Email hệ thống: nhật ký email đã gửi (xác thực, đặt lại mật khẩu, phản hồi hồ sơ) + gửi thử để kiểm tra cấu hình SMTP
require '../includes/core.php';
require_role('quan_tri');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $den = trim(post('den'));
    if (!filter_var($den, FILTER_VALIDATE_EMAIL)) flash('error', 'Email nhận không hợp lệ.');
    else {
        $ok = gui_mail($den, 'Email thử từ InfoCV', mau_email('Gửi email thành công 🎉', '<p>Nếu bạn đọc được email này thì cấu hình SMTP của InfoCV đã hoạt động. Email xác thực tài khoản và email phản hồi hồ sơ sẽ được gửi thật.</p>'), 'thu');
        $last = row('SELECT loi FROM email_da_gui ORDER BY ma_email DESC LIMIT 1');
        flash($ok ? 'success' : 'error', $ok ? 'Đã gửi email thử tới ' . e($den) . '. Hãy kiểm tra hộp thư (cả mục Spam).'
            : (smtp_da_cau_hinh() ? 'Gửi thất bại: ' . e($last['loi'] ?? 'không rõ lỗi') : 'Chưa cấu hình SMTP nên chưa gửi thật được. Xem hướng dẫn ở khung bên dưới.'));
    }
    redirect('admin/email.php');
}
$LOAI = ['xac_thuc' => 'Xác thực tài khoản', 'dat_lai_mk' => 'Đặt lại mật khẩu', 'phan_hoi_ho_so' => 'Phản hồi hồ sơ', 'thu' => 'Email thử', 'khac' => 'Khác'];
$TT = ['da_gui' => ['Đã gửi', 'green'], 'loi' => ['Lỗi', 'red'], 'chua_cau_hinh' => ['Chưa gửi (demo)', 'orange']];
$w = []; $p = [];
if (isset($LOAI[get('loai')])) { $w[] = 'loai=?'; $p[] = get('loai'); }
if (isset($TT[get('tt')])) { $w[] = 'trang_thai=?'; $p[] = get('tt'); }
if (get('q') !== '') { $w[] = '(nguoi_nhan LIKE ? OR tieu_de LIKE ?)'; array_push($p, '%' . get('q') . '%', '%' . get('q') . '%'); }
$list = rows('SELECT * FROM email_da_gui' . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY ma_email DESC LIMIT 200', $p);
$xem = ctype_digit(get('xem')) ? row('SELECT * FROM email_da_gui WHERE ma_email=?', [(int)get('xem')]) : null;
$title = 'Email hệ thống';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="card">
      <h1 style="font-size:22px">📧 Email hệ thống</h1>
      <?php if (smtp_da_cau_hinh()): ?>
        <div class="alert alert-success small">✔ Đã cấu hình SMTP: <b><?= e(SMTP_HOST) ?>:<?= (int)SMTP_PORT ?></b> (<?= e(SMTP_SECURE ?: 'không mã hoá') ?>), gửi từ <b><?= e(MAIL_FROM ?: SMTP_USER) ?></b>. Email được gửi thật tới người dùng.</div>
      <?php else: ?>
        <div class="alert alert-info small"><b>Chưa cấu hình SMTP</b> – email chưa được gửi thật, chỉ lưu nội dung ở đây (chế độ demo: link xác thực hiện ngay trên màn hình).<br>
          Để gửi thật bằng Gmail: bật <b>Xác minh 2 bước</b> cho Gmail ⇒ tạo <b>Mật khẩu ứng dụng</b> ⇒ tạo file <code>config.local.php</code> cạnh <code>config.php</code> với nội dung:
          <pre class="code-box">&lt;?php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'tenban@gmail.com');
define('SMTP_PASS', 'mật khẩu ứng dụng 16 ký tự');</pre>
          File <code>config.local.php</code> đã nằm trong <code>.gitignore</code> nên không bị đẩy lên GitHub.</div>
      <?php endif; ?>
      <form method="post" class="mod-form"><?= csrf_field() ?><input type="email" name="den" required placeholder="Email nhận thư thử…" value="<?= e(user()['email']) ?>"><button class="btn btn-primary btn-sm">✉ Gửi email thử</button></form>
    </div>

    <?php if ($xem): ?>
    <div class="card">
      <div class="toolbar"><div><b><?= e($xem['tieu_de']) ?></b><div class="small muted">Tới <?= e($xem['nguoi_nhan']) ?> · <?= date('H:i d/m/Y', strtotime($xem['ngay_gui'])) ?> · <?= e($LOAI[$xem['loai']] ?? $xem['loai']) ?></div></div>
        <a class="btn btn-ghost btn-sm" href="<?= e('?' . http_build_query(array_filter(['loai' => get('loai'), 'tt' => get('tt'), 'q' => get('q')]))) ?>">✕ Đóng</a></div>
      <!-- Xem nội dung email trong khung cách ly (sandbox: không chạy script) -->
      <iframe class="mail-preview" sandbox title="Nội dung email" srcdoc="<?= e($xem['noi_dung']) ?>"></iframe>
    </div>
    <?php endif; ?>

    <div class="card">
      <form class="mod-form" style="margin-bottom:12px">
        <select name="loai"><option value="">Mọi loại email</option><?php foreach ($LOAI as $k => $l): ?><option value="<?= $k ?>"<?= get('loai') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
        <select name="tt"><option value="">Mọi trạng thái</option><?php foreach ($TT as $k => [$l]): ?><option value="<?= $k ?>"<?= get('tt') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
        <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Người nhận, tiêu đề…"><button class="btn btn-primary btn-sm">Lọc</button>
      </form>
      <div class="table-wrap"><table class="table"><thead><tr><th>Thời gian</th><th>Người nhận</th><th>Tiêu đề</th><th>Loại</th><th>Trạng thái</th><th></th></tr></thead><tbody>
      <?php foreach ($list as $m): [$tl, $tc] = $TT[$m['trang_thai']]; ?>
        <tr><td class="small"><?= date('H:i d/m/Y', strtotime($m['ngay_gui'])) ?><div class="muted"><?= truoc($m['ngay_gui']) ?></div></td>
          <td><?= e($m['nguoi_nhan']) ?></td><td><?= e($m['tieu_de']) ?><?= $m['loi'] ? '<div class="small" style="color:#B91C1C">' . e($m['loi']) . '</div>' : '' ?></td>
          <td class="small"><?= e($LOAI[$m['loai']] ?? $m['loai']) ?></td><td><span class="badge badge-<?= $tc ?>"><?= $tl ?></span></td>
          <td><a class="btn btn-ghost btn-sm" href="<?= e('?' . http_build_query(array_filter(['loai' => get('loai'), 'tt' => get('tt'), 'q' => get('q'), 'xem' => $m['ma_email']]))) ?>">Xem</a></td></tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="6" class="empty">Chưa có email nào.</td></tr><?php endif; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
