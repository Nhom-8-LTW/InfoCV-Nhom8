<?php
// FR01 – Trang chủ (mang tính quảng bá)
// Bố cục: Banner quảng cáo NTD + tìm kiếm → Logo NTD chạy ngang → Việc làm nổi bật → Nhà tuyển dụng nổi bật
//         → InfoCV hôm nay (lượt truy cập THẬT, cập nhật trực tiếp) → Bảng xếp hạng việc làm HOT → Ngành nghề → Tin tức mới → Khối NTD
require 'includes/core.php';
$title = 'Tìm việc làm nhanh, tuyển dụng hiệu quả';

$ds_nganh = rows('SELECT m.*, (SELECT COUNT(*) FROM viec_lam v WHERE v.ma_danh_muc=m.ma_danh_muc AND v.trang_thai="dang_tuyen") so_viec FROM danh_muc m ORDER BY ten_danh_muc');
$ds_cty   = rows('SELECT n.ma_nha_tuyen_dung, n.ten_cong_ty, n.logo FROM nha_tuyen_dung n JOIN dang_nhap d ON d.ma_dang_nhap=n.ma_dang_nhap AND d.trang_thai="hoat_dong" ORDER BY n.ten_cong_ty');
$tong_viec = (int)val('SELECT COUNT(*) FROM viec_lam WHERE trang_thai="dang_tuyen"');
$tong_cty  = count($ds_cty);
// Ô "Địa điểm" của khung tìm kiếm: chỉ những nơi đang có việc
$ds_dd = rows('SELECT d.ma_dia_diem, d.ten_dia_diem, COUNT(v.ma_viec_lam) so FROM dia_diem d JOIN viec_lam v ON v.ma_dia_diem=d.ma_dia_diem AND v.trang_thai="dang_tuyen" GROUP BY d.ma_dia_diem, d.ten_dia_diem ORDER BY so DESC, d.ten_dia_diem');
$tong_uv   = (int)val('SELECT COUNT(*) FROM ung_vien');
$viec_moi_7 = (int)val('SELECT COUNT(*) FROM viec_lam WHERE trang_thai="dang_tuyen" AND ngay_dang >= NOW() - INTERVAL 7 DAY');
$nhu_cau   = (int)val('SELECT COALESCE(SUM(so_luong),0) FROM viec_lam WHERE trang_thai="dang_tuyen"');

// Từ khoá được tuyển nhiều nhất (đếm từ cột tu_khoa của các tin đang tuyển – số liệu thật)
$dem_tk = [];
foreach (rows('SELECT tu_khoa FROM viec_lam WHERE trang_thai="dang_tuyen" AND tu_khoa IS NOT NULL') as $r)
    foreach (array_filter(array_map('trim', explode(',', $r['tu_khoa']))) as $k) $dem_tk[$k] = ($dem_tk[$k] ?? 0) + 1;
arsort($dem_tk);
$tu_khoa_hot = array_slice(array_keys($dem_tk), 0, 6);
// Chữ chạy trên tiêu đề: tên ngành có nhiều tin nhất
$nganh_chay = array_map(fn($m) => explode(' – ', $m['ten_danh_muc'])[0], array_slice(array_values(array_filter(
    (function ($a) { usort($a, fn($x, $y) => $y['so_viec'] <=> $x['so_viec']); return $a; })($ds_nganh), fn($m) => $m['so_viec'] > 0)), 0, 6));

// Banner quảng cáo đầu trang (vị trí "Trang chủ") và trong khối InfoCV hôm nay (vị trí "Thanh bên")
$qc_sql = 'SELECT * FROM quang_cao WHERE vi_tri=? AND trang_thai="hien_thi" AND CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc ORDER BY ma_quang_cao DESC LIMIT 8';
$qc_dau = rows($qc_sql, ['trang_chu']);
$qc_ben = rows($qc_sql, ['thanh_ben']);

// Tin nổi bật (do quản trị viên đặt) – tối đa 6
$noibat = rows(SQL_VIEC . ' WHERE v.trang_thai="dang_tuyen" AND v.noi_bat_den >= CURDATE() ORDER BY v.ngay_dang DESC LIMIT 6');

