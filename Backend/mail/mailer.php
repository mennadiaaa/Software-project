<?php
/* Savouré - reservation emails (received / confirmed / declined) */
use PHPMailer\PHPMailer\PHPMailer;

require_once __DIR__ . '/mail_config.php';

$__pm = __DIR__ . '/../libs/PHPMailer/src/';
if (is_file($__pm . 'PHPMailer.php')) {
    require_once $__pm . 'Exception.php';
    require_once $__pm . 'PHPMailer.php';
    require_once $__pm . 'SMTP.php';
    define('PHPMAILER_OK', true);
}

/* Sends one HTML email. Returns [bool ok, string message].
   MAIL_METHOD: 'emailjs' (default) | 'phpmailer' | 'mail' */
function mail_transport(string $to, string $toName, string $subject, string $html): array {
    $method = defined('MAIL_METHOD') ? MAIL_METHOD : 'emailjs';

    if ($method === 'emailjs') {
        $payload = json_encode([
            'service_id'      => EMAILJS_SERVICE_ID,
            'template_id'     => EMAILJS_TEMPLATE_ID,
            'user_id'         => EMAILJS_PUBLIC_KEY,
            'accessToken'     => EMAILJS_PRIVATE_KEY,
            'template_params' => [
                'to_email'  => $to,
                'to_name'   => $toName,
                'subject'   => $subject,
                'html_body' => $html,
            ],
        ]);
        $url = 'https://api.emailjs.com/api/v1.0/email/send';
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => false,   // XAMPP on Windows often has no CA bundle (dev only)
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err  = curl_error($ch);
            curl_close($ch);
            return [$code === 200, $code . ' ' . ($body !== false ? $body : $err)];
        }
        $ctx = stream_context_create([
            'http' => ['method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => $payload, 'timeout' => 15, 'ignore_errors' => true],
            'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $body = @file_get_contents($url, false, $ctx);
        $code = 0;
        if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $mm)) $code = (int)$mm[1];
        return [$code === 200, $code . ' ' . (string)$body];
    }

    if ($method === 'phpmailer' && defined('PHPMAILER_OK')) {
        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = MAIL_HOST; $mail->Port = MAIL_PORT;
            $mail->SMTPAuth = true; $mail->Username = MAIL_USER; $mail->Password = MAIL_PASS;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS; $mail->Timeout = 10;
            $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
            $mail->CharSet = 'UTF-8';
            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($to, $toName);
            $mail->isHTML(true); $mail->Subject = $subject; $mail->Body = $html;
            $mail->send();
            return [true, 'sent'];
        } catch (Throwable $e) { return [false, $e->getMessage()]; }
    }

    $headers  = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: =?UTF-8?B?" . base64_encode(MAIL_FROM_NAME) . "?= <" . MAIL_FROM . ">\r\n";
    $ok = mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, $headers);
    return [$ok, $ok ? 'sent' : 'mail() returned false'];
}

