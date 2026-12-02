<?php
// Quản lý banner quảng cáo (bảng quang_cao)
require '../includes/core.php';
require_role('quan_tri');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('xoa')) { q('DELETE FROM quang_cao WHERE ma_quang_cao=?', [(int)post('xoa')]); flash('success', 'Đã xoá.'); }
    elseif (post('doi')) { q('UPDATE quang_cao SET trang_thai=IF(trang_thai="hien_thi","tam_an","hien_thi") WHERE ma_quang_cao=?', [(int)post('doi')]); }
    else {
        try {
            $img = upload('hinh_anh', 'anh', IMG_TYPES, MAX_IMG_SIZE);
            if (!$img) throw new RuntimeException('Chọn hình banner.');
            $bd = post('ngay_bat_dau'); $kt = post('ngay_ket_thuc');
            if (!strtotime($bd) || !strtotime($kt) || $bd > $kt) throw new RuntimeException('Khoảng ngày không hợp lệ.');
            $vt = in_array(post('vi_tri'), ['trang_chu', 'thanh_ben', 'chi_tiet_viec']) ? post('vi_tri') : 'thanh_ben';
            $link = post('duong_dan_lien_ket');
            if ($link !== '' && !preg_match('#^(https?://|[a-z0-9-]+\.php)#i', $link)) throw new RuntimeException('Liên kết không hợp lệ.');
            q('INSERT INTO quang_cao (ma_quan_tri, tieu_de, hinh_anh, duong_dan_lien_ket, vi_tri, ngay_bat_dau, ngay_ket_thuc) VALUES (?,?,?,?,?,?,?)', [user()['hs']['ma_quan_tri'], mb_substr(post('tieu_de'), 0, 150) ?: 'Banner', $img, $link ?: null, $vt, $bd, $kt]);
            flash('success', 'Đã thêm banner.');
        } catch (PDOException $ex) { flash('error', 'Không lưu được banner, vui lòng thử lại.'); }
        catch (RuntimeException $ex) { flash('error', e($ex->getMessage())); }
    }
    redirect('admin/quang-cao.php');
}
$list = rows('SELECT * FROM quang_cao ORDER BY ngay_bat_dau DESC');
$title = 'Quảng cáo';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
      <h1 style="font-size:22px">Thêm banner quảng cáo</h1>
      <div class="form-grid">
        <div class="form-row"><label>Tiêu đề</label><input type="text" name="tieu_de" maxlength="150" required></div>
        <div class="form-row"><label>Vị trí</label><select name="vi_tri"><option value="thanh_ben">Thanh bên (300×250)</option><option value="chi_tiet_viec">Trang chi tiết việc (300×250)</option><option value="trang_chu">Trang chủ – banner đầu trang (1200×750)</option></select></div>
        <div class="form-row"><label>Từ ngày</label><input type="date" name="ngay_bat_dau" required value="<?= date('Y-m-d') ?>"></div>
        <div class="form-row"><label>Đến ngày</label><input type="date" name="ngay_ket_thuc" required value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
        <div class="form-row"><label>Liên kết</label><input type="text" name="duong_dan_lien_ket" placeholder="https://… hoặc tin-tuc.php"></div>
        <!-- [HÌNH] BANNER QUẢNG CÁO: 300×250 (thanh bên) hoặc 1200×750 (trang chủ), ≤ 500KB -->
        <div class="form-row"><label>Hình banner</label><input type="file" name="hinh_anh" required accept="image/png,image/jpeg,image/webp" data-max="<?= MAX_IMG_SIZE ?>"><div class="hint">≤ 500 KB</div></div>
      </div>
      <button class="btn btn-accent">Thêm banner</button>
    </form>
    <div class="card table-wrap"><table class="table"><thead><tr><th>Banner</th><th>Vị trí</th><th>Thời gian</th><th>Trạng thái</th><th></th></tr></thead><tbody>
    <?php foreach ($list as $q): ?><tr><td><div style="width:120px"><?= anh($q['hinh_anh'], 'BANNER', '', $q['tieu_de']) ?></div><?= e($q['tieu_de']) ?></td><td><?= e(['trang_chu' => 'Trang chủ', 'thanh_ben' => 'Thanh bên', 'chi_tiet_viec' => 'Trang chi tiết việc'][$q['vi_tri']] ?? $q['vi_tri']) ?></td><td><?= ngay($q['ngay_bat_dau']) ?> – <?= ngay($q['ngay_ket_thuc']) ?></td>
      <td><?= $q['trang_thai'] === 'hien_thi' ? '<span class="badge badge-green">Hiển thị</span>' : '<span class="badge badge-gray">' . e($q['trang_thai']) . '</span>' ?></td>
      <td class="actions"><form method="post"><?= csrf_field() ?><input type="hidden" name="doi" value="<?= $q['ma_quang_cao'] ?>"><button class="btn btn-ghost btn-sm"><?= $q['trang_thai'] === 'hien_thi' ? 'Tạm ẩn' : 'Hiển thị' ?></button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="xoa" value="<?= $q['ma_quang_cao'] ?>"><button class="btn btn-ghost btn-sm" data-confirm="Xoá banner?">Xoá</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
