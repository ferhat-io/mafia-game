<?php

/**
 * Verstuurt mails, of schrijft ze lokaal naar storage/logs/mail.log.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $to = self::line($to);
        $subject = self::line($subject);

        if (config('mail_driver', 'log') === 'log') {
            $entry = '=== ' . date('Y-m-d H:i:s') . "\nAan: {$to}\nOnderwerp: {$subject}\n\n{$body}\n\n";

            return file_put_contents(ROOT . '/storage/logs/mail.log', $entry, FILE_APPEND | LOCK_EX) !== false;
        }

        $from = self::line((string) config('mail_from', ''));
        if ($from === '') {
            error_log('Mail niet verstuurd: mail_from ontbreekt in config/local.php.');

            return false;
        }

        return mail($to, mb_encode_mimeheader($subject, 'UTF-8'), str_replace("\n", "\r\n", $body), [
            'From' => mb_encode_mimeheader((string) config('name'), 'UTF-8') . " <{$from}>",
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Transfer-Encoding' => '8bit',
        ], '-f' . $from);
    }

    /** Verstuurt pas als de bezoeker zijn antwoord heeft, zodat de wachttijd niets verklapt. */
    public static function later(string $to, string $subject, string $body): void
    {
        register_shutdown_function(static function () use ($to, $subject, $body): void {
            session_write_close();
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            } elseif (function_exists('litespeed_finish_request')) {
                litespeed_finish_request();
            }
            self::send($to, $subject, $body);
        });
    }

    /** Volledig adres voor in een mail, nooit op basis van wat de bezoeker stuurt, behalve lokaal. */
    public static function url(string $path): string
    {
        $base = (string) config('site_url', '');
        if ($base === '') {
            $base = config('debug') ? 'http://' . ($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8398') : throw new \RuntimeException('site_url ontbreekt in config/local.php.');
        }

        return rtrim($base, '/') . $path;
    }

    private static function line(string $text): string
    {
        return trim((string) preg_replace('/[\r\n\0]+/', ' ', $text));
    }
}
