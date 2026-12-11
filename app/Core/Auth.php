<?php

/**
 * Sessie en de ingelogde speler.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

use App\Game\Player;

final class Auth
{
    private static ?Player $player = null;

    public static function start(): void
    {
        session_name('mafiagame');
        session_set_cookie_params([
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
        ]);
        // Een vervalste sessiecookie krijgt gewoon een nieuwe sessie.
        if (!preg_match('/^[A-Za-z0-9,-]{22,256}$/', $_COOKIE['mafiagame'] ?? '')) {
            unset($_COOKIE['mafiagame']);
        }
        session_start();
    }

    public static function player(): ?Player
    {
        $id = (int) ($_SESSION['uid'] ?? 0);
        if (self::$player === null && $id > 0) {
            // Een nieuw wachtwoord logt alle andere toestellen uit.
            self::$player = hash_equals(self::mark($id), $_SESSION['mark'] ?? '') ? Player::load($id) : null;
            if (self::$player === null) {
                unset($_SESSION['uid'], $_SESSION['mark']);
            } else {
                Db::run('UPDATE users SET last_seen_at = NOW(), last_ip = ? WHERE id = ?', [$_SERVER['REMOTE_ADDR'] ?? '', $id]);
            }
        }

        return self::$player;
    }

    public static function login(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        self::remember($id);
        self::$player = null;
        Db::run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    /** Houdt deze sessie geldig nadat de speler zijn wachtwoord veranderde. */
    public static function remember(int $id): void
    {
        $_SESSION['mark'] = self::mark($id);
    }

    private static function mark(int $id): string
    {
        return hash('sha256', (string) Db::value('SELECT password_hash FROM users WHERE id = ?', [$id]));
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$player = null;
    }
}
