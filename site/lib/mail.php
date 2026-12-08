<?php
/**
 * Emails (texte brut) : alertes des nouvelles demandes au consultant. Envoyés par la fonction mail() de
 * l'hébergement ; en test (DH_MAIL_LOG), écrits dans un fichier. Aucun email n'est envoyé au visiteur.
 */
declare(strict_types=1);

function mail_from(): string
{
    if (DH_MAIL_FROM !== '') return (string) DH_MAIL_FROM;
    return 'no-reply@' . (parse_url(DH_SITE_URL, PHP_URL_HOST) ?: 'dehini.com');
}

function send_mail(string $to, string $subject, string $text, string $replyTo = ''): bool
{
    $to = trim($to);
    if (!valid_email($to)) return false;
    $replyTo = valid_email($replyTo) ? $replyTo : '';
    if (DH_MAIL_LOG !== '') {
        $line = json_encode(['to' => $to, 'subject' => $subject, 'text' => $text, 'reply_to' => $replyTo, 'at' => date('c')], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return @file_put_contents((string) DH_MAIL_LOG, $line . "\n", FILE_APPEND | LOCK_EX) !== false;
    }
    if (!function_exists('mail')) return false;
    $from = mail_from();
    $headers = [
        'From: ' . mb_encode_mimeheader('dehini.com', 'UTF-8') . ' <' . $from . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    if ($replyTo !== '') $headers[] = 'Reply-To: ' . $replyTo;
    try {
        return @mail($to, mb_encode_mimeheader($subject, 'UTF-8'), $text, implode("\r\n", $headers), '-f' . $from);
    } catch (Throwable $e) {
        error_log('[dehini] email : ' . $e->getMessage());
        return false;
    }
}
