<?php
// FR13 – Công ty đang theo dõi
require '../includes/core.php';
require_role('ung_vien');
$list = rows('SELECT n.*, t.ngay_theo_doi, (SELECT COUNT(*) FROM viec_lam v WHERE v.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung AND v.trang_thai="dang_tuyen") so_viec
  FROM theo_doi_cong_ty t JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=t.ma_nha_tuyen_dung WHERE t.ma_ung_vien=? ORDER BY t.ngay_theo_doi DESC', [user()['hs']['ma_ung_vien']]);
$title = 'Công ty theo dõi';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <h1 style="font-size:22px">Công ty đang theo dõi (<?= count($list) ?>)</h1>
    <div class="company-grid" style="grid-template-columns:repeat(3,1fr)">
    <?php foreach ($list as $c): ?>
      <a class="company-card" href="<?= url('cong-ty-chi-tiet.php?id=' . $c['ma_nha_tuyen_dung']) ?>"><div class="cover"><?= bia_cty($c) ?></div>
        <div class="info"><?= logo_cty($c) ?><h3><?= e($c['ten_cong_ty']) ?></h3><div class="small"><b style="color:var(--accent)"><?= $c['so_viec'] ?></b> việc đang tuyển</div></div></a>
    <?php endforeach; ?>
    </div>
    <?php if (!$list): ?><div class="card empty">Bạn chưa theo dõi công ty nào. <a href="<?= url('cong-ty.php') ?>">Khám phá công ty ›</a></div><?php endif; ?>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
