<?php
// FR06 – Trang công ty (+ FR12 đánh giá công ty, FR13 theo dõi công ty)
require 'includes/core.php';
$id = (int)get('id');
$c = row('SELECT n.* FROM nha_tuyen_dung n JOIN dang_nhap d ON d.ma_dang_nhap=n.ma_dang_nhap WHERE n.ma_nha_tuyen_dung=? AND d.trang_thai="hoat_dong"', [$id]);
if (!$c) { http_response_code(404); redirect('cong-ty.php'); }
$u = user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    require_role('ung_vien');
    $uv = $u['hs']['ma_ung_vien'];
    if (post('hanh_dong') === 'theo_doi') {
        if (val('SELECT 1 FROM theo_doi_cong_ty WHERE ma_ung_vien=? AND ma_nha_tuyen_dung=?', [$uv, $id])) {
            q('DELETE FROM theo_doi_cong_ty WHERE ma_ung_vien=? AND ma_nha_tuyen_dung=?', [$uv, $id]); flash('info', 'Đã bỏ theo dõi công ty.');
        } else {
            q('INSERT INTO theo_doi_cong_ty (ma_ung_vien, ma_nha_tuyen_dung) VALUES (?,?)', [$uv, $id]); flash('success', 'Đã theo dõi. Bạn sẽ nhận thông báo khi công ty đăng tin mới.');
        }
    } elseif (post('hanh_dong') === 'danh_gia') {
        $sao = (int)post('so_sao');
        if (!da_ung_tuyen_cty($uv, $id)) flash('error', 'Bạn cần ứng tuyển ít nhất một vị trí của công ty trước khi đánh giá.');
        elseif ($sao < 1 || $sao > 5) flash('error', 'Vui lòng chọn số sao từ 1 đến 5.');
        else {
            q('INSERT INTO danh_gia (ma_ung_vien, ma_nha_tuyen_dung, so_sao, nhan_xet) VALUES (?,?,?,?)
               ON DUPLICATE KEY UPDATE so_sao=VALUES(so_sao), nhan_xet=VALUES(nhan_xet), ngay_danh_gia=NOW()', [$uv, $id, $sao, mb_substr(post('nhan_xet'), 0, 2000)]);
            // Báo cho công ty biết có đánh giá mới / đánh giá được cập nhật
            $cty_login = val('SELECT ma_dang_nhap FROM nha_tuyen_dung WHERE ma_nha_tuyen_dung=?', [$id]);
            if ($cty_login) notify($cty_login, display_name(user()) . ' vừa đánh giá công ty ' . $sao . '★', 'nha-tuyen-dung/danh-gia.php');
            flash('success', 'Cảm ơn bạn đã đánh giá!');
        }
    }
    redirect('cong-ty-chi-tiet.php?id=' . $id);
}

