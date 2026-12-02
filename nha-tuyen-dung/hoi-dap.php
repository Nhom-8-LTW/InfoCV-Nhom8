<?php
// Trả lời bình luận: NTD xem bình luận / câu hỏi của ứng viên trên các tin của mình, trả lời, báo cáo nội dung phá đám
require '../includes/core.php';
require_role('nha_tuyen_dung');
$me = user();
$ntd = $me['hs']['ma_nha_tuyen_dung'];
$login = $me['ma_dang_nhap'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    // Bình luận phải thuộc một tin của chính công ty này
    $b = row('SELECT b.*, v.tieu_de, v.ma_viec_lam FROM binh_luan b JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam
              WHERE b.ma_binh_luan=? AND v.ma_nha_tuyen_dung=?', [(int)post('id'), $ntd]);
    $hd = post('hanh_dong');
    $quay_ve = 'nha-tuyen-dung/hoi-dap.php?' . http_build_query(array_filter(['tt' => post('tt'), 'viec' => post('viec')]));
    if (!$b) { flash('error', 'Không tìm thấy bình luận.'); redirect($quay_ve); }
    if ($hd === 'tra_loi') {
        $nd = trim(mb_substr(post('noi_dung'), 0, 1000));
        if ($b['ma_binh_luan_cha'] || $nd === '') { flash('error', 'Nội dung trả lời không hợp lệ.'); redirect($quay_ve); }
        q('INSERT INTO binh_luan (ma_dang_nhap, ma_viec_lam, ma_binh_luan_cha, noi_dung) VALUES (?,?,?,?)', [$login, $b['ma_viec_lam'], $b['ma_binh_luan'], $nd]);
        if ($b['ma_dang_nhap'] != $login) {
            notify($b['ma_dang_nhap'], $me['hs']['ten_cong_ty'] . ' đã trả lời câu hỏi của bạn về "' . $b['tieu_de'] . '"', 'viec-lam-chi-tiet.php?id=' . $b['ma_viec_lam'] . '#bl-' . $b['ma_binh_luan']);
        }
        flash('success', 'Đã gửi câu trả lời. Ứng viên sẽ nhận được thông báo.');
    } elseif (in_array($hd, ['an', 'hien', 'xoa']) && $b['ma_dang_nhap'] != $login) {
        // NTD không được tự ẩn/xoá câu hỏi của ứng viên => dùng nút Báo cáo để quản trị viên xử lý
        flash('error', 'Bạn không thể ẩn hoặc xoá nội dung của ứng viên. Hãy bấm "Báo cáo" để quản trị viên xem xét.');
    } elseif ($hd === 'an' || $hd === 'hien') {
        q('UPDATE binh_luan SET trang_thai=? WHERE ma_binh_luan=?', [$hd, $b['ma_binh_luan']]);
        flash('success', $hd === 'an' ? 'Đã ẩn bình luận khỏi trang việc làm.' : 'Đã hiện lại bình luận.');
    } elseif ($hd === 'xoa') {
        // Câu hỏi: xoá kèm các câu trả lời (khoá ngoại ON DELETE CASCADE)
        q('DELETE FROM binh_luan WHERE ma_binh_luan=?', [$b['ma_binh_luan']]);
        flash('success', 'Đã xoá câu trả lời của bạn.');
    }
    redirect($quay_ve . '#bl-' . ($b['ma_binh_luan_cha'] ?: $b['ma_binh_luan']));
}

$TABS = ['chua' => 'Chưa trả lời', 'da' => 'Đã trả lời', 'an' => 'Bị ẩn bởi QTV', 'tat_ca' => 'Tất cả'];
$tab = isset($TABS[get('tt')]) ? get('tt') : 'tat_ca';
$viec = ctype_digit(get('viec')) ? (int)get('viec') : 0;

// Tất cả câu hỏi (cấp 1) trên các tin của công ty + đã có câu trả lời của công ty chưa
$hoi = rows('SELECT b.*, v.tieu_de, COALESCE(uv.ho_ten, n.ten_cong_ty, qt.ho_ten, d.email) ten, uv.anh_dai_dien,
    EXISTS(SELECT 1 FROM binh_luan r WHERE r.ma_binh_luan_cha=b.ma_binh_luan AND r.ma_dang_nhap=?) da_tl,
    (SELECT bc.trang_thai FROM bao_cao bc WHERE bc.ma_binh_luan=b.ma_binh_luan AND bc.ma_dang_nhap=? LIMIT 1) bc_tt
  FROM binh_luan b JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam JOIN dang_nhap d ON d.ma_dang_nhap=b.ma_dang_nhap
  LEFT JOIN ung_vien uv ON uv.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN quan_tri_vien qt ON qt.ma_dang_nhap=d.ma_dang_nhap
  WHERE v.ma_nha_tuyen_dung=? AND b.ma_binh_luan_cha IS NULL' . ($viec ? ' AND v.ma_viec_lam=' . $viec : '') . '
  ORDER BY b.ngay_tao DESC', [$login, $login, $ntd]);
$dem = ['chua' => 0, 'da' => 0, 'an' => 0, 'tat_ca' => count($hoi)];
foreach ($hoi as $h) { if ($h['trang_thai'] === 'an') $dem['an']++; elseif ($h['da_tl']) $dem['da']++; else $dem['chua']++; }
$list = array_values(array_filter($hoi, fn($h) => match ($tab) {
    'chua' => $h['trang_thai'] === 'hien' && !$h['da_tl'], 'da' => $h['trang_thai'] === 'hien' && $h['da_tl'], 'an' => $h['trang_thai'] === 'an', default => true }));

$tra = [];
if ($list) {
    $ids = implode(',', array_map('intval', array_column($list, 'ma_binh_luan')));
    foreach (rows('SELECT b.*, COALESCE(uv.ho_ten, n.ten_cong_ty, qt.ho_ten, d.email) ten,
        (SELECT bc.trang_thai FROM bao_cao bc WHERE bc.ma_binh_luan=b.ma_binh_luan AND bc.ma_dang_nhap=' . (int)$login . ' LIMIT 1) bc_tt FROM binh_luan b JOIN dang_nhap d ON d.ma_dang_nhap=b.ma_dang_nhap
        LEFT JOIN ung_vien uv ON uv.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN quan_tri_vien qt ON qt.ma_dang_nhap=d.ma_dang_nhap
        WHERE b.ma_binh_luan_cha IN (' . $ids . ') ORDER BY b.ngay_tao') as $r) $tra[$r['ma_binh_luan_cha']][] = $r;
}
$jobs = rows('SELECT v.ma_viec_lam, v.tieu_de, (SELECT COUNT(*) FROM binh_luan b WHERE b.ma_viec_lam=v.ma_viec_lam AND b.ma_binh_luan_cha IS NULL) so
  FROM viec_lam v WHERE v.ma_nha_tuyen_dung=? ORDER BY v.ngay_dang DESC', [$ntd]);
// Nút "Báo cáo" bình luận gửi quản trị viên (hoặc trạng thái báo cáo nếu đã gửi)
function nut_bao_cao_bl(array $b): string {
    if (!empty($b['bc_tt'])) return '<span class="report-badge" title="Trạng thái báo cáo">🚩 ' . e(TT_BC[$b['bc_tt']]) . '</span>';
    $f = kiem_tra_tu_ngu($b['noi_dung']);
    $opt = '';
    foreach (LY_DO_BC_ND as $k => $l) $opt .= '<option value="' . $k . '"' . ($f && $k === ($f['muc'] === 'spam' || $f['muc'] === 'lua_dao' ? 'pha_dam' : 'ngon_tu') ? ' selected' : '') . '>' . e($l) . '</option>';
    return '<details class="report-pop"><summary class="btn btn-ghost btn-sm">🚩 Báo cáo</summary><form method="post" action="' . e(url('bao-cao.php')) . '">' . csrf_field()
        . '<input type="hidden" name="ma_binh_luan" value="' . (int)$b['ma_binh_luan'] . '"><b>Báo cáo bình luận này cho quản trị viên</b>'
        . '<select name="ly_do" required><option value="">– Chọn lý do –</option>' . $opt . '</select>'
        . '<textarea name="noi_dung" maxlength="1000" placeholder="Mô tả thêm (không bắt buộc)…"></textarea><button class="btn btn-primary btn-sm">Gửi báo cáo</button></form></details>';
}
$title = 'Trả lời bình luận ứng viên';
require ROOT_DIR . '/includes/header.php';
$giu = fn($extra = []) => '?' . http_build_query(array_filter(array_merge(['tt' => $tab === 'tat_ca' ? '' : $tab, 'viec' => $viec ?: ''], $extra)));
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="card">
      <div class="toolbar"><h1 style="font-size:22px;margin:0">💬 Trả lời bình luận ứng viên</h1>
        <form class="qa-filter" data-autosubmit><?php if ($tab !== 'tat_ca'): ?><input type="hidden" name="tt" value="<?= e($tab) ?>"><?php endif; ?>
          <select name="viec" aria-label="Lọc theo tin tuyển dụng"><option value="">Tất cả tin tuyển dụng</option>
            <?php foreach ($jobs as $j): ?><option value="<?= $j['ma_viec_lam'] ?>"<?= $viec === (int)$j['ma_viec_lam'] ? ' selected' : '' ?>><?= e($j['tieu_de']) ?> (<?= $j['so'] ?>)</option><?php endforeach; ?>
          </select><noscript><button class="btn btn-ghost btn-sm">Lọc</button></noscript></form>
      </div>
      <p class="small muted">Bình luận, câu hỏi của ứng viên ở phần <b>Hỏi đáp – bình luận</b> trong các tin tuyển dụng của bạn. Câu trả lời của bạn hiện ngay dưới bình luận trên trang việc làm và ứng viên nhận được thông báo. Bình luận phá đám, thô tục, spam: bấm <b>🚩 Báo cáo</b> để quản trị viên xử lý (công ty không tự xoá nội dung của ứng viên).</p>
      <div class="tabs">
        <?php foreach ($TABS as $k => $l): ?>
          <a href="<?= e($giu(['tt' => $k === 'tat_ca' ? '' : $k])) ?>"<?= $tab === $k ? ' class="active"' : '' ?>><?= $l ?> <span class="qa-count<?= $k === 'chua' && $dem['chua'] ? ' hot' : '' ?>"><?= $dem[$k] ?></span></a>
        <?php endforeach; ?>
      </div>

      <?php if (!$list): ?>
        <div class="empty"><?= $tab === 'chua' ? '🎉 Bạn đã trả lời hết bình luận của ứng viên.' : 'Chưa có bình luận nào ở mục này.' ?></div>
      <?php endif; ?>

      <?php foreach ($list as $h): $rs = $tra[$h['ma_binh_luan']] ?? []; ?>
      <div class="qa-item qa-manage<?= $h['trang_thai'] === 'an' ? ' is-hidden' : '' ?>" id="bl-<?= $h['ma_binh_luan'] ?>">
        <div class="qa-job">📌 <a href="<?= url('viec-lam-chi-tiet.php?id=' . $h['ma_viec_lam']) ?>#bl-<?= $h['ma_binh_luan'] ?>" target="_blank"><?= e($h['tieu_de']) ?></a></div>
        <div class="qa-row"><?= avatar($h['anh_dai_dien'], $h['ten'], 40) ?><div class="qa-body">
          <div class="qa-meta"><b><?= e($h['ten']) ?></b><span class="muted small">· <?= truoc($h['ngay_tao']) ?></span>
            <?= nhan_tu_ngu($h['flag'] = kiem_tra_tu_ngu($h['noi_dung'])) ?>
            <?php if ($h['trang_thai'] === 'an'): ?><span class="qa-tag">Bị ẩn bởi QTV</span><?php elseif ($h['da_tl']): ?><span class="qa-tag ok">✔ Đã trả lời</span><?php else: ?><span class="qa-tag wait">Chờ trả lời</span><?php endif; ?></div>
          <div><?= $h['flag'] ? to_sang_tu_ngu($h['noi_dung']) : nl2p($h['noi_dung']) ?></div>
        </div>
          <div class="qa-actions"><?= nut_bao_cao_bl($h) ?></div>
        </div>
        <?php foreach ($rs as $r): $cua_toi = $r['ma_dang_nhap'] == $login; ?>
        <div class="qa-reply<?= $cua_toi ? ' from-ntd' : '' ?><?= $r['trang_thai'] === 'an' ? ' is-hidden' : '' ?>">
          <?= $cua_toi ? logo_cty($me['hs'], 'logo-xs') : avatar(null, $r['ten'], 30) ?>
          <div class="qa-body"><div class="qa-meta"><b><?= e($r['ten']) ?></b><?php if ($cua_toi): ?><span class="qa-tag ntd">Bạn</span><?php endif; ?><span class="muted small">· <?= truoc($r['ngay_tao']) ?></span>
            <?php if ($r['trang_thai'] === 'an'): ?><span class="qa-tag">Đã ẩn</span><?php endif; ?></div><div><?= nl2p($r['noi_dung']) ?></div></div>
          <form method="post" class="qa-actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['ma_binh_luan'] ?>"><input type="hidden" name="tt" value="<?= e($tab === 'tat_ca' ? '' : $tab) ?>"><input type="hidden" name="viec" value="<?= $viec ?: '' ?>">
            <?php if ($cua_toi): ?><button class="btn btn-ghost btn-sm danger" name="hanh_dong" value="xoa" data-confirm="Xoá câu trả lời của bạn?" aria-label="Xoá">🗑</button><?php endif; ?></form>
          <?php if (!$cua_toi): ?><div class="qa-actions"><?= nut_bao_cao_bl($r) ?></div><?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if ($h['trang_thai'] === 'hien'): ?>
        <form method="post" class="qa-answer"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $h['ma_binh_luan'] ?>"><input type="hidden" name="hanh_dong" value="tra_loi">
          <input type="hidden" name="tt" value="<?= e($tab === 'tat_ca' ? '' : $tab) ?>"><input type="hidden" name="viec" value="<?= $viec ?: '' ?>">
          <textarea name="noi_dung" required maxlength="1000" placeholder="<?= $h['da_tl'] ? 'Trả lời thêm…' : 'Viết câu trả lời cho ứng viên…' ?>"></textarea>
          <button class="btn btn-primary btn-sm">↩ Gửi trả lời</button>
        </form>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
