<?php
// Đánh giá công ty: NTD xem đánh giá của ứng viên, phản hồi công khai, báo cáo đánh giá phá đám cho quản trị viên.
// NTD KHÔNG được xoá / ẩn đánh giá (chỉ quản trị viên xử lý sau khi xem báo cáo).
require '../includes/core.php';
require_role('nha_tuyen_dung');
$me = user();
$ntd = $me['hs']['ma_nha_tuyen_dung'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $g = row('SELECT g.*, uv.ma_dang_nhap uv_login FROM danh_gia g JOIN ung_vien uv ON uv.ma_ung_vien=g.ma_ung_vien WHERE g.ma_danh_gia=? AND g.ma_nha_tuyen_dung=?', [(int)post('id'), $ntd]);
    if ($g && post('hanh_dong') === 'phan_hoi') {
        $ph = trim(mb_substr(post('phan_hoi'), 0, 1000));
        if ($ph === '') flash('error', 'Vui lòng nhập nội dung phản hồi.');
        else {
            q('UPDATE danh_gia SET phan_hoi=?, ngay_phan_hoi=NOW() WHERE ma_danh_gia=?', [$ph, $g['ma_danh_gia']]);
            if (!$g['phan_hoi']) notify($g['uv_login'], $me['hs']['ten_cong_ty'] . ' đã phản hồi đánh giá của bạn', 'cong-ty-chi-tiet.php?id=' . $ntd . '#dg-' . $g['ma_danh_gia']);
            flash('success', $g['phan_hoi'] ? 'Đã cập nhật phản hồi.' : 'Đã gửi phản hồi. Ứng viên sẽ nhận được thông báo.');
        }
    } elseif ($g && post('hanh_dong') === 'xoa_phan_hoi') {
        q('UPDATE danh_gia SET phan_hoi=NULL, ngay_phan_hoi=NULL WHERE ma_danh_gia=?', [$g['ma_danh_gia']]);
        flash('success', 'Đã xoá phản hồi của công ty.');
    }
    redirect('nha-tuyen-dung/danh-gia.php?' . http_build_query(array_filter(['loc' => post('loc'), 'sao' => post('sao')])) . '#dg-' . (int)post('id'));
}

