<?php

/**
 * Post voor de crew: contactberichten en meldingen over spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class CrewDesk
{
    /** Bewaart een contactbericht; geeft de reden als het niet kan. */
    public static function contact(?int $playerId, string $name, string $email, string $subject, string $body, string $ip): ?string
    {
        $sent = (int) Db::value('SELECT COUNT(*) FROM contact_messages WHERE ip = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$ip]);
        $error = match (true) {
            mb_strlen($name) < 2 => 'Vul je naam in',
            filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190 => 'Dit e-mailadres klopt niet',
            mb_strlen($subject) < 3 => 'Vul een onderwerp in',
            mb_strlen($body) < 10 => 'Schrijf een bericht van minstens 10 tekens',
            $sent >= (int) config('gemeenschap.contact_per_hour') => 'Je stuurde net al een paar berichten. Probeer het over een uur opnieuw',
            default => null,
        };
        if ($error === null) {
            Db::run(
                'INSERT INTO contact_messages (user_id, name, email, subject, body, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
                [$playerId, $name, $email, $subject, $body, $ip],
            );
        }

        return $error;
    }

    /** Meldt een speler; geeft de reden als het niet kan. */
    public static function report(Player $reporter, string $name, string $body, int $postId): ?string
    {
        $reported = preg_match('/^[\w-]{1,20}$/', $name) ? Db::row("SELECT id FROM users WHERE username = ? AND role <> 'npc'", [$name]) : null;
        $sent = (int) Db::value('SELECT COUNT(*) FROM player_reports WHERE reporter_id = ? AND created_at > NOW() - INTERVAL 1 HOUR', [$reporter->id]);
        $error = match (true) {
            $reported === null => 'Deze speler bestaat niet. Kijk de naam nog eens na',
            (int) $reported['id'] === $reporter->id => 'Jezelf melden kan niet',
            mb_strlen($body) < 10 => 'Schrijf wat er gebeurd is, in minstens 10 tekens',
            $sent >= (int) config('gemeenschap.reports_per_hour') => 'Je stuurde net al een paar meldingen. Probeer het over een uur opnieuw',
            default => null,
        };
        if ($error === null) {
            $post = self::reportedPost($reporter, $postId, $name);
            Db::run(
                'INSERT INTO player_reports (reporter_id, reported_id, post_id, body, created_at) VALUES (?, ?, ?, ?, NOW())',
                [$reporter->id, $reported['id'], $post['id'] ?? null, $body],
            );
        }

        return $error;
    }

    /** Forumbericht van deze speler dat de melder mag lezen, of null. */
    public static function reportedPost(Player $reporter, int $postId, string $name): ?array
    {
        $post = $postId > 0 ? Forum::post($reporter, $postId) : null;

        return $post !== null && strcasecmp($post['author_name'], $name) === 0 ? $post : null;
    }

    /** @return list<array> Eerdere meldingen van deze speler. */
    public static function reportsBy(int $playerId): array
    {
        return Db::all('SELECT r.*, u.username FROM player_reports r LEFT JOIN users u ON u.id = r.reported_id WHERE r.reporter_id = ? ORDER BY r.id DESC LIMIT 10', [$playerId]);
    }
}
