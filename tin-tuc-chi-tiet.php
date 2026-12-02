<?php
require 'includes/core.php';
$id = (int)get('id');
$t = row('SELECT * FROM tin_tuc WHERE ma_tin_tuc=? AND (trang_thai="dang" OR ?)', [$id, is_role('quan_tri') ? 1 : 0]);
if (!$t) redirect('tin-tuc.php');
if (empty($_SESSION['doc'][$id])) { q('UPDATE tin_tuc SET luot_xem=luot_xem+1 WHERE ma_tin_tuc=?', [$id]); $_SESSION['doc'][$id] = 1; }
$bl = rows('SELECT b.*, COALESCE(uv.ho_ten, n.ten_cong_ty, q.ho_ten) ten FROM binh_luan b JOIN dang_nhap d ON d.ma_dang_nhap=b.ma_dang_nhap
  LEFT JOIN ung_vien uv ON uv.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN quan_tri_vien q ON q.ma_dang_nhap=d.ma_dang_nhap
  WHERE b.ma_tin_tuc=? AND b.trang_thai="hien" ORDER BY b.ngay_tao DESC', [$id]);
$khac = rows('SELECT * FROM tin_tuc WHERE trang_thai="dang" AND ma_tin_tuc<>? ORDER BY ngay_dang DESC LIMIT 4', [$id]);
$title = $t['tieu_de']; $desc = $t['tom_tat'];
require 'includes/header.php';
?>
<div class="container section">
  <div class="layout-main-side">
    <div>
    <article class="card prose">
      <p class="small muted"><a href="<?= url('tin-tuc.php') ?>">Cẩm nang</a> › <a href="<?= url('tin-tuc.php?cm=' . $t['chuyen_muc']) ?>"><?= e(CHUYEN_MUC[$t['chuyen_muc']]) ?></a></p>
      <h1><?= e($t['tieu_de']) ?></h1>
      <p class="muted small"><?= ngay($t['ngay_dang']) ?> · 👁 <?= $t['luot_xem'] ?> lượt xem</p>
      <?php if ($t['tom_tat']): ?><p><b><?= e($t['tom_tat']) ?></b></p><?php endif; ?>
      <!-- [HÌNH] ẢNH BÀI VIẾT: rộng 800px, có alt -->
      <?= anh_tin($t, 'article-img') ?>
      <div style="margin-top:16px"><p><?= nl2p($t['noi_dung']) ?></p></div>
    </article>
  <div class="card">
    <h2>Bình luận (<?= count($bl) ?>)</h2>
    <?php if (user()): ?>
      <form method="post" action="<?= url('binh-luan.php') ?>"><?= csrf_field() ?><input type="hidden" name="ma_tin_tuc" value="<?= $id ?>">
        <textarea name="noi_dung" required maxlength="1000" placeholder="Viết bình luận…" style="min-height:70px"></textarea>
        <button class="btn btn-primary btn-sm" style="margin-top:8px">Gửi bình luận</button></form>
    <?php else: ?><p class="muted"><a href="<?= url('dang-nhap.php') ?>">Đăng nhập</a> để bình luận.</p><?php endif; ?>
    <?php foreach ($bl as $b): ?><div class="comment" id="bl-<?= $b['ma_binh_luan'] ?>"><b><?= e($b['ten']) ?></b> <span class="muted small">· <?= truoc($b['ngay_tao']) ?></span><div><?= nl2p($b['noi_dung']) ?></div></div><?php endforeach; ?>
  </div>
    </div>
    <aside class="card"><h3>Bài viết khác</h3>
      <?php foreach ($khac as $k): ?><p><a href="<?= url('tin-tuc-chi-tiet.php?id=' . $k['ma_tin_tuc']) ?>"><?= e($k['tieu_de']) ?></a><br><span class="small muted"><?= ngay($k['ngay_dang']) ?></span></p><?php endforeach; ?>
    </aside>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