/* Writes every email attempt to Backend/mail/mail_log.txt so problems are easy to see */
function mail_log(string $msg): void {
    @file_put_contents(__DIR__ . '/mail_log.txt', '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}

function mail_hour_label(int $h): string {
    return ($h % 12 === 0 ? 12 : $h % 12) . ':00 ' . ($h >= 12 ? 'PM' : 'AM');
}

function mail_row(string $label, string $value): string {
    return '<tr><td style="padding:8px 0;color:#888;font-size:13px;width:140px;">' . $label . '</td>' .
           '<td style="padding:8px 0;color:#1b2a4a;font-size:14px;font-weight:600;">' .
           htmlspecialchars($value) . '</td></tr>';
}

function mail_layout(string $badge, string $badgeColor, string $title, string $intro, string $rows, string $extra): string {
    return '<!DOCTYPE html><html><body style="margin:0;background:#f4f1ea;font-family:Arial,Helvetica,sans-serif;">' .
    '<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea;padding:24px 0;"><tr><td align="center">' .
    '<table width="560" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:14px;overflow:hidden;max-width:96%;">' .
    '<tr><td style="background:#1b2a4a;padding:22px 28px;color:#ffffff;font-size:22px;font-weight:bold;letter-spacing:1px;">Savouré</td></tr>' .
    '<tr><td style="padding:28px;">' .
      '<span style="display:inline-block;background:' . $badgeColor . ';color:#fff;font-size:11px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;padding:5px 12px;border-radius:20px;">' . $badge . '</span>' .
      '<h2 style="color:#1b2a4a;margin:16px 0 8px;font-size:22px;">' . $title . '</h2>' .
      '<p style="color:#555;font-size:14px;line-height:1.6;margin:0 0 18px;">' . $intro . '</p>' .
      '<table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eee;border-bottom:1px solid #eee;margin-bottom:22px;">' . $rows . '</table>' .
      $extra .
    '</td></tr>' .
    '<tr><td style="background:#faf8f3;padding:16px 28px;color:#999;font-size:12px;text-align:center;">Savouré · Cairo, Egypt</td></tr>' .
    '</table></td></tr></table></body></html>';
}

/**
 * $type: 'received' | 'confirmed' | 'declined'
 * Never throws: a failed email must not break the booking.
 */
function send_reservation_email(PDO $pdo, string $refCode, string $type): bool {
    if (!MAIL_ENABLED) { mail_log("$type $refCode: emails are switched off (MAIL_ENABLED)"); return false; }
    try {
        $st = $pdo->prepare("
            SELECT rv.ref_code, rv.date, rv.start_hour, rv.end_hour, rv.guests, rv.seating, rv.notes,
                   u.first_name, u.last_name, u.email,
                   r.name AS restaurant, r.address
            FROM reservations rv
            JOIN users u ON u.id = rv.user_id
            JOIN restaurants r ON r.id = rv.restaurant_id
            WHERE rv.ref_code = ? LIMIT 1");
        $st->execute([$refCode]);
        $rv = $st->fetch();
        if (!$rv) { mail_log("$type $refCode: reservation not found"); return false; }
        if (!filter_var($rv['email'], FILTER_VALIDATE_EMAIL)) { mail_log("$type $refCode: customer has an invalid email: " . $rv['email']); return false; }

        $name  = htmlspecialchars($rv['first_name']);
        $when  = date('l, j F Y', strtotime($rv['date']));
        $slot  = mail_hour_label((int)$rv['start_hour']) . ' – ' . mail_hour_label((int)$rv['end_hour']);
        $guestsTxt = $rv['guests'] . ((int)$rv['guests'] === 1 ? ' guest' : ' guests');

        $rows = mail_row('Reference', $rv['ref_code']) .
                mail_row('Restaurant', $rv['restaurant']) .
                mail_row('Date', $when) .
                mail_row('Time slot', $slot) .
                mail_row('Guests', $guestsTxt);
        if (!empty($rv['seating'])) $rows .= mail_row('Seating', $rv['seating']);
        if (!empty($rv['notes']))   $rows .= mail_row('Special requests', $rv['notes']);

        if ($type === 'received') {
            $subject = 'We received your reservation request · ' . $rv['ref_code'];
            $html = mail_layout('Request received', '#a8843e',
                'Thank you, ' . $name . '!',
                'We received your reservation request and sent it to <strong>' . htmlspecialchars($rv['restaurant']) .
                '</strong>. <strong>It is not confirmed yet</strong> &mdash; we will email you as soon as the restaurant answers.',
                $rows, '');
        } elseif ($type === 'confirmed') {
            $d = str_replace('-', '', $rv['date']);
            $dates = $d . 'T' . sprintf('%02d0000', $rv['start_hour']) . '/' . $d . 'T' . sprintf('%02d0000', $rv['end_hour']);
            $calUrl = 'https://calendar.google.com/calendar/render?' . http_build_query([
                'action'   => 'TEMPLATE',
                'text'     => 'Dinner at ' . $rv['restaurant'],
                'dates'    => $dates,
                'ctz'      => 'Africa/Cairo',
                'details'  => 'Reservation ' . $rv['ref_code'] . ' - ' . $guestsTxt,
                'location' => $rv['address'] ?: $rv['restaurant'],
            ]);
            $btn = '<p style="text-align:center;margin:0;"><a href="' . htmlspecialchars($calUrl) . '" ' .
                   'style="display:inline-block;background:#1b2a4a;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:13px 26px;border-radius:8px;">' .
                   '&#128197; Add to Google Calendar</a></p>';
            $subject = 'Your reservation is confirmed · ' . $rv['ref_code'];
            $html = mail_layout('Confirmed', '#2e7d32',
                'Your table is confirmed, ' . $name . '!',
                '<strong>' . htmlspecialchars($rv['restaurant']) . '</strong> accepted your reservation. We look forward to welcoming you.',
                $rows, $btn);
        } else { // declined
            $btn = '<p style="text-align:center;margin:0;"><a href="' . htmlspecialchars(APP_URL) . '" ' .
                   'style="display:inline-block;background:#1b2a4a;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:13px 26px;border-radius:8px;">' .
                   'Choose another time</a></p>';
            $subject = 'Update on your reservation request · ' . $rv['ref_code'];
            $html = mail_layout('Not available', '#c62828',
                'Sorry, ' . $name,
                'Unfortunately <strong>' . htmlspecialchars($rv['restaurant']) . '</strong> could not accept this reservation. ' .
                'You are welcome to try another date or time.',
                $rows, $btn);
        }

        [$ok, $err] = mail_transport($rv['email'], trim($rv['first_name'] . ' ' . $rv['last_name']), $subject, $html);
        mail_log("$type $refCode to " . $rv['email'] . ' -> ' . ($ok ? 'SENT' : 'FAILED') . ' | ' . $err);
        if (!$ok) { error_log('Savoure mail error: ' . $err); return false; }
        return true;
    } catch (Throwable $e) {
        mail_log("$type $refCode: ERROR " . $e->getMessage());
        error_log('Savoure mail error: ' . $e->getMessage());
        return false;
    }
}
