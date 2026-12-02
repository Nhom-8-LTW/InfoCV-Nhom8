<?php
// FR22 – Kiểm duyệt bình luận & đánh giá
// - Tách bình luận của ứng viên và câu trả lời của công ty
// - Tự đánh dấu từ ngữ thô tục / xúc phạm / lừa đảo / spam (hàm kiem_tra_tu_ngu() trong includes/core.php)
// - Lọc + nhóm theo thời gian, link tới bình luận gốc, danh sách tài khoản cần chú ý (khoá nhanh)
require '../includes/core.php';
require_role('quan_tri');
$tab = get('tab') === 'danh_gia' ? 'danh_gia' : 'binh_luan';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $hd = post('hanh_dong');
    if (in_array($hd, ['khoa_tk', 'mo_tk'])) {
        $acc = row('SELECT * FROM dang_nhap WHERE ma_dang_nhap=? AND vai_tro<>"quan_tri"', [(int)post('tk')]);
        if ($acc && $hd === 'khoa_tk') {
            q('UPDATE dang_nhap SET trang_thai="bi_khoa" WHERE ma_dang_nhap=?', [$acc['ma_dang_nhap']]);
            if ($acc['vai_tro'] === 'nha_tuyen_dung') q('UPDATE viec_lam v JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung SET v.trang_thai="da_dong" WHERE n.ma_dang_nhap=? AND v.trang_thai="dang_tuyen"', [$acc['ma_dang_nhap']]);
            flash('success', 'Đã khoá tài khoản ' . e($acc['email']) . '.');
        } elseif ($acc) {
            q('UPDATE dang_nhap SET trang_thai="hoat_dong", so_lan_sai=0, khoa_den=NULL WHERE ma_dang_nhap=?', [$acc['ma_dang_nhap']]);
            flash('success', 'Đã mở khoá tài khoản ' . e($acc['email']) . '.');
        }
    } else {
        $id = (int)post('id');
        $tb = post('loai') === 'danh_gia' ? ['danh_gia', 'ma_danh_gia'] : ['binh_luan', 'ma_binh_luan'];
        if ($hd === 'xoa') { q("DELETE FROM {$tb[0]} WHERE {$tb[1]}=?", [$id]); flash('success', 'Đã xoá nội dung.'); }
        else { q("UPDATE {$tb[0]} SET trang_thai=IF(trang_thai='hien','an','hien') WHERE {$tb[1]}=?", [$id]); flash('success', 'Đã cập nhật trạng thái.'); }
    }
    back('admin/binh-luan.php?tab=' . $tab);
}

// ---------- Bộ lọc ----------
$TG = ['hom_nay' => 'Hôm nay', '7' => '7 ngày qua', '30' => '30 ngày qua', '' => 'Mọi thời gian'];
$tg = array_key_exists(get('tg'), $TG) ? get('tg') : '';
$tt = in_array(get('tt'), ['hien', 'an']) ? get('tt') : '';
$kw = get('q');
$nguoi = ctype_digit(get('nguoi')) ? (int)get('nguoi') : 0;
$NGUON = $tab === 'binh_luan'
    ? ['' => 'Tất cả', 'ung_vien' => '👤 Ứng viên bình luận', 'cong_ty' => '🏢 Công ty trả lời', 'nhay_cam' => '⚠ Cần kiểm tra']
    : ['' => 'Tất cả', 'chua_ph' => 'Công ty chưa phản hồi', 'nhay_cam' => '⚠ Cần kiểm tra'];   // nội dung bị báo cáo: xem ở trang Báo cáo vi phạm
