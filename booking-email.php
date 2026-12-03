<?php
declare(strict_types=1);

/** Build a mail-client friendly HTML version while keeping the plain text copy intact. */
function transactionalEmailHtml(string $subject, string $message): string
{
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeSubject = trim(preg_replace('/[\r\n]+/', ' ', $subject) ?? 'E-tawid update');
    $normalizedMessage = str_replace(["\r\n", "\r"], "\n", trim($message));
    $paragraphs = preg_split('/\n{2,}/', $normalizedMessage) ?: [];
    $messageHtml = '';

    foreach ($paragraphs as $index => $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '') {
            continue;
        }
        $formattedParagraph = nl2br($escape($paragraph), false);
        if ($index === 0 && preg_match('/^Good day,/i', $paragraph) === 1) {
            $messageHtml .= '<p style="margin:0 0 18px;color:#12345a;font-size:16px;font-weight:700;line-height:1.6">' . $formattedParagraph . '</p>';
        } else {
            $messageHtml .= '<p style="margin:0 0 16px;color:#3d526c;font-size:15px;line-height:1.75">' . $formattedParagraph . '</p>';
        }
    }

    return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="x-apple-disable-message-reformatting"><title>' . $escape($safeSubject) . '</title></head>'
        . '<body style="margin:0;padding:0;background-color:#edf5fc;font-family:Arial,Helvetica,sans-serif;color:#12345a">'
        . '<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent">' . $escape($safeSubject) . ' - E-tawid passenger update.</div>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="width:100%;background-color:#edf5fc"><tr><td align="center" style="padding:28px 12px">'
        . '<table role="presentation" width="620" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:620px;border-collapse:separate;border-spacing:0;background-color:#ffffff;border:1px solid #d9e8f5;border-radius:14px;overflow:hidden">'
        . '<tr><td style="height:6px;background-color:#13b9eb;font-size:0;line-height:0">&nbsp;</td></tr>'
        . '<tr><td style="padding:25px 30px;background-color:#073f83;background-image:linear-gradient(110deg,#07366f,#0878bd);color:#ffffff">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td style="font-size:24px;font-weight:800;letter-spacing:.04em;color:#ffffff">E-TAWID</td></tr><tr><td style="padding-top:5px;color:#d5edff;font-size:11px;font-weight:700;letter-spacing:.12em">BATANGAS | PHILIPPINES</td></tr></table>'
        . '</td></tr>'
        . '<tr><td style="padding:30px 30px 20px"><div style="margin:0 0 22px;color:#0873bd;font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase">PASSENGER NOTICE</div>'
        . '<h1 style="margin:0 0 22px;color:#0b3266;font-size:25px;line-height:1.25;letter-spacing:-.02em">' . $escape($safeSubject) . '</h1>'
        . $messageHtml
        . '</td></tr>'
        . '<tr><td style="padding:18px 30px;border-top:1px solid #e2edf7;background-color:#f6faff;color:#637993;font-size:12px;line-height:1.6">E-tawid - Anilao and Tingloy ferry service<br>Please keep this email for your booking records.</td></tr>'
        . '</table><div style="padding:14px 8px 0;color:#8193a8;font-size:11px;line-height:1.5;text-align:center">This message was sent to the email address saved with your E-tawid booking.</div>'
        . '</td></tr></table></body></html>';
}

