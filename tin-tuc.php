<?php
// FR07 – Tin tức – cẩm nang
require 'includes/core.php';
// 2 nhóm: Cẩm nang (mặc định, mục "Cẩm nang" trên menu) và Tin tức (thị trường, tuyển dụng, ngành nghề)
$cm = isset(CHUYEN_MUC[get('cm')]) ? get('cm') : '';
$nhom = $cm ? (in_array($cm, NHOM_TIN['tin_tuc'][1]) ? 'tin_tuc' : 'cam_nang') : (get('nhom') === 'tin_tuc' ? 'tin_tuc' : 'cam_nang');
$title = $nhom === 'tin_tuc' ? 'Tin tức' : 'Cẩm nang nghề nghiệp';
$w = 'trang_thai="dang"'; $p = [];
if ($cm) { $w .= ' AND chuyen_muc=?'; $p[] = $cm; }
else $w .= ' AND chuyen_muc IN ("' . implode('","', NHOM_TIN[$nhom][1]) . '")';
if (get('q') !== '') { $w .= ' AND (tieu_de LIKE ? OR noi_dung LIKE ?)'; array_push($p, '%' . get('q') . '%', '%' . get('q') . '%'); }
$total = (int)val("SELECT COUNT(*) FROM tin_tuc WHERE $w", $p);
$per = 9; $page = trang_hien_tai($total, $per);
$list = rows("SELECT * FROM tin_tuc WHERE $w ORDER BY ngay_dang DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
require 'includes/header.php';
?>
<div class="container section">
  <div class="toolbar"><h1 style="margin:0"><?= e($title) ?></h1>
    <form role="search" style="display:flex;gap:8px"><input type="hidden" name="nhom" value="<?= $nhom ?>"><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Tìm bài viết…" aria-label="Tìm bài viết"><button class="btn btn-primary">Tìm</button></form></div>
  <div class="tabs">
    <?php foreach (NHOM_TIN as $nk => [$nl, $ds]): ?><a href="?nhom=<?= $nk ?>"<?= !$cm && $nhom === $nk ? ' class="active"' : '' ?>><b><?= $nk === 'tin_tuc' ? '📰' : '📘' ?> <?= $nl ?></b></a><?php endforeach; ?>
    <span class="tab-sep" aria-hidden="true"></span>
    <?php foreach (NHOM_TIN[$nhom][1] as $k): ?><a href="?cm=<?= $k ?>"<?= $cm === $k ? ' class="active"' : '' ?>><?= e(CHUYEN_MUC[$k]) ?></a><?php endforeach; ?>
  </div>
  <div class="news-grid">
    <?php foreach ($list as $t): ?>
    <a class="news-card" href="<?= url('tin-tuc-chi-tiet.php?id=' . $t['ma_tin_tuc']) ?>">
      <div class="thumb"><?= anh_tin($t) ?></div>
      <div class="body"><span class="chip"><?= e(CHUYEN_MUC[$t['chuyen_muc']]) ?></span><h3><?= e($t['tieu_de']) ?></h3><p class="muted small"><?= e($t['tom_tat']) ?></p><span class="small muted"><?= ngay($t['ngay_dang']) ?> · 👁 <?= $t['luot_xem'] ?></span></div>
    </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$list): ?><div class="card empty">Chưa có bài viết.</div><?php endif; ?>
  <?= paginate($total, $per, $page) ?>
</div>
<?php require 'includes/footer.php'; ?>