$jobs = rows(SQL_VIEC . ' WHERE v.ma_nha_tuyen_dung=? AND v.trang_thai="dang_tuyen" ORDER BY v.ngay_dang DESC', [$id]);
$reviews = rows('SELECT g.*, uv.ho_ten, uv.anh_dai_dien FROM danh_gia g JOIN ung_vien uv ON uv.ma_ung_vien=g.ma_ung_vien WHERE g.ma_nha_tuyen_dung=? AND g.trang_thai="hien" ORDER BY g.ngay_danh_gia DESC', [$id]);
$avg = $reviews ? round(array_sum(array_column($reviews, 'so_sao')) / count($reviews), 1) : 0;
$followers = (int)val('SELECT COUNT(*) FROM theo_doi_cong_ty WHERE ma_nha_tuyen_dung=?', [$id]);
$dang_td = is_role('ung_vien') && val('SELECT 1 FROM theo_doi_cong_ty WHERE ma_ung_vien=? AND ma_nha_tuyen_dung=?', [$u['hs']['ma_ung_vien'], $id]);
$duoc_dg = is_role('ung_vien') && da_ung_tuyen_cty($u['hs']['ma_ung_vien'], $id);
$cua_toi = is_role('ung_vien') ? row('SELECT * FROM danh_gia WHERE ma_ung_vien=? AND ma_nha_tuyen_dung=?', [$u['hs']['ma_ung_vien'], $id]) : null;
$saved = saved_ids();
$title = $c['ten_cong_ty'];
$desc = mb_substr($c['gioi_thieu'] ?? '', 0, 155);
require 'includes/header.php';
?>
<div class="container">
  <div class="company-hero">
    <!-- [HÌNH] ẢNH BÌA CÔNG TY: NTD tải lên, tỉ lệ 16:9 (hiển thị cắt ngang 1200×200) -->
    <div class="cover-lg"><?= bia_cty($c) ?></div>
    <div class="row">
      <?= logo_cty($c, 'logo-lg') ?>
      <div style="flex:1">
        <h1 style="margin:0;font-size:26px"><?= e($c['ten_cong_ty']) ?><?= $c['da_xac_minh'] ? ' <span class="verified" title="Đã xác minh">✔</span>' : '' ?></h1>
        <div class="muted"><?= $c['website'] ? '🌐 <a href="' . e($c['website']) . '" rel="nofollow noopener" target="_blank">' . e($c['website']) . '</a> · ' : '' ?><?= $c['quy_mo'] ? '👥 ' . e(QUY_MO[$c['quy_mo']]) . ' · ' : '' ?><?= $followers ?> người theo dõi</div>
        <a class="rv-link" href="#danh-gia"><?= $reviews ? '<span class="stars">★</span> <b>' . number_format($avg, 1, ',', '') . '</b>/5 · Xem ' . count($reviews) . ' đánh giá ›' : '☆ Chưa có đánh giá – viết đánh giá ›' ?></a>
      </div>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="hanh_dong" value="theo_doi">
        <button class="btn <?= $dang_td ? 'btn-outline' : 'btn-accent' ?>"><?= $dang_td ? '✔ Đang theo dõi' : '+ Theo dõi công ty' ?></button></form>
    </div>
  </div>
  <div class="layout-main-side section">
    <div>
      <div class="card prose"><h2>Giới thiệu công ty</h2><p><?= $c['gioi_thieu'] ? implode('</p><p>', array_map('nl2p', preg_split('/\R\s*\R/u', trim($c['gioi_thieu'])))) : '<span class="muted">Chưa có thông tin giới thiệu.</span>' ?></p>
      </div>
      <div class="card"><h2>Tuyển dụng (<?= count($jobs) ?>)</h2>
        <div class="job-list"><?php foreach ($jobs as $j) include 'includes/job-card.php'; ?></div>
        <?php if (!$jobs): ?><p class="muted">Công ty hiện chưa có tin tuyển dụng.</p><?php endif; ?>
      </div>
      <div class="card" id="danh-gia"><h2>Đánh giá từ ứng viên</h2>
        <?php if ($reviews): $dem = array_count_values(array_map('intval', array_column($reviews, 'so_sao'))); ?>
        <div class="rv-sum">
          <div class="rv-avg"><b><?= number_format($avg, 1, ',', '') ?></b><span class="rv-star"><span class="stars"><?= str_repeat('★', (int)round($avg)) ?></span><span style="color:#CBD2D9"><?= str_repeat('★', 5 - (int)round($avg)) ?></span></span><small class="muted"><?= count($reviews) ?> đánh giá</small></div>
          <div class="rv-bars"><?php for ($i = 5; $i >= 1; $i--): $n = $dem[$i] ?? 0; ?>
            <div class="rv-bar"><span><?= $i ?> ★</span><i><em style="width:<?= round($n * 100 / count($reviews)) ?>%"></em></i><span><?= $n ?></span></div>
          <?php endfor; ?></div>
        </div>
        <?php endif; ?>
        <?php if (is_role('ung_vien') && !$duoc_dg): ?>
        <p class="muted">Bạn có thể đánh giá sau khi ứng tuyển ít nhất một vị trí của công ty.</p>
        <?php elseif (is_role('ung_vien')): ?>
        <form method="post" class="mb"><?= csrf_field() ?><input type="hidden" name="hanh_dong" value="danh_gia">
          <div class="star-input" role="radiogroup" aria-label="Số sao">
            <?php for ($i = 5; $i >= 1; $i--): ?><input type="radio" id="s<?= $i ?>" name="so_sao" value="<?= $i ?>"<?= ($cua_toi['so_sao'] ?? 0) == $i ? ' checked' : '' ?>><label for="s<?= $i ?>" title="<?= $i ?> sao">★</label><?php endfor; ?>
          </div>
          <textarea name="nhan_xet" maxlength="2000" placeholder="Chia sẻ trải nghiệm phỏng vấn / làm việc…" style="min-height:70px"><?= e($cua_toi['nhan_xet'] ?? '') ?></textarea>
          <button class="btn btn-primary btn-sm" style="margin-top:8px"><?= $cua_toi ? 'Cập nhật đánh giá' : 'Gửi đánh giá' ?></button>
        </form>
        <?php elseif (!$u): ?><p class="muted"><a href="<?= url('dang-nhap.php') ?>">Đăng nhập</a> bằng tài khoản ứng viên để đánh giá.</p><?php endif; ?>
        <?php foreach ($reviews as $r): ?>
          <div class="comment rv-item" id="dg-<?= $r['ma_danh_gia'] ?>"><?= avatar($r['anh_dai_dien'], $r['ho_ten'], 40) ?><div><b><?= e($r['ho_ten']) ?></b> <span class="stars"><?= str_repeat('★', $r['so_sao']) ?></span><span style="color:#CBD2D9"><?= str_repeat('★', 5 - $r['so_sao']) ?></span> <span class="muted small">· <?= truoc($r['ngay_danh_gia']) ?></span><div><?= nl2p($r['nhan_xet'] ?? '') ?></div>
            <?php if ($r['phan_hoi']): ?><div class="qa-reply from-ntd rv-reply"><?= logo_cty($c, 'logo-xs') ?><div class="qa-body"><div class="qa-meta"><b><?= e($c['ten_cong_ty']) ?></b><span class="qa-tag ntd">Phản hồi của công ty</span><span class="muted small">· <?= truoc($r['ngay_phan_hoi']) ?></span></div><div><?= nl2p($r['phan_hoi']) ?></div></div></div><?php endif; ?>
          </div></div>
        <?php endforeach; ?>
        <?php if (!$reviews): ?><p class="muted">Chưa có đánh giá.</p><?php endif; ?>
      </div>
    </div>
    <aside class="card">
      <h3>Thông tin liên hệ</h3>
      <dl class="side-info">
        <dt>📍 Địa chỉ</dt><dd><?= e($c['dia_chi'] ?: 'Chưa cập nhật') ?></dd>
        <dt>☎ Điện thoại</dt><dd><?= e($c['so_dien_thoai'] ?: 'Chưa cập nhật') ?></dd>
        <dt>🏷 Lĩnh vực</dt><dd><?= e($c['linh_vuc'] ?: 'Chưa cập nhật') ?></dd>
      </dl>
      <?php if ($c['dia_chi']): ?>
      <!-- Bản đồ Google Maps theo địa chỉ công ty (không cần API key) -->
      <iframe class="map" title="Bản đồ <?= e($c['ten_cong_ty']) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
        src="https://maps.google.com/maps?q=<?= urlencode($c['dia_chi']) ?>&amp;hl=vi&amp;z=15&amp;output=embed"></iframe>
      <a class="small" href="https://www.google.com/maps/search/?api=1&amp;query=<?= urlencode($c['dia_chi']) ?>" target="_blank" rel="noopener">Mở trong Google Maps ↗</a>
      <?php endif; ?>
    </aside>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
