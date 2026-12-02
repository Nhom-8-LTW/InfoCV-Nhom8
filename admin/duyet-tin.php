<?php
// FR20 – Duyệt tin tuyển dụng: xem nội dung, duyệt, từ chối, gỡ tin vi phạm, tạm ẩn / hiển thị lại, đặt nổi bật.
// Quản trị viên KHÔNG sửa nội dung tin (mô tả, chính sách là của nhà tuyển dụng).
require '../includes/core.php';
require_role('quan_tri');
$qtv = user()['hs']['ma_quan_tri'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $v = row('SELECT v.*, n.ma_dang_nhap ntd_login, n.ten_cong_ty FROM viec_lam v JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung WHERE v.ma_viec_lam=?', [(int)post('id')]);
    $hd = post('hanh_dong'); $ly_do = mb_substr(post('ly_do'), 0, 255);
    if ($v && $hd === 'duyet') {
        q('UPDATE viec_lam SET trang_thai="dang_tuyen" WHERE ma_viec_lam=?', [$v['ma_viec_lam']]);
        q('INSERT INTO duyet_tin (ma_viec_lam, ma_quan_tri, ket_qua) VALUES (?,?,"duyet")', [$v['ma_viec_lam'], $qtv]);
        notify($v['ntd_login'], 'Tin "' . $v['tieu_de'] . '" đã được duyệt và đang hiển thị', 'viec-lam-chi-tiet.php?id=' . $v['ma_viec_lam']);
        // FR13: báo cho người theo dõi công ty
        foreach (rows('SELECT uv.ma_dang_nhap FROM theo_doi_cong_ty t JOIN ung_vien uv ON uv.ma_ung_vien=t.ma_ung_vien WHERE t.ma_nha_tuyen_dung=?', [$v['ma_nha_tuyen_dung']]) as $f)
            notify($f['ma_dang_nhap'], mb_substr($v['ten_cong_ty'] . ' vừa đăng tin: ' . $v['tieu_de'], 0, 255), 'viec-lam-chi-tiet.php?id=' . $v['ma_viec_lam']);
        flash('success', 'Đã duyệt tin.');
    } elseif ($v && $hd === 'noi_bat' && $v['trang_thai'] === 'dang_tuyen') {
        // Tin nổi bật (thay cho gói tin trả phí đã bỏ): quản trị viên đặt/bỏ, tối đa 30 ngày
        $dang = $v['noi_bat_den'] && $v['noi_bat_den'] >= date('Y-m-d');
        q('UPDATE viec_lam SET noi_bat_den=? WHERE ma_viec_lam=?', [$dang ? null : date('Y-m-d', strtotime('+30 days')), $v['ma_viec_lam']]);
        flash('success', $dang ? 'Đã bỏ nổi bật.' : 'Đã đặt tin nổi bật 30 ngày (hiện ở mục Việc làm nổi bật trên trang chủ).');
    } elseif ($v && $hd === 'an' && $v['trang_thai'] === 'dang_tuyen') {
        // Tạm ẩn tin (vd: chờ NTD bổ sung thông tin) – NTD được báo kèm lý do, QTV hiển thị lại được
        q('UPDATE viec_lam SET trang_thai="da_dong" WHERE ma_viec_lam=?', [$v['ma_viec_lam']]);
        notify($v['ntd_login'], mb_substr('Tin "' . $v['tieu_de'] . '" đã bị quản trị viên tạm ẩn' . ($ly_do !== '' ? ': ' . $ly_do : ''), 0, 255), 'nha-tuyen-dung/tin-dang.php');
        flash('success', 'Đã tạm ẩn tin. Tin nằm ở tab "Đã đóng / ẩn", bấm "Hiển thị lại" để mở lại.');
    } elseif ($v && in_array($hd, ['tu_choi', 'go'])) {
        if ($ly_do === '') { flash('error', 'Vui lòng nhập lý do.'); back('admin/duyet-tin.php'); }
        q('UPDATE viec_lam SET trang_thai="bi_tu_choi" WHERE ma_viec_lam=?', [$v['ma_viec_lam']]);
        q('INSERT INTO duyet_tin (ma_viec_lam, ma_quan_tri, ket_qua, ly_do) VALUES (?,?,"tu_choi",?)', [$v['ma_viec_lam'], $qtv, $ly_do]);
        notify($v['ntd_login'], mb_substr('Tin "' . $v['tieu_de'] . '" bị ' . ($hd === 'go' ? 'gỡ' : 'từ chối') . ': ' . $ly_do, 0, 255), 'nha-tuyen-dung/tin-dang.php');
        flash('success', $hd === 'go' ? 'Đã gỡ tin.' : 'Đã từ chối tin.');
    }
    back('admin/duyet-tin.php');
}
$tt = isset(TT_VIEC[get('tt', 'cho_duyet')]) ? get('tt', 'cho_duyet') : 'cho_duyet';
$list = rows(SQL_VIEC . ' WHERE v.trang_thai=? ORDER BY v.ngay_dang ' . ($tt === 'cho_duyet' ? 'ASC' : 'DESC') . ' LIMIT 100', [$tt]);
$dem = array_column(rows('SELECT trang_thai, COUNT(*) n FROM viec_lam GROUP BY trang_thai'), 'n', 'trang_thai');
$title = 'Duyệt tin tuyển dụng';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <h1 style="font-size:22px">Duyệt tin tuyển dụng</h1>
    <div class="tabs"><?php foreach (TT_VIEC as $k => $l): ?><a href="?tt=<?= $k ?>"<?= $tt === $k ? ' class="active"' : '' ?>><?= e($l) ?> (<?= $dem[$k] ?? 0 ?>)</a><?php endforeach; ?></div>
    <?php foreach ($list as $v): ?>
    <div class="card">
      <div style="display:flex;gap:12px;justify-content:space-between;flex-wrap:wrap">
        <div style="display:flex;gap:12px"><?= logo_cty($v, 'logo-sm') ?><div><a href="<?= url('viec-lam-chi-tiet.php?id=' . $v['ma_viec_lam']) ?>" target="_blank"><b><?= e($v['tieu_de']) ?></b></a> <?= badge_viec($v['trang_thai']) ?>
          <div class="small muted"><?= e($v['ten_cong_ty']) ?><?= $v['da_xac_minh'] ? ' ✔' : ' (chưa xác minh)' ?> · <?= e($v['ten_danh_muc']) ?> · <?= e($v['ten_dia_diem']) ?> · <?= e(luong($v['luong_toi_thieu'], $v['luong_toi_da'])) ?> · đăng <?= truoc($v['ngay_dang']) ?></div></div></div>
      </div>
      <details style="margin-top:8px"><summary class="small">Xem nội dung</summary><div class="small prose"><p><b>Mô tả:</b><br><?= nl2p($v['mo_ta']) ?></p><?php if ($v['yeu_cau']): ?><p><b>Yêu cầu:</b><br><?= nl2p($v['yeu_cau']) ?></p><?php endif; ?><?php if ($v['quyen_loi']): ?><p><b>Quyền lợi:</b><br><?= nl2p($v['quyen_loi']) ?></p><?php endif; ?></div></details>
      <form method="post" style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $v['ma_viec_lam'] ?>">
        <?php if ($v['trang_thai'] !== 'dang_tuyen'): ?><button class="btn btn-success btn-sm" name="hanh_dong" value="duyet"><?= ['cho_duyet' => '✔ Duyệt', 'da_dong' => '▶ Hiển thị lại', 'bi_tu_choi' => '✔ Duyệt lại'][$v['trang_thai']] ?></button><?php else: $__nb = $v['noi_bat_den'] && $v['noi_bat_den'] >= date('Y-m-d'); ?>
          <button class="btn btn-<?= $__nb ? 'ghost' : 'outline' ?> btn-sm" name="hanh_dong" value="noi_bat"><?= $__nb ? '☆ Bỏ nổi bật (đến ' . ngay($v['noi_bat_den']) . ')' : '★ Đặt nổi bật 30 ngày' ?></button><?php endif; ?>
        <?php if ($v['trang_thai'] !== 'bi_tu_choi'): ?>
          <input type="text" name="ly_do" maxlength="255" placeholder="Lý do từ chối / gỡ tin…" style="flex:1;min-width:200px">
          <?php if ($v['trang_thai'] === 'dang_tuyen'): ?><button class="btn btn-ghost btn-sm" name="hanh_dong" value="an">⏸ Tạm ẩn</button><?php endif; ?>
          <button class="btn btn-danger btn-sm" name="hanh_dong" value="<?= $v['trang_thai'] === 'cho_duyet' ? 'tu_choi' : 'go' ?>">✖ <?= $v['trang_thai'] === 'cho_duyet' ? 'Từ chối' : 'Gỡ tin vi phạm' ?></button>
        <?php endif; ?>
        <a class="btn btn-ghost btn-sm" href="<?= url('viec-lam-chi-tiet.php?id=' . $v['ma_viec_lam']) ?>" target="_blank">↗ Xem trang tin</a>
      </form>
    </div>
    <?php endforeach; ?>
    <?php if (!$list): ?><div class="card empty">Không có tin nào ở trạng thái này.</div><?php endif; ?>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
