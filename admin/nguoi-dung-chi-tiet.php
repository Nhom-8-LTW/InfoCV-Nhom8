<?php
// FR19 – Xem chi tiết & xử lý tài khoản ứng viên / nhà tuyển dụng không hợp lệ hoặc vi phạm
require '../includes/core.php';
require_role('quan_tri');
$id = (int)get('id', post('id'));
$a = row('SELECT d.*, u.*, n.*, d.ma_dang_nhap, d.trang_thai, d.ngay_tao, d.email, COALESCE(u.ho_ten, n.ten_cong_ty) ten, COALESCE(u.so_dien_thoai, n.so_dien_thoai) sdt, COALESCE(u.dia_chi, n.dia_chi) dc
  FROM dang_nhap d LEFT JOIN ung_vien u ON u.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung n ON n.ma_dang_nhap=d.ma_dang_nhap
  WHERE d.ma_dang_nhap=? AND d.vai_tro<>"quan_tri"', [$id]);
if (!$a) { flash('error', 'Không tìm thấy tài khoản.'); redirect('admin/nguoi-dung.php'); }
$la_uv = $a['vai_tro'] === 'ung_vien';

// Nội dung do tài khoản viết + đánh dấu từ ngữ không phù hợp
$bl = rows('SELECT b.*, COALESCE(v.tieu_de, t.tieu_de) doi_tuong FROM binh_luan b LEFT JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam LEFT JOIN tin_tuc t ON t.ma_tin_tuc=b.ma_tin_tuc WHERE b.ma_dang_nhap=? ORDER BY b.ngay_tao DESC', [$id]);
$dg = $la_uv ? rows('SELECT g.*, n.ten_cong_ty FROM danh_gia g JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=g.ma_nha_tuyen_dung WHERE g.ma_ung_vien=? ORDER BY g.ngay_danh_gia DESC', [$a['ma_ung_vien']]) : [];
$vp = [];
foreach ($bl as $b) if ($f = kiem_tra_tu_ngu($b['noi_dung'])) $vp[] = ['loai' => 'binh_luan', 'id' => $b['ma_binh_luan'], 'nd' => $b['noi_dung'], 'f' => $f, 'ngay' => $b['ngay_tao'], 'tt' => $b['trang_thai'],
    'link' => $b['ma_viec_lam'] ? 'viec-lam-chi-tiet.php?id=' . $b['ma_viec_lam'] . '#bl-' . ($b['ma_binh_luan_cha'] ?: $b['ma_binh_luan']) : 'tin-tuc-chi-tiet.php?id=' . $b['ma_tin_tuc'] . '#bl-' . $b['ma_binh_luan'], 'tren' => $b['doi_tuong']];
foreach ($dg as $g) if ($f = kiem_tra_tu_ngu($g['nhan_xet'])) $vp[] = ['loai' => 'danh_gia', 'id' => $g['ma_danh_gia'], 'nd' => $g['nhan_xet'], 'f' => $f, 'ngay' => $g['ngay_danh_gia'], 'tt' => $g['trang_thai'],
    'link' => 'cong-ty-chi-tiet.php?id=' . $g['ma_nha_tuyen_dung'] . '#dg-' . $g['ma_danh_gia'], 'tren' => 'Đánh giá ' . $g['ten_cong_ty']];
usort($vp, fn($x, $y) => strcmp($y['ngay'], $x['ngay']));
// Báo cáo nhắm vào tài khoản này (bình luận, đánh giá, tin tuyển dụng của họ)
$bc = rows('SELECT b.*, COALESCE(uvr.ho_ten, nr.ten_cong_ty, dr.email) nguoi_bc FROM bao_cao b JOIN dang_nhap dr ON dr.ma_dang_nhap=b.ma_dang_nhap
  LEFT JOIN ung_vien uvr ON uvr.ma_dang_nhap=dr.ma_dang_nhap LEFT JOIN nha_tuyen_dung nr ON nr.ma_dang_nhap=dr.ma_dang_nhap
  LEFT JOIN binh_luan bl ON bl.ma_binh_luan=b.ma_binh_luan LEFT JOIN danh_gia g ON g.ma_danh_gia=b.ma_danh_gia LEFT JOIN ung_vien ug ON ug.ma_ung_vien=g.ma_ung_vien
  LEFT JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam LEFT JOIN nha_tuyen_dung nv ON nv.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung
  WHERE bl.ma_dang_nhap=? OR ug.ma_dang_nhap=? OR nv.ma_dang_nhap=? ORDER BY b.ngay_bao_cao DESC', [$id, $id, $id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $hd = post('hanh_dong'); $ly_do = trim(mb_substr(post('ly_do'), 0, 255));
    switch ($hd) {
        case 'khoa': case 'vo_hieu':
            if ($ly_do === '') { flash('error', 'Vui lòng nhập lý do ' . ($hd === 'khoa' ? 'khoá' : 'vô hiệu hoá') . ' tài khoản.'); break; }
            q('UPDATE dang_nhap SET trang_thai=?, ly_do_khoa=? WHERE ma_dang_nhap=?', [$hd === 'khoa' ? 'bi_khoa' : 'da_xoa', $ly_do, $id]);
            if (!$la_uv) q('UPDATE viec_lam SET trang_thai="da_dong" WHERE ma_nha_tuyen_dung=? AND trang_thai IN ("dang_tuyen","cho_duyet")', [$a['ma_nha_tuyen_dung']]);
            else q('UPDATE ung_vien SET cong_khai=0 WHERE ma_dang_nhap=?', [$id]);
            $chu = $hd === 'khoa' ? 'bị khoá' : 'bị vô hiệu hoá';
            gui_mail($a['email'], 'Tài khoản InfoCV của bạn đã ' . $chu, mau_email('Tài khoản đã ' . $chu,
                '<p>Xin chào <b>' . e($a['ten']) . '</b>,</p><p>Tài khoản <b>' . e($a['email']) . '</b> trên InfoCV đã ' . $chu . ' bởi quản trị viên.</p><p><b>Lý do:</b> ' . e($ly_do) . '</p><p>Nếu bạn cho rằng đây là nhầm lẫn, vui lòng phản hồi qua email webmaster@infocv.vn.</p>'), 'tai_khoan');
            flash('success', 'Đã ' . ($hd === 'khoa' ? 'khoá' : 'vô hiệu hoá') . ' tài khoản' . (!$la_uv ? ' và đóng các tin đang tuyển / chờ duyệt' : '') . '. Người dùng đã được gửi email kèm lý do.');
            break;
        case 'mo':
            q('UPDATE dang_nhap SET trang_thai="hoat_dong", ly_do_khoa=NULL, so_lan_sai=0, khoa_den=NULL, token_xac_thuc=NULL WHERE ma_dang_nhap=?', [$id]);
            notify($id, 'Tài khoản của bạn đã được ' . ($a['trang_thai'] === 'cho_kich_hoat' ? 'quản trị viên kích hoạt' : 'mở khoá') . '.', $la_uv ? 'ung-vien/ho-so.php' : 'nha-tuyen-dung/index.php');
            flash('success', $a['trang_thai'] === 'cho_kich_hoat' ? 'Đã kích hoạt tài khoản.' : 'Đã mở khoá tài khoản.' . (!$la_uv ? ' Các tin đã bị đóng vẫn ở trạng thái "Đã đóng" – NTD hoặc QTV mở lại nếu cần.' : ''));
            break;
        case 'gui_lai':
            if ($a['trang_thai'] === 'cho_kich_hoat') {
                $token = bin2hex(random_bytes(32));
                q('UPDATE dang_nhap SET token_xac_thuc=?, han_token_xac_thuc=DATE_ADD(NOW(), INTERVAL 24 HOUR) WHERE ma_dang_nhap=?', [hash('sha256', $token), $id]);
                $ok = gui_mail_xac_thuc($a, $a['ten'], $token);
                flash($ok ? 'success' : 'info', $ok ? 'Đã gửi lại email xác thực tới ' . e($a['email']) . '.'
                    : (smtp_da_cau_hinh() ? 'Gửi email thất bại – xem lỗi ở trang Email hệ thống.' : 'Đã tạo liên kết xác thực mới (chưa cấu hình SMTP nên email chỉ được lưu ở trang Email hệ thống).'));
            }
            break;
        case 'xac_minh':
            if (!$la_uv) {
                q('UPDATE nha_tuyen_dung SET da_xac_minh=1-da_xac_minh WHERE ma_dang_nhap=?', [$id]);
                if (!$a['da_xac_minh']) notify($id, 'Công ty của bạn đã được InfoCV xác minh ✔', 'cong-ty-chi-tiet.php?id=' . $a['ma_nha_tuyen_dung']);
                flash('success', $a['da_xac_minh'] ? 'Đã bỏ xác minh công ty.' : 'Đã xác minh công ty.');
            }
            break;
        case 'an_ho_so':
            if ($la_uv) { q('UPDATE ung_vien SET cong_khai=0 WHERE ma_dang_nhap=?', [$id]); notify($id, 'Hồ sơ của bạn đã được chuyển về riêng tư do có thông tin không phù hợp' . ($ly_do ? ': ' . $ly_do : '') . '.', 'ung-vien/ho-so.php'); flash('success', 'Đã ẩn hồ sơ (chuyển về riêng tư).'); }
            break;
        case 'an_vi_pham':
            $n = 0;
            foreach ($vp as $x) if ($x['tt'] === 'hien') { q($x['loai'] === 'binh_luan' ? 'UPDATE binh_luan SET trang_thai="an" WHERE ma_binh_luan=?' : 'UPDATE danh_gia SET trang_thai="an" WHERE ma_danh_gia=?', [$x['id']]); $n++; }
            if ($n) notify($id, "$n bình luận / đánh giá của bạn đã bị ẩn do vi phạm quy định cộng đồng.", 'trang.php?p=dieu-khoan');
            flash('success', "Đã ẩn $n nội dung bị đánh dấu.");
            break;
    }
    back('admin/nguoi-dung-chi-tiet.php?id=' . $id);
}

if ($la_uv) {
    $don = rows('SELECT d.*, v.tieu_de, v.ma_viec_lam, n.ten_cong_ty FROM don_ung_tuyen d JOIN viec_lam v ON v.ma_viec_lam=d.ma_viec_lam JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung WHERE d.ma_ung_vien=? ORDER BY d.ngay_nop DESC', [$a['ma_ung_vien']]);
    $so_cv = (int)val('SELECT COUNT(*) FROM cv WHERE ma_ung_vien=?', [$a['ma_ung_vien']]);
} else {
    $tin = rows('SELECT v.ma_viec_lam, v.tieu_de, v.trang_thai, v.ngay_dang, (SELECT COUNT(*) FROM don_ung_tuyen d WHERE d.ma_viec_lam=v.ma_viec_lam) so_don FROM viec_lam v WHERE v.ma_nha_tuyen_dung=? ORDER BY v.ngay_dang DESC', [$a['ma_nha_tuyen_dung']]);
    $dg_nhan = row('SELECT COUNT(*) n, AVG(so_sao) tb FROM danh_gia WHERE ma_nha_tuyen_dung=? AND trang_thai="hien"', [$a['ma_nha_tuyen_dung']]);
}
$TT = ['cho_kich_hoat' => ['Chờ kích hoạt (chưa xác thực email)', 'orange'], 'hoat_dong' => ['Hoạt động', 'green'], 'bi_khoa' => ['Bị khoá', 'red'], 'da_xoa' => ['Đã vô hiệu hoá', 'gray']];
[$tt_l, $tt_c] = $TT[$a['trang_thai']];
$title = 'Tài khoản ' . $a['ten'];
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <a class="small" href="<?= url('admin/nguoi-dung.php?vt=' . $a['vai_tro']) ?>">‹ Danh sách <?= $la_uv ? 'ứng viên' : 'nhà tuyển dụng' ?></a>
    <div class="ud-grid">
      <div>
        <div class="card ud-head">
          <?= $la_uv ? avatar($a['anh_dai_dien'], $a['ten'], 72) : logo_cty($a, 'logo-md') ?>
          <div style="flex:1;min-width:0">
            <h1 style="font-size:22px;margin:0"><?= e($a['ten']) ?> <?= !$la_uv && $a['da_xac_minh'] ? '<span class="verified" title="Đã xác minh">✔</span>' : '' ?></h1>
            <div><span class="badge badge-<?= $la_uv ? 'blue">Ứng viên' : 'orange">Nhà tuyển dụng' ?></span> <span class="badge badge-<?= $tt_c ?>"><?= $tt_l ?></span>
              <?php if ($vp): ?><span class="flag-badge flag-xuc_pham">⚠ <?= count($vp) ?> nội dung bị đánh dấu</span><?php endif; ?>
              <?php $bc_cho = count(array_filter($bc, fn($x) => in_array($x['trang_thai'], ['cho_xu_ly', 'dang_xem_xet']))); if ($bc_cho): ?><span class="report-badge">🚩 <?= $bc_cho ?> báo cáo chờ xử lý</span><?php endif; ?></div>
            <div class="small muted" style="margin-top:6px">✉ <?= e($a['email']) ?><?= $a['sdt'] ? ' · ☎ ' . e($a['sdt']) : '' ?><?= $a['dc'] ? ' · ' . e($a['dc']) : '' ?> · Tạo ngày <?= ngay($a['ngay_tao']) ?>
              <?= $a['so_lan_sai'] ? ' · Đăng nhập sai ' . (int)$a['so_lan_sai'] . ' lần' : '' ?><?= $a['khoa_den'] && strtotime($a['khoa_den']) > time() ? ' · Tạm khoá đăng nhập đến ' . date('H:i d/m', strtotime($a['khoa_den'])) : '' ?></div>
            <?php if ($a['ly_do_khoa'] && in_array($a['trang_thai'], ['bi_khoa', 'da_xoa'])): ?><div class="alert alert-error small" style="margin:10px 0 0">Lý do <?= $a['trang_thai'] === 'bi_khoa' ? 'khoá' : 'vô hiệu hoá' ?>: <b><?= e($a['ly_do_khoa']) ?></b></div><?php endif; ?>
          </div>
        </div>

        <div class="stat-grid ud-stats">
          <?php if ($la_uv): ?>
            <div class="stat"><small>CV đã lưu</small><b><?= $so_cv ?></b></div><div class="stat"><small>Đơn ứng tuyển</small><b><?= count($don) ?></b></div>
            <div class="stat"><small>Bình luận</small><b><?= count($bl) ?></b></div><div class="stat"><small>Đánh giá công ty</small><b><?= count($dg) ?></b></div>
          <?php else: ?>
            <div class="stat"><small>Tin đăng</small><b><?= count($tin) ?></b></div><div class="stat"><small>Đang tuyển</small><b><?= count(array_filter($tin, fn($t) => $t['trang_thai'] === 'dang_tuyen')) ?></b></div>
            <div class="stat"><small>Hồ sơ nhận được</small><b><?= array_sum(array_column($tin, 'so_don')) ?></b></div><div class="stat"><small>Đánh giá nhận</small><b><?= $dg_nhan['n'] ? number_format((float)$dg_nhan['tb'], 1, ',', '') . '★' : '–' ?></b><small><?= (int)$dg_nhan['n'] ?> lượt</small></div>
          <?php endif; ?>
        </div>

        <div class="card">
          <h2 style="font-size:18px">⚠ Vi phạm & báo cáo</h2>
          <?php if (!$vp && !$bc): ?><p class="muted">Không có nội dung bị đánh dấu hay báo cáo nào. 👍</p><?php endif; ?>
          <?php foreach (array_slice($vp, 0, 10) as $x): ?>
            <div class="ud-vp<?= $x['tt'] === 'an' ? ' is-hidden' : '' ?>"><?= nhan_tu_ngu($x['f']) ?><?= $x['tt'] === 'an' ? '<span class="qa-tag">Đã ẩn</span>' : '' ?> <span class="small muted"><?= $x['loai'] === 'binh_luan' ? 'Bình luận' : 'Đánh giá' ?> · <?= truoc($x['ngay']) ?> · <a href="<?= url($x['link']) ?>" target="_blank"><?= e($x['tren']) ?> ↗</a></span>
              <div><?= to_sang_tu_ngu($x['nd']) ?></div></div>
          <?php endforeach; ?>
          <?php if ($bc): ?><h3 style="font-size:16px;margin:16px 0 6px">🚩 Báo cáo liên quan (<?= count($bc) ?>)</h3>
            <?php foreach ($bc as $x): ?><div class="small ud-bc"><span class="badge badge-<?= ['cho_xu_ly' => 'orange', 'dang_xem_xet' => 'blue', 'da_xu_ly' => 'green', 'bac_bo' => 'gray'][$x['trang_thai']] ?>"><?= TT_BC[$x['trang_thai']] ?></span>
              <b><?= e(LY_DO_BC_ALL[$x['ly_do']]) ?></b> – <?= $x['ma_viec_lam'] ? 'tin tuyển dụng' : ($x['ma_binh_luan'] ? 'bình luận' : 'đánh giá') ?> · bởi <?= e($x['nguoi_bc']) ?> · <?= truoc($x['ngay_bao_cao']) ?> · <a href="<?= url('admin/bao-cao.php') ?>">Xử lý ›</a></div><?php endforeach; ?>
          <?php endif; ?>
        </div>

        <?php if ($la_uv): ?>
        <div class="card"><h2 style="font-size:18px">👤 Hồ sơ</h2>
          <dl class="ud-dl"><dt>Ngày sinh</dt><dd><?= $a['ngay_sinh'] ? ngay($a['ngay_sinh']) : '–' ?></dd><dt>Vị trí mong muốn</dt><dd><?= e($a['vi_tri_mong_muon'] ?: '–') ?></dd>
            <dt>Học vấn</dt><dd><?= nl2p($a['hoc_van'] ?: '–') ?></dd><dt>Kinh nghiệm</dt><dd><?= nl2p($a['kinh_nghiem'] ?: '–') ?></dd><dt>Kỹ năng</dt><dd><?= e($a['ky_nang'] ?: '–') ?></dd>
            <dt>Chế độ hồ sơ</dt><dd><?= $a['cong_khai'] ? 'Công khai cho nhà tuyển dụng' : 'Riêng tư' ?></dd></dl></div>
        <div class="card"><h2 style="font-size:18px">✈ Lịch sử ứng tuyển (<?= count($don) ?>)</h2>
          <?php if (!$don): ?><p class="muted">Chưa ứng tuyển.</p><?php endif; ?>
          <?php foreach ($don as $d): ?><div class="ud-row"><a href="<?= url('viec-lam-chi-tiet.php?id=' . $d['ma_viec_lam']) ?>" target="_blank"><?= e($d['tieu_de']) ?></a> <span class="small muted">· <?= e($d['ten_cong_ty']) ?> · <?= ngay($d['ngay_nop']) ?></span> <?= badge_don($d['trang_thai']) ?></div><?php endforeach; ?></div>
        <?php else: ?>
        <div class="card"><h2 style="font-size:18px">🏢 Thông tin công ty</h2>
          <dl class="ud-dl"><dt>Lĩnh vực</dt><dd><?= e($a['linh_vuc'] ?: '–') ?></dd><dt>Quy mô</dt><dd><?= $a['quy_mo'] ? e($a['quy_mo']) . ' nhân viên' : '–' ?></dd>
            <dt>Website</dt><dd><?= $a['website'] ? '<a href="' . e($a['website']) . '" target="_blank" rel="noopener nofollow">' . e($a['website']) . '</a>' : '–' ?></dd>
            <dt>Trang công ty</dt><dd><a href="<?= url('cong-ty-chi-tiet.php?id=' . $a['ma_nha_tuyen_dung']) ?>" target="_blank">Xem trang công ty ↗</a></dd></dl></div>
        <div class="card"><h2 style="font-size:18px">📋 Tin tuyển dụng (<?= count($tin) ?>)</h2>
          <?php foreach ($tin as $t): ?><div class="ud-row"><a href="<?= url('viec-lam-chi-tiet.php?id=' . $t['ma_viec_lam']) ?>" target="_blank"><?= e($t['tieu_de']) ?></a> <span class="small muted">· <?= ngay($t['ngay_dang']) ?> · <?= $t['so_don'] ?> hồ sơ</span> <?= badge_viec($t['trang_thai']) ?></div><?php endforeach; ?>
          <p class="small" style="margin-top:8px"><a href="<?= url('admin/duyet-tin.php') ?>">Quản lý trạng thái tin ở trang Duyệt tin ›</a></p></div>
        <?php endif; ?>
      </div>

      <aside class="card ud-actions">
        <h2 style="font-size:18px">Xử lý tài khoản</h2>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
          <?php if ($a['trang_thai'] === 'hoat_dong'): ?>
            <label class="small" for="ly_do"><b>Lý do</b> (bắt buộc khi khoá / vô hiệu hoá, được gửi email cho người dùng)</label>
            <textarea id="ly_do" name="ly_do" maxlength="255" placeholder="VD: Đăng nội dung xúc phạm nhiều lần; thông tin công ty không xác thực được…"></textarea>
            <button class="btn btn-danger btn-block" name="hanh_dong" value="khoa" data-confirm="Khoá tài khoản này? Người dùng sẽ bị đăng xuất và không đăng nhập được.">🔒 Khoá tài khoản</button>
            <button class="btn btn-ghost btn-block danger" name="hanh_dong" value="vo_hieu" data-confirm="Vô hiệu hoá tài khoản không hợp lệ này?">⛔ Vô hiệu hoá (tài khoản không hợp lệ)</button>
          <?php elseif ($a['trang_thai'] === 'cho_kich_hoat'): ?>
            <p class="small muted">Tài khoản chưa xác thực email.</p>
            <button class="btn btn-primary btn-block" name="hanh_dong" value="gui_lai">📧 Gửi lại email xác thực</button>
            <button class="btn btn-ghost btn-block" name="hanh_dong" value="mo">✔ Kích hoạt thủ công</button>
            <textarea name="ly_do" maxlength="255" placeholder="Lý do (khi vô hiệu hoá)…"></textarea>
            <button class="btn btn-ghost btn-block danger" name="hanh_dong" value="vo_hieu" data-confirm="Vô hiệu hoá tài khoản không hợp lệ này?">⛔ Vô hiệu hoá</button>
          <?php else: ?>
            <button class="btn btn-primary btn-block" name="hanh_dong" value="mo" data-confirm="Mở lại tài khoản này?">🔓 Mở khoá / khôi phục</button>
          <?php endif; ?>
          <hr>
          <?php if ($vp && array_filter($vp, fn($x) => $x['tt'] === 'hien')): ?><button class="btn btn-ghost btn-block" name="hanh_dong" value="an_vi_pham" data-confirm="Ẩn tất cả nội dung bị đánh dấu của tài khoản này?">🙈 Ẩn <?= count(array_filter($vp, fn($x) => $x['tt'] === 'hien')) ?> nội dung bị đánh dấu</button><?php endif; ?>
          <?php if ($la_uv && $a['cong_khai']): ?><button class="btn btn-ghost btn-block" name="hanh_dong" value="an_ho_so">🔏 Chuyển hồ sơ về riêng tư</button><?php endif; ?>
          <?php if (!$la_uv): ?><button class="btn btn-ghost btn-block" name="hanh_dong" value="xac_minh"><?= $a['da_xac_minh'] ? '✖ Bỏ xác minh công ty' : '✔ Xác minh công ty' ?></button><?php endif; ?>
          <a class="btn btn-ghost btn-block" href="<?= url('admin/binh-luan.php?nguoi=' . $id) ?>">💬 Xem tất cả bình luận</a>
        </form>
      </aside>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
