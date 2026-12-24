<?php
/**
 * Gửi thông báo email qua SMTP native hoặc lưu file HTML vào storage/mail + bảng email_logs.
 * Cấu hình MAIL_DRIVER ('smtp' | 'file') và SMTP_* trong config/secrets.php hoặc biến môi trường.
 */

function sendSpaMail($to, $subject, $htmlBody, $type = 'general', $customerId = null) {
    global $pdo;

    $html = mailLayout($subject, $htmlBody);
    $status = 'logged';

    if (defined('MAIL_DRIVER') && MAIL_DRIVER === 'smtp') {
        if (!SMTP_USER || SMTP_USER === 'yourspa@gmail.com' || !SMTP_PASS) {
            error_log('SMTP not configured: missing SMTP_USER or SMTP_PASS');
            $status = 'failed';
        } else {
            $ok = smtpSend($to, $subject, $html);
            $status = $ok ? 'sent' : 'failed';
        }
    }

    $dir = BASE_PATH . '/storage/mail';
    if (!is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
    // Thêm hậu tố ngẫu nhiên để 2 email trong cùng 1 giây không ghi đè nhau
    $file = $dir . '/' . date('Ymd_His') . '_' . substr(bin2hex(random_bytes(3)), 0, 5)
        . '_' . preg_replace('/[^a-z0-9]+/i', '_', $type) . '.html';
    @file_put_contents($file, $html);

    try {
        $stmt = $pdo->prepare("INSERT INTO email_logs (customer_id, to_email, subject, body_html, type, status)
            VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$customerId, $to, $subject, $html, $type, $status]);
    } catch (PDOException $e) {
        error_log('email_logs: ' . $e->getMessage());
    }

    return $status !== 'failed';
}

function mailLayout($title, $innerHtml) {
    $brand = defined('SITE_NAME') ? SITE_NAME : 'Lotus Spa';
    $url = defined('SITE_URL') ? SITE_URL : '';
    return '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><title>' . htmlspecialchars($title) . '</title></head>
<body style="margin:0;background:#f7f2e9;font-family:Georgia,serif;color:#14110e;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f7f2e9;padding:32px 12px;">
    <tr><td align="center">
      <table width="560" cellpadding="0" cellspacing="0" style="background:#fffcf7;border:1px solid #e2c9a0;">
        <tr><td style="background:#101915;padding:28px 32px;text-align:center;">
          <div style="color:#c4a574;letter-spacing:4px;font-size:11px;text-transform:uppercase;">Maison de Beauté</div>
          <div style="color:#f7f2e9;font-size:28px;margin-top:6px;">' . htmlspecialchars($brand) . '</div>
        </td></tr>
        <tr><td style="padding:36px 32px;font-size:16px;line-height:1.7;color:#14110e;">' . $innerHtml . '</td></tr>
        <tr><td style="padding:18px 32px 28px;font-size:12px;color:#7a7166;border-top:1px solid #e2c9a0;">
          123 Đường Hoa Sen, Quận 1 · 1900 1234<br>
          <a href="' . htmlspecialchars($url) . '" style="color:#c4a574;">' . htmlspecialchars($url) . '</a>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body></html>';
}

function sendAuthOtpMail($to, $otp, $action = 'login', $name = '') {
    $purpose = $action === 'register' ? 'hoàn tất đăng ký' : 'đăng nhập';
    $hello = $name ? '<p>Xin chào <strong>' . htmlspecialchars($name) . '</strong>,</p>' : '<p>Xin chào,</p>';
    $inner = $hello . '
        <p>Mã xác thực để ' . $purpose . ' tài khoản ' . SITE_NAME . ' của bạn là:</p>
        <p style="font-size:32px;letter-spacing:8px;text-align:center;font-weight:bold;color:#101915;margin:24px 0;">' . htmlspecialchars($otp) . '</p>
        <p>Mã có hiệu lực trong 10 phút. Không chia sẻ mã này với bất kỳ ai.</p>
        <p>Nếu bạn không yêu cầu mã này, vui lòng bỏ qua email.</p>';

    return sendSpaMail($to, 'Mã xác thực ' . SITE_NAME, $inner, 'auth_otp');
}

