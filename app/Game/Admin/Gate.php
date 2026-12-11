<?php

/**
 * Houdt geblokkeerde en uitgelogde spelers buiten, en onthoudt wie zich waar aanmeldt.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\{Auth, Db, Flash};

final class Gate
{
    public const string FOREVER = '9999-12-31 00:00:00';

    /** Wordt bij elke aanvraag nagekeken, voor de speler geladen is. */
    public static function check(): void
    {
        $id = (int) ($_SESSION['uid'] ?? 0);
        $user = $id === 0 ? null : Db::row('SELECT banned_until, ban_reason, logout_at, last_login_at FROM users WHERE id = ?', [$id]);
        if ($user === null) {
            return;
        }
        if (($_SESSION['gate']['session'] ?? '') !== session_id()) {
            $_SESSION['gate'] = ['session' => session_id(), 'since' => $user['last_login_at'], 'ip' => ''];
        }
        $reason = match (true) {
            $user['banned_until'] !== null && strtotime($user['banned_until']) > time() => self::banText($user['banned_until'], $user['ban_reason']),
            $user['logout_at'] !== null && $_SESSION['gate']['since'] < $user['logout_at'] => 'De crew heeft je uitgelogd. Log gerust opnieuw in.',
            default => null,
        };
        if ($reason !== null) {
            Auth::logout();
            Flash::add('bad', $reason);

            return;
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if ($_SESSION['gate']['ip'] !== $ip) {
            $_SESSION['gate']['ip'] = $ip;
            Db::run('INSERT INTO logins (user_id, ip, created_at) VALUES (?, ?, NOW())', [$id, $ip]);
        }
    }

    public static function banText(string $until, string $reason): string
    {
        return 'Je account is geblokkeerd' . ($until === self::FOREVER ? '' : ' tot ' . day($until)) . ". Reden: {$reason}" . (preg_match('/[.!?]$/', $reason) ? '' : '.') . ' Vragen? Gebruik het contactformulier.';
    }
}