$nguon = array_key_exists(get('nguon'), $NGUON) ? get('nguon') : '';
$w = []; $p = [];
$cot_ngay = $tab === 'binh_luan' ? 'b.ngay_tao' : 'g.ngay_danh_gia';
if ($tg === 'hom_nay') $w[] = "DATE($cot_ngay)=CURDATE()";
elseif ($tg) { $w[] = "$cot_ngay >= NOW() - INTERVAL ? DAY"; $p[] = (int)$tg; }
if ($tt) { $w[] = ($tab === 'binh_luan' ? 'b' : 'g') . '.trang_thai=?'; $p[] = $tt; }
if ($kw !== '') { $w[] = ($tab === 'binh_luan' ? 'b.noi_dung' : 'g.nhan_xet') . ' LIKE ?'; $p[] = '%' . $kw . '%'; }
if ($nguoi) { $w[] = ($tab === 'binh_luan' ? 'b.ma_dang_nhap' : 'uv.ma_dang_nhap') . '=?'; $p[] = $nguoi; }
$where = $w ? ' WHERE ' . implode(' AND ', $w) : '';

if ($tab === 'binh_luan') {
    $all = rows('SELECT b.*, b.ma_binh_luan id, d.email, d.vai_tro, d.trang_thai tt_tk, COALESCE(uv.ho_ten, n.ten_cong_ty, qt.ho_ten, d.email) ten,
        COALESCE(t.tieu_de, v.tieu_de) doi_tuong, n2.ten_cong_ty cty_tin,
        cha.noi_dung cha_nd, COALESCE(uv2.ho_ten, n3.ten_cong_ty, qt2.ho_ten) cha_ten,
        (SELECT COUNT(*) FROM bao_cao bc WHERE bc.ma_binh_luan=b.ma_binh_luan AND bc.trang_thai IN ("cho_xu_ly","dang_xem_xet")) so_bc
      FROM binh_luan b JOIN dang_nhap d ON d.ma_dang_nhap=b.ma_dang_nhap
      LEFT JOIN ung_vien uv ON uv.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN quan_tri_vien qt ON qt.ma_dang_nhap=d.ma_dang_nhap
      LEFT JOIN tin_tuc t ON t.ma_tin_tuc=b.ma_tin_tuc LEFT JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam LEFT JOIN nha_tuyen_dung n2 ON n2.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung
      LEFT JOIN binh_luan cha ON cha.ma_binh_luan=b.ma_binh_luan_cha
      LEFT JOIN ung_vien uv2 ON uv2.ma_dang_nhap=cha.ma_dang_nhap LEFT JOIN nha_tuyen_dung n3 ON n3.ma_dang_nhap=cha.ma_dang_nhap LEFT JOIN quan_tri_vien qt2 ON qt2.ma_dang_nhap=cha.ma_dang_nhap'
      . $where . ' ORDER BY b.ngay_tao DESC LIMIT 500', $p);
    foreach ($all as &$r) {
        $r['flag'] = kiem_tra_tu_ngu($r['noi_dung']);
        $r['link'] = $r['ma_viec_lam'] ? 'viec-lam-chi-tiet.php?id=' . $r['ma_viec_lam'] . '#bl-' . ($r['ma_binh_luan_cha'] ?: $r['ma_binh_luan'])
                                       : 'tin-tuc-chi-tiet.php?id=' . $r['ma_tin_tuc'] . '#bl-' . $r['ma_binh_luan'];
    }
    unset($r);
    $dem = ['' => count($all),
        'ung_vien' => count(array_filter($all, fn($r) => $r['vai_tro'] === 'ung_vien')),
        'cong_ty' => count(array_filter($all, fn($r) => $r['vai_tro'] === 'nha_tuyen_dung')),
        'nhay_cam' => count(array_filter($all, fn($r) => $r['flag']))];
    $list = array_values(array_filter($all, fn($r) => match ($nguon) {
        'ung_vien' => $r['vai_tro'] === 'ung_vien', 'cong_ty' => $r['vai_tro'] === 'nha_tuyen_dung',
        'nhay_cam' => (bool)$r['flag'], default => true }));
} else {
    $all = rows('SELECT g.*, g.ma_danh_gia id, g.nhan_xet noi_dung, g.ngay_danh_gia ngay_tao, uv.ho_ten ten, uv.ma_dang_nhap, d.email, d.vai_tro, d.trang_thai tt_tk,
        n.ten_cong_ty doi_tuong, CONCAT("cong-ty-chi-tiet.php?id=", g.ma_nha_tuyen_dung, "#danh-gia") link,
        (SELECT COUNT(*) FROM bao_cao bc WHERE bc.ma_danh_gia=g.ma_danh_gia AND bc.trang_thai IN ("cho_xu_ly","dang_xem_xet")) so_bc
      FROM danh_gia g JOIN ung_vien uv ON uv.ma_ung_vien=g.ma_ung_vien JOIN dang_nhap d ON d.ma_dang_nhap=uv.ma_dang_nhap
      JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=g.ma_nha_tuyen_dung' . $where . ' ORDER BY g.ngay_danh_gia DESC LIMIT 500', $p);
    foreach ($all as &$r) $r['flag'] = kiem_tra_tu_ngu($r['noi_dung']);
    unset($r);
    $dem = ['' => count($all), 'chua_ph' => count(array_filter($all, fn($r) => !$r['phan_hoi'])),
        'nhay_cam' => count(array_filter($all, fn($r) => $r['flag']))];
    $list = array_values(array_filter($all, fn($r) => match ($nguon) {
        'chua_ph' => !$r['phan_hoi'], 'nhay_cam' => (bool)$r['flag'], default => true }));
}

// ---------- Tài khoản cần chú ý: có nội dung bị đánh dấu hoặc bị báo cáo (bình luận + đánh giá) ----------
$tk_chu_y = [];
$nguon_tk = array_merge(
    rows('SELECT b.ma_dang_nhap, b.noi_dung, b.ngay_tao, (SELECT COUNT(*) FROM bao_cao bc WHERE bc.ma_binh_luan=b.ma_binh_luan) so_bc FROM binh_luan b WHERE b.ngay_tao >= NOW() - INTERVAL 90 DAY'),
    rows('SELECT uv.ma_dang_nhap, g.nhan_xet noi_dung, g.ngay_danh_gia ngay_tao, (SELECT COUNT(*) FROM bao_cao bc WHERE bc.ma_danh_gia=g.ma_danh_gia) so_bc FROM danh_gia g JOIN ung_vien uv ON uv.ma_ung_vien=g.ma_ung_vien WHERE g.ngay_danh_gia >= NOW() - INTERVAL 90 DAY'));
foreach ($nguon_tk as $r) {
    $f = kiem_tra_tu_ngu($r['noi_dung']);
    if (!$f && !$r['so_bc']) continue;
    $k = $r['ma_dang_nhap'];
    $tk_chu_y[$k] ??= ['so_vp' => 0, 'so_bc' => 0, 'moi_nhat' => $r['ngay_tao'], 'muc' => []];
    $tk_chu_y[$k]['so_vp'] += $f ? 1 : 0;
    $tk_chu_y[$k]['so_bc'] += (int)$r['so_bc'];
    if ($f) $tk_chu_y[$k]['muc'][$f['nhan']] = true;
    if ($r['ngay_tao'] > $tk_chu_y[$k]['moi_nhat']) $tk_chu_y[$k]['moi_nhat'] = $r['ngay_tao'];
}
if ($tk_chu_y) {
    $info = rows('SELECT d.ma_dang_nhap, d.email, d.vai_tro, d.trang_thai, COALESCE(uv.ho_ten, n.ten_cong_ty, d.email) ten FROM dang_nhap d
      LEFT JOIN ung_vien uv ON uv.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap
      WHERE d.ma_dang_nhap IN (' . implode(',', array_map('intval', array_keys($tk_chu_y))) . ')');
    foreach ($info as $i) $tk_chu_y[$i['ma_dang_nhap']] += $i;
    uasort($tk_chu_y, fn($a, $b) => [$b['so_vp'] + $b['so_bc'], $b['moi_nhat']] <=> [$a['so_vp'] + $a['so_bc'], $a['moi_nhat']]);
}

function nhom_thoi_gian(string $dt): string {
    $d = (new DateTime(date('Y-m-d')))->diff(new DateTime(substr($dt, 0, 10)))->days;
    return $d === 0 ? 'Hôm nay' : ($d === 1 ? 'Hôm qua' : ($d <= 7 ? '7 ngày qua' : ($d <= 30 ? '30 ngày qua' : 'Cũ hơn')));
}
$VT = ['ung_vien' => ['Ứng viên', 'blue'], 'nha_tuyen_dung' => ['Nhà tuyển dụng', 'orange'], 'quan_tri' => ['Quản trị viên', 'gray']];
$lien_ket = fn(array $doi) => '?' . http_build_query(array_filter(array_merge(['tab' => $tab, 'nguon' => $nguon, 'tg' => $tg, 'tt' => $tt, 'q' => $kw, 'nguoi' => $nguoi ?: ''], $doi), fn($v) => $v !== '' && $v !== null));
$title = 'Bình luận & đánh giá';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="card">
      <div class="toolbar"><h1 style="font-size:22px;margin:0">Kiểm duyệt nội dung</h1>
        <a class="btn btn-ghost btn-sm" href="bao-cao.php">🚩 Báo cáo vi phạm<?php $__bc = (int)val('SELECT COUNT(*) FROM bao_cao WHERE trang_thai IN ("cho_xu_ly","dang_xem_xet") AND ma_viec_lam IS NULL'); echo $__bc ? ' <span class="qa-count hot">' . $__bc . '</span>' : ''; ?></a></div>
      <div class="tabs">
        <a href="?tab=binh_luan"<?= $tab === 'binh_luan' ? ' class="active"' : '' ?>>💬 Bình luận & hỏi đáp</a>
        <a href="?tab=danh_gia"<?= $tab === 'danh_gia' ? ' class="active"' : '' ?>>⭐ Đánh giá công ty</a>
      </div>
      <?php if ($tab === 'danh_gia'): ?>
        <p class="small muted" style="margin-top:-4px">Mỗi công ty tự xem và phản hồi đánh giá của mình (mục <b>Đánh giá công ty</b> trong tài khoản nhà tuyển dụng). Công ty không xoá được đánh giá; đánh giá phá đám được công ty <b>báo cáo</b> và quản trị viên xử lý tại đây hoặc ở trang Báo cáo vi phạm.</p>
      <?php endif; ?>

      <div class="mod-filter">
        <div class="seg"><?php foreach ($NGUON as $k => $l): ?><a href="<?= e($lien_ket(['nguon' => $k])) ?>"<?= $nguon === $k ? ' class="active"' : '' ?>><?= $l ?> <span class="qa-count<?= $k === 'nhay_cam' && $dem[$k] ? ' hot' : '' ?>"><?= $dem[$k] ?></span></a><?php endforeach; ?></div>
        <form class="mod-form" data-autosubmit>
          <input type="hidden" name="tab" value="<?= $tab ?>"><?php if ($nguon): ?><input type="hidden" name="nguon" value="<?= e($nguon) ?>"><?php endif; ?><?php if ($nguoi): ?><input type="hidden" name="nguoi" value="<?= $nguoi ?>"><?php endif; ?>
          <select name="tg" aria-label="Thời gian"><?php foreach ($TG as $k => $l): ?><option value="<?= $k ?>"<?= $tg === (string)$k ? ' selected' : '' ?>>🕒 <?= $l ?></option><?php endforeach; ?></select>
          <select name="tt" aria-label="Trạng thái"><option value="">Mọi trạng thái</option><option value="hien"<?= $tt === 'hien' ? ' selected' : '' ?>>Đang hiển thị</option><option value="an"<?= $tt === 'an' ? ' selected' : '' ?>>Đã ẩn</option></select>
          <input type="search" name="q" value="<?= e($kw) ?>" placeholder="Tìm trong nội dung…">
          <button class="btn btn-primary btn-sm">Lọc</button>
        </form>
      </div>
      <?php if ($nguoi): $ai = row('SELECT email FROM dang_nhap WHERE ma_dang_nhap=?', [$nguoi]); ?>
        <div class="alert alert-info small">Đang xem nội dung của tài khoản <b><?= e($ai['email'] ?? '#' . $nguoi) ?></b> · <a href="<?= e($lien_ket(['nguoi' => ''])) ?>">Bỏ lọc</a></div>
      <?php endif; ?>

      <div class="table-wrap">
      <table class="table mod-table"><thead><tr><th style="width:22%">Người viết</th><th>Nội dung</th><th style="width:22%">Thuộc</th><th style="width:118px">Trạng thái</th></tr></thead><tbody>
      <?php $nhom_truoc = null; foreach ($list as $r): $nhom = nhom_thoi_gian($r['ngay_tao']); [$vt_l, $vt_c] = $VT[$r['vai_tro']] ?? ['', 'gray']; ?>
        <?php if ($nhom !== $nhom_truoc): $nhom_truoc = $nhom; ?><tr class="mod-group"><td colspan="4">🕒 <?= $nhom ?></td></tr><?php endif; ?>
        <tr class="<?= $r['flag'] ? 'is-flagged' : '' ?><?= $r['trang_thai'] === 'an' ? ' is-hidden' : '' ?>">
          <td><b><?= e($r['ten']) ?></b> <span class="badge badge-<?= $vt_c ?>"><?= $vt_l ?></span>
            <div class="small muted"><?= e($r['email']) ?></div>
            <div class="small muted"><?= date('H:i d/m/Y', strtotime($r['ngay_tao'])) ?> · <?= truoc($r['ngay_tao']) ?></div>
            <?php if ($r['tt_tk'] === 'bi_khoa'): ?><span class="badge badge-red">Tài khoản bị khoá</span><?php endif; ?></td>
          <td>
            <?php if ($tab === 'danh_gia'): ?><span class="stars"><?= str_repeat('★', $r['so_sao']) ?></span><span style="color:#CBD2D9"><?= str_repeat('★', 5 - $r['so_sao']) ?></span><br><?php endif; ?>
            <?= nhan_tu_ngu($r['flag']) ?><?= $r['so_bc'] ? '<a class="report-badge" href="' . url('admin/bao-cao.php?loai=' . $tab . '&tt=cho_xu_ly') . '">🚩 ' . $r['so_bc'] . ' báo cáo chờ xử lý ›</a>' : '' ?>
            <?php if (!empty($r['ma_binh_luan_cha'])): ?><div class="mod-quote">↩ Trả lời <b><?= e($r['cha_ten']) ?></b>: “<?= e(mb_strimwidth($r['cha_nd'] ?? '', 0, 90, '…')) ?>”</div><?php endif; ?>
            <div class="mod-text"><?= to_sang_tu_ngu($r['noi_dung']) ?></div>
            <?php if ($tab === 'danh_gia' && $r['phan_hoi']): ?><div class="mod-quote">🏢 Công ty phản hồi: “<?= e(mb_strimwidth($r['phan_hoi'], 0, 140, '…')) ?>”</div><?php endif; ?>
          </td>
          <td><a href="<?= url($r['link']) ?>" target="_blank"><?= e($r['doi_tuong']) ?></a>
            <?php if (!empty($r['cty_tin'])): ?><div class="small muted"><?= e($r['cty_tin']) ?></div><?php endif; ?>
            <a class="mod-goto" href="<?= url($r['link']) ?>" target="_blank">↗ Xem <?= $tab === 'danh_gia' ? 'đánh giá' : 'bình luận' ?> gốc</a></td>
          <td class="actions"><span class="badge badge-<?= $r['trang_thai'] === 'hien' ? 'green">Hiển thị' : 'gray">Đã ẩn' ?></span>
            <form method="post" class="mod-actions" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="loai" value="<?= $tab ?>">
            <button class="btn btn-ghost btn-sm" name="hanh_dong" value="an"><?= $r['trang_thai'] === 'hien' ? 'Ẩn' : 'Hiện' ?></button>
            <button class="btn btn-ghost btn-sm danger" name="hanh_dong" value="xoa" data-confirm="Xoá vĩnh viễn nội dung này?">Xoá</button>
            <a class="btn btn-ghost btn-sm" href="<?= e($lien_ket(['nguoi' => $r['ma_dang_nhap'], 'nguon' => ''])) ?>" title="Xem mọi nội dung của tài khoản này">👤</a></form></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="4" class="empty">Không có nội dung phù hợp bộ lọc.</td></tr><?php endif; ?>
      </tbody></table>
      </div>
    </div>

    <div class="card watch">
      <h2 style="font-size:19px;margin:0 0 4px">👁 Tài khoản cần chú ý <span class="muted small" style="font-weight:400">(90 ngày qua)</span></h2>
      <p class="small muted" style="margin:0 0 10px">Tài khoản có bình luận / đánh giá chứa từ ngữ bị đánh dấu hoặc bị người khác báo cáo. Hệ thống chỉ đánh dấu, quản trị viên xem và quyết định.</p>
      <?php if (!$tk_chu_y): ?><p class="muted">Không có tài khoản nào cần chú ý. 👍</p><?php endif; ?>
      <div class="watch-list">
      <?php foreach (array_slice($tk_chu_y, 0, 10, true) as $id => $a): if (empty($a['email'])) continue; [$vt_l, $vt_c] = $VT[$a['vai_tro']] ?? ['', 'gray']; ?>
        <div class="watch-item<?= $a['trang_thai'] === 'bi_khoa' ? ' is-hidden' : '' ?>">
          <div><a href="<?= url('admin/nguoi-dung-chi-tiet.php?id=' . $id) ?>"><b><?= e($a['ten']) ?></b></a> <span class="badge badge-<?= $vt_c ?>"><?= $vt_l ?></span><?= $a['trang_thai'] === 'bi_khoa' ? ' <span class="badge badge-red">Đã khoá</span>' : '' ?>
            <div class="small muted"><?= e($a['email']) ?> · gần nhất <?= truoc($a['moi_nhat']) ?></div>
            <div class="small"><b style="color:#B91C1C"><?= $a['so_vp'] ?></b> nội dung bị đánh dấu<?= $a['muc'] ? ' (' . e(implode(', ', array_keys($a['muc']))) . ')' : '' ?> · <b style="color:#92400E"><?= $a['so_bc'] ?></b> lượt bị báo cáo</div></div>
          <form method="post" class="mod-actions"><?= csrf_field() ?><input type="hidden" name="tk" value="<?= $id ?>">
            <a class="btn btn-ghost btn-sm" href="<?= e('?' . http_build_query(['tab' => 'binh_luan', 'nguoi' => $id])) ?>">Hiện bình luận</a>
            <?php if ($a['vai_tro'] === 'ung_vien'): ?><a class="btn btn-ghost btn-sm" href="<?= e('?' . http_build_query(['tab' => 'danh_gia', 'nguoi' => $id])) ?>">Hiện đánh giá</a><?php endif; ?>
            <?php if ($a['trang_thai'] === 'bi_khoa'): ?><button class="btn btn-ghost btn-sm" name="hanh_dong" value="mo_tk">Mở khoá</button>
            <?php else: ?><button class="btn btn-ghost btn-sm danger" name="hanh_dong" value="khoa_tk" data-confirm="Khoá tài khoản <?= e($a['email']) ?>? Người này sẽ không đăng nhập được.">🔒 Khoá</button><?php endif; ?></form>
        </div>
      <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
