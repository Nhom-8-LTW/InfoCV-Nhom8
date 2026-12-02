<?php
// Thông báo của người dùng (mọi vai trò)
require 'includes/core.php';
require_login();
$uid = user()['ma_dang_nhap'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') { check_csrf(); q('UPDATE thong_bao SET da_doc=1 WHERE ma_dang_nhap=?', [$uid]); redirect('thong-bao.php'); }
if (ctype_digit(get('doc'))) {
    $tb = row('SELECT * FROM thong_bao WHERE ma_thong_bao=? AND ma_dang_nhap=?', [(int)get('doc'), $uid]);
    if ($tb) { q('UPDATE thong_bao SET da_doc=1 WHERE ma_thong_bao=?', [$tb['ma_thong_bao']]); redirect($tb['lien_ket'] ?: 'thong-bao.php'); }
}
$list = rows('SELECT * FROM thong_bao WHERE ma_dang_nhap=? ORDER BY ngay_tao DESC LIMIT 100', [$uid]);
$title = 'Thông báo';
require 'includes/header.php';
?>
<div class="container section" style="max-width:800px">
  <div class="card">
    <div class="toolbar"><h1 style="margin:0;font-size:24px">Thông báo</h1>
      <form method="post"><?= csrf_field() ?><button class="btn btn-ghost btn-sm">Đánh dấu tất cả đã đọc</button></form></div>
    <?php foreach ($list as $t): ?>
      <a class="notice-item<?= $t['da_doc'] ? '' : ' unread' ?>" href="?doc=<?= $t['ma_thong_bao'] ?>" style="color:inherit"><span style="flex:1"><?= e($t['noi_dung']) ?></span><span class="small muted"><?= truoc($t['ngay_tao']) ?></span></a>
    <?php endforeach; ?>
    <?php if (!$list): ?><div class="empty">Bạn chưa có thông báo nào.</div><?php endif; ?>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
