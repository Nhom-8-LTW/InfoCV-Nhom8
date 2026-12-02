<?php
// FR09 – Tải lên / xoá CV (PDF/DOCX)
require '../includes/core.php';
require_role('ung_vien');
$uv = user()['hs']['ma_ung_vien'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('xoa')) {
        $cv = row('SELECT * FROM cv WHERE ma_cv=? AND ma_ung_vien=?', [(int)post('xoa'), $uv]);
        if ($cv && val('SELECT 1 FROM don_ung_tuyen WHERE ma_cv=?', [$cv['ma_cv']])) flash('error', 'CV này đã dùng để ứng tuyển nên không thể xoá (nhà tuyển dụng vẫn cần xem).');
        elseif ($cv && $cv['ma_cv_online']) { q('DELETE FROM cv_online WHERE ma_cv_online=?', [$cv['ma_cv_online']]); flash('success', 'Đã xoá CV online.'); }   // xoá kèm dòng cv (ON DELETE CASCADE)
        elseif ($cv) { q('DELETE FROM cv WHERE ma_cv=?', [$cv['ma_cv']]); if ($cv['duong_dan_file']) @unlink(UPLOAD_DIR . '/' . $cv['duong_dan_file']); flash('success', 'Đã xoá CV.'); }
    } else {
        try {
            $f = upload('cv_file', 'cv', CV_TYPES, MAX_CV_SIZE);
            if (!$f) throw new RuntimeException('Vui lòng chọn tệp CV.');
            q('INSERT INTO cv (ma_ung_vien, tieu_de, duong_dan_file) VALUES (?,?,?)', [$uv, mb_substr(post('tieu_de') ?: 'CV của tôi', 0, 150), $f]);
            flash('success', 'Đã tải CV lên.');
        } catch (PDOException $ex) { flash('error', 'Không lưu được CV, vui lòng thử lại.'); }
        catch (RuntimeException $ex) { flash('error', e($ex->getMessage())); }
    }
    redirect('ung-vien/cv.php');
}
$list = rows('SELECT c.*, (SELECT COUNT(*) FROM don_ung_tuyen d WHERE d.ma_cv=c.ma_cv) so_don FROM cv c WHERE ma_ung_vien=? ORDER BY ngay_tai_len DESC', [$uv]);
$title = 'Quản lý CV';
require ROOT_DIR . '/includes/header.php';
?>
<div class="dash">
  <?php require ROOT_DIR . '/includes/dash-nav.php'; ?>
  <div>
    <div class="card">
      <div class="toolbar"><h1 style="font-size:22px;margin:0">CV của tôi</h1><a class="btn btn-accent btn-sm" href="<?= url('tao-cv.php') ?>">📝 Tạo CV online</a></div>
      <p class="small muted">Tải lên CV có sẵn (PDF/DOCX) hoặc <a href="<?= url('tao-cv.php') ?>">tạo CV online</a> – cả hai loại đều dùng được khi ứng tuyển.</p>
      <form method="post" enctype="multipart/form-data" style="display:grid;grid-template-columns:1fr 1fr auto;gap:10px;align-items:end"><?= csrf_field() ?>
        <div><label class="small"><b>Tên CV</b></label><input type="text" name="tieu_de" maxlength="150" placeholder="VD: CV Lập trình viên PHP"></div>
        <div><label class="small"><b>Tệp (PDF/DOCX ≤ 5MB)</b></label><input type="file" name="cv_file" accept=".pdf,.docx" required data-max="<?= MAX_CV_SIZE ?>"></div>
        <button class="btn btn-accent">⬆ Tải lên</button>
      </form>
    </div>
    <div class="card table-wrap">
      <table class="table"><thead><tr><th>Tên CV</th><th>Ngày tải</th><th>Đã dùng</th><th></th></tr></thead><tbody>
      <?php foreach ($list as $c): ?>
        <tr><td><?= $c['ma_cv_online'] ? '📝' : '📄' ?> <?= e($c['tieu_de']) ?><div class="small muted"><?= $c['ma_cv_online'] ? 'CV tạo online' : 'CV tải lên' ?></div></td><td><?= ngay($c['ngay_tai_len']) ?></td><td><?= $c['so_don'] ?> đơn</td>
          <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= url('tai-cv.php?id=' . $c['ma_cv']) ?>" target="_blank">Xem</a><?php if ($c['ma_cv_online']): ?><a class="btn btn-ghost btn-sm" href="<?= url('tao-cv.php?id=' . $c['ma_cv_online']) ?>">Sửa</a><?php endif; ?>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="xoa" value="<?= $c['ma_cv'] ?>"><button class="btn btn-ghost btn-sm" data-confirm="Xoá CV này?">Xoá</button></form></td></tr>
      <?php endforeach; ?>
      <?php if (!$list): ?><tr><td colspan="4" class="empty">Bạn chưa có CV nào.</td></tr><?php endif; ?>
      </tbody></table>
    </div>
  </div>
</div>
<?php require ROOT_DIR . '/includes/footer.php'; ?>