function sendPasswordResetMail($to, $resetUrl, $otp, $name = '', $customerId = null) {
    $hello = $name ? '<p>Xin chào <strong>' . htmlspecialchars($name) . '</strong>,</p>' : '<p>Xin chào,</p>';
    $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');
    $inner = $hello . '
        <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản ' . SITE_NAME . ' của bạn.</p>
        <p style="text-align:center;margin:26px 0;">
            <a href="' . $safeUrl . '" style="display:inline-block;background:#c4a574;color:#101915;padding:13px 26px;text-decoration:none;font-weight:bold;letter-spacing:1px;">Đặt lại mật khẩu</a>
        </p>
        <p>Hoặc nhập mã xác nhận 6 chữ số sau trên trang đặt lại mật khẩu:</p>
        <p style="font-size:32px;letter-spacing:8px;text-align:center;font-weight:bold;color:#101915;margin:18px 0;">' . htmlspecialchars($otp) . '</p>
        <p style="font-size:13px;color:#7a7166;word-break:break-all;">Nếu nút bấm không hoạt động, hãy sao chép liên kết sau vào trình duyệt:<br>
            <a href="' . $safeUrl . '" style="color:#8b6d3b;">' . $safeUrl . '</a>
        </p>
        <p>Liên kết và mã xác nhận có hiệu lực trong <strong>15 phút</strong> và chỉ dùng được một lần. Không chia sẻ với bất kỳ ai.</p>
        <p>Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email — mật khẩu của bạn vẫn an toàn.</p>';

    return sendSpaMail($to, 'Đặt lại mật khẩu — ' . SITE_NAME, $inner, 'password_reset', $customerId);
}

function sendPasswordChangedMail($to, $name = '', $customerId = null) {
    $hello = $name ? '<p>Xin chào <strong>' . htmlspecialchars($name) . '</strong>,</p>' : '<p>Xin chào,</p>';
    $time = date('H:i \n\g\à\y d/m/Y');
    $inner = $hello . '
        <p>Mật khẩu tài khoản ' . SITE_NAME . ' của bạn vừa được thay đổi thành công lúc <strong>' . htmlspecialchars($time) . '</strong>.</p>
        <p>Bạn có thể đăng nhập ngay bằng mật khẩu mới.</p>
        <p><a href="' . htmlspecialchars(SITE_URL . '/khachhang/dangnhap.php', ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#c4a574;color:#101915;padding:12px 20px;text-decoration:none;letter-spacing:1px;">Đăng nhập ngay</a></p>
        <p>Nếu bạn không thực hiện thay đổi này, vui lòng liên hệ ngay hotline <strong>1900 1234</strong> để được hỗ trợ bảo mật tài khoản.</p>';

    return sendSpaMail($to, 'Mật khẩu đã được thay đổi — ' . SITE_NAME, $inner, 'password_changed', $customerId);
}

function notifyBookingCreated(array $a) {
    $when = date('H:i', strtotime($a['appointment_time'])) . ' · ' . date('d/m/Y', strtotime($a['appointment_date']));
    $pay = match ($a['payment_method'] ?? 'cash') {
        'vnpay'   => 'Thanh toán online VNPay (sandbox)',
        'bank_qr' => 'Chuyển khoản QR ngân hàng (VietQR)',
        default   => 'Thanh toán tại Maison',
    };
    $inner = '<p>Xin chào <strong>' . htmlspecialchars($a['full_name']) . '</strong>,</p>
        <p>Maison đã nhận lịch hẹn của bạn.</p>
        <p><strong>Liệu trình:</strong> ' . htmlspecialchars($a['service_name']) . '<br>
           <strong>Chuyên viên:</strong> ' . htmlspecialchars($a['staff_name'] ?? '—') . '<br>
           <strong>Thời gian:</strong> ' . $when . '<br>
           <strong>Thanh toán:</strong> ' . $pay . '</p>
        <p>Vui lòng đến sớm 10 phút. Huỷ miễn phí trước 4 giờ.</p>
        <p><a href="' . SITE_URL . '/khachhang/lichhen.php" style="display:inline-block;background:#c4a574;color:#101915;padding:12px 20px;text-decoration:none;letter-spacing:1px;">Xem lịch hẹn</a></p>';
    sendSpaMail($a['email'], 'Xác nhận đặt lịch — ' . SITE_NAME, $inner, 'booking_created', $a['customer_id'] ?? null);
}

