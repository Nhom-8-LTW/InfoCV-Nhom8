<?php
// Dùng: $title = '...'; $desc = '...'; require 'includes/header.php';
$u = user();
$so_tb = $u ? (int)val('SELECT COUNT(*) FROM thong_bao WHERE ma_dang_nhap=? AND da_doc=0', [$u['ma_dang_nhap']]) : 0;
// 6 thông báo mới nhất hiện trong khung xổ xuống của chuông (bấm "Xem tất cả" mới sang trang thong-bao.php)
$tb_moi = $u ? rows('SELECT * FROM thong_bao WHERE ma_dang_nhap=? ORDER BY da_doc, ngay_tao DESC LIMIT 6', [$u['ma_dang_nhap']]) : [];
$cur = basename($_SERVER['SCRIPT_NAME']);
$dir = basename(dirname($_SERVER['SCRIPT_NAME']));
function nav_active($files) { global $cur, $dir; return in_array($cur, (array)$files) && !in_array($dir, ['admin', 'nha-tuyen-dung', 'ung-vien']) ? ' class="active"' : ''; }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e(($title ?? 'Tìm việc làm nhanh') . ' | ' . SITE_NAME) ?></title>
<meta name="description" content="<?= e($desc ?? 'InfoCV – cổng thông tin việc làm: tìm việc nhanh, ứng tuyển dễ dàng, miễn phí cho sinh viên và người mới ra trường.') ?>">
<link rel="icon" type="image/svg+xml" href="<?= url('assets/img/favicon.svg') ?>">
<link rel="icon" type="image/png" sizes="32x32" href="<?= url('assets/img/favicon.png') ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@700;800&family=Roboto:wght@400;500;600;700&display=swap&subset=vietnamese" rel="stylesheet">
<?php // ?v=... đổi mỗi khi file CSS/JS thay đổi => trình duyệt luôn tải bản mới, không dùng bản cũ trong bộ nhớ đệm ?>
<script>document.documentElement.classList.add('js');window.INFOCV_BASE = <?= json_encode(BASE_URL) ?>;</script>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= filemtime(ROOT_DIR . '/assets/css/style.css') ?>">
</head>
<body>
<a class="skip" href="#main">Bỏ qua đến nội dung</a>
<header class="site-header">
  <div class="container header-row">
    <a class="brand" href="<?= url('index.php') ?>" aria-label="InfoCV Career Platform – Trang chủ">
      <?= logo_svg('toi', 50) ?>
    </a>
    <button class="menu-toggle" aria-label="Mở menu" aria-expanded="false" data-toggle="#mainnav">☰</button>
    <?php $co_tim_lon = in_array($cur, ['index.php', 'viec-lam.php']) && !in_array($dir, ['admin', 'nha-tuyen-dung', 'ung-vien']); ?>
    <nav id="mainnav" class="main-nav<?= $co_tim_lon ? ' no-search' : '' ?>" aria-label="Menu chính">
      <?php if (!$co_tim_lon): /* trang chủ & trang Việc làm đã có ô tìm kiếm lớn => không lặp lại */ ?>
      <form class="hdr-search" action="<?= url('viec-lam.php') ?>" role="search">
        <input type="search" name="q" placeholder="Tìm việc làm…" aria-label="Tìm việc làm">
        <button aria-label="Tìm">🔍</button>
      </form>
      <?php endif; ?>
      <div class="nav-links">
        <a href="<?= url('index.php') ?>"<?= nav_active('index.php') ?>>Trang chủ</a>
        <a href="<?= url('viec-lam.php') ?>"<?= nav_active(['viec-lam.php', 'viec-lam-chi-tiet.php']) ?>>Việc làm</a>
        <a href="<?= url('mau-cv.php') ?>"<?= nav_active(['mau-cv.php', 'tao-cv.php']) ?>>Mẫu CV</a>
        <a href="<?= url('tin-tuc.php') ?>"<?= nav_active(['tin-tuc.php', 'tin-tuc-chi-tiet.php']) ?>>Cẩm nang</a>
      </div>
      <span class="nav-sep" aria-hidden="true"></span>
      <?php // NTD đã đăng nhập => bảng điều khiển; khách => trang giới thiệu dành cho NTD ?>
      <a class="nav-ntd<?= ($cur === 'trang.php' && get('p') === 'nha-tuyen-dung') || $dir === 'nha-tuyen-dung' ? ' active' : '' ?>" href="<?= url(is_role('nha_tuyen_dung') ? 'nha-tuyen-dung/index.php' : 'trang.php?p=nha-tuyen-dung') ?>">🏢 Nhà tuyển dụng</a>
      <div class="nav-auth">
      <?php if (!$u): ?>
        <a class="btn btn-outline-light" href="<?= url('dang-nhap.php') ?>">Đăng nhập</a>
        <a class="btn btn-accent" href="<?= url('dang-ky.php') ?>">Đăng ký</a>
      <?php else: ?>
        <div class="dropdown bell-wrap">
          <button type="button" class="bell" data-toggle="#bellmenu" aria-expanded="false" aria-haspopup="true" aria-label="Thông báo<?= $so_tb ? " ($so_tb chưa đọc)" : '' ?>">🔔<?php if ($so_tb): ?><span class="count"><?= $so_tb > 99 ? '99+' : $so_tb ?></span><?php endif; ?></button>
          <div class="dropdown-menu bell-menu" id="bellmenu">
            <div class="bm-head">
              <b>Thông báo</b>
              <?php if ($so_tb): ?><form method="post" action="<?= url('thong-bao.php') ?>"><?= csrf_field() ?><button class="bm-read">Đánh dấu đã đọc</button></form><?php endif; ?>
            </div>
            <div class="bm-sum"><span class="bm-ico" aria-hidden="true">🔔</span><span><?= $so_tb ? "Bạn có <b>$so_tb</b> thông báo chưa đọc." : 'Bạn đã đọc hết thông báo.' ?></span></div>
            <?php if ($tb_moi): ?>
              <div class="bm-label">Mới nhất</div>
              <div class="bm-list">
              <?php foreach ($tb_moi as $t): ?>
                <a class="bm-item<?= $t['da_doc'] ? '' : ' unread' ?>" href="<?= url('thong-bao.php?doc=' . $t['ma_thong_bao']) ?>">
                  <span class="bm-dot" aria-hidden="true"></span>
                  <span class="bm-text"><?= e($t['noi_dung']) ?><small><?= truoc($t['ngay_tao']) ?></small></span>
                </a>
              <?php endforeach; ?>
              </div>
            <?php else: ?>
              <div class="bm-empty"><span aria-hidden="true">🔕</span><b>Chưa có thông báo</b><small>Thông báo về hồ sơ, tin đăng và đánh giá sẽ hiện ở đây.</small></div>
            <?php endif; ?>
            <a class="bm-all" href="<?= url('thong-bao.php') ?>">Xem tất cả thông báo →</a>
          </div>
        </div>
        <div class="dropdown">
          <button class="user-btn" data-toggle="#usermenu" aria-expanded="false"><?= e(display_name($u)) ?> ▾</button>
          <div class="dropdown-menu" id="usermenu">
          <?php if ($u['vai_tro'] === 'ung_vien'): ?>
            <a href="<?= url('ung-vien/ho-so.php') ?>">Hồ sơ của tôi</a>
            <a href="<?= url('ung-vien/cv.php') ?>">Quản lý CV</a>
            <a href="<?= url('ung-vien/ung-tuyen.php') ?>">Việc đã ứng tuyển</a>
            <a href="<?= url('ung-vien/da-luu.php') ?>">Việc đã lưu</a>
          <?php elseif ($u['vai_tro'] === 'nha_tuyen_dung'): ?>
            <a href="<?= url('nha-tuyen-dung/index.php') ?>">Bảng điều khiển</a>
            <a href="<?= url('nha-tuyen-dung/tin-dang.php') ?>">Quản lý tin đăng</a>
            <a href="<?= url('nha-tuyen-dung/ho-so-ung-tuyen.php') ?>">Hồ sơ ứng tuyển</a>
            <a href="<?= url('nha-tuyen-dung/cong-ty.php') ?>">Hồ sơ công ty</a>
          <?php else: ?>
            <a href="<?= url('admin/index.php') ?>">Trang quản trị</a>
          <?php endif; ?>
            <a href="<?= url('doi-mat-khau.php') ?>">Đổi mật khẩu</a>
            <form method="post" action="<?= url('dang-xuat.php') ?>"><?= csrf_field() ?><button>Đăng xuất</button></form>
          </div>
        </div>
      <?php endif; ?>
      </div>
    </nav>
  </div>
</header>
<main id="main">
<?php if (!empty($_SESSION['flash'])): ?>
<!-- Thông báo sau thao tác: khung nổi cố định trên màn hình => thấy ngay tại chỗ đang đứng, không phải cuộn lên đầu trang -->
<div class="toast-stack" aria-live="polite">
<?php foreach ($_SESSION['flash'] as [$t, $m]): ?>
  <div class="toast toast-<?= e($t) ?>" role="<?= $t === 'error' ? 'alert' : 'status' ?>"<?= str_contains($m, '<a ') ? ' data-sticky' : '' ?>>
    <span class="toast-ico" aria-hidden="true"><?= ['success' => '✔', 'error' => '✖', 'warn' => '⚠', 'info' => 'ℹ'][$t] ?? '' ?></span>
    <div class="toast-msg"><?= $m ?></div>
    <button type="button" class="toast-x" aria-label="Đóng thông báo">✕</button>
  </div>
<?php endforeach; ?>
</div>
<?php endif; unset($_SESSION['flash']); ?>
