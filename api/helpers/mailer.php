<?php
// E-mail értesítők küldése PHP mail() segítségével
// A NOTIFY_EMAIL env változóból veszi a célcímet

function getNotifyEmail(): string {
    return env('NOTIFY_EMAIL', env('contact_email', ''));
}

function sendMail(string $to, string $subject, string $htmlBody): bool {
    if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;

    $fromEmail = env('MAIL_FROM', 'noreply@mintatobbiember.hu');
    $fromName  = env('MAIL_FROM_NAME', 'Mint a többi ember Alapítvány');

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$fromEmail>\r\n";
    $headers .= "X-Mailer: PHP/" . PHP_VERSION . "\r\n";

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';

    return @mail($to, $encodedSubject, $htmlBody, $headers);
}

function notifyNewContact(array $data): void {
    $to = getNotifyEmail();
    if (!$to) return;

    $name    = htmlspecialchars($data['name'] ?? '', ENT_QUOTES);
    $email   = htmlspecialchars($data['email'] ?? '', ENT_QUOTES);
    $subject = htmlspecialchars($data['subject'] ?? '(nincs tárgy)', ENT_QUOTES);
    $message = nl2br(htmlspecialchars($data['message'] ?? '', ENT_QUOTES));

    $html = <<<HTML
<!DOCTYPE html><html><body style="font-family:sans-serif;color:#222;max-width:600px;margin:0 auto;">
<h2 style="color:#3061c7;">Új kapcsolatfelvételi üzenet</h2>
<table style="width:100%;border-collapse:collapse;">
  <tr><td style="padding:6px 0;font-weight:700;width:100px;">Név:</td><td>$name</td></tr>
  <tr><td style="padding:6px 0;font-weight:700;">E-mail:</td><td><a href="mailto:$email">$email</a></td></tr>
  <tr><td style="padding:6px 0;font-weight:700;">Tárgy:</td><td>$subject</td></tr>
</table>
<p style="margin-top:16px;padding:12px;background:#f3f4f6;border-radius:8px;">$message</p>
<hr style="margin:24px 0;border:none;border-top:1px solid #e5e7eb;">
<p style="font-size:12px;color:#9ca3af;">Ez az e-mail automatikusan lett küldve a weboldal kapcsolatfelvételi űrlapjából.</p>
</body></html>
HTML;

    sendMail($to, 'Új üzenet a kapcsolatfelvételi űrlapból', $html);
}

function notifyNewRegistration(array $data, string $programTitle): void {
    $to = getNotifyEmail();
    if (!$to) return;

    $name    = htmlspecialchars($data['name'] ?? '', ENT_QUOTES);
    $email   = htmlspecialchars($data['email'] ?? '', ENT_QUOTES);
    $phone   = htmlspecialchars($data['phone'] ?? 'nincs megadva', ENT_QUOTES);
    $message = nl2br(htmlspecialchars($data['message'] ?? '', ENT_QUOTES));
    $prog    = htmlspecialchars($programTitle, ENT_QUOTES);

    $html = <<<HTML
<!DOCTYPE html><html><body style="font-family:sans-serif;color:#222;max-width:600px;margin:0 auto;">
<h2 style="color:#3061c7;">Új program-jelentkezés</h2>
<p><strong>Program:</strong> $prog</p>
<table style="width:100%;border-collapse:collapse;">
  <tr><td style="padding:6px 0;font-weight:700;width:100px;">Név:</td><td>$name</td></tr>
  <tr><td style="padding:6px 0;font-weight:700;">E-mail:</td><td><a href="mailto:$email">$email</a></td></tr>
  <tr><td style="padding:6px 0;font-weight:700;">Telefon:</td><td>$phone</td></tr>
</table>
HTML;

    if ($data['message'] ?? '') {
        $html .= "<p style=\"margin-top:12px;padding:12px;background:#f3f4f6;border-radius:8px;\">$message</p>";
    }

    $html .= <<<HTML
<hr style="margin:24px 0;border:none;border-top:1px solid #e5e7eb;">
<p style="font-size:12px;color:#9ca3af;">Ez az e-mail automatikusan lett küldve a weboldal program-jelentkezési űrlapjából.</p>
</body></html>
HTML;

    sendMail($to, 'Új program-jelentkezés: ' . $programTitle, $html);
}