function notifyPaymentSuccess(array $a) {
    $inner = '<p>Xin chào <strong>' . htmlspecialchars($a['full_name']) . '</strong>,</p>
        <p>Thanh toán VNPay thành công. Lịch hẹn đã được <strong>xác nhận</strong>.</p>
        <p><strong>Liệu trình:</strong> ' . htmlspecialchars($a['service_name']) . '<br>
           <strong>Số tiền:</strong> ' . formatMoney($a['price'] ?? 0) . '<br>
           <strong>Mã giao dịch:</strong> ' . htmlspecialchars($a['transaction_code'] ?? '') . '</p>
        <p><a href="' . SITE_URL . '/khachhang/lichhen.php" style="display:inline-block;background:#c4a574;color:#101915;padding:12px 20px;text-decoration:none;">Xem lịch hẹn</a></p>';
    sendSpaMail($a['email'], 'Thanh toán thành công — ' . SITE_NAME, $inner, 'payment_success', $a['customer_id'] ?? null);
}

function notifyPaymentFailed(array $a) {
    $inner = '<p>Xin chào <strong>' . htmlspecialchars($a['full_name']) . '</strong>,</p>
        <p>Giao dịch VNPay chưa hoàn tất. Lịch hẹn vẫn được giữ ở trạng thái chờ thanh toán.</p>
        <p>Bạn có thể thanh toán lại từ trang lịch hẹn, hoặc trả tại Maison.</p>
        <p><a href="' . SITE_URL . '/khachhang/lichhen.php" style="display:inline-block;background:#c4a574;color:#101915;padding:12px 20px;text-decoration:none;">Thử lại</a></p>';
    sendSpaMail($a['email'], 'Thanh toán chưa thành công — ' . SITE_NAME, $inner, 'payment_failed', $a['customer_id'] ?? null);
}

function notifyCancelled(array $a) {
    $when = date('H:i', strtotime($a['appointment_time'])) . ' · ' . date('d/m/Y', strtotime($a['appointment_date']));
    $inner = '<p>Xin chào <strong>' . htmlspecialchars($a['full_name']) . '</strong>,</p>
        <p>Lịch hẹn <strong>' . htmlspecialchars($a['service_name']) . '</strong> lúc ' . $when . ' đã được huỷ.</p>
        <p>Khi cần, hãy đặt lại khung giờ khác trên website.</p>';
    sendSpaMail($a['email'], 'Đã huỷ lịch hẹn — ' . SITE_NAME, $inner, 'appointment_cancelled', $a['customer_id'] ?? null);
}

function notifyRescheduled(array $a) {
    $when = date('H:i', strtotime($a['appointment_time'])) . ' · ' . date('d/m/Y', strtotime($a['appointment_date']));
    $inner = '<p>Xin chào <strong>' . htmlspecialchars($a['full_name']) . '</strong>,</p>
        <p>Lịch hẹn <strong>' . htmlspecialchars($a['service_name']) . '</strong> của bạn đã được đổi sang khung giờ mới:</p>
        <p><strong>Thời gian mới:</strong> ' . $when . '<br>
           <strong>Chuyên viên:</strong> ' . htmlspecialchars($a['staff_name'] ?? '—') . '</p>
        <p>Vui lòng đến sớm 10 phút. Hotline 1900 1234 nếu cần hỗ trợ.</p>
        <p><a href="' . SITE_URL . '/khachhang/lichhen.php" style="display:inline-block;background:#c4a574;color:#101915;padding:12px 20px;text-decoration:none;">Xem lịch hẹn</a></p>';
    sendSpaMail($a['email'], 'Đã đổi lịch hẹn — ' . SITE_NAME, $inner, 'appointment_rescheduled', $a['customer_id'] ?? null);
}

function notifyReminder(array $a) {
    $when = date('H:i', strtotime($a['appointment_time'])) . ' ngày ' . date('d/m/Y', strtotime($a['appointment_date']));
    $inner = '<p>Xin chào <strong>' . htmlspecialchars($a['full_name']) . '</strong>,</p>
        <p>Nhắc bạn: liệu trình <strong>' . htmlspecialchars($a['service_name']) . '</strong> diễn ra lúc <strong>' . $when . '</strong>.</p>
        <p>Đến sớm 10 phút để dùng trà sen. Hotline 1900 1234 nếu cần đổi lịch.</p>';
    return sendSpaMail($a['email'], 'Nhắc lịch hẹn — ' . SITE_NAME, $inner, 'appointment_reminder', $a['customer_id'] ?? $a['id'] ?? null);
}

function smtpRead($fp) {
    $data = '';
    while (($line = fgets($fp, 512)) !== false) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') {
            break;
        }
    }
    return $data;
}

function smtpCmd($fp, $line) {
    fwrite($fp, $line . "\r\n");
    return smtpRead($fp);
}

function smtpOk($resp, $code) {
    return is_string($resp) && str_starts_with($resp, (string) $code);
}

