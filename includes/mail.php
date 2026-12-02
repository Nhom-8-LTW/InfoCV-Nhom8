<?php
// ==========================================================
//  GỬI EMAIL (FR02 xác thực tài khoản, FR03 đặt lại mật khẩu, FR16 phản hồi hồ sơ ứng tuyển)
//  - Có cấu hình SMTP (config.php / config.local.php) => gửi thật, ví dụ qua Gmail
//  - Chưa cấu hình => không gửi được, email vẫn được lưu vào bảng email_da_gui
//    để quản trị viên xem ở trang "📧 Email hệ thống" (chế độ demo)
//  Mọi email đều được ghi nhật ký vào bảng email_da_gui (thành công / lỗi / chưa cấu hình).
//  Không dùng thư viện ngoài: kết nối SMTP bằng socket, hỗ trợ STARTTLS (cổng 587) và SSL (cổng 465).
// ==========================================================

function smtp_da_cau_hinh(): bool { return defined('SMTP_HOST') && SMTP_HOST !== '' && SMTP_USER !== '' && SMTP_PASS !== ''; }

// Khung HTML chung cho mọi email (màu thương hiệu InfoCV)
function mau_email(string $tieu_de, string $noi_dung_html, ?string $nut_link = null, ?string $nut_chu = null): string {
    $nut = $nut_link ? '<p style="margin:26px 0"><a href="' . e($nut_link) . '" style="background:#C2410C;color:#fff;text-decoration:none;padding:12px 26px;border-radius:8px;font-weight:bold;display:inline-block">' . e($nut_chu ?: 'Mở InfoCV') . '</a></p>'
        . '<p style="font-size:13px;color:#7B8794">Nếu nút không bấm được, hãy sao chép đường dẫn sau vào trình duyệt:<br><a href="' . e($nut_link) . '" style="color:#0D3B66;word-break:break-all">' . e($nut_link) . '</a></p>' : '';
    return '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>' . e($tieu_de) . '</title></head>'
        . '<body style="margin:0;background:#F3F6FA;font-family:Arial,Helvetica,sans-serif;color:#1F2933">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#F3F6FA;padding:24px 0"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:12px;overflow:hidden">'
        . '<tr><td style="background:#0D3B66;padding:18px 28px;color:#fff;font-size:22px;font-weight:bold">Info<span style="color:#F97316">CV</span> <span style="font-size:12px;font-weight:normal;opacity:.8;letter-spacing:2px">CAREER PLATFORM</span></td></tr>'
        . '<tr><td style="padding:28px;font-size:15px;line-height:1.6"><h2 style="margin:0 0 14px;font-size:20px;color:#0D3B66">' . e($tieu_de) . '</h2>' . $noi_dung_html . $nut . '</td></tr>'
        . '<tr><td style="padding:16px 28px;background:#F7F9FC;font-size:12px;color:#7B8794">Email tự động từ ' . e(SITE_NAME) . ' – vui lòng không trả lời email này.</td></tr>'
        . '</table></td></tr></table></body></html>';
}

// Gửi 1 email. Trả về true nếu máy chủ SMTP đã nhận thư.
function gui_mail(string $den, string $tieu_de, string $html, string $loai = 'khac'): bool {
    $text = trim(html_entity_decode(strip_tags(preg_replace('#<(br|/p|/h2|/tr)[^>]*>#i', "\n", $html)), ENT_QUOTES, 'UTF-8'));
    $loi = null; $ok = false;
    if (!filter_var($den, FILTER_VALIDATE_EMAIL)) $loi = 'Địa chỉ email không hợp lệ';
    elseif (!smtp_da_cau_hinh()) $loi = null;   // chế độ demo: chỉ lưu nhật ký
    else {
        try { smtp_gui($den, $tieu_de, $html, $text); $ok = true; }
        catch (Throwable $e) { $loi = mb_substr($e->getMessage(), 0, 250); error_log('[InfoCV mail] ' . $loi); }
    }
    try {
        q('INSERT INTO email_da_gui (nguoi_nhan, tieu_de, noi_dung, loai, trang_thai, loi) VALUES (?,?,?,?,?,?)',
          [$den, mb_substr($tieu_de, 0, 200), $html, $loai, $ok ? 'da_gui' : (smtp_da_cau_hinh() ? 'loi' : 'chua_cau_hinh'), $loi]);
    } catch (Throwable $e) { /* bảng chưa tạo (chưa import lại database) => bỏ qua nhật ký */ }
    return $ok;
}

