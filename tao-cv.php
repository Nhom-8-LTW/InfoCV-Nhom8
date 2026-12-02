<?php
// TẠO CV ONLINE: form bên trái – xem trước trực tiếp bên phải – lưu – In / Lưu PDF
// - Khách: tạo & in được, muốn LƯU phải đăng nhập tài khoản ứng viên
// - Ứng viên: lưu vào bảng cv_online + 1 dòng trong bảng cv => dùng để ỨNG TUYỂN như CV tải lên
require 'includes/core.php';

const CV_MAU_SAC = ['#0D3B66', '#C2410C', '#0F766E', '#7C3AED', '#BE185D', '#1F2933', '#B91C1C', '#475569'];

$la_uv = is_role('ung_vien');
$uv = $la_uv ? user()['hs'] : null;
$id = (int)get('id', post('id'));
$ban = $id && $la_uv ? row('SELECT * FROM cv_online WHERE ma_cv_online=? AND ma_ung_vien=?', [$id, $uv['ma_ung_vien']]) : null;
if ($id && !$ban) { flash('error', 'Không tìm thấy CV.'); redirect('mau-cv.php'); }

// Làm sạch dữ liệu JSON gửi lên (chỉ nhận đúng các trường cho phép, cắt độ dài)
function lam_sach_cv(array $d): array {
    $chuoi = fn($x, $n = 300) => mb_substr(trim((string)($x ?? '')), 0, $n);
    $ds = function ($arr, array $keys) use ($chuoi) {
        $out = [];
        foreach (array_slice(is_array($arr) ? $arr : [], 0, 15) as $it) {
            if (!is_array($it)) continue;
            $r = []; foreach ($keys as $k => $n) $r[$k] = $chuoi($it[$k] ?? '', $n);
            if (implode('', $r) !== '') $out[] = $r;
        }
        return $out;
    };
    return [
        'ho_ten' => $chuoi($d['ho_ten'] ?? '', 100), 'vi_tri' => $chuoi($d['vi_tri'] ?? '', 150), 'email' => $chuoi($d['email'] ?? '', 150),
        'sdt' => $chuoi($d['sdt'] ?? '', 30), 'ngay_sinh' => $chuoi($d['ngay_sinh'] ?? '', 30), 'dia_chi' => $chuoi($d['dia_chi'] ?? '', 200),
        'lien_ket' => $chuoi($d['lien_ket'] ?? '', 200), 'muc_tieu' => $chuoi($d['muc_tieu'] ?? '', 1000),
        'kinh_nghiem' => $ds($d['kinh_nghiem'] ?? [], ['cong_ty' => 150, 'vi_tri' => 150, 'thoi_gian' => 60, 'mo_ta' => 1500]),
        'hoc_van' => $ds($d['hoc_van'] ?? [], ['truong' => 150, 'nganh' => 150, 'thoi_gian' => 60, 'mo_ta' => 800]),
        'du_an' => $ds($d['du_an'] ?? [], ['ten' => 150, 'vai_tro' => 150, 'thoi_gian' => 60, 'mo_ta' => 1500]),
        'chung_chi' => $ds($d['chung_chi'] ?? [], ['ten' => 150, 'nam' => 30]),
        'hoat_dong' => $ds($d['hoat_dong'] ?? [], ['ten' => 150, 'thoi_gian' => 60, 'mo_ta' => 800]),
        'ky_nang' => $chuoi($d['ky_nang'] ?? '', 600), 'ngoai_ngu' => $chuoi($d['ngoai_ngu'] ?? '', 300), 'so_thich' => $chuoi($d['so_thich'] ?? '', 300),
        // Ảnh: chỉ nhận ảnh base64 JPEG/PNG/WebP (đã thu nhỏ ở trình duyệt, ≤ ~150KB) hoặc ảnh minh hoạ có sẵn của InfoCV
        'anh' => (is_string($d['anh'] ?? null) && (preg_match('#^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$#', $d['anh']) && strlen($d['anh']) < 200000
                  || preg_match('#^cv-mau/avatar-\d+\.svg$#', $d['anh']))) ? $d['anh'] : '',
        'hien_anh' => !isset($d['hien_anh']) || (bool)$d['hien_anh'],
    ];
}

