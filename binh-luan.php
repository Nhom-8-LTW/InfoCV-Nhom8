<?php
// FR12 – Gửi bình luận cho bài viết HOẶC việc làm; trả lời câu hỏi trên trang việc làm (hỏi đáp có luồng)
// Thông báo: câu hỏi mới => nhà tuyển dụng của tin; câu trả lời => người đặt câu hỏi (và NTD nếu người hỏi hỏi thêm)
require 'includes/core.php';
check_csrf();
require_login();
$me = user();
$nd = trim(mb_substr(post('noi_dung'), 0, 1000));
$tt = (int)post('ma_tin_tuc') ?: null;
$vl = (int)post('ma_viec_lam') ?: null;
$cha_id = (int)post('ma_binh_luan_cha') ?: null;
// Đúng 1 đối tượng (thay cho CHECK constraint)
if ($nd === '' || ($tt === null) === ($vl === null)) { flash('error', 'Bình luận không hợp lệ.'); back(); }
if ($tt && !val('SELECT 1 FROM tin_tuc WHERE ma_tin_tuc=? AND trang_thai="dang"', [$tt])) back();
$job = $vl ? row('SELECT v.ma_viec_lam, v.tieu_de, n.ma_dang_nhap ntd_login, n.ten_cong_ty FROM viec_lam v JOIN nha_tuyen_dung n ON n.ma_nha_tuyen_dung=v.ma_nha_tuyen_dung
                  WHERE v.ma_viec_lam=? AND v.trang_thai IN ("dang_tuyen","da_dong")', [$vl]) : null;   // chỉ tin đang hiển thị
if ($vl && !$job) back();

$cha = null;
if ($cha_id) {
    // Chỉ trả lời được câu hỏi (cấp 1) đang hiện, thuộc đúng tin việc làm này
    $cha = row('SELECT * FROM binh_luan WHERE ma_binh_luan=? AND ma_viec_lam=? AND ma_binh_luan_cha IS NULL AND trang_thai="hien"', [$cha_id, (int)$vl]);
    // Người được trả lời: NTD của tin, quản trị viên, hoặc chính người đặt câu hỏi (hỏi thêm)
    $duoc_tra_loi = $cha && ($me['ma_dang_nhap'] == $job['ntd_login'] || is_role('quan_tri') || $me['ma_dang_nhap'] == $cha['ma_dang_nhap']);
    if (!$duoc_tra_loi) { flash('error', 'Bạn không thể trả lời câu hỏi này.'); back(); }
}

q('INSERT INTO binh_luan (ma_dang_nhap, ma_tin_tuc, ma_viec_lam, ma_binh_luan_cha, noi_dung) VALUES (?,?,?,?,?)', [$me['ma_dang_nhap'], $tt, $vl, $cha_id, $nd]);
$moi = (int)$GLOBALS['db']->lastInsertId();
$ten = display_name($me);
$trich = mb_strlen($nd) > 60 ? mb_substr($nd, 0, 60) . '…' : $nd;

if ($job && !$cha && $me['ma_dang_nhap'] != $job['ntd_login']) {
    notify($job['ntd_login'], $ten . ' bình luận về tin "' . $job['tieu_de'] . '": ' . $trich, 'nha-tuyen-dung/hoi-dap.php#bl-' . $moi);
}
if ($job && $cha) {
    if ($me['ma_dang_nhap'] != $cha['ma_dang_nhap']) {
        $ai = $me['ma_dang_nhap'] == $job['ntd_login'] ? $job['ten_cong_ty'] : $ten;
        notify($cha['ma_dang_nhap'], $ai . ' đã trả lời câu hỏi của bạn về "' . $job['tieu_de'] . '"', 'viec-lam-chi-tiet.php?id=' . $job['ma_viec_lam'] . '#bl-' . $cha['ma_binh_luan']);
    }
    if ($me['ma_dang_nhap'] == $cha['ma_dang_nhap'] && $me['ma_dang_nhap'] != $job['ntd_login']) {
        notify($job['ntd_login'], $ten . ' hỏi thêm về tin "' . $job['tieu_de'] . '": ' . $trich, 'nha-tuyen-dung/hoi-dap.php#bl-' . $cha['ma_binh_luan']);
    }
}
flash('success', $cha ? 'Đã gửi câu trả lời.' : ($job ? 'Đã gửi câu hỏi. Nhà tuyển dụng sẽ nhận được thông báo.' : 'Đã gửi bình luận.'));
if ($job) redirect('viec-lam-chi-tiet.php?id=' . $job['ma_viec_lam'] . '#bl-' . ($cha ? $cha['ma_binh_luan'] : $moi));
back();
