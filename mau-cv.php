<?php
// MẪU CV: thư viện mẫu CV hoàn chỉnh (xem, đổi màu, dùng & chỉnh) + Tạo CV online
require 'includes/core.php';
// Đường dẫn cũ mau-cv.php?mau=... => mở thẳng trình tạo CV với mẫu đó
if (isset(CV_MAU_DS[get('mau')])) redirect('tao-cv.php?mau=' . get('mau') . '&vi_du=1');

$la_uv = is_role('ung_vien');
$cvo = $la_uv ? rows('SELECT * FROM cv_online WHERE ma_ung_vien=? ORDER BY COALESCE(ngay_cap_nhat, ngay_tao) DESC', [user()['hs']['ma_ung_vien']]) : [];
$title = 'Mẫu CV xin việc – Tạo CV online';
$desc = 'Mẫu CV xin việc hoàn chỉnh, đẹp, chuẩn ATS. Chọn mẫu, chỉnh sửa trực tiếp, thêm ảnh và tải về PDF miễn phí.';
require 'includes/header.php';
?>
<div class="container section">
  <div class="cvb-hero">
    <div>
      <span class="chip">Miễn phí</span>
      <h1>Mẫu CV xin việc & Tạo CV online</h1>
      <p>Chọn một mẫu CV hoàn chỉnh bên dưới rồi <b>chỉnh lại theo thông tin của bạn</b>, hoặc tạo CV từ đầu. Thêm ảnh, đổi màu, xem trước trực tiếp – lưu lại để ứng tuyển trên InfoCV hoặc tải về PDF.</p>
      <div class="actions">
        <a class="btn btn-accent" href="<?= url('tao-cv.php') ?>">📝 Tạo CV online từ đầu</a>
        <a class="btn btn-outline-light" href="#thu-vien">Xem mẫu CV ↓</a>
      </div>
    </div>
    <ol class="cvb-steps"><li><b>1</b>Chọn mẫu, đổi màu</li><li><b>2</b>Bấm “Dùng mẫu này” – sửa nội dung, thêm ảnh</li><li><b>3</b>Lưu CV để ứng tuyển / In – lưu PDF</li></ol>
  </div>

  <?php if ($cvo): ?>
  <div class="card mb"><div class="toolbar"><h2 style="margin:0">CV online của tôi (<?= count($cvo) ?>)</h2><a href="<?= url('ung-vien/cv.php') ?>">Quản lý CV ›</a></div>
    <div class="table-wrap"><table class="table"><tbody>
    <?php foreach ($cvo as $o): ?><tr><td>📝 <b><?= e($o['tieu_de']) ?></b><div class="small muted">Mẫu <?= e(CV_MAU_DS[$o['mau']][0] ?? $o['mau']) ?> · cập nhật <?= truoc($o['ngay_cap_nhat'] ?: $o['ngay_tao']) ?></div></td>
      <td class="text-right"><a class="btn btn-outline btn-sm" href="<?= url('tao-cv.php?id=' . $o['ma_cv_online']) ?>">Sửa</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </div>
  <?php endif; ?>

  <div class="section-head" id="thu-vien"><h2>Mẫu CV <span>hoàn chỉnh</span></h2><span class="muted small">Bấm chấm màu để xem mẫu với màu khác</span></div>
  <div class="cv-gallery2">
    <?php foreach (CV_MAU_DS as $k => [$ten, $mo_ta, $mau_sac, $nhan]): ?>
    <article class="cvg-card" data-cv-mini="<?= $k ?>" data-color="<?= $mau_sac[0] ?>">
      <!-- Ảnh thu nhỏ = CV thật dựng bằng assets/js/cv.js với dữ liệu mẫu (người hư cấu, ảnh minh hoạ) -->
      <div class="cvg-thumb">
        <div class="cv-mini cvb-preview"><div class="cvb-scale"><article class="cv-page"></article></div></div>
        <div class="cvg-hover">
          <button type="button" class="btn btn-outline-light btn-sm" data-view>👁 Xem mẫu</button>
          <a class="btn btn-accent btn-sm" data-use="<?= url('tao-cv.php?mau=' . $k . '&vi_du=1') ?>" href="<?= url('tao-cv.php?mau=' . $k . '&vi_du=1') ?>">Dùng mẫu này</a>
        </div>
      </div>
      <div class="cvg-info">
        <div class="cvg-colors"><?php foreach ($mau_sac as $i => $c): ?><button type="button" class="<?= $i ? '' : 'on' ?>" style="--c:<?= $c ?>" data-pick="<?= $c ?>" aria-label="Màu <?= $c ?>"></button><?php endforeach; ?></div>
        <h3><?= e($ten) ?></h3>
        <p class="muted small"><?= e($mo_ta) ?></p>
        <div class="cvg-tags"><?php foreach ($nhan as $t): ?><span><?= e($t) ?></span><?php endforeach; ?></div>
      </div>
    </article>
    <?php endforeach; ?>
  </div>

  <div class="card mt">
    <h2>Mẹo viết CV</h2>
    <ul class="jd-list">
      <li>CV nên dài 1–2 trang, ghi rõ <b>kết quả đạt được</b> bằng con số (VD: tăng 20% doanh số).</li>
      <li>Chỉnh mục tiêu nghề nghiệp và kỹ năng theo từng vị trí ứng tuyển.</li>
      <li>Dùng ảnh chân dung rõ mặt, trang phục lịch sự, nền sáng.</li>
      <li>Mẫu có nhãn <b>ATS</b> dễ được hệ thống lọc hồ sơ tự động đọc đúng.</li>
    </ul>
    <p>Xem thêm tại <a href="<?= url('tin-tuc.php?cm=ky_nang_cv') ?>">Cẩm nang – Kỹ năng viết CV ›</a></p>
  </div>
</div>

<!-- Cửa sổ xem mẫu lớn -->
<div class="cv-modal" id="cvModal" hidden>
  <div class="cv-modal-box" role="dialog" aria-modal="true" aria-label="Xem mẫu CV">
    <div class="cv-modal-bar"><b data-modal-title></b><div class="actions"><a class="btn btn-accent btn-sm" data-modal-use href="#">Dùng mẫu này</a><button type="button" class="btn btn-ghost btn-sm" data-close>✕ Đóng</button></div></div>
    <div class="cv-modal-body"><div class="cvb-preview"><div class="cvb-scale"><article class="cv-page"></article></div></div></div>
  </div>
</div>
<script src="<?= url('assets/js/cv.js') ?>?v=<?= filemtime(ROOT_DIR . '/assets/js/cv.js') ?>"></script>
<?php require 'includes/footer.php'; ?>
