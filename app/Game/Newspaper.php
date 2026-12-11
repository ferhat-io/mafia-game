<?php

/**
 * De krant: artikels van de redactie en advertenties van spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final class Newspaper
{
    /** Foto's waaruit de redactie kan kiezen: beeld => onderschrift. */
    public const array PHOTOS = [
        'stad' => 'De stad bij nacht', 'straat' => 'Een steeg in de achterbuurt', 'cel' => 'De gevangenis', 'casino' => 'De pokertafel',
        'vliegveld' => 'Een privévliegtuig', 'vastgoed' => 'Een villa', 'ziekenhuis' => 'Het ziekenhuis', 'sportschool' => 'De sportschool',
    ];

    public static function countArticles(): int
    {
        return (int) Db::value('SELECT COUNT(*) FROM news_articles');
    }

    /** @return list<array> */
    public static function articles(string $limit): array
    {
        return Db::all("SELECT a.*, u.username AS author FROM news_articles a LEFT JOIN users u ON u.id = a.author_id ORDER BY a.created_at DESC, a.id DESC {$limit}");
    }

    public static function article(int $id): ?array
    {
        return Db::row('SELECT a.*, u.username AS author FROM news_articles a LEFT JOIN users u ON u.id = a.author_id WHERE a.id = ?', [$id]);
    }

    /** @return int|string nummer van het artikel, of de reden waarom het niet kan */
    public static function publish(int $authorId, string $title, string $body, string $image): int|string
    {
        if (mb_strlen($title) < 3 || mb_strlen($body) < 10) {
            return 'Schrijf een titel en een tekst';
        }

        return Db::insert(
            'INSERT INTO news_articles (title, body, image, author_id, created_at) VALUES (?, ?, ?, ?, NOW())',
            [$title, $body, isset(self::PHOTOS[$image]) ? $image : '', $authorId],
        );
    }

    public static function removeArticle(int $id): void
    {
        Db::run('DELETE FROM news_articles WHERE id = ?', [$id]);
    }

    /** @return list<array> Advertenties die nog lopen. */
    public static function ads(): array
    {
        return Db::all('SELECT a.*, u.username FROM newspaper_ads a JOIN users u ON u.id = a.user_id WHERE a.expires_at > NOW() ORDER BY a.id DESC LIMIT 60');
    }

    /** Waarom de speler geen advertentie kan plaatsen, of null. */
    public static function adLocked(Player $player): ?string
    {
        $price = (int) config('gemeenschap.ad_price');
        $running = (int) Db::value('SELECT COUNT(*) FROM newspaper_ads WHERE user_id = ? AND expires_at > NOW()', [$player->id]);

        return match (true) {
            $running >= (int) config('gemeenschap.ad_limit') => 'Je hebt al ' . num($running) . ' advertenties lopen',
            $player->cash < $price => 'Nog ' . cash($price - $player->cash) . ' nodig',
            default => null,
        };
    }

    /** Plaatst een advertentie (binnen Player::act); geeft de reden als het niet kan. */
    public static function placeAd(Player $player, string $title, string $body): ?string
    {
        $price = (int) config('gemeenschap.ad_price');
        $locked = self::adLocked($player);
        if ($locked !== null) {
            return $locked;
        }
        if (mb_strlen($title) < 3 || mb_strlen($body) < 5) {
            return 'Schrijf een titel en een tekst';
        }
        if (!$player->pay($price)) {
            return 'Je hebt niet genoeg geld';
        }
        Db::run(
            'INSERT INTO newspaper_ads (user_id, title, body, price, created_at, expires_at) VALUES (?, ?, ?, ?, NOW(), NOW() + INTERVAL ? DAY)',
            [$player->id, $title, $body, $price, (int) config('gemeenschap.ad_days')],
        );

        return null;
    }

    /** Haalt een advertentie weg: je eigen, of elke als je van de crew bent. */
    public static function removeAd(Player $player, int $id): bool
    {
        return $player->role->isStaff()
            ? Db::run('DELETE FROM newspaper_ads WHERE id = ?', [$id])->rowCount() === 1
            : Db::run('DELETE FROM newspaper_ads WHERE id = ? AND user_id = ?', [$id, $player->id])->rowCount() === 1;
    }

    /** @return array{loot: ?array, jailed: int, newest: ?string} Wat er de laatste dag in de stad gebeurde. */
    public static function policeReport(): array
    {
        $recent = '(SELECT * FROM crime_attempts ORDER BY id DESC LIMIT 2000) a';

        return [
            'loot' => Db::row("SELECT u.username, c.name AS crime, a.cash FROM {$recent} JOIN users u ON u.id = a.user_id JOIN crimes c ON c.id = a.crime_id WHERE a.outcome = 'success' AND a.cash > 0 AND a.created_at > NOW() - INTERVAL 1 DAY ORDER BY a.cash DESC LIMIT 1"),
            'jailed' => (int) Db::value("SELECT COUNT(*) FROM {$recent} WHERE a.outcome = 'jailed' AND a.created_at > NOW() - INTERVAL 1 DAY"),
            'newest' => Db::value("SELECT username FROM users WHERE role <> 'npc' ORDER BY id DESC LIMIT 1"),
        ];
    }
}