// Mở từ khung "Ứng tuyển" của một tin: lưu xong quay về đúng tin đó, chọn sẵn CV vừa tạo
$ung_tuyen = (int)($_POST['ung_tuyen'] ?? $_GET['ung_tuyen'] ?? 0);
$tin_ut = $ung_tuyen ? row('SELECT ma_viec_lam, tieu_de FROM viec_lam WHERE ma_viec_lam=? AND trang_thai="dang_tuyen"', [$ung_tuyen]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (!$la_uv) { flash('warn', 'Đăng nhập bằng tài khoản ứng viên để lưu CV.'); redirect('dang-nhap.php?next=' . urlencode(url('tao-cv.php' . ($tin_ut ? '?ung_tuyen=' . $tin_ut['ma_viec_lam'] : '')))); }
    $raw = $_POST['du_lieu'] ?? '';
    $d = strlen($raw) < 400000 ? json_decode($raw, true) : null;
    $mau = isset(CV_MAU_DS[post('mau')]) ? post('mau') : 'chuyen-nghiep';
    $mau_sac = preg_match('/^#[0-9A-Fa-f]{6}$/', post('mau_sac')) ? post('mau_sac') : '#0D3B66';
    $tieu_de = mb_substr(post('tieu_de') ?: 'CV online', 0, 150);
    if (!is_array($d)) { flash('error', 'Dữ liệu CV không hợp lệ.'); redirect('tao-cv.php' . ($id ? '?id=' . $id : '')); }
    $json = json_encode(lam_sach_cv($d), JSON_UNESCAPED_UNICODE);
    global $db;
    if ($ban) {
        q('UPDATE cv_online SET tieu_de=?, mau=?, mau_sac=?, du_lieu=? WHERE ma_cv_online=?', [$tieu_de, $mau, $mau_sac, $json, $id]);
        q('UPDATE cv SET tieu_de=? WHERE ma_cv_online=?', [$tieu_de, $id]);
    } else {
        if ((int)val('SELECT COUNT(*) FROM cv_online WHERE ma_ung_vien=?', [$uv['ma_ung_vien']]) >= 10) { flash('error', 'Mỗi tài khoản lưu tối đa 10 CV online.'); redirect('mau-cv.php'); }
        $db->beginTransaction();
        q('INSERT INTO cv_online (ma_ung_vien, tieu_de, mau, mau_sac, du_lieu) VALUES (?,?,?,?,?)', [$uv['ma_ung_vien'], $tieu_de, $mau, $mau_sac, $json]);
        $id = (int)$db->lastInsertId();
        q('INSERT INTO cv (ma_ung_vien, tieu_de, duong_dan_file, ma_cv_online) VALUES (?,?,NULL,?)', [$uv['ma_ung_vien'], $tieu_de, $id]);
        $db->commit();
    }
    if ($tin_ut) {
        $ma_cv = (int)val('SELECT ma_cv FROM cv WHERE ma_cv_online=?', [$id]);
        flash('success', 'Đã lưu CV "' . e($tieu_de) . '" và chọn sẵn trong khung ứng tuyển. Kiểm tra lại rồi bấm <b>Nộp hồ sơ ứng tuyển</b>.');
        redirect('viec-lam-chi-tiet.php?id=' . $tin_ut['ma_viec_lam'] . '&cv_moi=' . $ma_cv . '#ung-tuyen');
    }
    flash('success', 'Đã lưu CV. CV này đã có trong <a href="' . url('ung-vien/cv.php') . '">Quản lý CV</a> và dùng được khi ứng tuyển.');
    redirect('tao-cv.php?id=' . $id);
}

