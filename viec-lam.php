<?php
// FR04 – Tìm kiếm & lọc việc làm
// Bố cục 2 cột: bộ lọc trái (dính khi cuộn, có thanh cuộn riêng) + danh sách phải
require 'includes/core.php';
$title = 'Tìm việc làm';

// ---------- Đọc tham số ----------
// Ngành nghề cho chọn NHIỀU: nganh[]=1&nganh[]=3 (bộ lọc trái) hoặc nganh=1 (trang chủ / ô tìm kiếm)
$raw = $_GET['nganh'] ?? [];
$nganh = [];
foreach ((array)$raw as $x) foreach (explode(',', (string)$x) as $v) if (ctype_digit(trim($v))) $nganh[] = (int)$v;
$nganh = array_values(array_unique($nganh));
$luong_tu  = get('luong_tu') !== '' && is_numeric(get('luong_tu')) ? max(0, min(1000, (float)get('luong_tu'))) : null;
$luong_den = get('luong_den') !== '' && is_numeric(get('luong_den')) ? max(0, min(1000, (float)get('luong_den'))) : null;
if ($luong_tu !== null && $luong_den !== null && $luong_tu > $luong_den) [$luong_tu, $luong_den] = [$luong_den, $luong_tu];
$co_khoang = $luong_tu !== null || $luong_den !== null;

$MUC_LUONG = ['' => 'Tất cả', 'duoi10' => 'Dưới 10 triệu', '10-15' => '10 – 15 triệu', '15-20' => '15 – 20 triệu', '20-30' => '20 – 30 triệu', 'tren30' => 'Trên 30 triệu', 'thoa_thuan' => 'Thoả thuận'];

// ---------- Xây điều kiện WHERE ----------
// $bo_nganh = true: bỏ điều kiện ngành (để đếm số tin theo từng ngành)
function dieu_kien(bool $bo_nganh = false): array {
    global $nganh, $luong_tu, $luong_den, $co_khoang;
    $w = ['v.trang_thai="dang_tuyen"']; $p = [];
    if (($kw = get('q')) !== '') { $w[] = '(v.tieu_de LIKE ? OR n.ten_cong_ty LIKE ? OR v.mo_ta LIKE ?)'; array_push($p, "%$kw%", "%$kw%", "%$kw%"); }
    if ($nganh && !$bo_nganh) { $w[] = 'v.ma_danh_muc IN (' . implode(',', array_fill(0, count($nganh), '?')) . ')'; array_push($p, ...$nganh); }
    foreach (['dia_diem' => 'v.ma_dia_diem', 'cap_bac' => 'v.ma_cap_bac', 'cong_ty' => 'v.ma_nha_tuyen_dung'] as $k => $col)
        if (ctype_digit(get($k))) { $w[] = "$col=?"; $p[] = (int)get($k); }
    if (isset(HINH_THUC[get('hinh_thuc')])) { $w[] = 'v.hinh_thuc=?'; $p[] = get('hinh_thuc'); }
    if (isset(KINH_NGHIEM[get('kinh_nghiem')])) { $w[] = 'v.kinh_nghiem=?'; $p[] = get('kinh_nghiem'); }
    $cao = 'COALESCE(v.luong_toi_da,v.luong_toi_thieu)'; $thap = 'COALESCE(v.luong_toi_thieu,v.luong_toi_da)';
    if ($co_khoang) {   // khoảng lương tự nhập: lấy tin có khoảng lương giao với khoảng người dùng nhập
        $w[] = "$cao IS NOT NULL";
        if ($luong_tu !== null) { $w[] = "$cao >= ?"; $p[] = $luong_tu * 1000000; }
        if ($luong_den !== null) { $w[] = "$thap <= ?"; $p[] = $luong_den * 1000000; }
    } else switch (get('luong')) {
        case 'duoi10': $w[] = "$cao < 10000000"; break;
        case '10-15': $w[] = "$cao >= 10000000 AND COALESCE($thap,0) <= 15000000"; break;
        case '15-20': $w[] = "$cao >= 15000000 AND COALESCE($thap,0) <= 20000000"; break;
        case '20-30': $w[] = "$cao >= 20000000 AND COALESCE($thap,0) <= 30000000"; break;
        case 'tren30': $w[] = "$cao > 30000000"; break;
        case 'thoa_thuan': $w[] = 'v.luong_toi_thieu IS NULL AND v.luong_toi_da IS NULL'; break;
    }
    return [' WHERE ' . implode(' AND ', $w), $p];
}

