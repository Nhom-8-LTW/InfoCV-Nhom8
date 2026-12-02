<?php
require '../includes/core.php';
require_role('ung_vien');
$list = rows(SQL_VIEC . ' JOIN viec_lam_da_luu l ON l.ma_viec_lam=v.ma_viec_lam WHERE l.ma_ung_vien=? ORDER BY l.ngay_luu DESC', [user()['hs']['ma_ung_vien']]);
$saved = saved_ids();
$title = 'Việc đã lưu';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <h1 style="font-size:22px">Việc làm đã lưu (<?= count($list) ?>)</h1>
    <div class="job-list"><?php foreach ($list as $j) include ROOT_DIR . '/includes/job-card.php'; ?></div>
    <?php if (!$list): ?><div class="card empty">Bạn chưa lưu việc làm nào. Bấm ♡ trên tin tuyển dụng để lưu.</div><?php endif; ?>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
