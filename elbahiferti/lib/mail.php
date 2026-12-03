<?php
/**
 * Emails (texte brut) : alertes au laboratoire et messages aux comptes pro. Envoyés par la
 * fonction mail() de l'hébergement ; en test (EF_MAIL_LOG), écrits dans un fichier.
 * Par discrétion, aucune donnée de santé (analyses, message du patient) n'est mise dans un email.
 */
declare(strict_types=1);

function mail_from(): string
{
    if (EF_MAIL_FROM !== '') return (string) EF_MAIL_FROM;
    $host = is_mirror() || is_local_host() || request_host() === '' ? (string) EF_PRIMARY_HOST : preg_replace('/^www\./', '', preg_replace('/:\d+$/', '', request_host()) ?? '');
    return 'no-reply@' . ($host ?: 'el-bahi.com');
}

function send_mail(string $to, string $subject, string $text): bool
{
    $to = trim($to);
    if (!valid_email($to)) return false;
    if (EF_MAIL_LOG !== '') {
        $line = json_encode(['to' => $to, 'subject' => $subject, 'text' => $text, 'at' => date('c')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return @file_put_contents((string) EF_MAIL_LOG, $line . "\n", FILE_APPEND | LOCK_EX) !== false;
    }
    if (!function_exists('mail')) return false;
    $from = mail_from();
    $headers = implode("\r\n", [
        'From: ' . mb_encode_mimeheader('ELBAHI FERTI', 'UTF-8') . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'X-Mailer: ELBAHI FERTI',
    ]);
    try {
        return @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $text, $headers, '-f' . $from);
    } catch (Throwable $e) {
        error_log('[elbahiferti] email : ' . $e->getMessage());
        return false;
    }
}

/** Alerte à l'adresse de notification du laboratoire (Réglages), si elle est renseignée. */
function notify_lab(string $subject, string $text): void
{
    $to = setting('notify_email');
    if ($to !== '') send_mail($to, 'ELBAHI FERTI — ' . $subject, $text . "\n— Site ELBAHI FERTI");
}
