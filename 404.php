<?php
// Trang báo lỗi 404 cho mọi đường dẫn không tồn tại (khai báo ở .htaccess: ErrorDocument 404)
require 'includes/core.php';
http_response_code(404);
$title = 'Không tìm thấy trang';
require 'includes/header.php';
?>
<div class="container section"><div class="card empty">
  <?= anh('404.svg', 'MINH HOẠ 404 (SVG)', '', 'Không tìm thấy trang') ?>
  <h1>Không tìm thấy trang</h1>
  <p>Đường dẫn có thể đã bị đổi hoặc không còn tồn tại.</p>
  <a class="btn btn-primary" href="<?= url('index.php') ?>">Về trang chủ</a>
  <a class="btn btn-outline" href="<?= url('viec-lam.php') ?>">Tìm việc làm</a>
</div></div>
<?php require 'includes/footer.php'; ?>
