<?php
// FR05 – Chi tiết việc làm (+ FR10 ứng tuyển, FR11 lưu, FR08 báo cáo, FR12 bình luận)
require 'includes/core.php';
$id = (int)get('id');
$j = row(SQL_VIEC . ' WHERE v.ma_viec_lam=?', [$id]);
$u = user();
// Tin chưa duyệt chỉ chủ tin và admin xem được
$la_chu = $j && is_role('nha_tuyen_dung') && $u['hs']['ma_nha_tuyen_dung'] == $j['ma_nha_tuyen_dung'];
if (!$j || ($j['trang_thai'] !== 'dang_tuyen' && $j['trang_thai'] !== 'da_dong' && !$la_chu && !is_role('quan_tri'))) {
    http_response_code(404); $title = 'Không tìm thấy'; require 'includes/header.php';
    echo '<div class="container section"><div class="card empty">' . anh('404.svg', 'MINH HOẠ 404 (SVG)', '', 'Không tìm thấy tin tuyển dụng') . '<h1>Không tìm thấy tin tuyển dụng</h1><p>Tin có thể đã bị gỡ hoặc hết hạn.</p><a class="btn btn-primary" href="' . url('viec-lam.php') . '">Tìm việc khác</a></div></div>';
    require 'includes/footer.php'; exit;
}
if (empty($_SESSION['xem'][$id])) { q('UPDATE viec_lam SET luot_xem=luot_xem+1 WHERE ma_viec_lam=?', [$id]); $_SESSION['xem'][$id] = 1; }

