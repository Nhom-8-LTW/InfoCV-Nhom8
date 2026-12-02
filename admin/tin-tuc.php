<?php
// FR21 – Đăng, chỉnh sửa, quản lý bài viết tin tức – cẩm nang
require '../includes/core.php';
require_role('quan_tri');
$id = (int)get('id', post('id'));
$t = $id ? row('SELECT * FROM tin_tuc WHERE ma_tin_tuc=?', [$id]) : null;
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('xoa')) { q('DELETE FROM tin_tuc WHERE ma_tin_tuc=?', [(int)post('xoa')]); flash('success', 'Đã xoá bài viết.'); redirect('admin/tin-tuc.php'); }
    $d = ['tieu_de' => post('tieu_de'), 'chuyen_muc' => post('chuyen_muc'), 'tom_tat' => mb_substr(post('tom_tat'), 0, 300), 'noi_dung' => post('noi_dung'), 'trang_thai' => post('trang_thai')];
    if (mb_strlen($d['tieu_de']) < 5) $err[] = 'Tiêu đề tối thiểu 5 ký tự.';
    if (!isset(CHUYEN_MUC[$d['chuyen_muc']])) $err[] = 'Chọn chuyên mục.';
    if (!in_array($d['trang_thai'], ['nhap', 'dang', 'an'])) $d['trang_thai'] = 'nhap';
    if (mb_strlen($d['noi_dung']) < 20) $err[] = 'Nội dung quá ngắn.';
    try { if ($f = upload('anh_bia', 'anh', IMG_TYPES, 1024 * 1024)) $d['anh_bia'] = $f; } catch (RuntimeException $ex) { $err[] = $ex->getMessage(); }
    if (!$err) {
        if ($id) q('UPDATE tin_tuc SET ' . implode(', ', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE ma_tin_tuc=?', array_merge(array_values($d), [$id]));
        else { $d['ma_quan_tri'] = user()['hs']['ma_quan_tri']; q('INSERT INTO tin_tuc (' . implode(',', array_keys($d)) . ') VALUES (?' . str_repeat(',?', count($d) - 1) . ')', array_values($d)); }
        flash('success', 'Đã lưu bài viết.');
        redirect('admin/tin-tuc.php');
    }
    $t = array_merge($t ?? [], $d);
}
$editing = $id || get('moi') || $err;
$list = $editing ? [] : rows('SELECT t.*, (SELECT COUNT(*) FROM binh_luan b WHERE b.ma_tin_tuc=t.ma_tin_tuc) so_bl FROM tin_tuc t ORDER BY ngay_dang DESC');
$title = 'Quản lý tin tức';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
  <?php if ($editing): ?>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <h1 style="font-size:22px"><?= $id ? 'Sửa bài viết' : 'Viết bài mới' ?></h1>
      <div class="form-row"><label>Tiêu đề *</label><input type="text" name="tieu_de" required maxlength="200" value="<?= e($t['tieu_de'] ?? '') ?>"></div>
      <div class="form-grid">
        <div class="form-row"><label>Chuyên mục</label><select name="chuyen_muc"><?php foreach (CHUYEN_MUC as $k => $l): ?><option value="<?= $k ?>"<?= ($t['chuyen_muc'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label>Trạng thái</label><select name="trang_thai"><?php foreach (['nhap' => 'Bản nháp', 'dang' => 'Đăng', 'an' => 'Ẩn'] as $k => $l): ?><option value="<?= $k ?>"<?= ($t['trang_thai'] ?? 'nhap') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
      </div>
      <!-- [HÌNH] ẢNH ĐẠI DIỆN BÀI VIẾT: rộng 800px, ≤ 1MB -->
      <div class="form-row"><label>Ảnh đại diện</label><input type="file" name="anh_bia" accept="image/png,image/jpeg,image/webp" data-max="1048576"><div class="hint">Rộng 800px, JPG/WebP, ≤ 1 MB<?= !empty($t['anh_bia']) ? ' · đã có ảnh' : '' ?></div></div>
      <div class="form-row"><label>Tóm tắt</label><textarea name="tom_tat" maxlength="300" style="min-height:70px"><?= e($t['tom_tat'] ?? '') ?></textarea></div>
      <div class="form-row"><label>Nội dung *</label><textarea name="noi_dung" required style="min-height:300px"><?= e($t['noi_dung'] ?? '') ?></textarea></div>
      <button class="btn btn-accent">Lưu bài viết</button> <a class="btn btn-ghost" href="tin-tuc.php">Huỷ</a>
    </form>
  <?php else: ?>
    <div class="card table-wrap">
      <div class="toolbar"><h1 style="font-size:22px;margin:0">Tin tức – cẩm nang</h1><a class="btn btn-accent btn-sm" href="?moi=1">➕ Viết bài mới</a></div>
      <table class="table"><thead><tr><th>Tiêu đề</th><th>Chuyên mục</th><th>Trạng thái</th><th>Lượt xem</th><th>Ngày</th><th></th></tr></thead><tbody>
      <?php foreach ($list as $r): ?><tr><td><a href="<?= url('tin-tuc-chi-tiet.php?id=' . $r['ma_tin_tuc']) ?>" target="_blank"><?= e($r['tieu_de']) ?></a><div class="small muted"><?= $r['so_bl'] ?> bình luận</div></td><td><?= e(CHUYEN_MUC[$r['chuyen_muc']]) ?></td>
        <td><span class="badge badge-<?= ['dang' => 'green', 'nhap' => 'orange', 'an' => 'gray'][$r['trang_thai']] ?>"><?= ['dang' => 'Đã đăng', 'nhap' => 'Nháp', 'an' => 'Ẩn'][$r['trang_thai']] ?></span></td><td><?= $r['luot_xem'] ?></td><td><?= ngay($r['ngay_dang']) ?></td>
        <td class="actions"><a class="btn btn-ghost btn-sm" href="?id=<?= $r['ma_tin_tuc'] ?>">Sửa</a><form method="post"><?= csrf_field() ?><input type="hidden" name="xoa" value="<?= $r['ma_tin_tuc'] ?>"><button class="btn btn-ghost btn-sm" data-confirm="Xoá bài viết?">Xoá</button></form></td></tr><?php endforeach; ?>
      </tbody></table>
    </div>
  <?php endif; ?>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