$all = rows('SELECT g.*, uv.ho_ten, uv.anh_dai_dien,
    (SELECT trang_thai FROM bao_cao bc WHERE bc.ma_danh_gia=g.ma_danh_gia AND bc.ma_dang_nhap=? LIMIT 1) bc_tt
  FROM danh_gia g JOIN ung_vien uv ON uv.ma_ung_vien=g.ma_ung_vien WHERE g.ma_nha_tuyen_dung=? ORDER BY g.ngay_danh_gia DESC', [$me['ma_dang_nhap'], $ntd]);
$hien = array_values(array_filter($all, fn($g) => $g['trang_thai'] === 'hien'));
$tb = $hien ? array_sum(array_column($hien, 'so_sao')) / count($hien) : 0;
$phan_bo = array_count_values(array_map('intval', array_column($hien, 'so_sao')));
$LOC = ['' => 'Tất cả', 'chua' => 'Chưa phản hồi', 'da' => 'Đã phản hồi', 'bao_cao' => '🚩 Đã báo cáo', 'an' => 'Bị ẩn bởi QTV'];
$loc = array_key_exists(get('loc'), $LOC) ? get('loc') : '';
$sao = in_array(get('sao'), ['1', '2', '3', '4', '5']) ? (int)get('sao') : 0;
$dem = ['' => count($all), 'chua' => count(array_filter($hien, fn($g) => !$g['phan_hoi'])), 'da' => count(array_filter($hien, fn($g) => $g['phan_hoi'])),
        'bao_cao' => count(array_filter($all, fn($g) => $g['bc_tt'])), 'an' => count($all) - count($hien)];
$list = array_values(array_filter($all, fn($g) => (!$sao || $g['so_sao'] == $sao) && match ($loc) {
    'chua' => $g['trang_thai'] === 'hien' && !$g['phan_hoi'], 'da' => $g['trang_thai'] === 'hien' && $g['phan_hoi'],
    'bao_cao' => (bool)$g['bc_tt'], 'an' => $g['trang_thai'] === 'an', default => true }));
$lk = fn($a) => '?' . http_build_query(array_filter(array_merge(['loc' => $loc, 'sao' => $sao ?: ''], $a)));
$title = 'Đánh giá công ty';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="card">
      <div class="toolbar"><h1 style="font-size:22px;margin:0">⭐ Đánh giá công ty</h1>
        <a class="btn btn-ghost btn-sm" href="<?= url('cong-ty-chi-tiet.php?id=' . $ntd) ?>#danh-gia" target="_blank">Xem trang công ty ↗</a></div>
      <p class="small muted">Phản hồi của bạn hiện công khai ngay dưới đánh giá trên trang công ty. Công ty không thể xoá đánh giá của ứng viên – nếu đánh giá phá đám, xúc phạm hoặc sai sự thật, hãy bấm <b>🚩 Báo cáo</b> để quản trị viên xem xét.</p>
      <?php if ($hien): ?>
      <div class="rv-sum">
        <div class="rv-avg"><b><?= number_format($tb, 1, ',', '') ?></b><span class="rv-star"><span class="stars"><?= str_repeat('★', (int)round($tb)) ?></span><span style="color:#CBD2D9"><?= str_repeat('★', 5 - (int)round($tb)) ?></span></span><small class="muted"><?= count($hien) ?> đánh giá đang hiển thị</small></div>
        <div class="rv-bars"><?php for ($i = 5; $i >= 1; $i--): $n = $phan_bo[$i] ?? 0; ?>
          <a class="rv-bar<?= $sao === $i ? ' on' : '' ?>" href="<?= e($lk(['sao' => $sao === $i ? '' : $i])) ?>"><span><?= $i ?> ★</span><i><em style="width:<?= round($n * 100 / count($hien)) ?>%"></em></i><span><?= $n ?></span></a>
        <?php endfor; ?></div>
      </div>
      <?php endif; ?>
      <div class="seg" style="margin-bottom:12px"><?php foreach ($LOC as $k => $l): ?><a href="<?= e($lk(['loc' => $k])) ?>"<?= $loc === $k ? ' class="active"' : '' ?>><?= $l ?> <span class="qa-count<?= $k === 'chua' && $dem['chua'] ? ' hot' : '' ?>"><?= $dem[$k] ?></span></a><?php endforeach; ?>
        <?php if ($sao): ?><a href="<?= e($lk(['sao' => ''])) ?>" class="active">Đang lọc <?= $sao ?> ★ ✕</a><?php endif; ?></div>

      <?php if (!$list): ?><div class="empty"><?= $loc === 'chua' ? '🎉 Bạn đã phản hồi tất cả đánh giá.' : 'Chưa có đánh giá ở mục này.' ?></div><?php endif; ?>
      <?php foreach ($list as $g): $f = kiem_tra_tu_ngu($g['nhan_xet']); ?>
      <div class="qa-item qa-manage<?= $g['trang_thai'] === 'an' ? ' is-hidden' : '' ?>" id="dg-<?= $g['ma_danh_gia'] ?>">
        <div class="qa-row"><?= avatar($g['anh_dai_dien'], $g['ho_ten'], 40) ?><div class="qa-body">
          <div class="qa-meta"><b><?= e($g['ho_ten']) ?></b><span class="stars"><?= str_repeat('★', $g['so_sao']) ?></span><span style="color:#CBD2D9"><?= str_repeat('★', 5 - $g['so_sao']) ?></span><span class="muted small">· <?= truoc($g['ngay_danh_gia']) ?></span>
            <?php if ($g['trang_thai'] === 'an'): ?><span class="qa-tag">Bị ẩn bởi quản trị viên</span><?php elseif ($g['phan_hoi']): ?><span class="qa-tag ok">✔ Đã phản hồi</span><?php else: ?><span class="qa-tag wait">Chưa phản hồi</span><?php endif; ?>
            <?= nhan_tu_ngu($f) ?></div>
          <div><?= $f ? to_sang_tu_ngu($g['nhan_xet']) : nl2p($g['nhan_xet'] ?? '') ?></div>
        </div>
          <div class="qa-actions">
            <?php if ($g['bc_tt']): ?><span class="report-badge" title="Trạng thái báo cáo">🚩 <?= e(TT_BC[$g['bc_tt']]) ?></span>
            <?php else: ?>
            <details class="report-pop"><summary class="btn btn-ghost btn-sm">🚩 Báo cáo</summary>
              <form method="post" action="<?= url('bao-cao.php') ?>"><?= csrf_field() ?><input type="hidden" name="ma_danh_gia" value="<?= $g['ma_danh_gia'] ?>">
                <b>Báo cáo đánh giá này cho quản trị viên</b>
                <select name="ly_do" required><option value="">– Chọn lý do –</option><?php foreach (LY_DO_BC_ND as $k => $l): ?><option value="<?= $k ?>"<?= $f && in_array($f['muc'], ['tuc', 'xuc_pham']) && $k === 'ngon_tu' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
                <textarea name="noi_dung" maxlength="1000" placeholder="Mô tả thêm (không bắt buộc)…"></textarea>
                <button class="btn btn-primary btn-sm">Gửi báo cáo</button></form>
            </details>
            <?php endif; ?>
          </div>
        </div>
        <?php if ($g['phan_hoi']): ?>
        <div class="qa-reply from-ntd"><?= logo_cty($me['hs'], 'logo-xs') ?><div class="qa-body"><div class="qa-meta"><b><?= e($me['hs']['ten_cong_ty']) ?></b><span class="qa-tag ntd">Phản hồi của công ty</span><span class="muted small">· <?= truoc($g['ngay_phan_hoi']) ?></span></div>
          <div><?= nl2p($g['phan_hoi']) ?></div></div>
          <form method="post" class="qa-actions"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $g['ma_danh_gia'] ?>"><input type="hidden" name="loc" value="<?= e($loc) ?>"><input type="hidden" name="sao" value="<?= $sao ?: '' ?>">
            <button class="btn btn-ghost btn-sm danger" name="hanh_dong" value="xoa_phan_hoi" data-confirm="Xoá phản hồi của công ty?" aria-label="Xoá phản hồi">🗑</button></form>
        </div>
        <?php endif; ?>
        <?php if ($g['trang_thai'] === 'hien'): ?>
        <?php if ($g['phan_hoi']): ?><details class="qa-form"><summary>✎ Sửa phản hồi</summary><?php endif; ?>
        <form method="post" class="qa-answer"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $g['ma_danh_gia'] ?>"><input type="hidden" name="hanh_dong" value="phan_hoi">
          <input type="hidden" name="loc" value="<?= e($loc) ?>"><input type="hidden" name="sao" value="<?= $sao ?: '' ?>">
          <textarea name="phan_hoi" required maxlength="1000" placeholder="<?= $g['phan_hoi'] ? 'Sửa phản hồi…' : 'Cảm ơn ứng viên, giải thích hoặc ghi nhận góp ý…' ?>"><?= e($g['phan_hoi'] ?? '') ?></textarea>
          <button class="btn btn-primary btn-sm"><?= $g['phan_hoi'] ? '✎ Cập nhật' : '↩ Phản hồi' ?></button>
        </form>
        <?php if ($g['phan_hoi']): ?></details><?php endif; ?>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
