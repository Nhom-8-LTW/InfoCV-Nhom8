<?php
// FR10 – Lịch sử & trạng thái ứng tuyển
require '../includes/core.php';
require_role('ung_vien');
$list = rows('SELECT d.*, v.tieu_de, v.ma_nha_tuyen_dung, n.ten_cong_ty, n.logo, c.tieu_de cv_ten FROM don_ung_tuyen d
  JOIN viec_lam v ON v.ma_viec_lam=d.ma_viec_lam JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung JOIN cv c ON c.ma_cv=d.ma_cv
  WHERE d.ma_ung_vien=? ORDER BY d.ngay_nop DESC', [user()['hs']['ma_ung_vien']]);
$title = 'Việc đã ứng tuyển';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div class="card table-wrap">
    <h1 style="font-size:22px">Việc làm đã ứng tuyển (<?= count($list) ?>)</h1>
    <table class="table"><thead><tr><th>Vị trí</th><th>CV đã nộp</th><th>Ngày nộp</th><th>Trạng thái</th></tr></thead><tbody>
    <?php foreach ($list as $d): ?>
      <tr><td><div style="display:flex;gap:10px;align-items:center"><?= logo_cty($d, 'logo-sm') ?><div><a href="<?= url('viec-lam-chi-tiet.php?id=' . $d['ma_viec_lam']) ?>"><b><?= e($d['tieu_de']) ?></b></a><div class="small muted"><?= e($d['ten_cong_ty']) ?></div></div></div></td>
        <td><a href="<?= url('tai-cv.php?id=' . $d['ma_cv']) ?>" target="_blank">📄 <?= e($d['cv_ten']) ?></a></td>
        <td><?= ngay($d['ngay_nop']) ?></td><td><?= badge_don($d['trang_thai']) ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="4" class="empty">Bạn chưa ứng tuyển việc nào. <a href="<?= url('viec-lam.php') ?>">Tìm việc ngay ›</a></td></tr><?php endif; ?>
    </tbody></table>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
