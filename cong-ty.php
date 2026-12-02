<?php
// Danh sách công ty
require 'includes/core.php';
$title = 'Danh sách công ty';
$kw = get('q');
$p = []; $w = 'd.trang_thai="hoat_dong"';
if ($kw !== '') { $w .= ' AND n.ten_cong_ty LIKE ?'; $p[] = "%$kw%"; }
$total = (int)val("SELECT COUNT(*) FROM nha_tuyen_dung n JOIN dang_nhap d ON d.ma_dang_nhap=n.ma_dang_nhap WHERE $w", $p);
$per = 12; $page = trang_hien_tai($total, $per);
$list = rows("SELECT n.*, (SELECT COUNT(*) FROM viec_lam v WHERE v.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung AND v.trang_thai='dang_tuyen') so_viec,
  (SELECT ROUND(AVG(so_sao),1) FROM danh_gia g WHERE g.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung AND g.trang_thai='hien') sao
  FROM nha_tuyen_dung n JOIN dang_nhap d ON d.ma_dang_nhap=n.ma_dang_nhap WHERE $w ORDER BY so_viec DESC, n.ten_cong_ty LIMIT $per OFFSET " . (($page - 1) * $per), $p);
require 'includes/header.php';
?>
<div class="search-strip"><div class="container">
  <form class="search-box" style="grid-template-columns:1fr auto" role="search">
    <input type="search" name="q" value="<?= e($kw) ?>" placeholder="Nhập tên công ty…" aria-label="Tên công ty"><button class="btn btn-accent">🔍 Tìm công ty</button>
  </form>
</div></div>
<div class="container section">
  <h1 style="font-size:24px">Khám phá <?= $total ?> công ty nổi bật</h1>
  <div class="company-grid">
  <?php foreach ($list as $c): ?>
    <a class="company-card" href="<?= url('cong-ty-chi-tiet.php?id=' . $c['ma_nha_tuyen_dung']) ?>">
      <div class="cover"><?= bia_cty($c) ?></div>
      <div class="info"><?= logo_cty($c) ?><h3><?= e($c['ten_cong_ty']) ?></h3>
        <div class="muted small"><?= e($c['linh_vuc']) ?></div>
        <div class="small" style="margin-top:8px"><?= $c['sao'] ? '<span class="stars">★</span> ' . $c['sao'] . ' · ' : '' ?><b style="color:var(--accent)"><?= $c['so_viec'] ?></b> việc đang tuyển</div></div>
    </a>
  <?php endforeach; ?>
  </div>
  <?php if (!$list): ?><div class="card empty">Không tìm thấy công ty.</div><?php endif; ?>
  <?= paginate($total, $per, $page) ?>
</div>
<?php require 'includes/footer.php'; ?>
