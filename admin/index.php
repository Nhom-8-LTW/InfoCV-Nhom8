<?php
// FR23 – Thống kê, báo cáo
require '../includes/core.php';
require_role('quan_tri');
$so_ngay = in_array((int)get('ngay', 7), [7, 30, 90]) ? (int)get('ngay', 7) : 7;
$s = row('SELECT
  (SELECT COUNT(*) FROM ung_vien) uv, (SELECT COUNT(*) FROM nha_tuyen_dung) ntd,
  (SELECT COUNT(*) FROM viec_lam WHERE trang_thai="dang_tuyen") tin, (SELECT COUNT(*) FROM viec_lam WHERE trang_thai="cho_duyet") cho_duyet,
  (SELECT COUNT(*) FROM don_ung_tuyen) don, (SELECT COUNT(*) FROM bao_cao WHERE trang_thai IN ("cho_xu_ly","dang_xem_xet")) bao_cao,
  (SELECT COALESCE(SUM(so_luot),0) FROM luot_truy_cap) luot, (SELECT COUNT(*) FROM viec_lam WHERE trang_thai="dang_tuyen" AND noi_bat_den >= CURDATE()) noi_bat');
// Dữ liệu theo ngày
$series = [];
for ($i = $so_ngay - 1; $i >= 0; $i--) $series[date('Y-m-d', strtotime("-$i days"))] = ['tk' => 0, 'tin' => 0, 'don' => 0, 'luot' => 0];
$from = array_key_first($series);
foreach (rows('SELECT DATE(ngay_tao) d, COUNT(*) n FROM dang_nhap WHERE ngay_tao >= ? GROUP BY d', [$from]) as $r) if (isset($series[$r['d']])) $series[$r['d']]['tk'] = (int)$r['n'];
foreach (rows('SELECT DATE(ngay_dang) d, COUNT(*) n FROM viec_lam WHERE ngay_dang >= ? GROUP BY d', [$from]) as $r) if (isset($series[$r['d']])) $series[$r['d']]['tin'] = (int)$r['n'];
foreach (rows('SELECT DATE(ngay_nop) d, COUNT(*) n FROM don_ung_tuyen WHERE ngay_nop >= ? GROUP BY d', [$from]) as $r) if (isset($series[$r['d']])) $series[$r['d']]['don'] = (int)$r['n'];
foreach (rows('SELECT ngay d, so_luot n FROM luot_truy_cap WHERE ngay >= ?', [$from]) as $r) if (isset($series[$r['d']])) $series[$r['d']]['luot'] = (int)$r['n'];
$max = max(1, max(array_column($series, 'luot')));
$theo_nganh = rows('SELECT m.ten_danh_muc, COUNT(v.ma_viec_lam) n FROM danh_muc m LEFT JOIN viec_lam v ON v.ma_danh_muc=m.ma_danh_muc AND v.trang_thai="dang_tuyen" GROUP BY m.ma_danh_muc ORDER BY n DESC');
$title = 'Quản trị – Thống kê';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="toolbar"><h1 style="font-size:24px;margin:0">Thống kê hệ thống</h1>
      <div class="tabs" style="margin:0"><?php foreach ([7, 30, 90] as $n): ?><a href="?ngay=<?= $n ?>"<?= $so_ngay === $n ? ' class="active"' : '' ?>><?= $n ?> ngày</a><?php endforeach; ?></div></div>
    <?php if ($s['cho_duyet'] || $s['bao_cao']): ?><div class="alert alert-warn">⚠ Có <a href="duyet-tin.php"><b><?= $s['cho_duyet'] ?></b> tin chờ duyệt</a> và <a href="bao-cao.php"><b><?= $s['bao_cao'] ?></b> báo cáo chưa xử lý</a>.</div><?php endif; ?>
    <div class="stat-grid mt">
      <div class="stat"><small>Ứng viên</small><b><?= number_format($s['uv']) ?></b></div>
      <div class="stat"><small>Nhà tuyển dụng</small><b><?= number_format($s['ntd']) ?></b></div>
      <div class="stat"><small>Tin đang tuyển</small><b><?= number_format($s['tin']) ?></b></div>
      <div class="stat"><small>Hồ sơ ứng tuyển</small><b><?= number_format($s['don']) ?></b></div>
      <?php $__tk = so_lieu_truy_cap(); ?>
      <div class="stat"><small>Lượt truy cập (tổng)</small><b><?= number_format($s['luot'], 0, ',', '.') ?></b></div>
      <div class="stat"><small>Hôm nay: lượt / người xem / trang xem</small><b><?= $__tk['hom_nay'] ?> / <?= $__tk['khach_hom_nay'] ?> / <?= $__tk['xem_trang_hom_nay'] ?></b></div>
      <div class="stat"><small>Đang trực tuyến (5 phút)</small><b><?= $__tk['truc_tuyen'] ?></b></div>
      <div class="stat"><small>Tin nổi bật đang chạy</small><b><?= $s['noi_bat'] ?></b></div>
      <div class="stat"><small>Tin chờ duyệt</small><b><?= $s['cho_duyet'] ?></b></div>
      <div class="stat"><small>Báo cáo chờ xử lý</small><b><?= $s['bao_cao'] ?></b></div>
    </div>
    <div class="card"><h2>Lượt truy cập <?= $so_ngay ?> ngày qua</h2>
      <div class="bar-chart" style="margin-bottom:28px">
        <?php foreach ($series as $d => $v): ?><div style="height:<?= round($v['luot'] / $max * 100) ?>%" title="<?= ngay($d) ?>: <?= $v['luot'] ?> lượt"><em><?= $so_ngay <= 7 ? $v['luot'] : '' ?></em><span><?= $so_ngay <= 7 || (int)date('d', strtotime($d)) % 5 === 0 ? date('d/m', strtotime($d)) : '' ?></span></div><?php endforeach; ?>
      </div>
    </div>
    <div class="layout-main-side" style="grid-template-columns:1fr 1fr">
      <div class="card table-wrap"><h2>Theo ngày</h2><table class="table"><thead><tr><th>Ngày</th><th>Tài khoản mới</th><th>Tin mới</th><th>Hồ sơ</th></tr></thead><tbody>
        <?php foreach (array_slice(array_reverse($series, true), 0, 10, true) as $d => $v): ?><tr><td><?= ngay($d) ?></td><td><?= $v['tk'] ?></td><td><?= $v['tin'] ?></td><td><?= $v['don'] ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <div class="card table-wrap"><h2>Tin đang tuyển theo ngành</h2><table class="table"><tbody>
        <?php foreach ($theo_nganh as $r): ?><tr><td><?= e($r['ten_danh_muc']) ?></td><td class="text-right"><b><?= $r['n'] ?></b></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
