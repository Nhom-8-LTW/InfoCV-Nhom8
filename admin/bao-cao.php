<?php
// FR22 – Xử lý báo cáo vi phạm: tin tuyển dụng, bình luận / hỏi đáp, đánh giá công ty
require '../includes/core.php';
require_role('quan_tri');
$SQL_BC = 'SELECT b.*, d.email, COALESCE(uvr.ho_ten, nr.ten_cong_ty, d.email) nguoi_bc,
    v.tieu_de, v.trang_thai tt_viec, nv.ten_cong_ty, nv.ma_dang_nhap ntd_login,
    bl.noi_dung bl_nd, bl.trang_thai bl_tt, bl.ma_dang_nhap bl_tac_gia, bl.ma_viec_lam bl_viec, bl.ma_binh_luan_cha bl_cha, vb.tieu_de bl_tin,
    g.nhan_xet dg_nd, g.so_sao, g.trang_thai dg_tt, g.ma_nha_tuyen_dung dg_cty, ng.ten_cong_ty dg_ten_cty, uvg.ma_dang_nhap dg_tac_gia,
    COALESCE(uvb.ho_ten, nb.ten_cong_ty, uvg.ho_ten) tac_gia, COALESCE(db.email, dg2.email) tac_gia_email, COALESCE(db.trang_thai, dg2.trang_thai) tac_gia_tt
  FROM bao_cao b JOIN dang_nhap d ON d.ma_dang_nhap=b.ma_dang_nhap
  LEFT JOIN ung_vien uvr ON uvr.ma_dang_nhap=d.ma_dang_nhap LEFT JOIN nha_tuyen_dung nr ON nr.ma_dang_nhap=d.ma_dang_nhap
  LEFT JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam LEFT JOIN nha_tuyen_dung nv ON nv.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung
  LEFT JOIN binh_luan bl ON bl.ma_binh_luan=b.ma_binh_luan LEFT JOIN viec_lam vb ON vb.ma_viec_lam=bl.ma_viec_lam
  LEFT JOIN dang_nhap db ON db.ma_dang_nhap=bl.ma_dang_nhap LEFT JOIN ung_vien uvb ON uvb.ma_dang_nhap=bl.ma_dang_nhap LEFT JOIN nha_tuyen_dung nb ON nb.ma_dang_nhap=bl.ma_dang_nhap
  LEFT JOIN danh_gia g ON g.ma_danh_gia=b.ma_danh_gia LEFT JOIN nha_tuyen_dung ng ON ng.ma_nha_tuyen_dung=g.ma_nha_tuyen_dung
  LEFT JOIN ung_vien uvg ON uvg.ma_ung_vien=g.ma_ung_vien LEFT JOIN dang_nhap dg2 ON dg2.ma_dang_nhap=uvg.ma_dang_nhap';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $bc = row($SQL_BC . ' WHERE b.ma_bao_cao=?', [(int)post('id')]);
    $tt = post('trang_thai');
    if ($bc && isset(TT_BC[$tt])) {
        $qtv = user()['hs']['ma_quan_tri'];
        $ghi_chu = mb_substr(post('ghi_chu_xu_ly'), 0, 255) ?: null;
        q('UPDATE bao_cao SET trang_thai=?, ghi_chu_xu_ly=?, ma_quan_tri=?, ngay_xu_ly=IF(? IN ("da_xu_ly","bac_bo"), NOW(), NULL) WHERE ma_bao_cao=?', [$tt, $ghi_chu, $qtv, $tt, $bc['ma_bao_cao']]);
        $xong = $tt === 'da_xu_ly';
        if ($bc['ma_viec_lam']) {
            if (post('go_tin') && $xong) {
                q('UPDATE viec_lam SET trang_thai="bi_tu_choi" WHERE ma_viec_lam=?', [$bc['ma_viec_lam']]);
                q('INSERT INTO duyet_tin (ma_viec_lam, ma_quan_tri, ket_qua, ly_do) VALUES (?,?,"tu_choi",?)', [$bc['ma_viec_lam'], $qtv, 'Gỡ do báo cáo vi phạm: ' . LY_DO_BC_ALL[$bc['ly_do']]]);
                notify($bc['ntd_login'], 'Tin "' . $bc['tieu_de'] . '" đã bị gỡ do vi phạm chính sách', 'nha-tuyen-dung/tin-dang.php');
            }
            $ten_dt = 'tin "' . $bc['tieu_de'] . '"'; $link = 'viec-lam-chi-tiet.php?id=' . $bc['ma_viec_lam'];
        } else {
            [$bang, $khoa, $id_nd, $tac_gia] = $bc['ma_binh_luan'] ? ['binh_luan', 'ma_binh_luan', $bc['ma_binh_luan'], $bc['bl_tac_gia']] : ['danh_gia', 'ma_danh_gia', $bc['ma_danh_gia'], $bc['dg_tac_gia']];
            $ten_dt = $bc['ma_binh_luan'] ? 'bình luận trên tin "' . $bc['bl_tin'] . '"' : 'đánh giá về ' . $bc['dg_ten_cty'];
            $link = $bc['ma_binh_luan'] ? 'nha-tuyen-dung/hoi-dap.php' : 'nha-tuyen-dung/danh-gia.php';
            $xu_ly = $xong ? post('xu_ly_nd') : '';
            if ($xu_ly === 'an') {
                q("UPDATE $bang SET trang_thai='an' WHERE $khoa=?", [$id_nd]);
                notify($tac_gia, 'Một ' . ($bang === 'binh_luan' ? 'bình luận' : 'đánh giá') . ' của bạn đã bị ẩn do vi phạm quy định cộng đồng: ' . LY_DO_BC_ALL[$bc['ly_do']], 'trang.php?p=dieu-khoan');
            } elseif ($xu_ly === 'xoa') {
                q("DELETE FROM $bang WHERE $khoa=?", [$id_nd]);   // báo cáo này bị xoá theo (ON DELETE CASCADE)
                notify($tac_gia, 'Một ' . ($bang === 'binh_luan' ? 'bình luận' : 'đánh giá') . ' của bạn đã bị xoá do vi phạm quy định cộng đồng: ' . LY_DO_BC_ALL[$bc['ly_do']], 'trang.php?p=dieu-khoan');
            }
            if ($xong && post('khoa_tk') && $tac_gia) {
                q('UPDATE dang_nhap SET trang_thai="bi_khoa" WHERE ma_dang_nhap=? AND vai_tro<>"quan_tri"', [$tac_gia]);
            }
        }
        if (in_array($tt, ['da_xu_ly', 'bac_bo'])) notify($bc['ma_dang_nhap'], 'Báo cáo của bạn về ' . $ten_dt . ' đã được xử lý: ' . TT_BC[$tt] . ($ghi_chu ? ' – ' . $ghi_chu : ''), $link);
        flash('success', 'Đã cập nhật báo cáo.');
    }
    back('admin/bao-cao.php');
}
$tt = get('tt');
$LOAI = ['' => 'Tất cả', 'tin' => '📄 Tin tuyển dụng', 'binh_luan' => '💬 Bình luận', 'danh_gia' => '⭐ Đánh giá'];
$loai = array_key_exists(get('loai'), $LOAI) ? get('loai') : '';
$w = []; $p = [];
if (isset(TT_BC[$tt])) { $w[] = 'b.trang_thai=?'; $p[] = $tt; }
if ($loai) $w[] = ['tin' => 'b.ma_viec_lam IS NOT NULL', 'binh_luan' => 'b.ma_binh_luan IS NOT NULL', 'danh_gia' => 'b.ma_danh_gia IS NOT NULL'][$loai];
$list = rows($SQL_BC . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY b.trang_thai IN ("cho_xu_ly","dang_xem_xet") DESC, b.ngay_bao_cao DESC', $p);
$q2 = fn($a) => '?' . http_build_query(array_filter(array_merge(['tt' => $tt, 'loai' => $loai], $a)));
$title = 'Báo cáo vi phạm';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <h1 style="font-size:22px">Báo cáo vi phạm</h1>
    <div class="tabs"><?php foreach ($LOAI as $k => $l): ?><a href="<?= e($q2(['loai' => $k])) ?>"<?= $loai === $k ? ' class="active"' : '' ?>><?= $l ?></a><?php endforeach; ?></div>
    <div class="seg" style="margin-bottom:14px"><a href="<?= e($q2(['tt' => ''])) ?>"<?= !isset(TT_BC[$tt]) ? ' class="active"' : '' ?>>Mọi trạng thái</a><?php foreach (TT_BC as $k => $l): ?><a href="<?= e($q2(['tt' => $k])) ?>"<?= $tt === $k ? ' class="active"' : '' ?>><?= $l ?></a><?php endforeach; ?></div>
    <?php foreach ($list as $b): $la_nd = !$b['ma_viec_lam']; ?>
    <div class="card">
      <div><span class="badge badge-red">🚩 <?= e(LY_DO_BC_ALL[$b['ly_do']]) ?></span> <span class="badge badge-<?= ['cho_xu_ly' => 'orange', 'dang_xem_xet' => 'blue', 'da_xu_ly' => 'green', 'bac_bo' => 'gray'][$b['trang_thai']] ?>"><?= TT_BC[$b['trang_thai']] ?></span>
      <?php if ($b['ma_viec_lam']): ?>
        <span class="badge badge-gray">Tin tuyển dụng</span> <a href="<?= url('viec-lam-chi-tiet.php?id=' . $b['ma_viec_lam']) ?>" target="_blank"><b><?= e($b['tieu_de']) ?></b></a> – <?= e($b['ten_cong_ty']) ?> <?= badge_viec($b['tt_viec']) ?>
      <?php elseif ($b['ma_binh_luan']): ?>
        <span class="badge badge-gray">Bình luận</span> trên tin <a href="<?= url('viec-lam-chi-tiet.php?id=' . $b['bl_viec'] . '#bl-' . ($b['bl_cha'] ?: $b['ma_binh_luan'])) ?>" target="_blank"><b><?= e($b['bl_tin']) ?></b> ↗</a>
      <?php else: ?>
        <span class="badge badge-gray">Đánh giá công ty</span> <a href="<?= url('cong-ty-chi-tiet.php?id=' . $b['dg_cty'] . '#danh-gia') ?>" target="_blank"><b><?= e($b['dg_ten_cty']) ?></b> ↗</a>
      <?php endif; ?></div>
      <?php if ($la_nd): $nd = $b['bl_nd'] ?? $b['dg_nd']; $tt_nd = $b['bl_tt'] ?? $b['dg_tt']; ?>
        <div class="mod-quote" style="margin-top:10px">
          <div class="small"><b><?= e($b['tac_gia']) ?></b> (<?= e($b['tac_gia_email']) ?>)<?= $b['tac_gia_tt'] === 'bi_khoa' ? ' <span class="badge badge-red">Đã khoá</span>' : '' ?>
            <?= $b['so_sao'] ? ' · <span class="stars">' . str_repeat('★', $b['so_sao']) . '</span>' : '' ?> <?= $tt_nd === 'an' ? '<span class="badge badge-gray">Đang ẩn</span>' : '' ?></div>
          <?= nhan_tu_ngu(kiem_tra_tu_ngu($nd)) ?><div style="color:var(--text)"><?= to_sang_tu_ngu($nd) ?></div>
        </div>
      <?php endif; ?>
      <p class="small" style="margin:8px 0"><b>Lý do của người báo cáo:</b> <?= nl2p($b['noi_dung']) ?></p>
      <div class="small muted">Người báo cáo: <?= e($b['nguoi_bc']) ?> (<?= e($b['email']) ?>) · <?= truoc($b['ngay_bao_cao']) ?><?= $b['ghi_chu_xu_ly'] ? ' · Ghi chú: ' . e($b['ghi_chu_xu_ly']) : '' ?></div>
      <form method="post" style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;align-items:center"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $b['ma_bao_cao'] ?>">
        <select name="trang_thai" style="width:170px"><?php foreach (TT_BC as $k => $l): ?><option value="<?= $k ?>"<?= $b['trang_thai'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select>
        <input type="text" name="ghi_chu_xu_ly" maxlength="255" placeholder="Ghi chú xử lý (gửi kèm cho người báo cáo)…" style="flex:1;min-width:180px" value="<?= e($b['ghi_chu_xu_ly']) ?>">
        <?php if (!$la_nd): ?>
          <label class="small" style="display:flex;gap:4px"><input type="checkbox" name="go_tin" value="1"> Gỡ tin (khi Đã xử lý)</label>
        <?php else: ?>
          <select name="xu_ly_nd" style="width:auto" aria-label="Xử lý nội dung (khi Đã xử lý)"><option value="">Giữ nguyên nội dung</option><option value="an">Ẩn nội dung</option><option value="xoa">Xoá nội dung</option></select>
          <?php if ($b['tac_gia_tt'] !== 'bi_khoa'): ?><label class="small" style="display:flex;gap:4px"><input type="checkbox" name="khoa_tk" value="1"> Khoá tài khoản người viết</label><?php endif; ?>
        <?php endif; ?>
        <button class="btn btn-primary btn-sm">Lưu</button></form>
    </div>
    <?php endforeach; ?>
    <?php if (!$list): ?><div class="card empty">Không có báo cáo.</div><?php endif; ?>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
