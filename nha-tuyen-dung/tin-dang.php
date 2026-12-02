<?php
// FR15 – Quản lý tin: ẩn, hiện lại, xoá, gia hạn; xem lượt xem & số hồ sơ
require '../includes/core.php';
require_role('nha_tuyen_dung');
$ntd = user()['hs']['ma_nha_tuyen_dung'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)post('id');
    $v = row('SELECT * FROM viec_lam WHERE ma_viec_lam=? AND ma_nha_tuyen_dung=?', [$id, $ntd]);
    if ($v) switch (post('hanh_dong')) {
        case 'an':  if ($v['trang_thai'] === 'dang_tuyen') { q('UPDATE viec_lam SET trang_thai="da_dong" WHERE ma_viec_lam=?', [$id]); flash('info', 'Đã ẩn tin.'); } break;
        case 'hien':
            // Tin đã từng được duyệt thì hiện lại ngay; nếu hết hạn thì cần gia hạn trước
            if ($v['trang_thai'] === 'da_dong' && $v['han_nop'] >= date('Y-m-d') && val('SELECT 1 FROM duyet_tin WHERE ma_viec_lam=? AND ket_qua="duyet"', [$id])) { q('UPDATE viec_lam SET trang_thai="dang_tuyen" WHERE ma_viec_lam=?', [$id]); flash('success', 'Tin đã hiển thị lại.'); }
            else flash('warn', 'Tin đã hết hạn – hãy gia hạn trước.');
            break;
        case 'gia_han':
            $han = max(strtotime($v['han_nop']), time());
            q('UPDATE viec_lam SET han_nop=? WHERE ma_viec_lam=?', [date('Y-m-d', min($han + 30 * 86400, strtotime('+90 days'))), $id]);
            if ($v['trang_thai'] === 'da_dong' && val('SELECT 1 FROM duyet_tin WHERE ma_viec_lam=? AND ket_qua="duyet"', [$id])) q('UPDATE viec_lam SET trang_thai="dang_tuyen" WHERE ma_viec_lam=?', [$id]);
            flash('success', 'Đã gia hạn thêm 30 ngày.');
            break;
        case 'xoa':
            if (val('SELECT COUNT(*) FROM don_ung_tuyen WHERE ma_viec_lam=?', [$id])) flash('error', 'Tin đã có hồ sơ ứng tuyển, chỉ có thể ẩn – không thể xoá.');
            else { q('DELETE FROM viec_lam WHERE ma_viec_lam=?', [$id]); flash('success', 'Đã xoá tin.'); }
            break;
    }
    redirect('nha-tuyen-dung/tin-dang.php' . (get('tt') ? '?tt=' . urlencode(get('tt')) : ''));
}
$p = [$ntd]; $w = '';
if (isset(TT_VIEC[get('tt')])) { $w = ' AND v.trang_thai=?'; $p[] = get('tt'); }
$list = rows('SELECT v.*, (SELECT COUNT(*) FROM don_ung_tuyen d WHERE d.ma_viec_lam=v.ma_viec_lam) so_don,
  (SELECT ly_do FROM duyet_tin t WHERE t.ma_viec_lam=v.ma_viec_lam ORDER BY ngay_duyet DESC LIMIT 1) ly_do_tc
  FROM viec_lam v WHERE v.ma_nha_tuyen_dung=?' . $w . ' ORDER BY v.ngay_dang DESC', $p);
$title = 'Quản lý tin đăng';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div class="card table-wrap">
    <div class="toolbar"><h1 style="font-size:22px;margin:0">Tin tuyển dụng</h1><a class="btn btn-accent btn-sm" href="tin-dang-form.php">➕ Đăng tin mới</a></div>
    <div class="tabs"><a href="tin-dang.php"<?= get('tt') === '' ? ' class="active"' : '' ?>>Tất cả</a><?php foreach (TT_VIEC as $k => $l): ?><a href="?tt=<?= $k ?>"<?= get('tt') === $k ? ' class="active"' : '' ?>><?= e($l) ?></a><?php endforeach; ?></div>
    <table class="table"><thead><tr><th>Tin tuyển dụng</th><th>Trạng thái</th><th>Hạn nộp</th><th>Lượt xem</th><th>Hồ sơ</th><th>Thao tác</th></tr></thead><tbody>
    <?php foreach ($list as $v): ?>
      <tr><td><a href="<?= url('viec-lam-chi-tiet.php?id=' . $v['ma_viec_lam']) ?>"><b><?= e($v['tieu_de']) ?></b></a><div class="small muted">Đăng <?= ngay($v['ngay_dang']) ?><?= $v['noi_bat_den'] >= date('Y-m-d') ? ' · <span class="hot">HOT</span> đến ' . ngay($v['noi_bat_den']) : '' ?></div>
          <?php if ($v['trang_thai'] === 'bi_tu_choi' && $v['ly_do_tc']): ?><div class="small" style="color:var(--red)">Lý do: <?= e($v['ly_do_tc']) ?></div><?php endif; ?></td>
        <td><?= badge_viec($v['trang_thai']) ?></td><td><?= ngay($v['han_nop']) ?><div class="small muted"><?= con_lai($v['han_nop']) ?></div></td>
        <td><?= $v['luot_xem'] ?></td><td><a href="ho-so-ung-tuyen.php?viec=<?= $v['ma_viec_lam'] ?>"><?= $v['so_don'] ?> hồ sơ</a></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" href="tin-dang-form.php?id=<?= $v['ma_viec_lam'] ?>">Sửa</a>
          <?php foreach (['an' => 'Ẩn', 'hien' => 'Hiện', 'gia_han' => 'Gia hạn', 'xoa' => 'Xoá'] as $hd => $lb):
            if ($hd === 'an' && $v['trang_thai'] !== 'dang_tuyen') continue;
            if ($hd === 'hien' && $v['trang_thai'] !== 'da_dong') continue; ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $v['ma_viec_lam'] ?>"><input type="hidden" name="hanh_dong" value="<?= $hd ?>">
              <button class="btn btn-ghost btn-sm"<?= $hd === 'xoa' ? ' data-confirm="Xoá vĩnh viễn tin này?"' : '' ?>><?= $lb ?></button></form>
          <?php endforeach; ?>
        </td></tr>
    <?php endforeach; ?>
    <?php if (!$list): ?><tr><td colspan="6" class="empty">Chưa có tin nào.</td></tr><?php endif; ?>
    </tbody></table>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
