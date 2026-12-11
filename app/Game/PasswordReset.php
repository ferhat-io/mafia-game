<?php

/**
 * Herstel van een vergeten wachtwoord met een eenmalige link.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\{Db, Mailer};

final class PasswordReset
{
    public static function tooMany(string $ip): bool
    {
        return (int) Db::value('SELECT COUNT(*) FROM password_resets WHERE ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE', [$ip]) >= (int) config('spelers.reset_per_ip');
    }

    /** Stuurt een link als het adres een account heeft; de aanvrager merkt het verschil niet. */
    public static function request(string $email, string $ip): void
    {
        $user = Db::row("SELECT id, username, email FROM users WHERE email = ? AND role <> 'npc'", [$email]);
        $recent = $user === null ? 0 : (int) Db::value('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$user['id']]);
        $send = $user !== null && $recent < (int) config('spelers.reset_per_player');
        $token = bin2hex(random_bytes(32));
        $link = Mailer::url('/wachtwoord-herstellen/' . $token);
        $minutes = (int) config('spelers.reset_minutes');

        // Alleen de afdruk van de sleutel staat in de databank.
        Db::run(
            'INSERT INTO password_resets (user_id, token_hash, ip, expires_at, created_at) VALUES (?, ?, ?, NOW() + INTERVAL ? MINUTE, NOW())',
            [$user['id'] ?? null, $send ? self::hash($token) : null, $ip, $minutes],
        );
        if ($send) {
            $game = (string) config('name');
            Mailer::later($user['email'], "Nieuw wachtwoord voor {$game}", implode("\n", [
                "Dag {$user['username']},",
                '',
                "Iemand vroeg een nieuw wachtwoord voor jouw account bij {$game}. Kies het hier:",
                '',
                $link,
                '',
                "De link werkt {$minutes} minuten en maar een keer.",
                'Vroeg je dit niet zelf? Dan hoef je niets te doen, je wachtwoord blijft hetzelfde.',
                '',
                $game,
            ]));
        }
    }

    /** Account bij een geldige sleutel, of null. Verbruikt niets. */
    public static function find(string $token): ?array
    {
        return self::fetch($token);
    }

    /** Zet het nieuwe wachtwoord en verbruikt alle open links van dit account. */
    public static function complete(string $token, string $password): bool
    {
        return Db::transaction(static function () use ($token, $password): bool {
            $user = self::fetch($token, lock: true);
            if ($user === null) {
                return false;
            }
            Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            Db::run('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$user['id']]);
            Player::event((int) $user['id'], 'key-round', 'Je wachtwoord is veranderd.');

            return true;
        });
    }

    private static function fetch(string $token, bool $lock = false): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }

        return Db::row(
            'SELECT u.id, u.username FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.token_hash = ? AND r.used_at IS NULL AND r.expires_at > NOW()' . ($lock ? ' FOR UPDATE' : ''),
            [self::hash($token)],
        );
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
