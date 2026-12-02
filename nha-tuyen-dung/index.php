<?php
require '../includes/core.php';
require_role('nha_tuyen_dung');
$ntd = user()['hs']['ma_nha_tuyen_dung'];
$s = row('SELECT
  SUM(trang_thai="dang_tuyen") dang_tuyen, SUM(trang_thai="cho_duyet") cho_duyet, COALESCE(SUM(luot_xem),0) luot_xem,
  (SELECT COUNT(*) FROM don_ung_tuyen d JOIN viec_lam v2 ON v2.ma_viec_lam=d.ma_viec_lam WHERE v2.ma_nha_tuyen_dung=?) so_don,
  (SELECT COUNT(*) FROM don_ung_tuyen d JOIN viec_lam v2 ON v2.ma_viec_lam=d.ma_viec_lam WHERE v2.ma_nha_tuyen_dung=? AND d.trang_thai="da_nop") don_moi
  FROM viec_lam WHERE ma_nha_tuyen_dung=?', [$ntd, $ntd, $ntd]);
$moi = rows('SELECT d.*, uv.ho_ten, v.tieu_de FROM don_ung_tuyen d JOIN viec_lam v ON v.ma_viec_lam=d.ma_viec_lam JOIN ung_vien uv ON uv.ma_ung_vien=d.ma_ung_vien WHERE v.ma_nha_tuyen_dung=? ORDER BY d.ngay_nop DESC LIMIT 8', [$ntd]);
$c = user()['hs'];
$thieu = !$c['logo'] || !$c['gioi_thieu'] || !$c['dia_chi'];
$title = 'Bảng điều khiển nhà tuyển dụng';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="toolbar"><h1 style="font-size:24px;margin:0">Xin chào, <?= e($c['ten_cong_ty']) ?></h1><a class="btn btn-accent" href="tin-dang-form.php">➕ Đăng tin mới</a></div>
    <?php $chua_tl = (int)val('SELECT COUNT(*) FROM binh_luan b JOIN viec_lam v ON v.ma_viec_lam=b.ma_viec_lam WHERE v.ma_nha_tuyen_dung=? AND b.ma_binh_luan_cha IS NULL AND b.trang_thai="hien"
          AND NOT EXISTS (SELECT 1 FROM binh_luan r WHERE r.ma_binh_luan_cha=b.ma_binh_luan AND r.ma_dang_nhap=?)', [$ntd, user()['ma_dang_nhap']]);
    if ($chua_tl): ?><div class="alert alert-info">💬 Có <b><?= $chua_tl ?></b> bình luận của ứng viên đang chờ bạn trả lời. <a href="hoi-dap.php?tt=chua">Trả lời ngay →</a></div><?php endif; ?>
    <?php if ($thieu): ?><div class="alert alert-warn">⚠ Hồ sơ công ty chưa đầy đủ (logo, giới thiệu, địa chỉ). <a href="cong-ty.php">Cập nhật ngay</a> để tăng độ tin cậy với ứng viên.</div><?php endif; ?>
    <div class="stat-grid mt">
      <div class="stat"><small>Tin đang tuyển</small><b><?= (int)$s['dang_tuyen'] ?></b></div>
      <div class="stat"><small>Tin chờ duyệt</small><b><?= (int)$s['cho_duyet'] ?></b></div>
      <div class="stat"><small>Tổng hồ sơ nhận</small><b><?= (int)$s['so_don'] ?></b><span class="small" style="color:var(--accent)"><?= (int)$s['don_moi'] ?> hồ sơ mới</span></div>
      <div class="stat"><small>Lượt xem tin</small><b><?= number_format((int)$s['luot_xem']) ?></b></div>
    </div>
    <div class="card table-wrap"><h2>Hồ sơ ứng tuyển gần đây</h2>
      <table class="table"><thead><tr><th>Ứng viên</th><th>Vị trí</th><th>Ngày nộp</th><th>Trạng thái</th></tr></thead><tbody>
      <?php foreach ($moi as $d): ?><tr><td><b><?= e($d['ho_ten']) ?></b></td><td><?= e($d['tieu_de']) ?></td><td><?= ngay($d['ngay_nop']) ?></td><td><?= badge_don($d['trang_thai']) ?></td></tr><?php endforeach; ?>
      <?php if (!$moi): ?><tr><td colspan="4" class="empty">Chưa có hồ sơ nào.</td></tr><?php endif; ?>
      </tbody></table>
      <p><a href="ho-so-ung-tuyen.php">Xem tất cả hồ sơ ›</a></p>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