// ================= NHÀ TUYỂN DỤNG NỔI BẬT =================
// Điểm nổi bật = 3 × số tin đang tuyển + 2 × người theo dõi + điểm sao trung bình + 2 nếu đã xác minh
$ntd = rows('SELECT n.*,
    (SELECT COUNT(*) FROM viec_lam v WHERE v.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung AND v.trang_thai="dang_tuyen") so_viec,
    (SELECT COALESCE(SUM(so_luong),0) FROM viec_lam v WHERE v.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung AND v.trang_thai="dang_tuyen") nhu_cau,
    (SELECT COUNT(*) FROM theo_doi_cong_ty t WHERE t.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung) theo_doi,
    (SELECT ROUND(AVG(so_sao),1) FROM danh_gia g WHERE g.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung AND g.trang_thai="hien") sao,
    (SELECT MAX(luong_toi_da) FROM viec_lam v WHERE v.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung AND v.trang_thai="dang_tuyen") luong_cao
  FROM nha_tuyen_dung n JOIN dang_nhap d ON d.ma_dang_nhap=n.ma_dang_nhap AND d.trang_thai="hoat_dong"');
foreach ($ntd as &$c) $c['diem'] = 3 * $c['so_viec'] + 2 * $c['theo_doi'] + (float)$c['sao'] + 2 * $c['da_xac_minh'];
unset($c);
usort($ntd, fn($a, $b) => $b['diem'] <=> $a['diem']);
$ntd_top = array_slice(array_values(array_filter($ntd, fn($c) => $c['so_viec'] > 0)), 0, 12);   // băng trượt: hiện 4, bấm/vuốt để xem tiếp

// ================= INFOCV HÔM NAY: LƯỢT TRUY CẬP THẬT =================
$tk = so_lieu_truy_cap();
$tu = max($tk['tu_ngay'] ?: date('Y-m-d'), date('Y-m-d', strtotime('-13 days')));   // chỉ vẽ từ ngày bắt đầu có số liệu
$luot_ngay = [];
for ($d = strtotime($tu); $d <= strtotime('today'); $d += 86400) $luot_ngay[date('Y-m-d', $d)] = 0;
foreach (rows('SELECT ngay, so_luot FROM luot_truy_cap WHERE ngay >= ?', [$tu]) as $r) $luot_ngay[$r['ngay']] = (int)$r['so_luot'];
$ngay_cao_nhat = row('SELECT ngay, so_luot FROM luot_truy_cap ORDER BY so_luot DESC, ngay DESC LIMIT 1');
$moi_nhat = rows(SQL_VIEC . ' WHERE v.trang_thai="dang_tuyen" ORDER BY v.ngay_dang DESC LIMIT 4');

// ================= BẢNG XẾP HẠNG VIỆC LÀM HOT (tương tác của ứng viên) =================
// Điểm tương tác = lượt xem + 10 × lượt ứng tuyển + 5 × bình luận + 3 × lượt đánh giá công ty
// Xếp hạng tính lại MỖI GIỜ (lưu tạm vào cache/), vòng tròn đếm ngược tới lần cập nhật kế tiếp
$cache_dir = ROOT_DIR . '/cache';
$cache_file = $cache_dir . '/tuong-tac-' . date('YmdH') . '.json';
$xh = is_file($cache_file) ? json_decode(file_get_contents($cache_file), true) : null;
if (!$xh) {
    $all = rows('SELECT v.ma_viec_lam, v.luot_xem,
        (SELECT COUNT(*) FROM don_ung_tuyen d WHERE d.ma_viec_lam=v.ma_viec_lam) so_don,
        (SELECT COUNT(*) FROM binh_luan b WHERE b.ma_viec_lam=v.ma_viec_lam AND b.trang_thai="hien") so_bl,
        (SELECT COUNT(*) FROM danh_gia g WHERE g.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung AND g.trang_thai="hien") so_dg,
        (SELECT ROUND(AVG(so_sao),1) FROM danh_gia g WHERE g.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung AND g.trang_thai="hien") sao
        FROM viec_lam v WHERE v.trang_thai="dang_tuyen"');
    foreach ($all as &$r) $r['diem'] = $r['luot_xem'] + 10 * $r['so_don'] + 5 * $r['so_bl'] + 3 * $r['so_dg'];
    unset($r);
    usort($all, fn($a, $b) => $b['diem'] <=> $a['diem']);
    $all = array_values(array_filter($all, fn($r) => $r['diem'] > 0));
    $q = max(1, (int)ceil(count($all) / 4));            // top 25% = Dẫn đầu, 25% kế tiếp = Đang lên
    $xh = ['vuot_troi' => array_slice($all, 0, $q), 'thuong_xuyen' => array_slice($all, $q, $q)];
    if (!is_dir($cache_dir)) @mkdir($cache_dir, 0755, true);
    foreach (glob($cache_dir . '/tuong-tac-*.json') ?: [] as $f) @unlink($f);   // xoá bản cũ
    @file_put_contents($cache_file, json_encode($xh));
}
$tram = [];
foreach ($xh as $nhom => $ds) {
    $tram[$nhom] = [];
    foreach (array_slice($ds, 0, 6) as $r) if ($j = row(SQL_VIEC . ' WHERE v.ma_viec_lam=? AND v.trang_thai="dang_tuyen"', [$r['ma_viec_lam']])) $tram[$nhom][] = $j + $r;
}
$diem_max = max(1, $xh['vuot_troi'][0]['diem'] ?? 1);
$giay_con_lai = strtotime(date('Y-m-d H:00:00', strtotime('+1 hour'))) - time();
$NHOM = ['vuot_troi' => ['🔥', 'Dẫn đầu', 'Top 25% tin có điểm tương tác cao nhất'], 'thuong_xuyen' => ['⚡', 'Đang lên', '25% tin xếp ngay sau nhóm dẫn đầu']];

// Biểu tượng ngành nghề (cột bieu_tuong của bảng danh_muc)
const ICON_NGANH = ['code' => '💻', 'briefcase' => '💼', 'megaphone' => '📣', 'calculator' => '🧮', 'users' => '👥', 'truck' => '🚚', 'factory' => '🏭', 'palette' => '🎨', 'heart' => '🩺', 'hotel' => '🏨', 'book' => '📚', 'wrench' => '🔧'];

// Tin tức mới (thị trường, tuyển dụng, ngành nghề) – Cẩm nang đã có mục riêng trên menu
$tin = rows('SELECT * FROM tin_tuc WHERE trang_thai="dang" AND chuyen_muc IN ("' . implode('","', NHOM_TIN['tin_tuc'][1]) . '") ORDER BY ngay_dang DESC LIMIT 3');
$saved = saved_ids();
$so = fn($n) => number_format((int)$n, 0, ',', '.');
require 'includes/header.php';
?>
<!-- ===================== HERO: TÌM KIẾM + BANNER QUẢNG CÁO NHÀ TUYỂN DỤNG ===================== -->
<section class="hx">
  <div class="hx-bg" aria-hidden="true"><i class="b1"></i><i class="b2"></i><i class="b3"></i><span class="hx-grid"></span></div>
  <div class="container hx-inner">
    <div class="hx-text">
      <span class="hx-eyebrow"><i class="live-dot"></i> <b data-count="<?= $viec_moi_7 ?>">0</b> việc làm mới trong 7 ngày · Đang tuyển nhiều: <span class="hx-rotate" data-words="<?= e(json_encode($nganh_chay ?: ['mọi ngành'], JSON_UNESCAPED_UNICODE)) ?>"><?= e($nganh_chay[0] ?? 'mọi ngành') ?></span></span>
      <h1>Tìm việc làm nhanh, <span class="hx-hl">việc làm mới nhất</span> trên toàn quốc</h1>
      <p class="hx-sub">Tiếp cận <b><?= $so($tong_viec) ?></b> tin tuyển dụng đã được kiểm duyệt từ <b><?= $tong_cty ?></b> doanh nghiệp.</p>
      <form class="search-box hx-search" action="<?= url('viec-lam.php') ?>" role="search">
        <input type="search" name="q" placeholder="Vị trí, kỹ năng, từ khoá…" aria-label="Từ khoá">
        <select name="nganh" aria-label="Ngành nghề"><option value="">Tất cả ngành nghề</option>
          <?php foreach ($ds_nganh as $m): ?><option value="<?= $m['ma_danh_muc'] ?>"><?= e($m['ten_danh_muc']) ?></option><?php endforeach; ?>
        </select>
        <select name="dia_diem" aria-label="Địa điểm"><option value="">📍 Tất cả địa điểm</option>
          <?php foreach ($ds_dd as $d): ?><option value="<?= $d['ma_dia_diem'] ?>"><?= e($d['ten_dia_diem']) ?> (<?= $d['so'] ?>)</option><?php endforeach; ?>
        </select>
        <button class="btn btn-accent">🔍 Tìm việc</button>
      </form>
      <?php if ($tu_khoa_hot): ?>
      <div class="hx-tags"><span>Được tìm nhiều:</span>
        <?php foreach ($tu_khoa_hot as $k): ?><a href="<?= url('viec-lam.php?q=' . urlencode($k)) ?>"><?= e($k) ?></a><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="hx-stats">
        <div><b data-count="<?= $tong_viec ?>">0</b><span>việc làm đang tuyển</span></div>
        <div><b data-count="<?= $nhu_cau ?>">0</b><span>vị trí cần người</span></div>
        <div><b data-count="<?= $tong_cty ?>">0</b><span>nhà tuyển dụng</span></div>
        <div><b data-count="<?= $tong_uv ?>">0</b><span>ứng viên</span></div>
      </div>
    </div>

    <!-- Banner quảng cáo của nhà tuyển dụng (Quản trị > Quảng cáo, vị trí "Trang chủ – banner đầu trang 1200×750") -->
    <div class="hx-ads">
      <div class="ad-slider" data-slider data-interval="5500" aria-roledescription="carousel" aria-label="Quảng cáo nhà tuyển dụng">
        <span class="ad-tag">Quảng cáo</span>
        <div class="ad-track">
        <?php if ($qc_dau): foreach ($qc_dau as $i => $qc): ?>
          <a class="ad-slide<?= $i ? '' : ' active' ?>" href="<?= e(url($qc['duong_dan_lien_ket'] ?: 'trang.php?p=lien-he')) ?>" aria-label="<?= e($qc['tieu_de']) ?>">
            <?= $i ? anh($qc['hinh_anh'], 'BANNER 1200×750 – ' . $qc['tieu_de'], 'ad-img', $qc['tieu_de']) : str_replace(' loading="lazy"', ' fetchpriority="high"', anh($qc['hinh_anh'], 'BANNER 1200×750 – ' . $qc['tieu_de'], 'ad-img', $qc['tieu_de'])) ?>
          </a>
        <?php endforeach; else: ?>
          <div class="ad-slide active"><?= anh('banner-home.svg', 'BANNER TRANG CHỦ', 'ad-img', 'Minh hoạ tìm việc trên InfoCV') ?></div>
        <?php endif; ?>
        </div>
        <?php if (count($qc_dau) > 1): ?>
        <button type="button" class="ad-nav prev" aria-label="Banner trước">‹</button><button type="button" class="ad-nav next" aria-label="Banner kế tiếp">›</button>
        <div class="ad-dots"><?php foreach ($qc_dau as $i => $qc): ?><button type="button" class="<?= $i ? '' : 'active' ?>" aria-label="Banner <?= $i + 1 ?>: <?= e($qc['tieu_de']) ?>"><i></i></button><?php endforeach; ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- ===================== LOGO NHÀ TUYỂN DỤNG CHẠY NGANG ===================== -->
<?php if ($ds_cty): ?>
<section class="logo-band" aria-label="Các nhà tuyển dụng trên InfoCV">
  <div class="container"><p>Được tin tưởng bởi <b><?= $tong_cty ?></b> nhà tuyển dụng hàng đầu</p></div>
  <div class="marquee" data-marquee>
    <div class="marquee-track">
      <?php for ($lap = 0; $lap < 2; $lap++): foreach ($ds_cty as $c): ?>
        <a class="mq-item" href="<?= url('cong-ty-chi-tiet.php?id=' . $c['ma_nha_tuyen_dung']) ?>"<?= $lap ? ' aria-hidden="true" tabindex="-1"' : '' ?>><?= logo_cty($c, 'logo-sm') ?><span><?= e($c['ten_cong_ty']) ?></span></a>
      <?php endforeach; endfor; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== VIỆC LÀM NỔI BẬT ===================== -->
<?php if ($noibat): ?>
<section class="section">
  <div class="container">
    <div class="sec-head reveal">
      <div><span class="eyebrow">Tin tuyển dụng HOT</span><h2>Việc làm <span>nổi bật</span></h2></div>
    </div>
    <div class="job-grid job-grid-2 stagger"><?php foreach ($noibat as $j) { echo '<div class="reveal">'; include 'includes/job-card.php'; echo '</div>'; } ?></div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== NHÀ TUYỂN DỤNG NỔI BẬT ===================== -->
<?php if ($ntd_top): ?>
<section class="section ntd-sec">
  <div class="ntd-bg" aria-hidden="true"></div>
  <div class="container">
    <div class="sec-head reveal">
      <div><span class="eyebrow">Thương hiệu tuyển dụng</span><h2>Nhà tuyển dụng <span>nổi bật</span></h2>
        <p class="sec-desc">Xếp hạng theo số tin đang tuyển, người theo dõi, đánh giá của ứng viên và trạng thái xác minh.</p></div>
      <?php if (count($ntd_top) > 4): ?>
      <div class="ntd-ctrl" aria-label="Chuyển nhà tuyển dụng">
        <span class="ntd-page" aria-live="polite"><b data-ntd-cur>1</b> / <span data-ntd-total>1</span></span>
        <button type="button" class="ntd-btn" data-ntd-prev aria-label="Nhà tuyển dụng trước">‹</button>
        <button type="button" class="ntd-btn" data-ntd-next aria-label="Nhà tuyển dụng tiếp theo">›</button>
      </div>
      <?php endif; ?>
    </div>
    <div class="ntd-grid ntd-slider stagger" data-ntd-slider tabindex="0" aria-label="Danh sách nhà tuyển dụng nổi bật, vuốt ngang để xem tiếp">
      <?php foreach ($ntd_top as $k => $c): $link = url('cong-ty-chi-tiet.php?id=' . $c['ma_nha_tuyen_dung']); ?>
      <a class="ntd-card reveal" href="<?= $link ?>" data-tilt>
        <?php if ($k < 3): ?><span class="ntd-rank r<?= $k + 1 ?>">TOP <?= $k + 1 ?></span><?php endif; ?>
        <div class="ntd-cover"><?= bia_cty($c) ?></div>
        <div class="ntd-logo"><?= logo_cty($c) ?></div>
        <div class="ntd-body">
          <h3><?= e($c['ten_cong_ty']) ?><?= $c['da_xac_minh'] ? ' <span class="verified" title="Đã xác minh">✔</span>' : '' ?></h3>
          <p class="ntd-field"><?= e($c['linh_vuc']) ?></p>
          <div class="ntd-stats">
            <span><b><?= $c['so_viec'] ?></b> việc làm</span>
            <span><b><?= $c['theo_doi'] ?></b> theo dõi</span>
            <span><?= $c['sao'] ? '<b>★ ' . number_format($c['sao'], 1, ',', '') . '</b>' : '<b>–</b>' ?> đánh giá</span>
          </div>
          <div class="ntd-meta">
            <span class="ntd-need">Cần <b><?= $so($c['nhu_cau']) ?></b> người</span>
            <?php if ($c['luong_cao']): ?><span class="ntd-pay">Lương đến <b><?= rtrim(rtrim(number_format($c['luong_cao'] / 1000000, 1, ',', '.'), '0'), ',') ?> tr</b></span><?php endif; ?>
          </div>
        </div>
        <span class="ntd-go">Xem <?= $c['so_viec'] ?> việc đang tuyển →</span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php if (count($ntd_top) > 4): ?><div class="ntd-dots" data-ntd-dots></div><?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- ===================== INFOCV HÔM NAY: LƯỢT TRUY CẬP THẬT + QUẢNG CÁO NTD ===================== -->
<section class="section">
  <div class="container">
    <div class="today reveal" data-live-stats data-api="<?= url('thong-ke-truy-cap.php') ?>">
      <div class="today-head">
        <div><span class="eyebrow light">Cập nhật trực tiếp</span><h2>InfoCV hôm nay <span><?= date('d/m/Y') ?></span></h2></div>
        <span class="today-live"><i class="live-dot"></i> Số liệu thật · cập nhật lúc <b data-k="cap_nhat"><?= $tk['cap_nhat'] ?></b></span>
      </div>
      <div class="today-grid">
        <div class="today-left">
          <!-- Quảng cáo cho trang nhà tuyển dụng (Quản trị > Quảng cáo, vị trí "Thanh bên 300×250") -->
          <div class="ad-slider ad-side" data-slider data-interval="4500" aria-label="Quảng cáo nhà tuyển dụng">
            <span class="ad-tag">Quảng cáo</span>
            <div class="ad-track">
            <?php if ($qc_ben): foreach ($qc_ben as $i => $qc): ?>
              <a class="ad-slide<?= $i ? '' : ' active' ?>" href="<?= e(url($qc['duong_dan_lien_ket'] ?: 'trang.php?p=lien-he')) ?>" aria-label="<?= e($qc['tieu_de']) ?>">
                <?= anh($qc['hinh_anh'], 'BANNER 300×250 – ' . $qc['tieu_de'], 'ad-img', $qc['tieu_de']) ?>
              </a>
            <?php endforeach; else: ?>
              <a class="ad-slide active" href="<?= url('trang.php?p=nha-tuyen-dung') ?>"><?= anh('quang-cao/dang-tin-mien-phi.jpg', 'Quảng cáo', 'ad-img', 'Đăng tin tuyển dụng miễn phí') ?></a>
            <?php endif; ?>
            </div>
            <?php if (count($qc_ben) > 1): ?><div class="ad-dots"><?php foreach ($qc_ben as $i => $qc): ?><button type="button" class="<?= $i ? '' : 'active' ?>" aria-label="Banner <?= $i + 1 ?>: <?= e($qc['tieu_de']) ?>"><i></i></button><?php endforeach; ?></div><?php endif; ?>
          </div>
          <h3>Việc làm mới nhất</h3>
          <?php foreach ($moi_nhat as $m): ?>
          <a class="today-job" href="<?= url('viec-lam-chi-tiet.php?id=' . $m['ma_viec_lam']) ?>">
            <?= logo_cty($m, 'logo-sm') ?>
            <span><b><?= e($m['tieu_de']) ?></b><small><?= e($m['ten_cong_ty']) ?></small><small class="where"><?= e($m['ten_dia_diem']) ?> · <?= truoc($m['ngay_dang']) ?></small></span>
          </a>
          <?php endforeach; ?>
        </div>
        <div class="today-right">
          <div class="kpis">
            <div class="kpi kpi-online"><span class="kpi-ic">🟢</span><b data-k="truc_tuyen"><?= $tk['truc_tuyen'] ?></b><span>Đang trực tuyến</span><small>hoạt động trong 5 phút qua</small></div>
            <div class="kpi"><span class="kpi-ic">📈</span><b data-k="hom_nay"><?= $so($tk['hom_nay']) ?></b><span>Lượt truy cập hôm nay</span><small><b data-k="khach_hom_nay"><?= $so($tk['khach_hom_nay']) ?></b> người xem · <b data-k="xem_trang_hom_nay"><?= $so($tk['xem_trang_hom_nay']) ?></b> trang xem</small></div>
            <div class="kpi"><span class="kpi-ic">🗓</span><b data-k="hom_qua"><?= $so($tk['hom_qua']) ?></b><span>Lượt truy cập hôm qua</span><small><b data-k="tuan"><?= $so($tk['tuan']) ?></b> lượt trong 7 ngày</small></div>
            <div class="kpi"><span class="kpi-ic">🌐</span><b data-k="tong"><?= $so($tk['tong']) ?></b><span>Tổng lượt truy cập</span><small><?= $tk['tu_ngay'] ? 'tính từ ' . ngay($tk['tu_ngay']) : 'chưa có số liệu' ?></small></div>
          </div>
          <div class="today-charts">
            <div class="chart-card">
              <div class="chart-head">
                <h3>Lượt truy cập</h3>
                <div class="seg" role="tablist" aria-label="Chọn khoảng thời gian">
                  <button type="button" role="tab" class="active" aria-selected="true" data-chart="gio">Hôm nay theo giờ</button>
                  <button type="button" role="tab" aria-selected="false" data-chart="ngay"><?= count($luot_ngay) ?> ngày gần nhất</button>
                </div>
              </div>
              <div class="chart-box" id="visitChart" data-gio="<?= e(json_encode($tk['gio'])) ?>" data-ngay="<?= e(json_encode($luot_ngay)) ?>" role="img" aria-label="Biểu đồ lượt truy cập"></div>
              <p class="chart-foot"><?= $ngay_cao_nhat ? 'Ngày đông nhất: <b>' . ngay($ngay_cao_nhat['ngay']) . '</b> với <b>' . $so($ngay_cao_nhat['so_luot']) . '</b> lượt.' : 'Chưa có lượt truy cập nào được ghi nhận.' ?>
                <span class="muted-light">1 lượt = 1 phiên xem web (hết phiên sau 30 phút không thao tác). Không tính bot.</span></p>
            </div>
            <div class="chart-card promo-card">
              <h3>📣 Quảng bá thương hiệu tuyển dụng</h3>
              <p>Đưa thương hiệu của bạn tới ứng viên đang tìm việc trên InfoCV – giống các doanh nghiệp trong banner bên cạnh.</p>
              <ul>
                <li><b>Banner đầu trang chủ</b> – hiển thị ngay khi ứng viên vào web</li>
                <li><b>Banner “InfoCV hôm nay”</b> – dẫn thẳng tới trang công ty</li>
                <li><b>Trang công ty</b> – logo, ảnh bìa, giới thiệu, đánh giá</li>
              </ul>
              <div class="promo-cta">
                <a class="btn btn-accent btn-sm" href="<?= url(is_role('nha_tuyen_dung') ? 'nha-tuyen-dung/tin-dang-form.php' : 'dang-ky.php?vai_tro=nha_tuyen_dung') ?>">Đăng tin miễn phí</a>
                <a class="btn btn-outline-light btn-sm" href="<?= url('trang.php?p=lien-he') ?>">Liên hệ quảng cáo</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===================== BẢNG XẾP HẠNG VIỆC LÀM HOT (InfoCV Hot List) ===================== -->
<?php if ($tram['vuot_troi']): ?>
<section class="section hot-sec">
  <div class="container">
    <div class="hot-wrap reveal">
      <aside class="hot-side">
        <div class="hot-emblem" aria-hidden="true">
          <svg viewBox="0 0 160 160">
            <defs><linearGradient id="hotG" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FDBA74"/><stop offset="1" stop-color="#C2410C"/></linearGradient></defs>
            <circle class="ring r1" cx="80" cy="80" r="70"/><circle class="ring r2" cx="80" cy="80" r="54"/><circle class="ring r3" cx="80" cy="80" r="38"/>
            <g class="bars"><rect x="52" y="86" width="12" height="26" rx="3"/><rect x="74" y="66" width="12" height="46" rx="3"/><rect x="96" y="76" width="12" height="36" rx="3"/></g>
            <path class="flame" d="M80 30c6 10 14 14 14 26a14 14 0 0 1-28 0c0-6 3-9 6-13c0 6 3 9 6 9c0-8-2-14 2-22z" fill="url(#hotG)"/>
          </svg>
        </div>
        <span class="eyebrow light">InfoCV Hot List</span>
        <h2>Bảng xếp hạng<br>việc làm được săn đón</h2>
        <p>Tin tuyển dụng được ứng viên <b>xem, ứng tuyển, bình luận và đánh giá</b> nhiều nhất trên InfoCV.</p>
        <div class="seg seg-dark" role="tablist" aria-label="Nhóm xếp hạng">
          <?php foreach ($NHOM as $k => [$ic, $ten, $mt]): ?>
            <button type="button" role="tab" data-st="<?= $k ?>" class="<?= $k === 'vuot_troi' ? 'active' : '' ?>" aria-selected="<?= $k === 'vuot_troi' ? 'true' : 'false' ?>"<?= !$tram[$k] ? ' disabled' : '' ?>><?= $ic ?> <?= $ten ?> <small>(<?= count($xh[$k]) ?>)</small></button>
          <?php endforeach; ?>
        </div>
        <?php foreach ($NHOM as $k => [$ic, $ten, $mt]): ?><p class="hot-group-note" data-st-show="<?= $k ?>"<?= $k !== 'vuot_troi' ? ' hidden' : '' ?>><?= $mt ?> · <b><?= count($xh[$k]) ?></b> tin</p><?php endforeach; ?>
        <div class="hot-timer" data-seconds="<?= $giay_con_lai ?>">
          <svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="28" class="t-bg"/><circle cx="32" cy="32" r="28" class="t-fg" pathLength="100"/></svg>
          <div><small>Làm mới bảng xếp hạng sau</small><b data-t="mmss">--:--</b></div>
        </div>
      </aside>
      <div class="hot-main">
        <?php foreach ($tram as $nhom => $ds): ?>
        <ol class="hot-list" data-st-list="<?= $nhom ?>"<?= $nhom !== 'vuot_troi' ? ' hidden' : '' ?> start="<?= $nhom === 'vuot_troi' ? 1 : count($xh['vuot_troi']) + 1 ?>">
          <?php foreach ($ds as $i => $j): $hang = ($nhom === 'vuot_troi' ? 0 : count($xh['vuot_troi'])) + $i + 1; ?>
          <li>
            <a class="hot-row" href="<?= url('viec-lam-chi-tiet.php?id=' . $j['ma_viec_lam']) ?>" style="--w:<?= max(6, round($j['diem'] / $diem_max * 100)) ?>%">
              <span class="hot-rank<?= $hang <= 3 ? ' top' . $hang : '' ?>"><?= $hang ?></span>
              <?= logo_cty($j, 'logo-sm') ?>
              <span class="hot-info"><b><?= e($j['tieu_de']) ?></b><small><?= e($j['ten_cong_ty']) ?></small>
                <span class="hot-metrics">
                  <span title="Lượt xem">👁 <?= $so($j['luot_xem']) ?></span>
                  <span title="Lượt ứng tuyển">📄 <?= $j['so_don'] ?></span>
                  <span title="Bình luận">💬 <?= $j['so_bl'] ?></span>
                  <span title="Đánh giá công ty">★ <?= $j['sao'] ? $j['sao'] . ' (' . $j['so_dg'] . ')' : '–' ?></span>
                </span>
              </span>
              <span class="hot-score"><b><?= $so($j['diem']) ?></b><small>điểm</small></span>
              <span class="hot-salary"><?= e(luong($j['luong_toi_thieu'], $j['luong_toi_da'])) ?></span>
              <span class="hot-bar" aria-hidden="true"><i></i></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ol>
        <?php endforeach; ?>
        <p class="small muted hot-note">Điểm tương tác = lượt xem + 10 × lượt ứng tuyển + 5 × bình luận + 3 × lượt đánh giá công ty. Bảng xếp hạng được tính lại mỗi giờ.</p>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ===================== KHÁM PHÁ THEO NGÀNH NGHỀ ===================== -->
<section class="section">
  <div class="container">
    <div class="sec-head reveal">
      <div><span class="eyebrow">Định hướng nghề nghiệp</span><h2>Khám phá theo <span>ngành nghề</span></h2></div>
    </div>
    <div class="cat-grid2 stagger">
      <?php foreach ($ds_nganh as $m): ?>
      <a class="cat2 reveal" href="<?= url('viec-lam.php?nganh=' . $m['ma_danh_muc']) ?>">
        <span class="cat2-ic" aria-hidden="true"><?= ICON_NGANH[$m['bieu_tuong']] ?? '📁' ?></span>
        <b><?= e($m['ten_danh_muc']) ?></b>
        <small><?= $m['so_viec'] ? $m['so_viec'] . ' việc đang tuyển' : 'Chưa có tin' ?></small>
        <i class="cat2-go" aria-hidden="true">→</i>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($tin): ?>
<section class="section">
  <div class="container">
    <div class="sec-head reveal">
      <div><span class="eyebrow">Thị trường & tuyển dụng</span><h2>Tin tức <span>mới</span></h2>
        <p class="sec-desc">Tin tuyển dụng nổi bật, biến động thị trường lao động và xu hướng ngành nghề.</p></div>
    </div>
    <div class="news-grid stagger">
      <?php foreach ($tin as $t): ?>
      <a class="news-card reveal" href="<?= url('tin-tuc-chi-tiet.php?id=' . $t['ma_tin_tuc']) ?>">
        <!-- [HÌNH] ẢNH ĐẠI DIỆN BÀI VIẾT: rộng 800px, lazy-load -->
        <div class="thumb"><?= anh_tin($t) ?></div>
        <div class="body"><span class="chip"><?= e(CHUYEN_MUC[$t['chuyen_muc']]) ?></span><h3><?= e($t['tieu_de']) ?></h3><p class="muted small"><?= e($t['tom_tat']) ?></p></div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Khối quảng bá dành cho nhà tuyển dụng -->
<section class="section">
  <div class="container">
    <div class="ntd-promo reveal">
      <div class="ntd-promo-deco" aria-hidden="true"><i></i><i></i><i></i></div>
      <div>
        <span class="chip">Dành cho nhà tuyển dụng</span>
        <h2>Tuyển đúng người, nhanh hơn với InfoCV</h2>
        <ul class="ntd-benefits">
          <li>✔ Đăng tin <b>miễn phí</b>, tin được duyệt trong ngày</li>
          <li>✔ Quản lý hồ sơ ứng viên, lọc theo kỹ năng, đổi trạng thái ngay trên web</li>
          <li>✔ Tin chất lượng được quản trị viên chọn lên mục <b>Việc làm nổi bật</b></li>
          <li>✔ Trang giới thiệu công ty riêng, ứng viên theo dõi và đánh giá</li>
        </ul>
      </div>
      <div class="ntd-cta">
        <?php if (is_role('nha_tuyen_dung')): ?>
          <a class="btn btn-accent" href="<?= url('nha-tuyen-dung/tin-dang-form.php') ?>">➕ Đăng tin ngay</a>
          <a class="btn btn-outline-light" href="<?= url('nha-tuyen-dung/index.php') ?>">Vào bảng điều khiển</a>
        <?php else: ?>
          <a class="btn btn-accent" href="<?= url('dang-ky.php?vai_tro=nha_tuyen_dung') ?>">Đăng ký nhà tuyển dụng</a>
          <a class="btn btn-outline-light" href="<?= url('dang-nhap.php?next=' . urlencode(url('nha-tuyen-dung/index.php'))) ?>">Đã có tài khoản? Đăng nhập</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php require 'includes/footer.php'; ?>