[$w, $p] = dieu_kien();
$order = ['moi' => 'v.ngay_dang DESC', 'luong' => 'COALESCE(v.luong_toi_da,v.luong_toi_thieu,0) DESC', 'han' => 'v.han_nop ASC'][get('sap_xep')] ?? '(v.noi_bat_den >= CURDATE()) DESC, v.ngay_dang DESC';
$total = (int)val('SELECT COUNT(*) FROM viec_lam v JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung' . $w, $p);
$per = 10; $page = trang_hien_tai($total, $per);
$list = rows(SQL_VIEC . $w . " ORDER BY $order LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$saved = saved_ids();

// Số tin theo từng ngành (theo các bộ lọc còn lại) – hiện cạnh ô tick
[$w2, $p2] = dieu_kien(true);
$dem_nganh = array_column(rows('SELECT v.ma_danh_muc, COUNT(*) n FROM viec_lam v JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung' . $w2 . ' GROUP BY v.ma_danh_muc', $p2), 'n', 'ma_danh_muc');
$dm = rows('SELECT * FROM danh_muc ORDER BY ten_danh_muc');
usort($dm, fn($a, $b) => ($dem_nganh[$b['ma_danh_muc']] ?? 0) <=> ($dem_nganh[$a['ma_danh_muc']] ?? 0) ?: strcmp($a['ten_danh_muc'], $b['ten_danh_muc']));
$dd = rows('SELECT * FROM dia_diem ORDER BY ma_dia_diem');
$cb = rows('SELECT * FROM cap_bac ORDER BY thu_tu');
$ct = rows('SELECT n.ma_nha_tuyen_dung, n.ten_cong_ty FROM nha_tuyen_dung n JOIN dang_nhap d ON d.ma_dang_nhap=n.ma_dang_nhap AND d.trang_thai="hoat_dong" ORDER BY n.ten_cong_ty');
$ten = fn(array $ds, string $id, string $col, $val) => ($r = array_values(array_filter($ds, fn($x) => $x[$id] == $val))) ? $r[0][$col] : '';

// ---------- Hàm dựng HTML ----------
// Giữ lại các bộ lọc đang chọn khi gửi một form khác (ô tìm kiếm trên / bộ lọc trái / sắp xếp)
function giu_loc(array $bo_qua): string {
    $h = '';
    foreach ($_GET as $k => $v) {
        if ($k === 'trang' || in_array($k, $bo_qua)) continue;
        foreach ((array)$v as $x) if (is_string($x) && $x !== '') $h .= '<input type="hidden" name="' . e($k) . (is_array($v) ? '[]' : '') . '" value="' . e($x) . '">';
    }
    return $h;
}
function chon(string $name, array $ds, string $id, string $ten, string $tat_ca, $chon = null): string {
    $chon = $chon ?? get($name);
    $h = '<select name="' . $name . '" aria-label="' . e($tat_ca) . '"><option value="">' . e($tat_ca) . '</option>';
    foreach ($ds as $r) $h .= '<option value="' . $r[$id] . '"' . ((string)$chon === (string)$r[$id] ? ' selected' : '') . '>' . e($r[$ten]) . '</option>';
    return $h . '</select>';
}
function radio(string $name, $val, string $label, bool $chk = null): string {
    $chk = $chk ?? (get($name) === (string)$val);
    return '<label class="fp-opt"><input type="radio" name="' . $name . '" value="' . e($val) . '"' . ($chk ? ' checked' : '') . '><span>' . e($label) . '</span></label>';
}
// URL bỏ 1 bộ lọc (dùng cho các "chip" bộ lọc đang áp dụng)
function bo_loc(string $k, $v = null): string {
    $q = $_GET; unset($q['trang']);
    if ($v === null) unset($q[$k]);
    else { $q[$k] = array_values(array_diff(array_map('intval', array_merge(...array_map(fn($x) => explode(',', (string)$x), (array)$q[$k]))), [$v])); if (!$q[$k]) unset($q[$k]); }
    if ($k === 'luong_tu' || $k === 'luong_den') unset($q['luong_tu'], $q['luong_den']);
    return url('viec-lam.php') . ($q ? '?' . http_build_query($q) : '');
}

// Các bộ lọc đang áp dụng => chip
$chips = [];
foreach ($nganh as $id) $chips[] = [$ten($dm, 'ma_danh_muc', 'ten_danh_muc', $id), bo_loc('nganh', $id)];
if (ctype_digit(get('dia_diem'))) $chips[] = ['📍 ' . $ten($dd, 'ma_dia_diem', 'ten_dia_diem', get('dia_diem')), bo_loc('dia_diem')];
if (ctype_digit(get('cong_ty'))) $chips[] = ['🏢 ' . $ten($ct, 'ma_nha_tuyen_dung', 'ten_cong_ty', get('cong_ty')), bo_loc('cong_ty')];
if ($co_khoang) $chips[] = ['💰 ' . ($luong_tu !== null ? rtrim(rtrim(number_format($luong_tu, 1, ',', ''), '0'), ',') : '0') . ' – ' . ($luong_den !== null ? rtrim(rtrim(number_format($luong_den, 1, ',', ''), '0'), ',') . ' triệu' : '∞'), bo_loc('luong_tu')];
elseif (get('luong') !== '' && isset($MUC_LUONG[get('luong')])) $chips[] = ['💰 ' . $MUC_LUONG[get('luong')], bo_loc('luong')];
if (isset(KINH_NGHIEM[get('kinh_nghiem')])) $chips[] = [KINH_NGHIEM[get('kinh_nghiem')], bo_loc('kinh_nghiem')];
if (ctype_digit(get('cap_bac'))) $chips[] = [$ten($cb, 'ma_cap_bac', 'ten_cap_bac', get('cap_bac')), bo_loc('cap_bac')];
if (isset(HINH_THUC[get('hinh_thuc')])) $chips[] = [HINH_THUC[get('hinh_thuc')], bo_loc('hinh_thuc')];
$so_loc = count($chips);
$HIEN_NGANH = 5;   // số ngành hiện sẵn, còn lại bấm "Xem thêm"
$an_co_chon = (bool)array_intersect($nganh, array_column(array_slice($dm, $HIEN_NGANH), 'ma_danh_muc'));
require 'includes/header.php';
?>
<div class="search-strip">
  <div class="container">
    <form class="search-box" role="search">
      <?= giu_loc(['q', 'nganh', 'cong_ty']) ?>
      <input type="search" name="q" value="<?= e(get('q')) ?>" placeholder="Vị trí, kỹ năng, từ khoá…" aria-label="Từ khoá">
      <select name="nganh" aria-label="Ngành nghề">
        <option value="">Tất cả ngành nghề</option>
        <?php if (count($nganh) > 1): ?><option value="<?= e(implode(',', $nganh)) ?>" selected>Đã chọn <?= count($nganh) ?> ngành</option><?php endif; ?>
        <?php foreach ($dm as $m): ?><option value="<?= $m['ma_danh_muc'] ?>"<?= $nganh === [(int)$m['ma_danh_muc']] ? ' selected' : '' ?>><?= e($m['ten_danh_muc']) ?></option><?php endforeach; ?>
      </select>
      <?= chon('cong_ty', $ct, 'ma_nha_tuyen_dung', 'ten_cong_ty', 'Tất cả công ty') ?>
      <button class="btn btn-accent">🔍 Tìm việc</button>
    </form>
  </div>
</div>

<div class="container section">
  <div class="layout-2">
    <!-- ===== BỘ LỌC: dính khi cuộn trang, nội dung dài thì có thanh cuộn riêng ===== -->
    <aside class="filter-panel" id="filterPanel" aria-label="Bộ lọc việc làm">
      <div class="fp-head">
        <h2><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 5h18M6 12h12M10 19h4"/></svg> Lọc nâng cao</h2>
        <?php if ($so_loc): ?><a class="fp-reset" href="<?= url('viec-lam.php' . (get('q') !== '' ? '?q=' . urlencode(get('q')) : '')) ?>">Xoá lọc (<?= $so_loc ?>)</a><?php endif; ?>
        <button type="button" class="fp-close" data-toggle="#filterPanel" aria-label="Đóng bộ lọc">✕</button>
      </div>
      <form class="fp-body" data-filter id="filterForm">   <!-- chỉ lọc khi bấm "Áp dụng bộ lọc" -->
        <?= giu_loc(['nganh', 'dia_diem', 'cong_ty', 'luong', 'luong_tu', 'luong_den', 'kinh_nghiem', 'cap_bac', 'hinh_thuc']) ?>

        <section class="fp-sec">
          <h3>Ngành nghề</h3>
          <div class="fp-checks<?= $an_co_chon ? ' expanded' : '' ?>" id="nganhList">
            <?php foreach ($dm as $i => $m): $id = (int)$m['ma_danh_muc']; $n = (int)($dem_nganh[$id] ?? 0); ?>
            <label class="fp-check<?= $i >= $HIEN_NGANH ? ' more' : '' ?><?= !$n && !in_array($id, $nganh) ? ' is-zero' : '' ?>">
              <input type="checkbox" name="nganh[]" value="<?= $id ?>"<?= in_array($id, $nganh) ? ' checked' : '' ?>>
              <span class="fp-label"><?= e($m['ten_danh_muc']) ?></span><span class="fp-count"><?= $n ?></span>
            </label>
            <?php endforeach; ?>
          </div>
          <?php if (count($dm) > $HIEN_NGANH): ?>
          <button type="button" class="fp-more" data-more="#nganhList" data-text-more="Xem thêm (<?= count($dm) - $HIEN_NGANH ?>) ▾" data-text-less="Thu gọn ▴"><?= $an_co_chon ? 'Thu gọn ▴' : 'Xem thêm (' . (count($dm) - $HIEN_NGANH) . ') ▾' ?></button>
          <?php endif; ?>
        </section>

        <section class="fp-sec">
          <h3>Khu vực &amp; công ty</h3>
          <div class="fp-selects">
            <?= chon('dia_diem', $dd, 'ma_dia_diem', 'ten_dia_diem', '📍 Tất cả địa điểm') ?>
            <?= chon('cong_ty', $ct, 'ma_nha_tuyen_dung', 'ten_cong_ty', '🏢 Tất cả công ty') ?>
          </div>
        </section>

        <section class="fp-sec">
          <h3>Mức lương</h3>
          <div class="fp-grid">
            <?php foreach ($MUC_LUONG as $k => $l) echo radio('luong', $k, $l, !$co_khoang && get('luong') === (string)$k); ?>
          </div>
          <div class="fp-range">
            <input type="number" name="luong_tu" min="0" max="1000" step="0.5" placeholder="Từ" value="<?= $luong_tu !== null ? e($luong_tu + 0) : '' ?>" aria-label="Lương từ (triệu)">
            <span>–</span>
            <input type="number" name="luong_den" min="0" max="1000" step="0.5" placeholder="Đến" value="<?= $luong_den !== null ? e($luong_den + 0) : '' ?>" aria-label="Lương đến (triệu)">
            <span class="fp-unit">triệu</span>
          </div>
        </section>

        <section class="fp-sec">
          <h3>Kinh nghiệm</h3>
          <div class="fp-grid"><?= radio('kinh_nghiem', '', 'Tất cả') ?><?php foreach (KINH_NGHIEM as $k => $l) echo radio('kinh_nghiem', $k, $l); ?></div>
        </section>

        <section class="fp-sec">
          <h3>Cấp bậc</h3>
          <div class="fp-grid"><?= radio('cap_bac', '', 'Tất cả') ?><?php foreach ($cb as $c) echo radio('cap_bac', $c['ma_cap_bac'], $c['ten_cap_bac']); ?></div>
        </section>

        <section class="fp-sec">
          <h3>Hình thức làm việc</h3>
          <div class="fp-grid"><?= radio('hinh_thuc', '', 'Tất cả') ?><?php foreach (HINH_THUC as $k => $l) echo radio('hinh_thuc', $k, $l); ?></div>
        </section>
        <div class="fp-actions">
          <a class="btn btn-ghost" href="<?= url('viec-lam.php' . (get('q') !== '' ? '?q=' . urlencode(get('q')) : '')) ?>">Xoá lọc</a>
          <button class="btn btn-primary" type="submit" data-fp-apply>Áp dụng bộ lọc</button>
        </div>
      </form>
    </aside>

    <!-- ===== DANH SÁCH KẾT QUẢ ===== -->
    <div>
      <div class="toolbar">
        <h1 style="font-size:24px;margin:0">Tìm thấy <span style="color:var(--accent)"><?= $total ?></span> việc làm<?= get('q') !== '' ? ' cho “' . e(get('q')) . '”' : '' ?></h1>
        <div class="toolbar-right">
          <button type="button" class="btn btn-outline btn-sm fp-open" data-toggle="#filterPanel">⚙ Bộ lọc<?= $so_loc ? " ($so_loc)" : '' ?></button>
          <form data-autosubmit>
            <?= giu_loc(['sap_xep']) ?>
            <label class="small muted">Sắp xếp:
            <select name="sap_xep" style="width:auto;padding:6px 10px">
              <option value="">Phù hợp nhất</option>
              <option value="moi"<?= get('sap_xep') === 'moi' ? ' selected' : '' ?>>Ngày đăng mới nhất</option>
              <option value="luong"<?= get('sap_xep') === 'luong' ? ' selected' : '' ?>>Lương cao nhất</option>
              <option value="han"<?= get('sap_xep') === 'han' ? ' selected' : '' ?>>Sắp hết hạn</option>
            </select></label>
          </form>
        </div>
      </div>
      <?php if ($chips): ?>
      <div class="active-chips" aria-label="Bộ lọc đang áp dụng">
        <?php foreach ($chips as [$lb, $href]): ?><a class="chip-x" href="<?= e($href) ?>" title="Bỏ lọc này"><?= e($lb) ?> <span aria-hidden="true">✕</span></a><?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div class="job-list">
        <?php foreach ($list as $j) include 'includes/job-card.php'; ?>
      </div>
      <?php if (!$list): ?>
        <div class="card empty">
          <!-- [HÌNH] MINH HOẠ "KHÔNG CÓ KẾT QUẢ": SVG nhỏ -->
          <?= anh('empty-search.svg', 'MINH HOẠ KHÔNG CÓ KẾT QUẢ (SVG)', '', 'Không tìm thấy việc làm phù hợp') ?>
          <p>Không tìm thấy việc làm phù hợp. Hãy thử từ khoá khác hoặc bỏ bớt bộ lọc.</p>
          <a class="btn btn-primary" href="<?= url('viec-lam.php') ?>">Xem tất cả việc làm</a>
        </div>
      <?php endif; ?>
      <?= paginate($total, $per, $page) ?>
    </div>
  </div>
</div>
<?php require 'includes/footer.php'; ?>
