<?php
// FR10 – Nộp đơn ứng tuyển
require '../includes/core.php';
check_csrf();
require_role('ung_vien');
$uv = user()['hs']['ma_ung_vien'];
$vl = (int)post('ma_viec_lam');
$job = row('SELECT v.*, n.ma_dang_nhap ntd_login FROM viec_lam v JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung WHERE v.ma_viec_lam=? AND v.trang_thai="dang_tuyen" AND v.han_nop >= CURDATE()', [$vl]);
$back = 'viec-lam-chi-tiet.php?id=' . $vl . '#ung-tuyen';
if (!$job) { flash('error', 'Tin tuyển dụng không còn nhận hồ sơ.'); redirect($back); }
if (val('SELECT 1 FROM don_ung_tuyen WHERE ma_ung_vien=? AND ma_viec_lam=?', [$uv, $vl])) { flash('info', 'Bạn đã ứng tuyển vị trí này rồi.'); redirect($back); }

try {
    if (post('ma_cv') === 'moi') {
        $f = upload('cv_file', 'cv', CV_TYPES, MAX_CV_SIZE);
        if (!$f) throw new RuntimeException('Vui lòng chọn tệp CV để tải lên.');
        q('INSERT INTO cv (ma_ung_vien, tieu_de, duong_dan_file) VALUES (?,?,?)', [$uv, 'CV ứng tuyển ' . mb_substr($job['tieu_de'], 0, 100), $f]);
        global $db; $ma_cv = (int)$db->lastInsertId();
    } elseif (post('ma_cv') === 'online') {
        $ma_cv = (int)post('ma_cv_online');
        if (!val('SELECT 1 FROM cv WHERE ma_cv=? AND ma_ung_vien=? AND ma_cv_online IS NOT NULL', [$ma_cv, $uv])) throw new RuntimeException('Vui lòng chọn CV online hoặc tạo CV mới.');
    } else {
        $ma_cv = (int)post('ma_cv');
        // Kiểm tra CV thuộc đúng ứng viên (CSDL cũng chặn bằng khoá ngoại kép fk_don_cv_uv)
        if (!val('SELECT 1 FROM cv WHERE ma_cv=? AND ma_ung_vien=?', [$ma_cv, $uv])) throw new RuntimeException('CV không hợp lệ.');
    }
    q('INSERT INTO don_ung_tuyen (ma_ung_vien, ma_viec_lam, ma_cv, thu_gioi_thieu) VALUES (?,?,?,?)', [$uv, $vl, $ma_cv, mb_substr(post('thu_gioi_thieu'), 0, 3000) ?: null]);
    notify($job['ntd_login'], user()['hs']['ho_ten'] . ' vừa ứng tuyển vị trí "' . $job['tieu_de'] . '"', 'nha-tuyen-dung/ho-so-ung-tuyen.php?viec=' . $vl);
    flash('success', 'Nộp hồ sơ thành công! Bạn có thể theo dõi trạng thái tại mục <a href="' . url('ung-vien/ung-tuyen.php') . '">Việc đã ứng tuyển</a>.');
} catch (PDOException $ex) {      // PDOException kế thừa RuntimeException => phải đặt TRƯỚC, nếu không lỗi SQL hiện ra màn hình
    flash('error', 'Không thể nộp hồ sơ. Có thể bạn đã ứng tuyển vị trí này.');
} catch (RuntimeException $ex) {
    flash('error', e($ex->getMessage()));
}
redirect($back);
