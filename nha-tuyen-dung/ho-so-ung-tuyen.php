<?php
// FR16 – Quản lý ứng viên: xem, lọc, tải CV, đổi trạng thái, gửi phản hồi
require '../includes/core.php';
require_role('nha_tuyen_dung');
$ntd = user()['hs']['ma_nha_tuyen_dung'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $d = row('SELECT d.*, v.tieu_de, uv.ma_dang_nhap uv_login, uv.ho_ten, dn.email FROM don_ung_tuyen d JOIN viec_lam v ON v.ma_viec_lam=d.ma_viec_lam JOIN ung_vien uv ON uv.ma_ung_vien=d.ma_ung_vien
              JOIN dang_nhap dn ON dn.ma_dang_nhap=uv.ma_dang_nhap WHERE d.ma_don=? AND v.ma_nha_tuyen_dung=?', [(int)post('ma_don'), $ntd]);
    $tt = post('trang_thai');
    if ($d && isset(TT_DON[$tt])) {
        q('UPDATE don_ung_tuyen SET trang_thai=? WHERE ma_don=?', [$tt, $d['ma_don']]);
        $msg = user()['hs']['ten_cong_ty'] . ' đã cập nhật hồ sơ "' . $d['tieu_de'] . '": ' . TT_DON[$tt][0];
        if (post('phan_hoi') !== '') $msg .= ' – ' . mb_substr(post('phan_hoi'), 0, 150);
        notify($d['uv_login'], mb_substr($msg, 0, 255), 'ung-vien/ung-tuyen.php');
        // FR16: gửi email phản hồi cho ứng viên (trạng thái hồ sơ + lời nhắn của nhà tuyển dụng)
        $cty = user()['hs']['ten_cong_ty'];
        $loi_nhan = trim(mb_substr(post('phan_hoi'), 0, 2000));
        $html = '<p>Xin chào <b>' . e($d['ho_ten']) . '</b>,</p>'
              . '<p><b>' . e($cty) . '</b> vừa cập nhật hồ sơ ứng tuyển của bạn cho vị trí <b>' . e($d['tieu_de']) . '</b>.</p>'
              . '<p style="margin:16px 0;padding:12px 16px;background:#F3F6FA;border-radius:8px">Trạng thái hồ sơ: <b style="color:#C2410C">' . e(TT_DON[$tt][0]) . '</b></p>'
              . ($loi_nhan !== '' ? '<p><b>Lời nhắn từ nhà tuyển dụng:</b></p><blockquote style="margin:0;padding:10px 16px;border-left:4px solid #0D3B66;background:#F7F9FC">' . nl2br(e($loi_nhan)) . '</blockquote>' : '');
        $ok = gui_mail($d['email'], $cty . ' phản hồi hồ sơ ứng tuyển "' . $d['tieu_de'] . '"', mau_email('Cập nhật hồ sơ ứng tuyển', $html, link_tuyet_doi('ung-vien/ung-tuyen.php'), 'Xem hồ sơ đã ứng tuyển'), 'phan_hoi_ho_so');
        flash('success', 'Đã cập nhật trạng thái, gửi thông báo' . ($ok ? ' và email' : '') . ' cho ứng viên.' . (!$ok && !smtp_da_cau_hinh() ? ' <small>(Chưa cấu hình SMTP nên email chưa được gửi thật – xem nội dung email ở trang Email hệ thống của quản trị viên.)</small>' : ''));
    }
    back('nha-tuyen-dung/ho-so-ung-tuyen.php');
}
$p = [$ntd]; $w = '';
if (ctype_digit(get('viec'))) { $w .= ' AND v.ma_viec_lam=?'; $p[] = (int)get('viec'); }
if (isset(TT_DON[get('tt')])) { $w .= ' AND d.trang_thai=?'; $p[] = get('tt'); }
if (get('q') !== '') { $w .= ' AND (uv.ho_ten LIKE ? OR uv.ky_nang LIKE ?)'; array_push($p, '%' . get('q') . '%', '%' . get('q') . '%'); }
$list = rows('SELECT d.*, v.tieu_de, uv.ho_ten, uv.so_dien_thoai, uv.ky_nang, uv.hoc_van, uv.kinh_nghiem, dn.email FROM don_ung_tuyen d
  JOIN viec_lam v ON v.ma_viec_lam=d.ma_viec_lam JOIN ung_vien uv ON uv.ma_ung_vien=d.ma_ung_vien JOIN dang_nhap dn ON dn.ma_dang_nhap=uv.ma_dang_nhap
  WHERE v.ma_nha_tuyen_dung=?' . $w . ' ORDER BY d.ngay_nop DESC', $p);
$jobs = rows('SELECT ma_viec_lam, tieu_de FROM viec_lam WHERE ma_nha_tuyen_dung=? ORDER BY ngay_dang DESC', [$ntd]);
$title = 'Hồ sơ ứng tuyển';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="card">
      <h1 style="font-size:22px">Hồ sơ ứng tuyển (<?= count($list) ?>)</h1>
      <form style="display:grid;grid-template-columns:2fr 1.5fr 1fr auto;gap:8px">
        <select name="viec"><option value="">Tất cả tin tuyển dụng</option><?php foreach ($jobs as $j): ?><option value="<?= $j['ma_viec_lam'] ?>"<?= get('viec') == $j['ma_viec_lam'] ? ' selected' : '' ?>><?= e($j['tieu_de']) ?></option><?php endforeach; ?></select>
        <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Tên, kỹ năng…">
        <select name="tt"><option value="">Mọi trạng thái</option><?php foreach (TT_DON as $k => $l): ?><option value="<?= $k ?>"<?= get('tt') === $k ? ' selected' : '' ?>><?= e($l[0]) ?></option><?php endforeach; ?></select>
        <button class="btn btn-primary">Lọc</button>
      </form>
    </div>
    <?php foreach ($list as $d): ?>
    <div class="card">
      <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div><h3 style="margin:0"><?= e($d['ho_ten']) ?> <?= badge_don($d['trang_thai']) ?></h3>
          <div class="small muted">Ứng tuyển: <b><?= e($d['tieu_de']) ?></b> · <?= ngay($d['ngay_nop']) ?> · ✉ <?= e($d['email']) ?><?= $d['so_dien_thoai'] ? ' · ☎ ' . e($d['so_dien_thoai']) : '' ?></div></div>
        <a class="btn btn-outline btn-sm" href="<?= url('tai-cv.php?id=' . $d['ma_cv']) ?>" target="_blank">📄 Xem / tải CV</a>
      </div>
      <?php if ($d['ky_nang']): ?><p class="small" style="margin:8px 0 0"><b>Kỹ năng:</b> <?= e($d['ky_nang']) ?></p><?php endif; ?>
      <?php if ($d['thu_gioi_thieu']): ?><details style="margin-top:8px"><summary class="small">Thư giới thiệu</summary><p class="small"><?= nl2p($d['thu_gioi_thieu']) ?></p></details><?php endif; ?>
      <form method="post" style="display:grid;grid-template-columns:1fr 2fr auto;gap:8px;margin-top:12px"><?= csrf_field() ?><input type="hidden" name="ma_don" value="<?= $d['ma_don'] ?>">
        <select name="trang_thai"><?php foreach (TT_DON as $k => $l): ?><option value="<?= $k ?>"<?= $d['trang_thai'] === $k ? ' selected' : '' ?>><?= e($l[0]) ?></option><?php endforeach; ?></select>
        <input type="text" name="phan_hoi" maxlength="150" placeholder="Lời nhắn cho ứng viên (VD: lịch phỏng vấn 9h thứ 2)…">
        <button class="btn btn-accent btn-sm">Cập nhật</button>
      </form>
    </div>
    <?php endforeach; ?>
    <?php if (!$list): ?><div class="card empty">Chưa có hồ sơ phù hợp.</div><?php endif; ?>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
