<?php
// FR18, FR19 – Quản lý tài khoản ứng viên & nhà tuyển dụng: xem, lọc, khoá / mở khoá, xử lý tài khoản vi phạm
// Thao tác xử lý nằm ở trang chi tiết (admin/nguoi-dung-chi-tiet.php) – khoá / vô hiệu hoá bắt buộc nhập lý do.
require '../includes/core.php';
require_role('quan_tri');
$vt = get('vt') === 'nha_tuyen_dung' ? 'nha_tuyen_dung' : 'ung_vien';
$TT = ['cho_kich_hoat' => ['Chờ kích hoạt', 'orange'], 'hoat_dong' => ['Hoạt động', 'green'], 'bi_khoa' => ['Bị khoá', 'red'], 'da_xoa' => ['Đã vô hiệu hoá', 'gray']];
$p = [$vt]; $w = '';
if (get('q') !== '') { $w = ' AND (d.email LIKE ? OR COALESCE(u.ho_ten, n.ten_cong_ty) LIKE ?)'; array_push($p, '%' . get('q') . '%', '%' . get('q') . '%'); }
if (isset($TT[get('tt')])) { $w .= ' AND d.trang_thai=?'; $p[] = get('tt'); }
$list = rows('SELECT d.*, u.ho_ten, u.so_dien_thoai sdt_uv, u.cong_khai, u.ma_ung_vien, n.ten_cong_ty, n.da_xac_minh, n.ma_nha_tuyen_dung, n.so_dien_thoai sdt_ntd,
  (SELECT COUNT(*) FROM viec_lam v WHERE v.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung) so_tin,
  (SELECT COUNT(*) FROM viec_lam v WHERE v.ma_nha_tuyen_dung=n.ma_nha_tuyen_dung AND v.trang_thai="dang_tuyen") tin_mo,
  (SELECT COUNT(*) FROM don_ung_tuyen x WHERE x.ma_ung_vien=u.ma_ung_vien) so_don
  FROM dang_nhap d LEFT JOIN ung_vien u ON u.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap
  WHERE d.vai_tro=?' . $w . ' ORDER BY d.ngay_tao DESC LIMIT 300', $p);

// Đếm vi phạm: nội dung bị đánh dấu (bình luận + đánh giá) và số báo cáo nhắm vào tài khoản
$vp = []; $bc = [];
foreach (rows('SELECT ma_dang_nhap, noi_dung FROM binh_luan') as $r) if (kiem_tra_tu_ngu($r['noi_dung'])) $vp[$r['ma_dang_nhap']] = ($vp[$r['ma_dang_nhap']] ?? 0) + 1;
foreach (rows('SELECT uv.ma_dang_nhap, g.nhan_xet FROM danh_gia g JOIN ung_vien uv ON uv.ma_ung_vien=g.ma_ung_vien') as $r) if (kiem_tra_tu_ngu($r['nhan_xet'])) $vp[$r['ma_dang_nhap']] = ($vp[$r['ma_dang_nhap']] ?? 0) + 1;
foreach (rows('SELECT COALESCE(bl.ma_dang_nhap, ug.ma_dang_nhap, nv.ma_dang_nhap) ai, COUNT(*) n FROM bao_cao b
    LEFT JOIN binh_luan bl ON bl.ma_binh_luan=b.ma_binh_luan LEFT JOIN danh_gia g ON g.ma_danh_gia=b.ma_danh_gia LEFT JOIN ung_vien ug ON ug.ma_ung_vien=g.ma_ung_vien
    LEFT JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam LEFT JOIN nha_tuyen_dung nv ON nv.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung
    WHERE b.trang_thai IN ("cho_xu_ly","dang_xem_xet") GROUP BY ai') as $r) $bc[$r['ai']] = (int)$r['n'];
if (get('vp')) $list = array_values(array_filter($list, fn($a) => !empty($vp[$a['ma_dang_nhap']]) || !empty($bc[$a['ma_dang_nhap']])));
$dem = array_column(rows('SELECT vai_tro, COUNT(*) n FROM dang_nhap WHERE vai_tro<>"quan_tri" GROUP BY vai_tro'), 'n', 'vai_tro');
$title = 'Quản lý người dùng';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div class="card">
    <h1 style="font-size:22px">Quản lý người dùng</h1>
    <p class="small muted">Bấm vào tên để xem chi tiết hồ sơ, hoạt động, vi phạm và xử lý tài khoản (khoá, mở khoá, vô hiệu hoá tài khoản không hợp lệ, xác minh công ty…).</p>
    <div class="tabs"><a href="?vt=ung_vien"<?= $vt === 'ung_vien' ? ' class="active"' : '' ?>>👤 Ứng viên <span class="qa-count"><?= $dem['ung_vien'] ?? 0 ?></span></a><a href="?vt=nha_tuyen_dung"<?= $vt === 'nha_tuyen_dung' ? ' class="active"' : '' ?>>🏢 Nhà tuyển dụng <span class="qa-count"><?= $dem['nha_tuyen_dung'] ?? 0 ?></span></a></div>
    <form class="mod-form" style="margin-bottom:12px"><input type="hidden" name="vt" value="<?= $vt ?>"><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Email, tên…">
      <select name="tt"><option value="">Mọi trạng thái</option><?php foreach ($TT as $k => $l): ?><option value="<?= $k ?>"<?= get('tt') === $k ? ' selected' : '' ?>><?= $l[0] ?></option><?php endforeach; ?></select>
      <label class="small" style="display:flex;gap:6px;align-items:center;white-space:nowrap"><input type="checkbox" name="vp" value="1"<?= get('vp') ? ' checked' : '' ?>> Chỉ tài khoản có vi phạm</label>
      <button class="btn btn-primary btn-sm">Lọc</button></form>
    <div class="table-wrap"><table class="table"><thead><tr><th>Tên</th><th>Email</th><th><?= $vt === 'ung_vien' ? 'Hồ sơ / đơn' : 'Tin đăng' ?></th><th>Vi phạm</th><th>Trạng thái</th><th style="width:170px">Thao tác</th></tr></thead><tbody>
    <?php foreach ($list as $a): [$lb, $cl] = $TT[$a['trang_thai']]; $n_vp = $vp[$a['ma_dang_nhap']] ?? 0; $n_bc = $bc[$a['ma_dang_nhap']] ?? 0; ?>
      <tr<?= $n_vp || $n_bc ? ' class="is-flagged"' : '' ?>>
        <td><a href="<?= url('admin/nguoi-dung-chi-tiet.php?id=' . $a['ma_dang_nhap']) ?>"><b><?= e($a['ho_ten'] ?? $a['ten_cong_ty']) ?></b></a><?= $vt === 'nha_tuyen_dung' && $a['da_xac_minh'] ? ' <span class="verified" title="Đã xác minh">✔</span>' : '' ?>
          <div class="small muted">Tạo <?= ngay($a['ngay_tao']) ?></div></td>
        <td><?= e($a['email']) ?><div class="small muted"><?= e($a['sdt_uv'] ?? $a['sdt_ntd'] ?? '') ?></div></td>
        <td class="small"><?= $vt === 'ung_vien' ? ($a['cong_khai'] ? 'Công khai' : 'Riêng tư') . ' · ' . $a['so_don'] . ' đơn' : $a['so_tin'] . ' tin · ' . $a['tin_mo'] . ' đang tuyển' ?></td>
        <td><?= $n_vp ? '<span class="flag-badge flag-xuc_pham">⚠ ' . $n_vp . '</span>' : '' ?><?= $n_bc ? '<span class="report-badge">🚩 ' . $n_bc . '</span>' : '' ?><?= !$n_vp && !$n_bc ? '<span class="muted small">–</span>' : '' ?></td>
        <td><span class="badge badge-<?= $cl ?>"><?= $lb ?></span><?= $a['ly_do_khoa'] && in_array($a['trang_thai'], ['bi_khoa', 'da_xoa']) ? '<div class="small muted" title="' . e($a['ly_do_khoa']) . '">' . e(mb_strimwidth($a['ly_do_khoa'], 0, 40, '…')) . '</div>' : '' ?></td>
        <td class="actions"><form method="post" action="<?= url('admin/nguoi-dung-chi-tiet.php') ?>" class="mod-actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $a['ma_dang_nhap'] ?>">
          <a class="btn btn-ghost btn-sm" href="<?= url('admin/nguoi-dung-chi-tiet.php?id=' . $a['ma_dang_nhap']) ?>">Chi tiết</a>
          <?php if ($a['trang_thai'] === 'hoat_dong'): ?><a class="btn btn-ghost btn-sm danger" href="<?= url('admin/nguoi-dung-chi-tiet.php?id=' . $a['ma_dang_nhap']) ?>#ly_do" title="Khoá cần nhập lý do">🔒 Khoá</a>
          <?php else: ?><button class="btn btn-ghost btn-sm" name="hanh_dong" value="mo" data-confirm="<?= $a['trang_thai'] === 'cho_kich_hoat' ? 'Kích hoạt' : 'Mở khoá' ?> tài khoản này?"><?= $a['trang_thai'] === 'cho_kich_hoat' ? 'Kích hoạt' : 'Mở khoá' ?></button><?php endif; ?>
        </form></td></tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="6" class="empty">Không có tài khoản.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
