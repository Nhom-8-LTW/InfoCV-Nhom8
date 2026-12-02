<?php
// FR21 – Quản lý danh mục: ngành nghề, địa điểm, cấp bậc – Thêm, Sửa, Xoá (không xoá được mục đang có tin), sắp thứ tự cấp bậc
require '../includes/core.php';
require_role('quan_tri');
$LOAI = [
  'nganh'    => ['Ngành nghề', 'danh_muc', 'ma_danh_muc', 'ten_danh_muc', '🗂'],
  'dia_diem' => ['Địa điểm', 'dia_diem', 'ma_dia_diem', 'ten_dia_diem', '📍'],
  'cap_bac'  => ['Cấp bậc', 'cap_bac', 'ma_cap_bac', 'ten_cap_bac', '🎖'],
];
$l = isset($LOAI[get('loai', post('loai'))]) ? get('loai', post('loai')) : 'nganh';
[$lbl, $tb, $pk, $col] = $LOAI[$l];   // tên bảng/cột lấy từ mảng cố định => không bị SQL Injection
$fk = $pk;                             // cột khoá ngoại trong viec_lam trùng tên khoá chính
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $ten = trim(mb_substr(post('ten'), 0, 100)); $id = (int)post('id'); $hd = post('hanh_dong');
    try {
        if ($hd === 'xoa') {
            $n = (int)val("SELECT COUNT(*) FROM viec_lam WHERE $fk=?", [$id]);
            if ($n) flash('error', "Không xoá được: mục này đang được dùng bởi $n tin tuyển dụng. Hãy đổi tên hoặc chuyển các tin sang mục khác trước.");
            else { q("DELETE FROM $tb WHERE $pk=?", [$id]); flash('success', 'Đã xoá ' . mb_strtolower($lbl) . '.'); }
        } elseif ($hd === 'len' || $hd === 'xuong') {
            // Đổi thứ tự cấp bậc với mục liền kề
            $ds = rows('SELECT ma_cap_bac, thu_tu FROM cap_bac ORDER BY thu_tu, ma_cap_bac');
            $i = array_search($id, array_map('intval', array_column($ds, 'ma_cap_bac')));
            $j = $hd === 'len' ? $i - 1 : $i + 1;
            if ($i !== false && isset($ds[$j])) {
                foreach ($ds as $k => $r) q('UPDATE cap_bac SET thu_tu=? WHERE ma_cap_bac=?', [$k + 1, $r['ma_cap_bac']]);   // chuẩn hoá 1..n
                q('UPDATE cap_bac SET thu_tu=? WHERE ma_cap_bac=?', [$j + 1, $ds[$i]['ma_cap_bac']]);
                q('UPDATE cap_bac SET thu_tu=? WHERE ma_cap_bac=?', [$i + 1, $ds[$j]['ma_cap_bac']]);
            }
        } elseif ($ten === '') flash('error', 'Tên không được để trống.');
        elseif ($hd === 'sua' && $id) {
            q("UPDATE $tb SET $col=? WHERE $pk=?", [$ten, $id]);
            if ($tb === 'danh_muc') q('UPDATE danh_muc SET bieu_tuong=? WHERE ma_danh_muc=?', [mb_substr(post('bieu_tuong'), 0, 50) ?: null, $id]);
            flash('success', 'Đã cập nhật "' . e($ten) . '".');
        } else {
            if ($tb === 'danh_muc') q('INSERT INTO danh_muc (ten_danh_muc, bieu_tuong, ma_quan_tri) VALUES (?,?,?)', [$ten, mb_substr(post('bieu_tuong'), 0, 50) ?: null, user()['hs']['ma_quan_tri']]);
            elseif ($tb === 'cap_bac') q('INSERT INTO cap_bac (ten_cap_bac, thu_tu) VALUES (?, (SELECT m FROM (SELECT COALESCE(MAX(thu_tu),0)+1 m FROM cap_bac) x))', [$ten]);
            else q('INSERT INTO dia_diem (ten_dia_diem) VALUES (?)', [$ten]);
            flash('success', 'Đã thêm ' . mb_strtolower($lbl) . ' "' . e($ten) . '".');
        }
    } catch (PDOException $ex) {
        if ($ex->getCode() !== '23000') throw $ex;
        flash('error', 'Tên "' . e($ten) . '" đã tồn tại.');
    }
    redirect('admin/danh-muc.php?loai=' . $l . (get('q') !== '' ? '&q=' . urlencode(get('q')) : ''));
}
$dem = [];
foreach ($LOAI as $k => $v) $dem[$k] = (int)val("SELECT COUNT(*) FROM {$v[1]}");
$w = get('q') !== '' ? " WHERE t.$col LIKE ?" : '';
$list = rows("SELECT t.*, t.$pk id, t.$col ten,
    (SELECT COUNT(*) FROM viec_lam v WHERE v.$fk=t.$pk) so_tin,
    (SELECT COUNT(*) FROM viec_lam v WHERE v.$fk=t.$pk AND v.trang_thai='dang_tuyen') dang_tuyen
  FROM $tb t$w ORDER BY " . ($tb === 'cap_bac' ? 'thu_tu, ma_cap_bac' : "t.$col"), $w ? ['%' . get('q') . '%'] : []);
$sua = (int)get('sua');
$title = 'Quản lý danh mục';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div class="card">
    <h1 style="font-size:22px">Quản lý danh mục</h1>
    <p class="small muted">Danh mục dùng cho tin tuyển dụng và bộ lọc tìm việc. Sửa tên sẽ cập nhật ngay trên mọi tin; chỉ xoá được mục chưa có tin nào.</p>
    <div class="tabs"><?php foreach ($LOAI as $k => $v): ?><a href="?loai=<?= $k ?>"<?= $l === $k ? ' class="active"' : '' ?>><?= $v[4] ?> <?= $v[0] ?> <span class="qa-count"><?= $dem[$k] ?></span></a><?php endforeach; ?></div>

    <div class="dm-bar">
      <form method="post" class="dm-add"><?= csrf_field() ?><input type="hidden" name="loai" value="<?= $l ?>"><input type="hidden" name="hanh_dong" value="them">
        <input type="text" name="ten" required maxlength="100" placeholder="Tên <?= mb_strtolower($lbl) ?> mới…" aria-label="Tên <?= mb_strtolower($lbl) ?> mới">
        <?php if ($tb === 'danh_muc'): ?><input type="text" name="bieu_tuong" maxlength="50" placeholder="Biểu tượng (tuỳ chọn)" aria-label="Biểu tượng" style="max-width:190px"><?php endif; ?>
        <button class="btn btn-accent">＋ Thêm</button></form>
      <form class="dm-search"><input type="hidden" name="loai" value="<?= $l ?>"><input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Tìm <?= mb_strtolower($lbl) ?>…"><button class="btn btn-ghost btn-sm">Tìm</button></form>
    </div>

    <div class="table-wrap"><table class="table dm-table"><thead><tr><?php if ($tb === 'cap_bac'): ?><th style="width:70px">Thứ tự</th><?php endif; ?><th>Tên <?= mb_strtolower($lbl) ?></th><?php if ($tb === 'danh_muc'): ?><th>Biểu tượng</th><?php endif; ?><th>Tin tuyển dụng</th><th style="width:190px">Thao tác</th></tr></thead><tbody>
    <?php foreach ($list as $i => $r): $dang_sua = $sua === (int)$r['id']; ?>
      <tr id="dm-<?= $r['id'] ?>"<?= $dang_sua ? ' class="is-editing"' : '' ?>>
        <?php if ($tb === 'cap_bac'): ?><td><form method="post" class="dm-order"><?= csrf_field() ?><input type="hidden" name="loai" value="<?= $l ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
          <button class="btn btn-ghost btn-sm" name="hanh_dong" value="len" aria-label="Lên"<?= $i === 0 ? ' disabled' : '' ?>>↑</button><button class="btn btn-ghost btn-sm" name="hanh_dong" value="xuong" aria-label="Xuống"<?= $i === count($list) - 1 ? ' disabled' : '' ?>>↓</button></form></td><?php endif; ?>
        <?php if ($dang_sua): ?>
          <td colspan="<?= $tb === 'danh_muc' ? 2 : 1 ?>"><form method="post" class="dm-edit" id="f-sua"><?= csrf_field() ?><input type="hidden" name="loai" value="<?= $l ?>"><input type="hidden" name="hanh_dong" value="sua"><input type="hidden" name="id" value="<?= $r['id'] ?>">
            <input type="text" name="ten" value="<?= e($r['ten']) ?>" required maxlength="100" autofocus aria-label="Tên mới">
            <?php if ($tb === 'danh_muc'): ?><input type="text" name="bieu_tuong" value="<?= e($r['bieu_tuong'] ?? '') ?>" maxlength="50" placeholder="Biểu tượng" aria-label="Biểu tượng" style="max-width:160px"><?php endif; ?></form></td>
        <?php else: ?>
          <td><b><?= e($r['ten']) ?></b></td><?php if ($tb === 'danh_muc'): ?><td class="small muted"><?= e($r['bieu_tuong'] ?? '–') ?></td><?php endif; ?>
        <?php endif; ?>
        <td><?= $r['so_tin'] ? '<b>' . $r['so_tin'] . '</b> tin <span class="small muted">(' . $r['dang_tuyen'] . ' đang tuyển)</span>' : '<span class="muted">Chưa có tin</span>' ?></td>
        <td class="actions">
          <?php if ($dang_sua): ?>
            <button class="btn btn-primary btn-sm" form="f-sua">💾 Lưu</button> <a class="btn btn-ghost btn-sm" href="?loai=<?= $l ?>#dm-<?= $r['id'] ?>">Huỷ</a>
          <?php else: ?>
            <a class="btn btn-ghost btn-sm" href="?loai=<?= $l ?>&sua=<?= $r['id'] ?>#dm-<?= $r['id'] ?>">✎ Sửa</a>
            <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="loai" value="<?= $l ?>"><input type="hidden" name="id" value="<?= $r['id'] ?>">
              <button class="btn btn-ghost btn-sm danger" name="hanh_dong" value="xoa"<?= $r['so_tin'] ? ' disabled title="Đang có ' . $r['so_tin'] . ' tin dùng mục này – không thể xoá"' : ' data-confirm="Xoá ' . e(mb_strtolower($lbl)) . ' &quot;' . e($r['ten']) . '&quot;?"' ?>>🗑 Xoá</button></form>
          <?php endif; ?>
        </td></tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="5" class="empty">Không tìm thấy mục nào.</td></tr><?php endif; ?>
    </tbody></table></div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