function smtpSend($to, $subject, $html) {
    $host = SMTP_HOST;
    $port = (int) SMTP_PORT;
    $user = SMTP_USER;
    $pass = str_replace(' ', '', SMTP_PASS);
    $fromName = SMTP_FROM_NAME;

    $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
    if (defined('STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT')) {
        $cryptoMethod |= STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;
    }

    $ssl = [
        'verify_peer'       => false,
        'verify_peer_name'  => false,
        'allow_self_signed' => true,
        'crypto_method'     => $cryptoMethod,
    ];
    $ctx = stream_context_create(['ssl' => $ssl]);
    $remote = ($port === 465) ? "ssl://{$host}:{$port}" : "tcp://{$host}:{$port}";
    $fp = @stream_socket_client($remote, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        error_log("SMTP connect: $errstr ($errno)");
        return false;
    }
    stream_set_timeout($fp, 20);

    $greeting = smtpRead($fp);
    if (!smtpOk($greeting, 220)) {
        error_log('SMTP greeting failed: ' . trim((string) $greeting));
        fclose($fp);
        return false;
    }
    $ehlo = smtpCmd($fp, 'EHLO lotus-spa.local');
    if (!smtpOk($ehlo, 250)) {
        error_log('SMTP EHLO failed: ' . trim((string) $ehlo));
        fclose($fp);
        return false;
    }
    if ($port === 587) {
        $starttls = smtpCmd($fp, 'STARTTLS');
        if (!smtpOk($starttls, 220)) {
            error_log('SMTP STARTTLS cmd failed: ' . trim((string) $starttls));
            fclose($fp);
            return false;
        }
        if (!@stream_socket_enable_crypto($fp, true, $cryptoMethod)) {
            error_log('SMTP STARTTLS crypto failed');
            fclose($fp);
            return false;
        }
        $ehloTls = smtpCmd($fp, 'EHLO lotus-spa.local');
        if (!smtpOk($ehloTls, 250)) {
            error_log('SMTP EHLO TLS failed: ' . trim((string) $ehloTls));
            fclose($fp);
            return false;
        }
    }
    $authStart = smtpCmd($fp, 'AUTH LOGIN');
    if (!smtpOk($authStart, 334)) {
        error_log('SMTP AUTH LOGIN failed: ' . trim((string) $authStart));
        fclose($fp);
        return false;
    }
    $authUser = smtpCmd($fp, base64_encode($user));
    if (!smtpOk($authUser, 334)) {
        error_log('SMTP AUTH USER failed: ' . trim((string) $authUser));
        fclose($fp);
        return false;
    }
    $auth = smtpCmd($fp, base64_encode($pass));
    if (!smtpOk($auth, 235)) {
        error_log('SMTP AUTH failed: ' . trim((string) $auth));
        fclose($fp);
        return false;
    }
    $mailFrom = smtpCmd($fp, 'MAIL FROM: <' . $user . '>');
    if (!smtpOk($mailFrom, 250)) {
        error_log('SMTP MAIL FROM failed: ' . trim((string) $mailFrom));
        fclose($fp);
        return false;
    }
    $rcptTo = smtpCmd($fp, 'RCPT TO: <' . $to . '>');
    if (!smtpOk($rcptTo, 250)) {
        error_log('SMTP RCPT TO failed: ' . trim((string) $rcptTo));
        fclose($fp);
        return false;
    }
    $dataCmd = smtpCmd($fp, 'DATA');
    if (!smtpOk($dataCmd, 354)) {
        error_log('SMTP DATA failed: ' . trim((string) $dataCmd));
        fclose($fp);
        return false;
    }

    $domain = substr(strrchr($user, '@') ?: '@lotus-spa.local', 1);
    $messageId = '<' . bin2hex(random_bytes(12)) . '@' . $domain . '>';
    $headers  = 'Date: ' . date('r') . "\r\n";
    $headers .= 'Message-ID: ' . $messageId . "\r\n";
    $headers .= 'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $user . ">\r\n";
    $headers .= 'To: <' . $to . ">\r\n";
    $headers .= 'Subject: =?UTF-8?B?' . base64_encode($subject) . "?=\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: base64\r\n\r\n";

    $body = chunk_split(base64_encode($html), 76, "\r\n");
    fwrite($fp, $headers . $body . ".\r\n");
    $sendResp = smtpRead($fp);
    $ok = smtpOk($sendResp, 250);
    if (!$ok) {
        error_log('SMTP send failed: ' . trim((string) $sendResp));
    }
    smtpCmd($fp, 'QUIT');
    fclose($fp);
    return $ok;
}