// ---------- SMTP tối giản (RFC 5321) ----------
function smtp_gui(string $den, string $tieu_de, string $html, string $text): void {
    $secure = strtolower(SMTP_SECURE);
    $ctx = stream_context_create(['ssl' => ['verify_peer' => SMTP_VERIFY, 'verify_peer_name' => SMTP_VERIFY, 'allow_self_signed' => !SMTP_VERIFY]]);
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : 'tcp://') . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) throw new RuntimeException("Không kết nối được máy chủ SMTP " . SMTP_HOST . ':' . SMTP_PORT . " ($errstr)");
    stream_set_timeout($fp, 15);
    $doc = function () use ($fp): string {
        $res = '';
        while (($line = fgets($fp, 515)) !== false) { $res .= $line; if (strlen($line) < 4 || $line[3] === ' ') break; }
        return $res;
    };
    $lenh = function (string $cmd, array $ma) use ($fp, $doc): string {
        if ($cmd !== '') fwrite($fp, $cmd . "\r\n");
        $res = $doc();
        if (!in_array((int)substr($res, 0, 3), $ma, true)) {
            $an = str_starts_with($cmd, 'AUTH') || preg_match('/^[A-Za-z0-9+\/=]+$/', $cmd) ? '(xác thực)' : $cmd;   // không ghi lộ mật khẩu vào log
            throw new RuntimeException('SMTP từ chối ' . $an . ': ' . trim($res));
        }
        return $res;
    };
    try {
        $may = preg_replace('/[^A-Za-z0-9.-]/', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
        $lenh('', [220]);
        $ehlo = $lenh('EHLO ' . $may, [250]);
        if ($secure === 'tls') {
            $lenh('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT') ? STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT : 0)))
                throw new RuntimeException('Không bật được mã hoá TLS với máy chủ SMTP');
            $ehlo = $lenh('EHLO ' . $may, [250]);
        }
        if (stripos($ehlo, 'AUTH') !== false) {
            $lenh('AUTH LOGIN', [334]);
            $lenh(base64_encode(SMTP_USER), [334]);
            $lenh(base64_encode(SMTP_PASS), [235]);
        }
        $from = MAIL_FROM ?: SMTP_USER;
        $lenh('MAIL FROM:<' . $from . '>', [250]);
        $lenh('RCPT TO:<' . $den . '>', [250, 251]);
        $lenh('DATA', [354]);
        $b = 'b' . bin2hex(random_bytes(12));
        $enc = fn(string $s) => '=?UTF-8?B?' . base64_encode($s) . '?=';
        $msg = 'Date: ' . date('r') . "\r\n"
             . 'From: ' . $enc(MAIL_FROM_NAME) . ' <' . $from . ">\r\n"
             . 'To: <' . $den . ">\r\n"
             . 'Subject: ' . $enc($tieu_de) . "\r\n"
             . 'Message-ID: <' . bin2hex(random_bytes(10)) . '@' . (explode('@', $from)[1] ?? 'infocv.local') . ">\r\n"
             . "MIME-Version: 1.0\r\nContent-Type: multipart/alternative; boundary=\"$b\"\r\n\r\n"
             . "--$b\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($text)) . "\r\n"
             . "--$b\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "\r\n"
             . "--$b--\r\n.";
        $lenh($msg, [250]);
        fwrite($fp, "QUIT\r\n");
    } finally { fclose($fp); }
}

// ---------- Các email cụ thể ----------
function link_tuyet_doi(string $path): string {
    return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($path);
}
// FR02: email kích hoạt tài khoản (link hiệu lực 24 giờ)
function gui_mail_xac_thuc(array $acc, string $ten, string $token): bool {
    $link = link_tuyet_doi('xac-thuc.php?token=' . $token);
    $html = '<p>Xin chào <b>' . e($ten) . '</b>,</p><p>Cảm ơn bạn đã đăng ký tài khoản <b>' . ($acc['vai_tro'] === 'nha_tuyen_dung' ? 'nhà tuyển dụng' : 'ứng viên') . '</b> trên InfoCV với email <b>' . e($acc['email']) . '</b>.</p>'
          . '<p>Vui lòng bấm nút bên dưới để xác thực email và kích hoạt tài khoản. Liên kết có hiệu lực trong <b>24 giờ</b>.</p>';
    return gui_mail($acc['email'], 'Xác thực email đăng ký tài khoản InfoCV', mau_email('Xác thực email của bạn', $html . '<p style="font-size:13px;color:#7B8794">Nếu bạn không đăng ký tài khoản, hãy bỏ qua email này.</p>', $link, 'Xác thực email'), 'xac_thuc');
}
