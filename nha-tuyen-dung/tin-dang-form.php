<?php
// FR15 – Đăng / sửa tin tuyển dụng (tin mới hoặc tin sửa => chờ duyệt)
require '../includes/core.php';
require_login();
// Chỉ nhà tuyển dụng sửa được nội dung tin của mình. Quản trị viên chỉ xem, duyệt, từ chối, gỡ / ẩn tin (admin/duyet-tin.php),
// không chỉnh sửa vì mô tả và chính sách là của nhà tuyển dụng.
require_role('nha_tuyen_dung');
$id = (int)get('id', post('id'));
$ntd = user()['hs']['ma_nha_tuyen_dung'];
$v = $id ? row('SELECT * FROM viec_lam WHERE ma_viec_lam=? AND ma_nha_tuyen_dung=?', [$id, $ntd]) : null;
if ($id && !$v) redirect('nha-tuyen-dung/tin-dang.php');
$v = $v ?: ['tieu_de' => '', 'ma_danh_muc' => '', 'ma_dia_diem' => '', 'ma_cap_bac' => 2, 'hinh_thuc' => 'toan_thoi_gian', 'kinh_nghiem' => 'khong_yeu_cau', 'so_luong' => 1,
            'luong_toi_thieu' => '', 'luong_toi_da' => '', 'dia_chi_lam_viec' => '', 'han_nop' => date('Y-m-d', strtotime('+30 days')), 'mo_ta' => '', 'yeu_cau' => '', 'quyen_loi' => '', 'thu_nhap' => '', 'thoi_gian_lam_viec' => '', 'hoc_van' => 'khong_yeu_cau', 'tu_khoa' => ''];
