<?php
// Thẻ việc làm dùng chung. Cần biến: $j (1 dòng SQL_VIEC), $saved (mảng id đã lưu)
// Khách chưa đăng nhập: bấm Lưu / Ứng tuyển => chuyển tới trang đăng nhập, xong quay lại đúng tin.
$__hot = !empty($j['noi_bat_den']) && $j['noi_bat_den'] >= date('Y-m-d');
$__link = url('viec-lam-chi-tiet.php?id=' . $j['ma_viec_lam']);
$__login = url('dang-nhap.php?next=' . urlencode($__link . '#ung-tuyen'));
?>
<article class="job-card<?= $__hot ? ' is-hot' : '' ?>">
  <a href="<?= url('cong-ty-chi-tiet.php?id=' . $j['ma_nha_tuyen_dung']) ?>" class="job-logo"><?= logo_cty($j) ?></a>
  <div class="job-body">
    <h3><a href="<?= $__link ?>"><?= e($j['tieu_de']) ?></a></h3>
    <div class="job-company"><?= e($j['ten_cong_ty']) ?><?= $j['da_xac_minh'] ? ' <span class="verified" title="Đã xác minh">✔</span>' : '' ?></div>
    <div class="job-tags">
      <span class="tag tag-salary"><?= e(luong($j['luong_toi_thieu'], $j['luong_toi_da'])) ?></span>
      <span class="tag">📍 <?= e($j['ten_dia_diem']) ?></span>
      <span class="tag"><?= e(KINH_NGHIEM[$j['kinh_nghiem']]) ?></span>
      <span class="tag tag-muted"><?= e(truoc($j['ngay_dang'])) ?></span>
    </div>
  </div>
  <div class="job-actions">
    <?php if ($__hot): ?><span class="hot">HOT</span><?php endif; ?>
    <?php if (!user()): ?>
      <a class="btn-icon" href="<?= $__login ?>" aria-label="Đăng nhập để lưu việc làm" title="Đăng nhập để lưu việc làm">♡</a>
      <a class="btn btn-accent btn-sm" href="<?= $__login ?>" title="Đăng nhập để ứng tuyển">Ứng tuyển</a>
    <?php elseif (is_role('ung_vien')): ?>
      <form method="post" action="<?= url('ung-vien/luu-viec.php') ?>">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $j['ma_viec_lam'] ?>">
        <?php $da = in_array((int)$j['ma_viec_lam'], $saved ?? []); ?>
        <button class="btn-icon<?= $da ? ' saved' : '' ?>" aria-label="<?= $da ? 'Bỏ lưu' : 'Lưu việc làm' ?>" title="<?= $da ? 'Bỏ lưu' : 'Lưu việc làm' ?>"><?= $da ? '♥' : '♡' ?></button>
      </form>
      <a class="btn btn-accent btn-sm" href="<?= $__link ?>#ung-tuyen">Ứng tuyển</a>
    <?php else: /* NTD / quản trị: chỉ xem */ ?>
      <a class="btn btn-outline btn-sm" href="<?= $__link ?>">Xem chi tiết</a>
    <?php endif; ?>
  </div>
</article>
