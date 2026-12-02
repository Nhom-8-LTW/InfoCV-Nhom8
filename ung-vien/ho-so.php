<?php
// FR09 – Quản lý hồ sơ ứng viên
require '../includes/core.php';
require_role('ung_vien');
$hs = user()['hs'];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $d = ['ho_ten' => post('ho_ten'), 'so_dien_thoai' => post('so_dien_thoai'), 'ngay_sinh' => post('ngay_sinh'), 'dia_chi' => post('dia_chi'),
          'vi_tri_mong_muon' => post('vi_tri_mong_muon'), 'hoc_van' => post('hoc_van'), 'kinh_nghiem' => post('kinh_nghiem'), 'ky_nang' => post('ky_nang'), 'cong_khai' => post('cong_khai') ? 1 : 0];
    if (mb_strlen($d['ho_ten']) < 2) $err[] = 'Vui lòng nhập họ tên.';
    if ($d['so_dien_thoai'] !== '' && !preg_match('/^0\d{9,10}$/', $d['so_dien_thoai'])) $err[] = 'Số điện thoại không hợp lệ.';
    if ($d['ngay_sinh'] !== '' && (!strtotime($d['ngay_sinh']) || $d['ngay_sinh'] > date('Y-m-d', strtotime('-15 years')))) $err[] = 'Ngày sinh không hợp lệ.';
    try { $anh = upload('anh_dai_dien', 'anh', IMG_TYPES, MAX_IMG_SIZE); } catch (RuntimeException $ex) { $err[] = $ex->getMessage(); }
    if (!$err) {
        foreach ($d as $k => $v) if ($v === '') $d[$k] = null;
        q('UPDATE ung_vien SET ho_ten=?, so_dien_thoai=?, ngay_sinh=?, dia_chi=?, vi_tri_mong_muon=?, hoc_van=?, kinh_nghiem=?, ky_nang=?, cong_khai=?' . (!empty($anh) ? ', anh_dai_dien=?' : '') . ' WHERE ma_ung_vien=?',
          array_merge(array_values($d), !empty($anh) ? [$anh] : [], [$hs['ma_ung_vien']]));
        flash('success', 'Đã cập nhật hồ sơ.');
        redirect('ung-vien/ho-so.php');
    }
    $hs = array_merge($hs, $d);
}
$title = 'Hồ sơ của tôi';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="card"><?= csrf_field() ?>
      <h1 style="font-size:22px">Hồ sơ của tôi</h1>
      <div style="display:flex;gap:16px;align-items:center;margin-bottom:16px">
        <?= avatar($hs['anh_dai_dien'], $hs['ho_ten'], 96) ?>
        <div><label for="anh"><b>Ảnh đại diện</b></label><br><input id="anh" type="file" name="anh_dai_dien" accept="image/png,image/jpeg,image/webp" data-max="<?= MAX_IMG_SIZE ?>"><div class="hint">JPG/PNG/WebP, tối đa 500 KB.</div></div>
      </div>
      <div class="form-grid">
        <div class="form-row"><label>Họ và tên *</label><input type="text" name="ho_ten" required maxlength="100" value="<?= e($hs['ho_ten']) ?>"></div>
        <div class="form-row"><label>Email</label><input type="email" value="<?= e(user()['email']) ?>" disabled></div>
        <div class="form-row"><label>Số điện thoại</label><input type="tel" name="so_dien_thoai" value="<?= e($hs['so_dien_thoai']) ?>"></div>
        <div class="form-row"><label>Ngày sinh</label><input type="date" name="ngay_sinh" value="<?= e($hs['ngay_sinh']) ?>"></div>
        <div class="form-row"><label>Địa chỉ</label><input type="text" name="dia_chi" maxlength="255" value="<?= e($hs['dia_chi']) ?>"></div>
        <div class="form-row"><label>Vị trí mong muốn</label><input type="text" name="vi_tri_mong_muon" maxlength="150" value="<?= e($hs['vi_tri_mong_muon']) ?>"></div>
      </div>
      <div class="form-row"><label>Học vấn</label><textarea name="hoc_van" placeholder="Trường, chuyên ngành, thời gian, GPA…"><?= e($hs['hoc_van']) ?></textarea></div>
      <div class="form-row"><label>Kinh nghiệm làm việc</label><textarea name="kinh_nghiem" placeholder="Công ty, vị trí, thời gian, công việc chính…"><?= e($hs['kinh_nghiem']) ?></textarea></div>
      <div class="form-row"><label>Kỹ năng</label><textarea name="ky_nang" placeholder="Ví dụ: HTML, CSS, PHP, MySQL, tiếng Anh giao tiếp…"><?= e($hs['ky_nang']) ?></textarea></div>
      <label class="opt" style="display:flex;gap:8px;margin-bottom:16px"><input type="checkbox" name="cong_khai" value="1"<?= $hs['cong_khai'] ? ' checked' : '' ?>> Cho phép nhà tuyển dụng tìm thấy hồ sơ của tôi (công khai)</label>
      <button class="btn btn-accent">Lưu hồ sơ</button>
    </form>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