$err = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $f = [];
    foreach (['tieu_de', 'ma_danh_muc', 'ma_dia_diem', 'ma_cap_bac', 'hinh_thuc', 'kinh_nghiem', 'so_luong', 'dia_chi_lam_viec', 'han_nop', 'mo_ta', 'yeu_cau', 'quyen_loi', 'thu_nhap', 'thoi_gian_lam_viec', 'hoc_van', 'tu_khoa'] as $k) $f[$k] = post($k);
    $f['luong_toi_thieu'] = post('thoa_thuan') ? null : (post('luong_toi_thieu') === '' ? null : (int)round((float)str_replace(',', '.', post('luong_toi_thieu')) * 1000000));
    $f['luong_toi_da'] = post('thoa_thuan') ? null : (post('luong_toi_da') === '' ? null : (int)round((float)str_replace(',', '.', post('luong_toi_da')) * 1000000));
    if (mb_strlen($f['tieu_de']) < 5 || mb_strlen($f['tieu_de']) > 200) $err[] = 'Tiêu đề từ 5 đến 200 ký tự.';
    if (mb_strlen($f['dia_chi_lam_viec'] ?? '') > 255) $err[] = 'Địa chỉ làm việc tối đa 255 ký tự.';
    foreach (['luong_toi_thieu', 'luong_toi_da'] as $k)
        if ($f[$k] !== null && ($f[$k] < 0 || $f[$k] > 999000000)) { $err[] = 'Mức lương phải từ 0 đến 999 triệu.'; break; }
    if (!val('SELECT 1 FROM danh_muc WHERE ma_danh_muc=?', [(int)$f['ma_danh_muc']])) $err[] = 'Chọn ngành nghề.';
    if (!val('SELECT 1 FROM dia_diem WHERE ma_dia_diem=?', [(int)$f['ma_dia_diem']])) $err[] = 'Chọn địa điểm.';
    if (!val('SELECT 1 FROM cap_bac WHERE ma_cap_bac=?', [(int)$f['ma_cap_bac']])) $err[] = 'Chọn cấp bậc.';
    if (!isset(HINH_THUC[$f['hinh_thuc']])) $err[] = 'Hình thức không hợp lệ.';
    if (!isset(KINH_NGHIEM[$f['kinh_nghiem']])) $err[] = 'Kinh nghiệm không hợp lệ.';
    if (!isset(HOC_VAN[$f['hoc_van']])) $f['hoc_van'] = 'khong_yeu_cau';
    $f['thoi_gian_lam_viec'] = mb_substr($f['thoi_gian_lam_viec'], 0, 255);
    $f['tu_khoa'] = mb_substr(implode(', ', array_filter(array_map('trim', explode(',', $f['tu_khoa'])))), 0, 255);
    if ($f['luong_toi_thieu'] && $f['luong_toi_da'] && $f['luong_toi_thieu'] > $f['luong_toi_da']) $err[] = 'Lương tối thiểu không được lớn hơn lương tối đa.';
    if (!strtotime($f['han_nop']) || $f['han_nop'] < date('Y-m-d') || $f['han_nop'] > date('Y-m-d', strtotime('+90 days'))) $err[] = 'Hạn nộp phải từ hôm nay đến tối đa 90 ngày.';
    if (mb_strlen($f['mo_ta']) < 20) $err[] = 'Mô tả công việc tối thiểu 20 ký tự.';
    $f['so_luong'] = max(1, min(999, (int)$f['so_luong']));
    if (!$err) {
        foreach (['dia_chi_lam_viec', 'yeu_cau', 'quyen_loi', 'thu_nhap', 'thoi_gian_lam_viec', 'tu_khoa'] as $k) if ($f[$k] === '') $f[$k] = null;
        $cols = array_keys($f);
        if ($id) {
            q('UPDATE viec_lam SET ' . implode(', ', array_map(fn($k) => "$k=?", $cols)) . ', trang_thai="cho_duyet" WHERE ma_viec_lam=?', array_merge(array_values($f), [$id]));
        } else {
            q('INSERT INTO viec_lam (ma_nha_tuyen_dung, ' . implode(',', $cols) . ') VALUES (?' . str_repeat(',?', count($cols)) . ')', array_merge([$ntd], array_values($f)));
            global $db; $id = (int)$db->lastInsertId();
        }
        foreach (rows('SELECT ma_dang_nhap FROM quan_tri_vien') as $a) notify($a['ma_dang_nhap'], 'Tin "' . $f['tieu_de'] . '" đang chờ duyệt', 'admin/duyet-tin.php');
        flash('success', 'Đã lưu tin. Tin sẽ hiển thị sau khi quản trị viên duyệt.');
        redirect('nha-tuyen-dung/tin-dang.php');
    }
    $v = array_merge($v, $f);
}
$tr = fn($x) => $x ? rtrim(rtrim(number_format($x / 1000000, 1, '.', ''), '0'), '.') : '';
$title = $id ? 'Sửa tin tuyển dụng' : 'Đăng tin tuyển dụng';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <?php if ($err): ?><div class="alert alert-error">✖ <?= implode('<br>', array_map('e', $err)) ?></div><?php endif; ?>
    <form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <h1 style="font-size:22px"><?= $title ?></h1>
      <?php if ($id): ?><div class="alert alert-info">ℹ Sau khi sửa, tin sẽ chuyển về trạng thái <b>Chờ duyệt</b>.</div><?php endif; ?>
      <div class="form-row mt"><label>Tiêu đề tin *</label><input type="text" name="tieu_de" required maxlength="200" value="<?= e($v['tieu_de']) ?>" placeholder="VD: Nhân viên kinh doanh phần mềm"></div>
      <div class="form-grid">
        <div class="form-row"><label>Ngành nghề *</label><select name="ma_danh_muc" required><option value="">– Chọn –</option><?php foreach (rows('SELECT * FROM danh_muc ORDER BY ten_danh_muc') as $m): ?><option value="<?= $m['ma_danh_muc'] ?>"<?= $v['ma_danh_muc'] == $m['ma_danh_muc'] ? ' selected' : '' ?>><?= e($m['ten_danh_muc']) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label>Địa điểm *</label><select name="ma_dia_diem" required><option value="">– Chọn –</option><?php foreach (rows('SELECT * FROM dia_diem') as $d): ?><option value="<?= $d['ma_dia_diem'] ?>"<?= $v['ma_dia_diem'] == $d['ma_dia_diem'] ? ' selected' : '' ?>><?= e($d['ten_dia_diem']) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label>Cấp bậc *</label><select name="ma_cap_bac"><?php foreach (rows('SELECT * FROM cap_bac ORDER BY thu_tu') as $c): ?><option value="<?= $c['ma_cap_bac'] ?>"<?= $v['ma_cap_bac'] == $c['ma_cap_bac'] ? ' selected' : '' ?>><?= e($c['ten_cap_bac']) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label>Hình thức *</label><select name="hinh_thuc"><?php foreach (HINH_THUC as $k => $l): ?><option value="<?= $k ?>"<?= $v['hinh_thuc'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label>Kinh nghiệm *</label><select name="kinh_nghiem"><?php foreach (KINH_NGHIEM as $k => $l): ?><option value="<?= $k ?>"<?= $v['kinh_nghiem'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label>Học vấn tối thiểu</label><select name="hoc_van"><?php foreach (HOC_VAN as $k => $l): ?><option value="<?= $k ?>"<?= ($v['hoc_van'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="form-row"><label>Số lượng tuyển</label><input type="number" name="so_luong" min="1" max="999" value="<?= (int)$v['so_luong'] ?>"></div>
        <div class="form-row"><label>Lương tối thiểu (triệu)</label><input type="number" step="0.5" min="0" name="luong_toi_thieu" value="<?= e($tr($v['luong_toi_thieu'])) ?>"></div>
        <div class="form-row"><label>Lương tối đa (triệu)</label><input type="number" step="0.5" min="0" name="luong_toi_da" value="<?= e($tr($v['luong_toi_da'])) ?>"></div>
      </div>
      <label class="opt" style="display:flex;gap:8px;margin:-4px 0 14px"><input type="checkbox" name="thoa_thuan" value="1"<?= !$v['luong_toi_thieu'] && !$v['luong_toi_da'] && $v['tieu_de'] ? ' checked' : '' ?>> Lương thoả thuận</label>
      <div class="form-grid">
        <div class="form-row"><label>Địa chỉ làm việc</label><input type="text" name="dia_chi_lam_viec" maxlength="255" value="<?= e($v['dia_chi_lam_viec']) ?>"></div>
        <div class="form-row"><label>Hạn nộp hồ sơ *</label><input type="date" name="han_nop" required min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+90 days')) ?>" value="<?= e($v['han_nop']) ?>"></div>
      </div>
      <div class="form-grid">
        <div class="form-row"><label>Thời gian làm việc</label><input type="text" name="thoi_gian_lam_viec" maxlength="255" value="<?= e($v['thoi_gian_lam_viec'] ?? '') ?>" placeholder="VD: Thứ 2 – Thứ 6, 8:00 – 17:30"></div>
        <div class="form-row"><label>Chuyên môn / kỹ năng</label><input type="text" name="tu_khoa" maxlength="255" value="<?= e($v['tu_khoa'] ?? '') ?>" placeholder="VD: PHP, MySQL, Git (cách nhau dấu phẩy)"></div>
      </div>
      <div class="alert alert-info small">ℹ Ở các ô bên dưới, <b>mỗi dòng là một gạch đầu dòng</b> khi hiển thị cho ứng viên.</div>
      <div class="form-row"><label>Mô tả công việc *</label><textarea name="mo_ta" required style="min-height:160px" placeholder="Mỗi dòng một nhiệm vụ…"><?= e($v['mo_ta']) ?></textarea></div>
      <div class="form-row"><label>Yêu cầu ứng viên</label><textarea name="yeu_cau" style="min-height:130px" placeholder="Mỗi dòng một yêu cầu…"><?= e($v['yeu_cau']) ?></textarea></div>
      <div class="form-row"><label>Thu nhập</label><textarea name="thu_nhap" style="min-height:90px" placeholder="VD: Lương cứng 8 triệu&#10;Hoa hồng theo doanh số…"><?= e($v['thu_nhap'] ?? '') ?></textarea></div>
      <div class="form-row"><label>Quyền lợi</label><textarea name="quyen_loi" style="min-height:130px" placeholder="Mỗi dòng một quyền lợi…"><?= e($v['quyen_loi']) ?></textarea></div>
      <button class="btn btn-accent"><?= $id ? 'Lưu & gửi duyệt lại' : 'Đăng tin' ?></button>
      <a class="btn btn-ghost" href="<?= url('nha-tuyen-dung/tin-dang.php') ?>">Huỷ</a>
    </form>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
