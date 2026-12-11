<?php

/**
 * Logboeken voor de crew, met filters op speler, soort en periode.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\{Db, Pager};
use App\Game\Markup;

final readonly class LogBook
{
    public const array PERIODS = [1 => 'Laatste dag', 7 => 'Laatste 7 dagen', 30 => 'Laatste 30 dagen', 0 => 'Alles'];

    /**
     * @param string                 $sql    FROM en JOIN; de hoofdtabel heet l
     * @param string                 $select kolommen
     * @param list<string>           $names  kolommen waarin de naam van een speler staat
     * @param string                 $kindColumn kolom voor het filter op soort, of leeg
     * @param array<string, string>  $kinds
     * @param \Closure               $line   rij => [icoon, veilige HTML, kleine tekst]
     */
    private function __construct(
        public string $key,
        public string $label,
        public string $icon,
        public string $right,
        public string $intro,
        private string $sql,
        private string $select,
        private array $names,
        private string $kindColumn,
        public array $kinds,
        private \Closure $line,
        public string $search = 'Speler',
    ) {
    }

    /** @return array{list<array{icon: string, html: string, small: string, date: string}>, Pager} */
    public function page(string $name, string $kind, int $days): array
    {
        $where = ['1'];
        $params = [];
        if ($name !== '') {
            $like = addcslashes($name, '%_\\') . '%';
            $where[] = '(' . implode(' OR ', array_map(static fn (string $c): string => "{$c} LIKE ?", $this->names)) . ')';
            array_push($params, ...array_fill(0, count($this->names), $like));
        }
        if ($this->kindColumn !== '' && isset($this->kinds[$kind])) {
            $where[] = "{$this->kindColumn} = ?";
            $params[] = $kind;
        }
        if ($days > 0) {
            $where[] = 'l.created_at > NOW() - INTERVAL ? DAY';
            $params[] = $days;
        }
        $from = "{$this->sql} WHERE " . implode(' AND ', $where);
        $pager = new Pager((int) Db::value("SELECT COUNT(*) FROM {$from}", $params), 40);
        $rows = Db::all("SELECT l.created_at, {$this->select} FROM {$from} ORDER BY l.id DESC {$pager->limit()}", $params);

        return [array_map(function (array $row): array {
            [$icon, $html, $small] = ($this->line)($row);

            return ['icon' => $icon, 'html' => $html, 'small' => $small, 'date' => $row['created_at']];
        }, $rows), $pager];
    }

    public static function find(string $key): ?self
    {
        return self::all()[$key] ?? null;
    }

    /** @return array<string, self> */
    public static function all(): array
    {
        $list = [
            new self(
                'overdrachten', 'Overdrachten', 'arrow-left-right', 'logs', 'Alles wat spelers elkaar geven. Let op giften tussen spelers met hetzelfde IP-adres.',
                'transfers l LEFT JOIN users a ON a.id = l.from_id LEFT JOIN users b ON b.id = l.to_id LEFT JOIN items i ON i.id = l.item_id',
                'l.kind, l.amount, l.from_ip, l.to_ip, a.username AS a, b.username AS b, i.name AS item',
                ['a.username', 'b.username'],
                'l.kind', ['cash' => 'Geld', 'crystals' => 'Kristallen', 'item' => 'Voorwerpen', 'bank' => 'Bank', 'cyber' => 'Cyberbank'],
                static fn (array $r): array => [
                    ['cash' => 'banknote', 'crystals' => 'gem', 'item' => 'package', 'bank' => 'landmark', 'cyber' => 'server'][$r['kind']],
                    self::who($r['a']) . ' gaf ' . self::bold(match ($r['kind']) {
                        'crystals' => num($r['amount']) . ' kristallen',
                        'item' => num($r['amount']) . ' x ' . ($r['item'] ?? 'een verdwenen voorwerp'),
                        default => cash($r['amount']),
                    }) . ' aan ' . self::who($r['b']) . match ($r['kind']) {
                        'bank' => ' via de bank',
                        'cyber' => ' via de cyberbank',
                        default => '',
                    } . ($r['from_ip'] !== '' && $r['from_ip'] === $r['to_ip'] ? ' <b class="text-gold">zelfde IP</b>' : ''),
                    $r['from_ip'] === '' ? '' : "IP {$r['from_ip']} naar {$r['to_ip']}",
                ],
            ),
            new self(
                'gevechten', 'Gevechten', 'swords', 'logs', 'Wie viel wie aan, en hoe liep het af.',
                'fights l JOIN users a ON a.id = l.attacker_id LEFT JOIN users b ON b.id = l.defender_id LEFT JOIN tent_fighters t ON t.id = l.fighter_id',
                'l.outcome, l.finish, l.cash, l.xp, a.username AS a, b.username AS b, t.name AS fighter',
                ['a.username', 'b.username'],
                'l.outcome', ['won' => 'Gewonnen', 'lost' => 'Verloren', 'draw' => 'Gelijk', 'guarded' => 'Lijfwacht'],
                static fn (array $r): array => [
                    $r['fighter'] === null ? 'swords' : 'tent',
                    self::who($r['a']) . ' ' . ['won' => 'won van', 'lost' => 'verloor van', 'draw' => 'speelde gelijk tegen', 'guarded' => 'werd tegengehouden door de lijfwacht van'][$r['outcome']] . ' ' . ($r['fighter'] === null ? self::who($r['b']) : e($r['fighter']) . ' in de vechttent')
                        . ($r['cash'] > 0 ? ' en kreeg ' . self::bold(cash($r['cash'])) : ''),
                    implode(', ', array_filter([['mug' => 'bestolen', 'beat' => 'in elkaar geslagen', 'leave' => 'laten liggen'][$r['finish']] ?? '', $r['xp'] > 0 ? num($r['xp']) . ' ervaring' : ''])),
                ],
            ),
            new self(
                'huurmoorden', 'Huurmoorden', 'crosshair', 'logs', 'Wie stuurde een huurmoordenaar op wie af, ook als het anoniem was.',
                'hit_jobs l JOIN users a ON a.id = l.user_id JOIN users b ON b.id = l.target_id',
                'l.cost, l.is_anonymous, l.minutes, a.username AS a, b.username AS b',
                ['a.username', 'b.username'],
                'l.is_anonymous', ['0' => 'Met naam', '1' => 'Anoniem'],
                static fn (array $r): array => ['crosshair', self::who($r['a']) . ' betaalde ' . self::bold(cash($r['cost'])) . ' voor ' . self::who($r['b']), num($r['minutes']) . ' min ziekenhuis' . ($r['is_anonymous'] ? ', anoniem' : '')],
            ),
            new self(
                'handel', 'Handel', 'store', 'logs', 'Wat spelers kopen, verkopen en te koop zetten.',
                'item_logs l JOIN users a ON a.id = l.user_id JOIN items i ON i.id = l.item_id',
                'l.kind, l.quantity, l.amount, l.currency, a.username AS a, i.name AS item',
                ['a.username'],
                'l.kind', ['shop_buy' => 'Gekocht in een winkel', 'shop_sell' => 'Verkocht aan een winkel', 'market_add' => 'Op de marktplaats gezet', 'market_remove' => 'Van de marktplaats gehaald', 'market_buy' => 'Gekocht op de marktplaats', 'player_shop_buy' => 'Gekocht bij een speler'],
                static fn (array $r): array => [
                    'store',
                    self::who($r['a']) . ' ' . [
                        'shop_buy' => 'kocht in een winkel', 'shop_sell' => 'verkocht aan een winkel', 'market_add' => 'zette op de marktplaats', 'market_remove' => 'haalde van de marktplaats',
                        'market_buy' => 'kocht op de marktplaats', 'player_shop_buy' => 'kocht in een spelerswinkel',
                    ][$r['kind']] . ': ' . self::bold(num($r['quantity']) . ' x ' . $r['item']),
                    $r['amount'] > 0 ? ($r['currency'] === 'cash' ? cash($r['amount']) : num($r['amount']) . ' kristallen') : '',
                ],
            ),
            new self(
                'misdaden', 'Misdaden', 'skull', 'logs', 'Elke poging, gelukt of niet.',
                'crime_attempts l JOIN users a ON a.id = l.user_id JOIN crimes c ON c.id = l.crime_id',
                'l.outcome, l.cash, a.username AS a, c.name AS crime',
                ['a.username'],
                'l.outcome', ['success' => 'Gelukt', 'failed' => 'Mislukt', 'jailed' => 'Opgepakt'],
                static fn (array $r): array => ['skull', self::who($r['a']) . ' ' . ['success' => 'slaagde in', 'failed' => 'faalde bij', 'jailed' => 'werd opgepakt bij'][$r['outcome']] . ' ' . e($r['crime']), $r['cash'] > 0 ? cash($r['cash']) : ''],
            ),
            new self(
                'casino', 'Casino', 'dices', 'logs', 'Elke inzet van de laatste dertig dagen.',
                'casino_plays l JOIN users a ON a.id = l.user_id',
                'l.game, l.bet, l.payout, a.username AS a',
                ['a.username'],
                'l.game', ['gokkast' => 'Gokkast', 'roulette' => 'Roulette', 'blackjack' => 'Blackjack', 'magisch' => 'Magische kasten', 'geluksdoos' => 'Geluksdoos'],
                static fn (array $r): array => ['dices', self::who($r['a']) . ' speelde ' . e($r['game']) . ': inzet ' . cash($r['bet']) . ', kreeg ' . self::bold(cash($r['payout'])), $r['payout'] > $r['bet'] ? 'Winst ' . cash($r['payout'] - $r['bet']) : 'Verlies ' . cash($r['bet'] - $r['payout'])],
            ),
            new self(
                'aanmeldingen', 'Aanmeldingen', 'log-in', 'logs', 'Wie kwam wanneer binnen, en vanaf welk adres. Zoek ook op IP-adres.',
                'logins l JOIN users a ON a.id = l.user_id',
                'l.ip, a.username AS a',
                ['a.username', 'l.ip'],
                '', [],
                static fn (array $r): array => ['log-in', self::who($r['a']) . ' meldde zich aan', self::address($r['ip'])],
                'Speler of IP-adres',
            ),
            new self(
                'pogingen', 'Foute wachtwoorden', 'shield-alert', 'logs', 'Mislukte pogingen om in te loggen, per IP-adres. Na een week verdwijnen ze.',
                'login_attempts l',
                'l.ip',
                ['l.ip'],
                '', [],
                static fn (array $r): array => ['shield-alert', 'Fout wachtwoord', self::address($r['ip'])],
                'IP-adres',
            ),
            new self(
                'bendes', 'Bendes', 'users', 'logs', 'Wat er binnen de bendes gebeurt.',
                'gang_events l JOIN gangs g ON g.id = l.gang_id',
                'l.icon, l.message, g.name AS gang',
                ['g.name'],
                'l.kind', ['members' => 'Leden', 'vault' => 'Kas', 'armory' => 'Wapenkamer', 'crime' => 'Misdaden', 'war' => 'Oorlog', 'settings' => 'Leiding'],
                static fn (array $r): array => [$r['icon'], self::bold($r['gang']) . ': ' . e($r['message']), ''],
                'Bende',
            ),
            new self(
                'post', 'Post', 'mail', 'mail', 'Privéberichten van spelers. Lees ze alleen om een klacht na te kijken: elk bezoek staat in het logboek van de crew.',
                'messages l JOIN users a ON a.id = l.sender_id JOIN users b ON b.id = l.receiver_id',
                'l.subject, l.body, a.username AS a, b.username AS b',
                ['a.username', 'b.username'],
                '', [],
                static fn (array $r): array => ['mail', self::who($r['a']) . ' aan ' . self::who($r['b']) . ($r['subject'] === '' ? '' : ': ' . self::bold($r['subject'])) . '<span class="mt-1 block break-words text-bone/85">' . e(Markup::plain($r['body'], 600)) . '</span>', ''],
            ),
            new self(
                'crew', 'De crew', 'shield', 'crewlog', 'Alles wat de crew doet in het beheer.',
                'staff_logs l',
                'l.staff_name, l.kind, l.message, l.ip',
                ['l.staff_name', 'l.target_name'],
                'l.kind', array_map(static fn (array $k): string => $k[0], StaffLog::KINDS),
                static fn (array $r): array => [StaffLog::KINDS[$r['kind']][1] ?? 'shield', self::bold($r['staff_name']) . ' ' . e($r['message']), self::address($r['ip'])],
                'Crewlid of speler',
            ),
        ];

        return array_combine(array_map(static fn (self $l): string => $l->key, $list), $list);
    }

    private static function who(?string $name): string
    {
        return $name === null ? '<i class="text-ash">verdwenen speler</i>' : player_link($name);
    }

    private static function bold(string $text): string
    {
        return '<b class="text-white">' . e($text) . '</b>';
    }

    private static function address(string $ip): string
    {
        return $ip === '' ? '' : "IP {$ip}";
    }
}
