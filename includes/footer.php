</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <div class="footer-brand"><?= logo_svg('toi', 52) ?></div>
      <p>Cổng thông tin việc làm kết nối ứng viên và nhà tuyển dụng – nhanh, chính xác, miễn phí.</p>
    </div>
    <div>
      <h2 class="f-h">Dành cho bạn</h2>
      <a href="<?= url('viec-lam.php') ?>">Tìm việc làm</a>
      <a href="<?= url('mau-cv.php') ?>">Mẫu CV xin việc</a>
      <a href="<?= url('cong-ty.php') ?>">Danh sách công ty</a>
      <a href="<?= url('tin-tuc.php') ?>">Cẩm nang nghề nghiệp</a>
      <a href="<?= url('tin-tuc.php?nhom=tin_tuc') ?>">Tin tức thị trường</a>
      <a href="<?= url('dang-ky.php?vai_tro=nha_tuyen_dung') ?>">Đăng tin tuyển dụng</a>
    </div>
    <div>
      <h2 class="f-h">Về InfoCV</h2>
      <a href="<?= url('trang.php?p=gioi-thieu') ?>">Giới thiệu</a>
      <a href="<?= url('trang.php?p=huong-dan') ?>">Hướng dẫn sử dụng</a>
      <a href="<?= url('trang.php?p=dieu-khoan') ?>">Điều khoản sử dụng</a>
      <a href="<?= url('trang.php?p=bao-mat') ?>">Chính sách bảo mật</a>
    </div>
    <div class="footer-contact">
      <h2 class="f-h">Liên hệ</h2>
      <!-- Thông tin liên hệ của nhóm: sửa email/điện thoại thật tại đây và trong trang.php (mục lien-he) -->
      <p>📧 <a href="mailto:webmaster@infocv.vn">webmaster@infocv.vn</a></p>
      <p>📍 TP. Hồ Chí Minh</p>
      <p>🌐 <a href="https://nhom-8-ltw.github.io/portfolio-nhom-8/" target="_blank" rel="noopener">Portfolio Nhóm 8 ↗</a></p>
      <a href="<?= url('trang.php?p=lien-he') ?>">Gửi góp ý cho Webmaster ›</a>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> InfoCV · <a class="footer-gh" href="https://nhom-8-ltw.github.io/portfolio-nhom-8/" target="_blank" rel="noopener">Portfolio Nhóm 8 trên GitHub ↗</a></span>
    <?php
      // Số liệu THẬT lấy từ CSDL (không có số khởi tạo sẵn), tự cập nhật mỗi 15 giây (assets/js/main.js)
      $__tk = so_lieu_truy_cap();
      $cap_nhat  = val('SELECT GREATEST(COALESCE((SELECT MAX(ngay_dang) FROM viec_lam WHERE trang_thai="dang_tuyen"),"2000-01-01"), COALESCE((SELECT MAX(ngay_dang) FROM tin_tuc WHERE trang_thai="dang"),"2000-01-01"))');
    ?>
    <span class="footer-stats" data-live-stats>Cập nhật: <?= ngay($cap_nhat) ?> · <span class="live-dot" aria-hidden="true"></span><b data-k="truc_tuyen"><?= $__tk['truc_tuyen'] ?></b> đang trực tuyến · Lượt truy cập: <b data-k="tong"><?= number_format($__tk['tong'], 0, ',', '.') ?></b> (hôm nay: <b data-k="hom_nay"><?= number_format($__tk['hom_nay'], 0, ',', '.') ?></b>)</span>
  </div>
</footer>
<!-- Nút quay lại đầu trang -->
<button type="button" class="to-top" id="toTop" aria-label="Quay lại đầu trang" title="Quay lại đầu trang">
  <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
</button>
<script src="<?= url('assets/js/main.js') ?>?v=<?= filemtime(ROOT_DIR . '/assets/js/main.js') ?>"></script>
</body>
</html>
