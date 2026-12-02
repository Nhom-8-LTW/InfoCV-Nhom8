<?php
// Ứng viên: xem lại các đánh giá công ty và bình luận / câu hỏi mình đã viết (kèm phản hồi của công ty)
require '../includes/core.php';
require_role('ung_vien');
$me = user();
$uv = $me['hs']['ma_ung_vien'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('loai') === 'danh_gia') {
        q('DELETE FROM danh_gia WHERE ma_danh_gia=? AND ma_ung_vien=?', [(int)post('id'), $uv]);
        flash('success', 'Đã xoá đánh giá.');
    } else {
        // Xoá câu hỏi thì các câu trả lời bên dưới cũng bị xoá (ON DELETE CASCADE)
        q('DELETE FROM binh_luan WHERE ma_binh_luan=? AND ma_dang_nhap=?', [(int)post('id'), $me['ma_dang_nhap']]);
        flash('success', 'Đã xoá bình luận.');
    }
    redirect('ung-vien/danh-gia-binh-luan.php' . (post('loai') === 'danh_gia' ? '' : '?tab=binh_luan'));
}

$tab = get('tab') === 'binh_luan' ? 'binh_luan' : 'danh_gia';
$dg = rows('SELECT g.*, n.ten_cong_ty, n.logo, n.ma_nha_tuyen_dung FROM danh_gia g JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=g.ma_nha_tuyen_dung WHERE g.ma_ung_vien=? ORDER BY g.ngay_danh_gia DESC', [$uv]);
$bl = rows('SELECT b.*, COALESCE(v.tieu_de, t.tieu_de) doi_tuong, n.ten_cong_ty, n.logo, n.ma_dang_nhap ntd_login,
    cha.noi_dung cha_nd,
    (SELECT COUNT(*) FROM binh_luan r WHERE r.ma_binh_luan_cha=b.ma_binh_luan AND r.trang_thai="hien") so_tl,
    (SELECT r.noi_dung FROM binh_luan r WHERE r.ma_binh_luan_cha=b.ma_binh_luan AND r.ma_dang_nhap=n.ma_dang_nhap AND r.trang_thai="hien" ORDER BY r.ngay_tao DESC LIMIT 1) ntd_tl,
    (SELECT r.ngay_tao FROM binh_luan r WHERE r.ma_binh_luan_cha=b.ma_binh_luan AND r.ma_dang_nhap=n.ma_dang_nhap AND r.trang_thai="hien" ORDER BY r.ngay_tao DESC LIMIT 1) ntd_tl_luc
  FROM binh_luan b LEFT JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam LEFT JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung
  LEFT JOIN tin_tuc t ON t.ma_tin_tuc=b.ma_tin_tuc LEFT JOIN binh_luan cha ON cha.ma_binh_luan=b.ma_binh_luan_cha
  WHERE b.ma_dang_nhap=? ORDER BY b.ngay_tao DESC', [$me['ma_dang_nhap']]);
$title = 'Đánh giá & bình luận của tôi';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="card">
      <h1 style="font-size:22px">💬 Đánh giá & bình luận của tôi</h1>
      <p class="small muted">Những đánh giá công ty và câu hỏi / bình luận bạn đã viết, kèm phản hồi của nhà tuyển dụng.</p>
      <div class="tabs">
        <a href="?tab=danh_gia"<?= $tab === 'danh_gia' ? ' class="active"' : '' ?>>⭐ Đánh giá công ty <span class="qa-count"><?= count($dg) ?></span></a>
        <a href="?tab=binh_luan"<?= $tab === 'binh_luan' ? ' class="active"' : '' ?>>💬 Bình luận & hỏi đáp <span class="qa-count"><?= count($bl) ?></span></a>
      </div>

      <?php if ($tab === 'danh_gia'): ?>
        <?php if (!$dg): ?><div class="empty">Bạn chưa đánh giá công ty nào. Sau khi ứng tuyển, bạn có thể đánh giá công ty ở trang của công ty đó.</div><?php endif; ?>
        <?php foreach ($dg as $g): ?>
        <div class="qa-item">
          <div class="qa-row"><?= logo_cty($g, 'logo-sm') ?><div class="qa-body">
            <div class="qa-meta"><a href="<?= url('cong-ty-chi-tiet.php?id=' . $g['ma_nha_tuyen_dung']) ?>"><b><?= e($g['ten_cong_ty']) ?></b></a>
              <span class="stars"><?= str_repeat('★', $g['so_sao']) ?></span><span style="color:#CBD2D9"><?= str_repeat('★', 5 - $g['so_sao']) ?></span>
              <span class="muted small">· <?= truoc($g['ngay_danh_gia']) ?></span>
              <?= $g['trang_thai'] === 'an' ? '<span class="qa-tag">Bị ẩn do vi phạm quy định</span>' : ($g['phan_hoi'] ? '<span class="qa-tag ok">✔ Công ty đã phản hồi</span>' : '') ?></div>
            <div><?= nl2p($g['nhan_xet'] ?? '') ?></div>
          </div>
            <form method="post" class="qa-actions"><?= csrf_field() ?><input type="hidden" name="loai" value="danh_gia"><input type="hidden" name="id" value="<?= $g['ma_danh_gia'] ?>">
              <a class="btn btn-ghost btn-sm" href="<?= url('cong-ty-chi-tiet.php?id=' . $g['ma_nha_tuyen_dung']) ?>#danh-gia">✎ Sửa</a>
              <button class="btn btn-ghost btn-sm danger" data-confirm="Xoá đánh giá về <?= e($g['ten_cong_ty']) ?>?">🗑</button></form>
          </div>
          <?php if ($g['phan_hoi']): ?>
          <div class="qa-reply from-ntd"><?= logo_cty($g, 'logo-xs') ?><div class="qa-body"><div class="qa-meta"><b><?= e($g['ten_cong_ty']) ?></b><span class="qa-tag ntd">Phản hồi của công ty</span><span class="muted small">· <?= truoc($g['ngay_phan_hoi']) ?></span></div><div><?= nl2p($g['phan_hoi']) ?></div></div></div>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>

      <?php else: ?>
        <?php if (!$bl): ?><div class="empty">Bạn chưa có bình luận nào. Hãy đặt câu hỏi cho nhà tuyển dụng ở phần Hỏi đáp của tin tuyển dụng.</div><?php endif; ?>
        <?php foreach ($bl as $b): $link = $b['ma_viec_lam'] ? 'viec-lam-chi-tiet.php?id=' . $b['ma_viec_lam'] . '#bl-' . ($b['ma_binh_luan_cha'] ?: $b['ma_binh_luan']) : 'tin-tuc-chi-tiet.php?id=' . $b['ma_tin_tuc'] . '#bl-' . $b['ma_binh_luan']; ?>
        <div class="qa-item">
          <div class="qa-job"><?= $b['ma_viec_lam'] ? '📌 Tin tuyển dụng' : '📰 Bài viết' ?>: <a href="<?= url($link) ?>"><b><?= e($b['doi_tuong']) ?></b></a><?= $b['ten_cong_ty'] ? ' <span class="muted small">· ' . e($b['ten_cong_ty']) . '</span>' : '' ?></div>
          <div class="qa-row"><?= avatar($me['hs']['anh_dai_dien'] ?? null, $me['hs']['ho_ten'], 36) ?><div class="qa-body">
            <div class="qa-meta"><b><?= $b['ma_binh_luan_cha'] ? '↩ Bạn hỏi thêm' : ($b['ma_viec_lam'] ? 'Câu hỏi của bạn' : 'Bình luận của bạn') ?></b><span class="muted small">· <?= truoc($b['ngay_tao']) ?></span>
              <?= $b['trang_thai'] === 'an' ? '<span class="qa-tag">Bị ẩn do vi phạm quy định</span>' : ($b['ntd_tl'] ? '<span class="qa-tag ok">✔ Đã được trả lời</span>' : ($b['ma_viec_lam'] && !$b['ma_binh_luan_cha'] ? '<span class="qa-tag wait">Chờ nhà tuyển dụng trả lời</span>' : '')) ?></div>
            <div><?= nl2p($b['noi_dung']) ?></div>
          </div>
            <form method="post" class="qa-actions"><?= csrf_field() ?><input type="hidden" name="loai" value="binh_luan"><input type="hidden" name="id" value="<?= $b['ma_binh_luan'] ?>">
              <a class="btn btn-ghost btn-sm" href="<?= url($link) ?>">↗ Xem</a>
              <button class="btn btn-ghost btn-sm danger" data-confirm="Xoá bình luận này?">🗑</button></form>
          </div>
          <?php if ($b['ntd_tl']): ?>
          <div class="qa-reply from-ntd"><?= logo_cty($b, 'logo-xs') ?><div class="qa-body"><div class="qa-meta"><b><?= e($b['ten_cong_ty']) ?></b><span class="qa-tag ntd">Nhà tuyển dụng</span><span class="muted small">· <?= truoc($b['ntd_tl_luc']) ?></span></div><div><?= nl2p($b['ntd_tl']) ?></div></div></div>
          <?php elseif ($b['so_tl']): ?><div class="small muted" style="margin-left:46px;margin-top:6px"><?= $b['so_tl'] ?> câu trả lời</div><?php endif; ?>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