/** Resolve the sender from app settings, PHP settings, or the configured XAMPP Sendmail identity. */
function transactionalMailFromAddress(): string
{
    $candidates = [
        getenv('BOOKING_MAIL_FROM'),
        $_SERVER['BOOKING_MAIL_FROM'] ?? null,
        ini_get('sendmail_from'),
    ];
    foreach ($candidates as $candidate) {
        if (is_string($candidate) && filter_var(trim($candidate), FILTER_VALIDATE_EMAIL) !== false) {
            return trim($candidate);
        }
    }

    if (PHP_OS_FAMILY === 'Windows') {
        $sendmailPath = (string) ini_get('sendmail_path');
        $pathMatched = preg_match('/"([^"]*sendmail\.exe)"/i', $sendmailPath, $pathMatch);
        if ($pathMatched !== 1) {
            $pathMatched = preg_match('/^\\s*(.*?)sendmail\.exe(?:\\s|$)/i', $sendmailPath, $pathMatch);
            if ($pathMatched === 1) {
                $pathMatch[1] .= 'sendmail.exe';
            }
        }
        if ($pathMatched === 1) {
            $sendmailExe = trim($pathMatch[1]);
            $sendmailIni = dirname(dirname($sendmailExe)) . DIRECTORY_SEPARATOR . 'sendmail' . DIRECTORY_SEPARATOR . 'sendmail.ini';
            if (is_file($sendmailIni)) {
                foreach (file($sendmailIni, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    if (preg_match("~^\\s*force_sender\\s*=\\s*(?:\"([^\"]*)\"|'([^']*)'|([^;#\\s]+))~i", $line, $senderMatch) !== 1) {
                        continue;
                    }
                    $sender = trim(($senderMatch[1] ?? '') !== '' ? $senderMatch[1] : (($senderMatch[2] ?? '') !== '' ? $senderMatch[2] : ($senderMatch[3] ?? '')));
                    if (filter_var($sender, FILTER_VALIDATE_EMAIL) !== false) {
                        return $sender;
                    }
                }
            }
        }
    }

    return '';
}

function sendTransactionalEmail(string $recipient, string $subject, string $message): array
{
    $recipient = trim($recipient);
    if ($recipient === '' || filter_var($recipient, FILTER_VALIDATE_EMAIL) === false) {
        return [
            'sent' => false,
            'message' => 'No valid email address is saved for this booking, so no email was sent.',
        ];
    }

    $fromAddress = transactionalMailFromAddress();
    if ($fromAddress === '') {
        return [
            'sent' => false,
            'message' => 'Email was not sent because the sender address is not configured in the server.',
        ];
    }

    if (!function_exists('mail')) {
        return [
            'sent' => false,
            'message' => 'Email was not sent because PHP mail() is unavailable.',
        ];
    }

    $safeSubject = trim(preg_replace('/[\r\n]+/', ' ', $subject) ?? 'E-tawid passenger update');
    $encodedSubject = function_exists('mb_encode_mimeheader')
        ? mb_encode_mimeheader($safeSubject, 'UTF-8', 'B', "\r\n")
        : $safeSubject;
    $boundary = '=_E_tawid_' . bin2hex(random_bytes(18));
    $plainText = str_replace(["\r\n", "\r"], "\n", $message);
    $plainText = str_replace("\n", "\r\n", $plainText);
    $html = transactionalEmailHtml($safeSubject, $message);
    $body = '--' . $boundary . "\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $plainText . "\r\n"
        . '--' . $boundary . "\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . "Content-Transfer-Encoding: 8bit\r\n\r\n"
        . $html . "\r\n"
        . '--' . $boundary . "--\r\n";

    $headers = [
        'From: E-tawid Port Staff <' . trim($fromAddress) . '>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        'X-Mailer: PHP/' . PHP_VERSION,
    ];

    try {
        $accepted = mail($recipient, $encodedSubject, $body, implode("\r\n", $headers));
    } catch (Throwable $exception) {
        error_log('E-tawid booking email failed: ' . $exception->getMessage());
        return [
            'sent' => false,
            'message' => 'Email could not be submitted to the mail server.',
        ];
    }

    if (!$accepted) {
        error_log('E-tawid booking email was rejected by the local mail transport.');
        return [
            'sent' => false,
            'message' => 'The local mail transport rejected the email.',
        ];
    }

    return [
        'sent' => true,
        'message' => 'The message was handed to the configured mail server for delivery to ' . $recipient . '. Please check that email account, including its spam folder. The mail server does not confirm inbox delivery.',
    ];
}

function sendBookingAcceptedEmail(string $recipient, string $passengerName): array
{
    $safeName = trim(preg_replace('/[\r\n]+/', ' ', $passengerName) ?? '');
    $message = sprintf(
        "Good day, %s,\n\nWe would like to inform you that your booking has been accepted by our staff. Please do not forget your ticket upon arriving at the port. Thank you.\n\nE-tawid Port Staff",
        $safeName !== '' ? $safeName : 'Passenger'
    );

    return sendTransactionalEmail($recipient, 'Your E-tawid booking has been accepted', $message);
}

function sendBoardingThanksEmail(string $recipient, string $passengerName): array
{
    $safeName = trim(preg_replace('/[\r\n]+/', ' ', $passengerName) ?? '');
    $greeting = $safeName !== '' ? 'Good day, ' . $safeName . ".\n\n" : '';

    return sendTransactionalEmail(
        $recipient,
        'Thank you for choosing E-tawid',
        $greeting . 'Thank you for choosing E-tawid. Have a wonderful trip.'
    );
}

function sendPortTurnoverEmail(
    string $recipient,
    string $passengerName,
    string $newOrigin,
    DateTimeImmutable $changedAt
): array {
    $safeName = trim(preg_replace('/[\r\n]+/', ' ', $passengerName) ?? '');
    $greeting = $safeName !== '' ? 'Good day, ' . $safeName . ',' : 'Good day, dear passenger,';
    $message = sprintf(
        "%s\n\nWe would like to inform you that as of %s, the origin port for the Anilao-Tingloy route has changed to %s. If you have already booked, please download your ticket again to see the updated port information. Thank you for your understanding.\n\nE-tawid",
        $greeting,
        $changedAt->format('F j, Y \\a\\t g:i A'),
        $newOrigin
    );

    return sendTransactionalEmail($recipient, 'Important: E-tawid origin port changed', $message);
}

function sendServiceDisruptionEmail(
    string $recipient,
    string $passengerName,
    string $bookingCode,
    string $travelDate,
    string $reason,
    string $routeName,
    string $departureTime,
    string $vesselName,
    ?string $returnDetails = null
): array {
    $clean = static fn(string $value): string => trim(preg_replace('/[\r\n]+/', ' ', $value) ?? '');
    $safeName = $clean($passengerName);
    $safeCode = $clean($bookingCode);
    $safeReason = $clean($reason);
    $safeRoute = $clean($routeName);
    $safeDeparture = $clean($departureTime);
    $safeVessel = $clean($vesselName);
    $details = sprintf(
        "Booking reference: %s\nAffected trip: %s on %s at %s (%s)",
        $safeCode,
        $safeRoute,
        $travelDate,
        $safeDeparture,
        $safeVessel
    );
    if ($returnDetails !== null && trim($returnDetails) !== '') {
        $details .= "\nReturn trip: " . $clean($returnDetails);
    }
    $message = sprintf(
        "Good day, %s,\n\nWe are sorry to inform you that your E-tawid booking has been cancelled because sailings on %s have been postponed.\n\nReason: %s\n\n%s\n\nThis booking was not automatically moved to another date. Please contact E-tawid or port staff for help arranging a new trip. We apologize for the disruption.\n\nE-tawid Port Staff",
        $safeName !== '' ? $safeName : 'Passenger',
        $travelDate,
        $safeReason,
        $details
    );

    return sendTransactionalEmail(
        $recipient,
        'Important: E-tawid sailing postponed - booking cancelled',
        $message
    );
}