$cty = row('SELECT * FROM nha_tuyen_dung WHERE ma_nha_tuyen_dung=?', [$j['ma_nha_tuyen_dung']]);
$lienquan = rows(SQL_VIEC . ' WHERE v.trang_thai="dang_tuyen" AND v.ma_danh_muc=? AND v.ma_viec_lam<>? ORDER BY v.ngay_dang DESC LIMIT 4', [$j['ma_danh_muc'], $id]);
$binhluan = rows('SELECT b.*, COALESCE(uv.ho_ten, n.ten_cong_ty, q.ho_ten) ten, d.vai_tro FROM binh_luan b JOIN dang_nhap d ON d.ma_dang_nhap=b.ma_dang_nhap
  LEFT JOIN ung_vien uv ON uv.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN quan_tri_vien q ON q.ma_dang_nhap=d.ma_dang_nhap
  WHERE b.ma_viec_lam=? AND b.trang_thai="hien" ORDER BY b.ngay_tao', [$id]);
// Hỏi đáp có luồng: câu hỏi (mới nhất lên đầu) + các câu trả lời bên dưới (cũ trước, mới sau)
$bl_hoi = array_reverse(array_values(array_filter($binhluan, fn($b) => !$b['ma_binh_luan_cha'])));
$bl_tra = [];
foreach ($binhluan as $b) if ($b['ma_binh_luan_cha']) $bl_tra[$b['ma_binh_luan_cha']][] = $b;
$bl_tra = array_filter($bl_tra, fn($k) => in_array($k, array_column($bl_hoi, 'ma_binh_luan')), ARRAY_FILTER_USE_KEY);
$saved = saved_ids();
$don = null; $cvs = [];
if (is_role('ung_vien')) {
    $don = row('SELECT * FROM don_ung_tuyen WHERE ma_ung_vien=? AND ma_viec_lam=?', [$u['hs']['ma_ung_vien'], $id]);
    $cvs = rows('SELECT * FROM cv WHERE ma_ung_vien=? AND ma_cv_online IS NOT NULL ORDER BY ngay_tai_len DESC', [$u['hs']['ma_ung_vien']]);
}
$het_han = $j['trang_thai'] !== 'dang_tuyen';
$title = $j['tieu_de'] . ' – ' . $j['ten_cong_ty'];
$desc = mb_substr(preg_replace('/\s+/', ' ', $j['mo_ta']), 0, 155);
require 'includes/header.php';
?>
<div class="container section">
  <p class="small muted"><a href="<?= url('index.php') ?>">Trang chủ</a> › <a href="<?= url('viec-lam.php?nganh=' . $j['ma_danh_muc']) ?>"><?= e($j['ten_danh_muc']) ?></a> › <?= e($j['tieu_de']) ?></p>
  <?php if ($j['trang_thai'] !== 'dang_tuyen'): ?><div class="alert alert-warn">⚠ Tin này đang ở trạng thái: <b><?= e(TT_VIEC[$j['trang_thai']]) ?></b></div><?php endif; ?>
  <div class="layout-main-side">
    <div>
      <!-- ===== Đầu tin: tiêu đề, lương, địa điểm, kinh nghiệm, hạn nộp, nút ứng tuyển ===== -->
      <div class="card jd-head">
        <h1><?= e($j['tieu_de']) ?></h1>
        <div class="jd-salary"><?= e(luong($j['luong_toi_thieu'], $j['luong_toi_da'])) ?><?= $j['luong_toi_thieu'] || $j['luong_toi_da'] ? ' <small>/ tháng</small>' : '' ?></div>
        <div class="facts">
          <div class="fact"><span class="ic">📍</span><div><small>Địa điểm</small><b><?= e($j['ten_dia_diem']) ?></b></div></div>
          <div class="fact"><span class="ic">⏳</span><div><small>Kinh nghiệm</small><b><?= e(KINH_NGHIEM[$j['kinh_nghiem']]) ?></b></div></div>
          <div class="fact"><span class="ic">⏰</span><div><small>Hạn ứng tuyển</small><b><?= ngay($j['han_nop']) ?></b></div></div>
        </div>
        <div class="jd-actions" id="ung-tuyen-top">
          <?php $login = url('dang-nhap.php?next=' . urlencode($_SERVER['REQUEST_URI'] . '#ung-tuyen')); ?>
          <?php if (!$u): ?>
            <?php if (!$het_han): ?><a class="btn btn-accent jd-apply" href="<?= $login ?>">✈ Ứng tuyển ngay</a><?php endif; ?>
            <a class="btn btn-outline" href="<?= $login ?>">♡ Lưu tin</a>
          <?php elseif (is_role('ung_vien')): ?>
            <?php if (!$het_han && !$don): ?><a class="btn btn-accent jd-apply" href="#ung-tuyen">✈ Ứng tuyển ngay</a><?php elseif ($don): ?><span class="jd-applied">Đã ứng tuyển · <?= badge_don($don['trang_thai']) ?></span><?php endif; ?>
            <form method="post" action="<?= url('ung-vien/luu-viec.php') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
              <button class="btn btn-outline"><?= in_array($id, $saved) ? '♥ Đã lưu' : '♡ Lưu tin' ?></button></form>
          <?php endif; ?>
        </div>
        <p class="small muted jd-meta"><?= con_lai($j['han_nop']) ?> · 👁 <?= number_format($j['luot_xem'], 0, ',', '.') ?> lượt xem · Đăng <?= truoc($j['ngay_dang']) ?><?= !$u ? ' · <a href="' . $login . '">Đăng nhập</a> để ứng tuyển và lưu tin' : '' ?></p>
      </div>

      <div class="card jd-note">🛡 Tin đăng trên InfoCV đã được <b>quản trị viên kiểm duyệt</b>. Thấy dấu hiệu lừa đảo, thu phí? Hãy <a href="#bao-cao">báo cáo tin</a>.</div>

      <!-- ===== Nội dung chi tiết (mỗi dòng trong CSDL = 1 gạch đầu dòng) ===== -->
      <div class="card jd-body">
        <section class="jd-sec">
          <h2>Tổng quan</h2>
          <div class="jd-tags">
            <div><span>Yêu cầu</span><p><i><?= e(KINH_NGHIEM[$j['kinh_nghiem']] === 'Không yêu cầu' ? 'Không yêu cầu kinh nghiệm' : KINH_NGHIEM[$j['kinh_nghiem']] . ' kinh nghiệm') ?></i><i><?= e(HOC_VAN[$j['hoc_van']]) ?></i><i><?= e(HINH_THUC[$j['hinh_thuc']]) ?></i><i>Tuyển <?= (int)$j['so_luong'] ?> người</i></p></div>
            <div><span>Lĩnh vực</span><p><i><?= e($j['ten_danh_muc']) ?></i><i><?= e($j['ten_cap_bac']) ?></i></p></div>
            <?php if ($j['tu_khoa']): ?><div><span>Chuyên môn</span><p><?php foreach (array_filter(array_map('trim', explode(',', $j['tu_khoa']))) as $t): ?><i><?= e($t) ?></i><?php endforeach; ?></p></div><?php endif; ?>
          </div>
        </section>
        <section class="jd-sec"><h2>Mô tả công việc</h2><?= ds_gach($j['mo_ta']) ?></section>
        <?php if ($j['yeu_cau']): ?><section class="jd-sec"><h2>Yêu cầu ứng viên</h2><?= ds_gach($j['yeu_cau']) ?></section><?php endif; ?>
        <?php if ($j['thu_nhap']): ?><section class="jd-sec"><h2>Thu nhập</h2><?= ds_gach($j['thu_nhap']) ?></section><?php endif; ?>
        <?php if ($j['quyen_loi']): ?><section class="jd-sec"><h2>Quyền lợi</h2><?= ds_gach($j['quyen_loi']) ?></section><?php endif; ?>
        <section class="jd-sec"><h2>Địa điểm làm việc</h2><ul class="jd-list"><li>📍 <?= e($j['dia_chi_lam_viec'] ?: $j['ten_dia_diem']) ?></li></ul></section>
        <?php if ($j['thoi_gian_lam_viec']): ?><section class="jd-sec"><h2>Thời gian làm việc</h2><ul class="jd-list"><li><?= e($j['thoi_gian_lam_viec']) ?></li></ul></section><?php endif; ?>
        <section class="jd-sec"><h2>Cách thức ứng tuyển</h2>
          <p>Ứng viên nộp hồ sơ trực tuyến bằng cách bấm <b>Ứng tuyển ngay</b> và chọn CV (CV tải lên hoặc CV tạo online trên InfoCV).</p>
          <p class="muted">Hạn nộp hồ sơ: <b><?= ngay($j['han_nop']) ?></b> (<?= con_lai($j['han_nop']) ?>)</p>
          <?php if (!$het_han): ?><a class="btn btn-accent" href="<?= $u ? '#ung-tuyen' : $login ?>">Ứng tuyển ngay</a><?php endif; ?>
        </section>
      </div>

      <div class="card" id="ung-tuyen">
        <h2>Ứng tuyển vị trí này</h2>
        <?php if ($het_han): ?>
          <p class="muted">Tin đã hết hạn hoặc ngừng nhận hồ sơ.</p>
        <?php elseif (!$u): ?>
          <p>Bạn cần đăng nhập bằng tài khoản ứng viên để ứng tuyển.</p>
          <a class="btn btn-accent" href="<?= $login ?>">Đăng nhập để ứng tuyển</a> <a class="btn btn-ghost" href="<?= url('dang-ky.php') ?>">Đăng ký miễn phí</a>
        <?php elseif (!is_role('ung_vien')): ?>
          <p class="muted">Chỉ tài khoản ứng viên mới có thể ứng tuyển.</p>
        <?php elseif ($don): ?>
          <div class="alert alert-success">✔ Bạn đã ứng tuyển vị trí này ngày <?= ngay($don['ngay_nop']) ?>. Trạng thái: <?= badge_don($don['trang_thai']) ?></div>
          <p><a href="<?= url('ung-vien/ung-tuyen.php') ?>">Xem lịch sử ứng tuyển ›</a></p>
        <?php else: ?>
          <form method="post" action="<?= url('ung-vien/nop-don.php') ?>" enctype="multipart/form-data">
            <?= csrf_field() ?><input type="hidden" name="ma_viec_lam" value="<?= $id ?>">
            <div class="form-row"><label>Chọn cách gửi CV</label>
              <div class="apply-opts">
                <div class="apply-opt">
                  <?php $cv_moi = (int)get('cv_moi'); $chon_online = $cv_moi && in_array($cv_moi, array_map('intval', array_column($cvs, 'ma_cv'))); ?>
                  <label><input type="radio" name="ma_cv" value="moi"<?= $chon_online ? '' : ' checked' ?>> <span><b>⬆ Tải CV lên</b><small>PDF hoặc DOCX, tối đa 5 MB</small></span></label>
                  <div class="apply-body"><input type="file" name="cv_file" accept=".pdf,.docx" data-max="<?= MAX_CV_SIZE ?>"></div>
                </div>
                <div class="apply-opt">
                  <label><input type="radio" name="ma_cv" value="online"<?= $cvs ? '' : ' disabled' ?><?= $chon_online ? ' checked' : '' ?>> <span><b>📝 Dùng CV online</b><small><?= $cvs ? 'CV bạn đã tạo trên InfoCV' : 'Bạn chưa có CV online' ?></small></span></label>
                  <div class="apply-body">
                    <?php if ($cvs): ?>
                    <select name="ma_cv_online" aria-label="Chọn CV online">
                      <?php foreach ($cvs as $c): ?><option value="<?= $c['ma_cv'] ?>"<?= $cv_moi === (int)$c['ma_cv'] ? ' selected' : '' ?>><?= e($c['tieu_de']) ?> (<?= ngay($c['ngay_tai_len']) ?>)</option><?php endforeach; ?>
                    </select>
                    <?php endif; ?>
                  </div>
                  <a class="btn btn-outline btn-sm" href="<?= url('tao-cv.php?ung_tuyen=' . $id) ?>">+ Tạo CV online</a>
                </div>
              </div>
              <div class="hint">Bấm "+ Tạo CV online" để tạo CV ngay; lưu xong bạn sẽ quay lại đây và CV vừa tạo được chọn sẵn.</div>
            </div>
            <div class="form-row"><label for="thu">Thư giới thiệu</label>
              <textarea id="thu" name="thu_gioi_thieu" maxlength="3000" placeholder="Viết vài dòng giới thiệu bản thân và lý do bạn phù hợp với vị trí này…"></textarea></div>
            <button class="btn btn-accent">Nộp hồ sơ ứng tuyển</button>
          </form>
        <?php endif; ?>
      </div>

      <div class="card" id="hoi-dap">
        <?php $la_ntd_tin = $u && $u['ma_dang_nhap'] == $cty['ma_dang_nhap']; ?>
        <div class="qa-head"><h2>Hỏi đáp – bình luận (<?= count($bl_hoi) ?>)</h2>
          <?php if ($la_ntd_tin): ?><a class="btn btn-ghost btn-sm" href="<?= url('nha-tuyen-dung/hoi-dap.php?viec=' . $id) ?>">💬 Trả lời bình luận</a><?php endif; ?></div>
        <?php if ($u && !$la_ntd_tin): ?>
        <form method="post" action="<?= url('binh-luan.php') ?>"><?= csrf_field() ?><input type="hidden" name="ma_viec_lam" value="<?= $id ?>">
          <textarea name="noi_dung" required maxlength="1000" placeholder="Đặt câu hỏi về công việc… Nhà tuyển dụng sẽ nhận được thông báo và trả lời ngay tại đây." style="min-height:70px"></textarea>
          <button class="btn btn-primary btn-sm mt" style="margin-top:8px">Gửi câu hỏi</button></form>
        <?php elseif (!$u): ?><p class="muted"><a href="<?= url('dang-nhap.php') ?>">Đăng nhập</a> để đặt câu hỏi cho nhà tuyển dụng.</p><?php endif; ?>
        <?php if (!$bl_hoi): ?><p class="muted small" style="margin-top:10px">Chưa có câu hỏi nào. Hãy là người đầu tiên hỏi nhà tuyển dụng!</p><?php endif; ?>
        <?php foreach ($bl_hoi as $b): $tra = $bl_tra[$b['ma_binh_luan']] ?? [];
              $co_ntd_tl = (bool)array_filter($tra, fn($r) => $r['ma_dang_nhap'] == $cty['ma_dang_nhap']);
              $duoc_tl = $u && ($la_ntd_tin || is_role('quan_tri') || $u['ma_dang_nhap'] == $b['ma_dang_nhap']); ?>
        <div class="qa-item" id="bl-<?= $b['ma_binh_luan'] ?>">
          <div class="qa-row"><?= avatar(null, $b['ten'], 36) ?><div class="qa-body">
            <div class="qa-meta"><b><?= e($b['ten']) ?></b><span class="muted small">· <?= truoc($b['ngay_tao']) ?></span>
              <?php if ($co_ntd_tl): ?><span class="qa-tag ok">✔ Đã được trả lời</span><?php endif; ?></div>
            <div><?= nl2p($b['noi_dung']) ?></div>
          </div></div>
          <?php foreach ($tra as $r): $la_cty = $r['ma_dang_nhap'] == $cty['ma_dang_nhap']; ?>
          <div class="qa-reply<?= $la_cty ? ' from-ntd' : '' ?>">
            <?= $la_cty ? logo_cty($cty, 'logo-xs') : avatar(null, $r['ten'], 30) ?>
            <div class="qa-body"><div class="qa-meta"><b><?= e($r['ten']) ?></b>
              <?php if ($la_cty): ?><span class="qa-tag ntd">Nhà tuyển dụng</span><?php elseif ($r['vai_tro'] === 'quan_tri'): ?><span class="qa-tag">Quản trị viên</span><?php endif; ?>
              <span class="muted small">· <?= truoc($r['ngay_tao']) ?></span></div>
              <div><?= nl2p($r['noi_dung']) ?></div></div>
          </div>
          <?php endforeach; ?>
          <?php if ($duoc_tl): ?>
          <details class="qa-form"<?= $la_ntd_tin && !$co_ntd_tl ? ' open' : '' ?>><summary><?= $la_ntd_tin ? '↩ Trả lời ứng viên' : '↩ Hỏi thêm' ?></summary>
            <form method="post" action="<?= url('binh-luan.php') ?>"><?= csrf_field() ?><input type="hidden" name="ma_viec_lam" value="<?= $id ?>"><input type="hidden" name="ma_binh_luan_cha" value="<?= $b['ma_binh_luan'] ?>">
              <textarea name="noi_dung" required maxlength="1000" placeholder="<?= $la_ntd_tin ? 'Trả lời với tư cách ' . e($cty['ten_cong_ty']) . '…' : 'Viết câu hỏi thêm…' ?>"></textarea>
              <button class="btn btn-primary btn-sm">Gửi</button></form>
          </details>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <aside>
      <div class="card">
        <div style="display:flex;gap:12px;align-items:center"><?= logo_cty($cty) ?><div><a href="<?= url('cong-ty-chi-tiet.php?id=' . $cty['ma_nha_tuyen_dung']) ?>"><b><?= e($cty['ten_cong_ty']) ?></b></a><?= $cty['da_xac_minh'] ? ' <span class="verified">✔</span>' : '' ?></div></div>
        <dl class="side-info mt" style="margin-top:14px">
          <?php if ($cty['quy_mo']): ?><dt>👥 Quy mô</dt><dd><?= e(QUY_MO[$cty['quy_mo']]) ?></dd><?php endif; ?>
          <?php if ($cty['linh_vuc']): ?><dt>🏷 Lĩnh vực</dt><dd><?= e($cty['linh_vuc']) ?></dd><?php endif; ?>
          <?php if ($cty['dia_chi']): ?><dt>📍 Địa chỉ</dt><dd><?= e($cty['dia_chi']) ?></dd><?php endif; ?>
        </dl>
        <a class="btn btn-outline btn-block" href="<?= url('cong-ty-chi-tiet.php?id=' . $cty['ma_nha_tuyen_dung']) ?>">Xem trang công ty</a>
      </div>
      <details id="bao-cao" class="card report-box"<?= isset($_GET['bao_cao']) ? ' open' : '' ?>>
        <summary>🚩 Báo cáo tin tuyển dụng này</summary>
        <p class="small muted">Tin có dấu hiệu lừa đảo, thu phí, sai sự thật? Hãy báo cho quản trị viên.</p>
        <?php if ($u): ?>
        <form method="post" action="<?= url('bao-cao.php') ?>"><?= csrf_field() ?><input type="hidden" name="ma_viec_lam" value="<?= $id ?>">
          <select name="ly_do" required><?php foreach (LY_DO_BC as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select>
          <textarea name="noi_dung" required maxlength="1000" placeholder="Mô tả cụ thể…" style="min-height:70px;margin-top:8px"></textarea>
          <button class="btn btn-danger btn-block" style="margin-top:8px">Gửi báo cáo</button></form>
        <?php else: ?><a class="btn btn-ghost btn-block" href="<?= url('dang-nhap.php?next=' . urlencode(url('viec-lam-chi-tiet.php?id=' . $id . '&bao_cao=1'))) ?>">Đăng nhập để báo cáo</a><?php endif; ?>
      </details>
      <div class="card">
        <h3>Thông tin chung</h3>
        <dl class="side-info">
          <dt>Cấp bậc</dt><dd><?= e($j['ten_cap_bac']) ?></dd>
          <dt>Số lượng tuyển</dt><dd><?= (int)$j['so_luong'] ?> người</dd>
          <dt>Hình thức làm việc</dt><dd><?= e(HINH_THUC[$j['hinh_thuc']]) ?></dd>
        </dl>
      </div>
      <?php $dg_ds = rows('SELECT g.so_sao, g.nhan_xet, g.ngay_danh_gia, g.phan_hoi, uv.ho_ten, uv.anh_dai_dien FROM danh_gia g JOIN ung_vien uv ON uv.ma_ung_vien=g.ma_ung_vien WHERE g.ma_nha_tuyen_dung=? AND g.trang_thai="hien" ORDER BY g.ngay_danh_gia DESC', [$cty['ma_nha_tuyen_dung']]);
            $dg_tb = $dg_ds ? array_sum(array_column($dg_ds, 'so_sao')) / count($dg_ds) : 0; ?>
      <div class="card side-reviews" id="danh-gia">
        <h3>Đánh giá công ty</h3>
        <?php if ($dg_ds): ?>
          <div class="sr-head"><b><?= number_format($dg_tb, 1, ',', '') ?></b><div><span class="stars"><?= str_repeat('★', (int)round($dg_tb)) ?></span><span style="color:#CBD2D9"><?= str_repeat('★', 5 - (int)round($dg_tb)) ?></span><div class="muted small"><?= count($dg_ds) ?> đánh giá từ ứng viên</div></div></div>
          <?php foreach ($dg_ds as $r): ?>
          <div class="sr-item">
            <div class="sr-top"><?= avatar($r['anh_dai_dien'], $r['ho_ten'], 32) ?><div><b><?= e($r['ho_ten']) ?></b><div class="small"><span class="stars"><?= str_repeat('★', $r['so_sao']) ?></span><span style="color:#CBD2D9"><?= str_repeat('★', 5 - $r['so_sao']) ?></span> <span class="muted">· <?= truoc($r['ngay_danh_gia']) ?></span></div></div></div>
            <?php if ($r['nhan_xet']): ?><p><?= e($r['nhan_xet']) ?></p><?php endif; ?>
            <?php if ($r['phan_hoi']): ?><div class="sr-reply"><b>↩ Công ty phản hồi:</b> <?= e(mb_strimwidth($r['phan_hoi'], 0, 110, '…')) ?></div><?php endif; ?>
          </div>
          <?php endforeach; ?>
        <?php else: ?><p class="muted">Công ty chưa có đánh giá.</p><?php endif; ?>
        <a class="btn btn-outline btn-block btn-sm" href="<?= url('cong-ty-chi-tiet.php?id=' . $cty['ma_nha_tuyen_dung']) ?>#danh-gia"><?= is_role('ung_vien') ? 'Viết đánh giá' : 'Xem trang công ty' ?></a>
      </div>
      <?php $qc = row('SELECT * FROM quang_cao WHERE vi_tri IN ("chi_tiet_viec","thanh_ben") AND trang_thai="hien_thi" AND CURDATE() BETWEEN ngay_bat_dau AND ngay_ket_thuc ORDER BY RAND() LIMIT 1'); if ($qc): ?>
      <!-- [HÌNH] BANNER QUẢNG CÁO thanh bên: 300×250 (do admin tải lên – bảng quang_cao) -->
      <a class="banner-side card" style="display:block;padding:0" href="<?= e(url($qc['duong_dan_lien_ket'] ?: '#')) ?>"><?= anh($qc['hinh_anh'], 'BANNER QUẢNG CÁO 300×250 – ' . $qc['tieu_de'], '', $qc['tieu_de']) ?></a>
      <?php endif; ?>
    </aside>
  </div>

  <?php if ($lienquan): ?>
  <div class="section-head mt"><h2>Việc làm <span>liên quan</span></h2></div>
  <div class="job-grid"><?php foreach ($lienquan as $j) include 'includes/job-card.php'; ?></div>
  <?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
