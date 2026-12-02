<?php
// FR14 – Quản lý hồ sơ công ty
require '../includes/core.php';
require_role('nha_tuyen_dung');
$c = user()['hs'];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $d = ['ten_cong_ty' => post('ten_cong_ty'), 'so_dien_thoai' => post('so_dien_thoai'), 'dia_chi' => post('dia_chi'), 'website' => post('website'),
          'quy_mo' => post('quy_mo'), 'linh_vuc' => post('linh_vuc'), 'gioi_thieu' => post('gioi_thieu')];
    if (mb_strlen($d['ten_cong_ty']) < 2) $err[] = 'Vui lòng nhập tên công ty.';
    if ($d['website'] !== '' && !preg_match('#^https?://#i', $d['website'])) $err[] = 'Website phải bắt đầu bằng http:// hoặc https://';
    if ($d['quy_mo'] !== '' && !isset(QUY_MO[$d['quy_mo']])) $d['quy_mo'] = '';
    $files = [];
    try {
        if ($f = upload('logo', 'logo', IMG_TYPES, MAX_IMG_SIZE)) $files['logo'] = $f;
        if ($f = upload('anh_bia', 'anh', IMG_TYPES, MAX_IMG_SIZE)) $files['anh_bia'] = $f;
    } catch (RuntimeException $ex) { $err[] = $ex->getMessage(); }
    if (!$err) {
        foreach ($d as $k => $v) if ($v === '') $d[$k] = null;
        $d += $files;
        $set = implode(', ', array_map(fn($k) => "$k=?", array_keys($d)));
        q("UPDATE nha_tuyen_dung SET $set WHERE ma_nha_tuyen_dung=?", array_merge(array_values($d), [$c['ma_nha_tuyen_dung']]));
        foreach ($files as $k => $_) if ($c[$k]) @unlink(UPLOAD_DIR . '/' . $c[$k]);
        flash('success', 'Đã cập nhật hồ sơ công ty.');
        redirect('nha-tuyen-dung/cong-ty.php');
    }
    $c = array_merge($c, $d);
}
$title = 'Hồ sơ công ty';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
      <div class="toolbar"><h1 style="font-size:22px;margin:0">Hồ sơ công ty</h1><a href="<?= url('cong-ty-chi-tiet.php?id=' . $c['ma_nha_tuyen_dung']) ?>" target="_blank">Xem trang công ty ›</a></div>
      <div class="form-grid mt">
        <div class="form-row"><label>Logo công ty</label>
          <!-- [HÌNH] LOGO CÔNG TY: vuông 100×100, PNG/JPG ≤ 500KB -->
          <div style="display:flex;gap:12px;align-items:center"><?= logo_cty($c, 'logo-lg') ?><div><input type="file" name="logo" accept="image/png,image/jpeg,image/webp" data-max="<?= MAX_IMG_SIZE ?>"><div class="hint">Vuông 100×100px, PNG/JPG, ≤ 500 KB</div></div></div></div>
        <div class="form-row"><label>Ảnh bìa</label>
          <!-- [HÌNH] ẢNH BÌA CÔNG TY: 16:9 -->
          <div style="height:110px;margin-bottom:6px"><?= bia_cty($c) ?></div><input type="file" name="anh_bia" accept="image/png,image/jpeg,image/webp" data-max="<?= MAX_IMG_SIZE ?>"><div class="hint">Tỉ lệ 16:9, ≤ 500 KB</div></div>
        <div class="form-row"><label>Tên công ty *</label><input type="text" name="ten_cong_ty" required maxlength="150" value="<?= e($c['ten_cong_ty']) ?>"></div>
        <div class="form-row"><label>Lĩnh vực</label><input type="text" name="linh_vuc" maxlength="150" value="<?= e($c['linh_vuc']) ?>"></div>
        <div class="form-row"><label>Quy mô</label><select name="quy_mo"><option value="">– Chọn –</option><?php foreach (QUY_MO as $k => $l): ?><option value="<?= $k ?>"<?= $c['quy_mo'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label>Số điện thoại</label><input type="tel" name="so_dien_thoai" maxlength="20" value="<?= e($c['so_dien_thoai']) ?>"></div>
        <div class="form-row"><label>Địa chỉ</label><input type="text" name="dia_chi" maxlength="255" value="<?= e($c['dia_chi']) ?>"></div>
        <div class="form-row"><label>Website</label><input type="url" name="website" maxlength="255" value="<?= e($c['website']) ?>" placeholder="https://"></div>
      </div>
      <div class="form-row"><label>Giới thiệu công ty</label><textarea name="gioi_thieu" style="min-height:160px"><?= e($c['gioi_thieu']) ?></textarea></div>
      <button class="btn btn-accent">Lưu thay đổi</button>
    </form>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
