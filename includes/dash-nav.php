<?php
// Menu bên trái cho khu vực ứng viên / nhà tuyển dụng / quản trị
$__menus = [
  'ung_vien' => [
    'ung-vien/ho-so.php' => '👤 Hồ sơ của tôi', 'ung-vien/cv.php' => '📄 Quản lý CV', 'ung-vien/ung-tuyen.php' => '✈ Việc đã ứng tuyển',
    'ung-vien/da-luu.php' => '♥ Việc đã lưu', 'ung-vien/theo-doi.php' => '🏢 Công ty theo dõi', 'ung-vien/danh-gia-binh-luan.php' => '💬 Đánh giá & bình luận', 'doi-mat-khau.php' => '🔑 Đổi mật khẩu'],
  'nha_tuyen_dung' => [
    'nha-tuyen-dung/index.php' => '📊 Bảng điều khiển', 'nha-tuyen-dung/tin-dang-form.php' => '➕ Đăng tin mới', 'nha-tuyen-dung/tin-dang.php' => '📋 Quản lý tin đăng',
    'nha-tuyen-dung/ho-so-ung-tuyen.php' => '👥 Hồ sơ ứng tuyển', 'nha-tuyen-dung/hoi-dap.php' => '💬 Trả lời bình luận', 'nha-tuyen-dung/danh-gia.php' => '⭐ Đánh giá công ty', 'nha-tuyen-dung/cong-ty.php' => '🏢 Hồ sơ công ty', 'doi-mat-khau.php' => '🔑 Đổi mật khẩu'],
  'quan_tri' => [
    'admin/index.php' => '📊 Thống kê', 'admin/duyet-tin.php' => '✅ Duyệt tin tuyển dụng', 'admin/nguoi-dung.php' => '👥 Người dùng', 'admin/danh-muc.php' => '🗂 Danh mục',
    'admin/tin-tuc.php' => '📰 Tin tức – cẩm nang', 'admin/binh-luan.php' => '💬 Bình luận & đánh giá', 'admin/bao-cao.php' => '🚩 Báo cáo vi phạm', 'admin/quang-cao.php' => '🖼 Quảng cáo', 'admin/email.php' => '📧 Email hệ thống'],
];
$__here = trim(substr($_SERVER['SCRIPT_NAME'], strlen(BASE_URL)), '/');
if ($__here === 'tao-cv.php') $__here = 'ung-vien/cv.php';   // trang Tạo CV online nằm trong mục Quản lý CV
// Số câu hỏi chưa trả lời (hiện huy hiệu cạnh mục "Trả lời bình luận")
$__badge = [];
if (user()['vai_tro'] === 'nha_tuyen_dung') {
    $__badge['nha-tuyen-dung/hoi-dap.php'] = (int)val('SELECT COUNT(*) FROM binh_luan b JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam
      WHERE v.ma_nha_tuyen_dung=? AND b.ma_binh_luan_cha IS NULL AND b.trang_thai="hien"
      AND NOT EXISTS (SELECT 1 FROM binh_luan r WHERE r.ma_binh_luan_cha=b.ma_binh_luan AND r.ma_dang_nhap=?)', [user()['hs']['ma_nha_tuyen_dung'], user()['ma_dang_nhap']]);
    $__badge['nha-tuyen-dung/danh-gia.php'] = (int)val('SELECT COUNT(*) FROM danh_gia WHERE ma_nha_tuyen_dung=? AND trang_thai="hien" AND phan_hoi IS NULL', [user()['hs']['ma_nha_tuyen_dung']]);
}
?>
<nav class="dash-nav" aria-label="Menu quản lý">
  <?php foreach ($__menus[user()['vai_tro']] as $href => $label): ?>
    <a href="<?= url($href) ?>"<?= $__here === $href ? ' class="active"' : '' ?>><?= e($label) ?><?php if (!empty($__badge[$href])): ?><span class="nav-badge" title="Chưa trả lời / chưa phản hồi"><?= $__badge[$href] ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