// Dữ liệu ban đầu: CV đã lưu > hồ sơ ứng viên > trống
if ($ban) {
    $data = json_decode($ban['du_lieu'], true) ?: [];
    $mau = $ban['mau']; $mau_sac = $ban['mau_sac']; $tieu_de = $ban['tieu_de'];
} else {
    $mau = isset(CV_MAU_DS[get('mau')]) ? get('mau') : 'chuyen-nghiep';
    $mau_sac = preg_match('/^#[0-9A-Fa-f]{6}$/', get('mau_sac')) ? get('mau_sac') : CV_MAU_DS[$mau][2][0];
    $tieu_de = get('vi_du') ? 'CV ' . CV_MAU_DS[$mau][0] : '';
    $data = ['ho_ten' => $uv['ho_ten'] ?? '', 'vi_tri' => $uv['vi_tri_mong_muon'] ?? '', 'email' => $la_uv ? user()['email'] : '',
             'sdt' => $uv['so_dien_thoai'] ?? '', 'ngay_sinh' => !empty($uv['ngay_sinh']) ? ngay($uv['ngay_sinh']) : '', 'dia_chi' => $uv['dia_chi'] ?? '',
             'lien_ket' => '', 'muc_tieu' => '', 'ky_nang' => $uv['ky_nang'] ?? '', 'ngoai_ngu' => '', 'so_thich' => '',
             'kinh_nghiem' => !empty($uv['kinh_nghiem']) ? [['cong_ty' => '', 'vi_tri' => '', 'thoi_gian' => '', 'mo_ta' => $uv['kinh_nghiem']]] : [],
             'hoc_van' => !empty($uv['hoc_van']) ? [['truong' => '', 'nganh' => '', 'thoi_gian' => '', 'mo_ta' => $uv['hoc_van']]] : [],
             'du_an' => [], 'chung_chi' => [], 'hoat_dong' => []];
}
$anh = $la_uv && !empty($uv['anh_dai_dien']) && is_file(UPLOAD_DIR . '/' . $uv['anh_dai_dien']) ? url('uploads/' . $uv['anh_dai_dien']) : '';
$JSON_AN_TOAN = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$title = $ban ? 'Sửa CV: ' . $ban['tieu_de'] : 'Tạo CV online';
require 'includes/header.php';
?>
<div class="container section cvb">
  <form method="post" id="cvbForm" class="cvb-grid" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?: '' ?>"><input type="hidden" name="du_lieu" id="cvbData"><?php if ($tin_ut): ?><input type="hidden" name="ung_tuyen" value="<?= $tin_ut['ma_viec_lam'] ?>"><?php endif; ?>
    <script type="application/json" id="cvbInit"><?= json_encode(['data' => $data, 'anh' => $anh, 'mau_vi_du' => (!$ban && get('vi_du')) ? $mau : ''], $JSON_AN_TOAN) ?></script>

    <!-- ============ CỘT TRÁI: FORM ============ -->
    <aside class="cvb-form no-print">
      <div class="cvb-top">
        <?php if ($tin_ut): ?>
          <a href="<?= url('viec-lam-chi-tiet.php?id=' . $tin_ut['ma_viec_lam']) ?>#ung-tuyen" class="small">‹ Quay lại tin tuyển dụng</a>
        <?php else: ?><a href="<?= url('mau-cv.php') ?>" class="small">‹ Mẫu CV</a><?php endif; ?>
        <h1><?= $ban ? 'Sửa CV online' : 'Tạo CV online' ?></h1>
        <?php if ($tin_ut): ?><div class="alert alert-info small">📌 Bạn đang tạo CV để ứng tuyển <b><?= e($tin_ut['tieu_de']) ?></b>. Bấm <b>💾 Lưu CV</b> xong sẽ quay lại đúng khung ứng tuyển, CV vừa tạo được chọn sẵn.</div><?php endif; ?>
        <?php if (!$la_uv): ?><div class="alert alert-info small">ℹ Bạn tạo và in CV được ngay. <a href="<?= url('dang-nhap.php?next=' . urlencode(url('tao-cv.php'))) ?>">Đăng nhập tài khoản ứng viên</a> để <b>lưu CV</b> và dùng ứng tuyển.</div><?php endif; ?>
      </div>
      <div class="cvb-scroll">
        <section class="cvb-sec open">
          <h2>🎨 Mẫu & màu sắc</h2>
          <div class="cvb-body">
            <div class="cvb-templates">
              <?php foreach (CV_MAU_DS as $k => [$l]): ?><label><input type="radio" name="mau" value="<?= $k ?>"<?= $mau === $k ? ' checked' : '' ?>><span class="cv-thumb cv-thumb-<?= $k ?>" style="--c:<?= e($mau_sac) ?>"><i></i><b></b><b></b><b class="s"></b></span><em><?= e($l) ?></em></label><?php endforeach; ?>
            </div>
            <div class="cvb-colors">
              <?php foreach (CV_MAU_SAC as $c): ?><label style="--c:<?= $c ?>" title="<?= $c ?>"><input type="radio" name="mau_sac_chon" value="<?= $c ?>"<?= strcasecmp($mau_sac, $c) === 0 ? ' checked' : '' ?>></label><?php endforeach; ?>
              <input type="color" name="mau_sac" value="<?= e($mau_sac) ?>" title="Tự chọn màu" aria-label="Màu chủ đạo">
            </div>
            <div class="form-row"><label>Tên CV <span class="muted small">(chỉ bạn thấy)</span></label><input type="text" name="tieu_de" maxlength="150" value="<?= e($tieu_de) ?>" placeholder="VD: CV Lập trình viên PHP"></div>
          </div>
        </section>

        <section class="cvb-sec open">
          <h2>📷 Ảnh đại diện</h2>
          <div class="cvb-body cvb-photo-row">
            <div class="cvb-photo" id="cvbPhoto"></div>
            <div class="cvb-photo-btns">
              <label class="btn btn-outline btn-sm">⬆ Tải ảnh lên<input type="file" accept="image/jpeg,image/png,image/webp" data-photo-file hidden></label>
              <?php if ($anh): ?><button type="button" class="btn btn-ghost btn-sm" data-photo-profile>Dùng ảnh hồ sơ</button><?php endif; ?>
              <button type="button" class="btn btn-ghost btn-sm" data-photo-remove>Xoá ảnh</button>
              <label class="small" style="display:flex;gap:6px;align-items:center"><input type="checkbox" data-photo-toggle> Hiện ảnh trên CV</label>
              <div class="hint">JPG/PNG/WebP. Ảnh tự cắt vuông và thu nhỏ. Nên dùng ảnh chân dung rõ mặt, nền sáng.</div>
            </div>
          </div>
        </section>

        <section class="cvb-sec open">
          <h2>👤 Thông tin cá nhân</h2>
          <div class="cvb-body form-grid">
            <div class="form-row"><label>Họ và tên</label><input type="text" data-f="ho_ten" maxlength="100"></div>
            <div class="form-row"><label>Vị trí ứng tuyển</label><input type="text" data-f="vi_tri" maxlength="150" placeholder="VD: Nhân viên kinh doanh"></div>
            <div class="form-row"><label>Email</label><input type="email" data-f="email" maxlength="150"></div>
            <div class="form-row"><label>Số điện thoại</label><input type="tel" data-f="sdt" maxlength="30"></div>
            <div class="form-row"><label>Ngày sinh</label><input type="text" data-f="ngay_sinh" maxlength="30" placeholder="dd/mm/yyyy"></div>
            <div class="form-row"><label>Địa chỉ</label><input type="text" data-f="dia_chi" maxlength="200"></div>
            <div class="form-row" style="grid-column:1/-1"><label>Website / LinkedIn / GitHub</label><input type="text" data-f="lien_ket" maxlength="200" placeholder="github.com/ten-ban"></div>
          </div>
        </section>

        <section class="cvb-sec open">
          <h2>🎯 Mục tiêu nghề nghiệp</h2>
          <div class="cvb-body"><textarea data-f="muc_tieu" maxlength="1000" placeholder="2–3 câu về mục tiêu ngắn hạn, dài hạn và giá trị bạn mang lại cho công ty…"></textarea></div>
        </section>

        <?php
        // Nhóm lặp: [khoá, tiêu đề, nhãn nút, các ô [khoá, nhãn, kiểu]]
        $NHOM = [
          ['kinh_nghiem', '💼 Kinh nghiệm làm việc', 'kinh nghiệm', [['cong_ty', 'Công ty', 'text'], ['vi_tri', 'Vị trí', 'text'], ['thoi_gian', 'Thời gian', 'text'], ['mo_ta', 'Mô tả công việc (mỗi dòng 1 ý)', 'area']]],
          ['hoc_van', '🎓 Học vấn', 'học vấn', [['truong', 'Trường', 'text'], ['nganh', 'Chuyên ngành', 'text'], ['thoi_gian', 'Thời gian', 'text'], ['mo_ta', 'Thành tích, GPA (mỗi dòng 1 ý)', 'area']]],
          ['du_an', '🧩 Dự án', 'dự án', [['ten', 'Tên dự án', 'text'], ['vai_tro', 'Vai trò', 'text'], ['thoi_gian', 'Thời gian', 'text'], ['mo_ta', 'Mô tả, công nghệ (mỗi dòng 1 ý)', 'area']]],
          ['chung_chi', '📜 Chứng chỉ', 'chứng chỉ', [['ten', 'Tên chứng chỉ', 'text'], ['nam', 'Năm', 'text']]],
          ['hoat_dong', '🤝 Hoạt động', 'hoạt động', [['ten', 'Tên hoạt động / tổ chức', 'text'], ['thoi_gian', 'Thời gian', 'text'], ['mo_ta', 'Mô tả (mỗi dòng 1 ý)', 'area']]],
        ];
        foreach ($NHOM as [$k, $tieu, $nut, $o]): ?>
        <section class="cvb-sec<?= in_array($k, ['kinh_nghiem', 'hoc_van']) ? ' open' : '' ?>">
          <h2><?= $tieu ?></h2>
          <div class="cvb-body">
            <div class="cvb-list" data-list="<?= $k ?>"></div>
            <template data-tpl="<?= $k ?>">
              <div class="cvb-item">
                <button type="button" class="cvb-del" title="Xoá mục này" aria-label="Xoá">✕</button>
                <div class="form-grid">
                <?php foreach ($o as [$ok, $ol, $ot]): ?>
                  <div class="form-row"<?= $ot === 'area' ? ' style="grid-column:1/-1"' : '' ?>><label><?= e($ol) ?></label><?= $ot === 'area' ? '<textarea data-k="' . $ok . '"></textarea>' : '<input type="text" data-k="' . $ok . '">' ?></div>
                <?php endforeach; ?>
                </div>
              </div>
            </template>
            <button type="button" class="cvb-add" data-add="<?= $k ?>">+ Thêm <?= $nut ?></button>
          </div>
        </section>
        <?php endforeach; ?>

        <section class="cvb-sec open">
          <h2>⚡ Kỹ năng & khác</h2>
          <div class="cvb-body">
            <div class="form-row"><label>Kỹ năng <span class="muted small">(cách nhau dấu phẩy)</span></label><textarea data-f="ky_nang" style="min-height:70px" placeholder="Giao tiếp, Excel, PHP, Photoshop…"></textarea></div>
            <div class="form-row"><label>Ngoại ngữ</label><input type="text" data-f="ngoai_ngu" maxlength="300" placeholder="Tiếng Anh – TOEIC 650"></div>
            <div class="form-row"><label>Sở thích</label><input type="text" data-f="so_thich" maxlength="300" placeholder="Đọc sách, chạy bộ…"></div>
          </div>
        </section>
      </div>
      <div class="cvb-bottom">
        <?php if ($la_uv): ?><button class="btn btn-primary" type="submit">💾 Lưu CV</button><?php else: ?><a class="btn btn-primary" href="<?= url('dang-nhap.php?next=' . urlencode(url('tao-cv.php'))) ?>">Đăng nhập để lưu</a><?php endif; ?>
        <button class="btn btn-accent" type="button" onclick="window.print()">🖨 In / Lưu PDF</button>
      </div>
    </aside>

    <!-- ============ CỘT PHẢI: XEM TRƯỚC ============ -->
    <div class="cvb-preview-wrap">
      <div class="cvb-preview-bar no-print"><span>👁 Xem trước – cập nhật ngay khi bạn nhập</span><span class="small muted">Khổ A4</span></div>
      <div class="cvb-preview" id="cvbPreview"><div class="cvb-scale" id="cvbScale"><article class="cv-page" id="cvPage"></article></div></div>
    </div>
  </form>
</div>
<script src="<?= url('assets/js/cv.js') ?>?v=<?= filemtime(ROOT_DIR . '/assets/js/cv.js') ?>"></script>
<?php require 'includes/footer.php'; ?>
