<?php

/**
 * Alle spelinhoud die de crew kan beheren, met per tabel een beschrijving van de velden.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;
use App\Game\Gains;

final class Catalog
{
    private const int MILLION = 1_000_000;
    private const int MUCH = 1_000_000_000_000;

    /** Eigenschappen die een voorwerp kan veranderen. */
    public const array STATS = [
        'energy' => 'Energie', 'brave' => 'Lef', 'will' => 'Wil', 'health' => 'Leven', 'cash' => 'Geld', 'crystals' => 'Kristallen',
        'strength' => 'Kracht', 'agility' => 'Snelheid', 'guardSkill' => 'Verdediging', 'labour' => 'Werkkracht', 'iq' => 'IQ', 'robSkill' => 'Roofkunst',
    ];

    /** Zoveel keer kan een voorwerp iets veranderen. */
    public const int EFFECTS = 4;

    /** @return array<string, list<Sheet>> groep => soorten */
    public static function groups(): array
    {
        return [
            'Voorwerpen' => [self::items(), self::itemTypes(), self::shops()],
            'Misdaden' => [self::crimes(), self::crimeGroups(), self::gangCrimes()],
            'Vechten' => [self::fighters(), self::ladders()],
            'De stad' => [self::cities(), self::houses(), self::courses(), self::boards()],
            'Werk' => [self::jobs(), self::jobRanks(), self::companyTypes(), self::companyRanks()],
        ];
    }

    public static function find(string $key): ?Sheet
    {
        return array_find(array_merge(...array_values(self::groups())), static fn (Sheet $s): bool => $s->key === $key);
    }

    private static function items(): Sheet
    {
        return new Sheet('voorwerpen', 'Voorwerpen', 'het voorwerp', 'package', 'Wapens, eten en spullen. Wat een voorwerp doet, kies je onderaan het formulier.', 'items', [
            self::name(),
            new Field('type_id', 'Soort', 'choice', options: self::list('item_types')),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            new Field('buy_price', 'Prijs in de winkel', 'money', 0, self::MUCH, default: 0),
            new Field('sell_price', 'Wat een winkel ervoor geeft', 'money', 0, self::MUCH, 'Nul betekent dat geen winkel het koopt', default: 0),
            new Field('is_buyable', 'Te koop in winkels', 'check', default: 1),
            new Field('weapon_power', 'Aanval', 'int', 0, self::MILLION, 'Meer dan nul maakt het een wapen', default: 0),
            new Field('armor_power', 'Pantser', 'int', 0, self::MILLION, 'Meer dan nul maakt het een pantser', default: 0),
        ],
            line: static fn (array $r): string => implode(', ', array_filter([
                $r['buy_price'] > 0 ? cash($r['buy_price']) : 'Geen prijs',
                $r['weapon_power'] > 0 ? num($r['weapon_power']) . ' aanval' : '',
                $r['armor_power'] > 0 ? num($r['armor_power']) . ' pantser' : '',
                $r['is_buyable'] ? '' : 'niet in winkels',
            ])),
            order: 'y.id, GREATEST(t.buy_price, t.sell_price), t.name',
            extra: ', y.name AS head, y.icon',
            join: 'JOIN item_types y ON y.id = t.type_id',
            panel: 'inhoud-werking',
            ties: static fn (array $r): array => [
                self::some('SELECT COUNT(*) FROM (SELECT user_id FROM inventory WHERE item_id = :i UNION SELECT user_id FROM players WHERE :i2 IN (weapon_id, second_weapon_id, armor_id)) x', ['i' => $r['id'], 'i2' => $r['id']], 'speler heeft het', 'spelers hebben het'),
                self::some('SELECT (SELECT COUNT(*) FROM market_listings WHERE item_id = :i) + (SELECT COUNT(*) FROM player_shop_items WHERE item_id = :i2)', ['i' => $r['id'], 'i2' => $r['id']], 'speler biedt het te koop aan', 'spelers bieden het te koop aan'),
                self::some('SELECT COUNT(*) FROM (SELECT gang_id FROM gang_items WHERE item_id = :i UNION SELECT gang_id FROM gang_loans WHERE item_id = :i2) x', ['i' => $r['id'], 'i2' => $r['id']], 'bende heeft het in de wapenkamer', 'bendes hebben het in de wapenkamer'),
                self::some('SELECT COUNT(*) FROM shop_items WHERE item_id = ?', [$r['id']], 'winkel verkoopt het', 'winkels verkopen het'),
                self::some('SELECT COUNT(*) FROM crimes WHERE loot_item_id = ?', [$r['id']], 'misdaad heeft het als buit', 'misdaden hebben het als buit'),
                self::fixedName($r['name']),
            ],
            lost: static fn (array $r): ?string => self::some('SELECT COUNT(*) FROM item_logs WHERE item_id = ?', [$r['id']], 'regel in het handelslogboek verdwijnt', 'regels in het handelslogboek verdwijnen'),
            check: static function (array $v, ?array $old): void {
                if ($v['is_buyable'] && $v['sell_price'] > $v['buy_price']) {
                    throw new Refusal('Een winkel geeft meer dan hij vraagt: zo verdient iedereen gratis geld. Maak de verkoopprijs lager.');
                }
                $fixed = $old === null || $old['name'] === $v['name'] ? null : self::fixedName($old['name']);
                if ($fixed !== null) {
                    throw new Refusal("De naam {$old['name']} kan je niet veranderen. {$fixed}");
                }
            },
            saved: static function (int $id, array $values, ?array $old, array $input): ?string {
                $effects = static fn (): array => Db::all('SELECT stat, amount, unit FROM item_effects WHERE item_id = ? ORDER BY id', [$id]);
                $before = $effects();
                Db::run('UPDATE crimes SET loot = ? WHERE loot_item_id = ?', [$values['name'], $id]);
                Db::run('DELETE FROM item_effects WHERE item_id = ?', [$id]);
                $amount = new Field('amount', 'Hoeveel een voorwerp verandert', 'int', -self::MILLION, 100 * self::MILLION);
                for ($i = 0; $i < self::EFFECTS; $i++) {
                    $stat = $input["effect_{$i}_stat"] ?? '';
                    if (!is_string($stat) || !isset(self::STATS[$stat])) {
                        continue;
                    }
                    $value = $amount->read((string) ($input["effect_{$i}_amount"] ?? ''));
                    if ($value !== 0) {
                        Db::run('INSERT INTO item_effects (item_id, stat, amount, unit) VALUES (?, ?, ?, ?)', [$id, $stat, $value, ($input["effect_{$i}_unit"] ?? '') === 'percent' ? 'percent' : 'fixed']);
                    }
                }

                return $effects() === $before ? null : 'werking aangepast';
            },
        );
    }

    private static function itemTypes(): Sheet
    {
        return new Sheet('soorten', 'Soorten voorwerpen', 'de soort', 'tag', 'De groepen waarin voorwerpen staan, zoals eten en vuurwapens.', 'item_types', [
            self::name(),
            self::icon(),
        ],
            line: static fn (array $r): string => self::amount($r['total'], 'voorwerp', 'voorwerpen'),
            order: 't.id',
            extra: ', (SELECT COUNT(*) FROM items i WHERE i.type_id = t.id) AS total',
            ties: static fn (array $r): array => [self::some('SELECT COUNT(*) FROM items WHERE type_id = ?', [$r['id']], 'voorwerp hoort bij deze soort', 'voorwerpen horen bij deze soort')],
        );
    }

    private static function shops(): Sheet
    {
        return new Sheet('winkels', 'Winkels', 'de winkel', 'store', 'Per stad. Vink aan wat een winkel verkoopt.', 'shops', [
            self::name(),
            new Field('city_id', 'Stad', 'choice', options: self::list('cities')),
            new Field('description', 'Omschrijving', 'long', 0, 255),
            self::sort(),
            self::icon('store'),
        ],
            line: static fn (array $r): string => self::amount($r['total'], 'voorwerp te koop', 'voorwerpen te koop'),
            order: 'c.min_level, c.id, t.sort_order, t.id',
            extra: ', c.name AS head, (SELECT COUNT(*) FROM shop_items s WHERE s.shop_id = t.id) AS total',
            join: 'JOIN cities c ON c.id = t.city_id',
            unique: false,
            panel: 'inhoud-aanbod',
            lost: static fn (array $r): ?string => self::some('SELECT COUNT(*) FROM shop_items WHERE shop_id = ?', [$r['id']], 'voorwerp wordt hier niet meer verkocht', 'voorwerpen worden hier niet meer verkocht'),
            saved: static function (int $id, array $values, ?array $old, array $input): ?string {
                $stock = static fn (): array => Db::all('SELECT item_id FROM shop_items WHERE shop_id = ? ORDER BY item_id', [$id]);
                $before = $stock();
                Db::run('DELETE FROM shop_items WHERE shop_id = ?', [$id]);
                foreach (array_column(Db::all('SELECT id FROM items'), 'id') as $itemId) {
                    if (($input["stock_{$itemId}"] ?? '') === '1') {
                        Db::run('INSERT INTO shop_items (shop_id, item_id) VALUES (?, ?)', [$id, $itemId]);
                    }
                }

                return $stock() === $before ? null : 'aanbod aangepast';
            },
        );
    }

    private static function crimeGroups(): Sheet
    {
        return new Sheet('misdaadgroepen', 'Misdaadgroepen', 'de misdaadgroep', 'layers', 'De groepen waarin misdaden staan, van klein naar groot.', 'crime_groups', [
            self::name(),
            self::sort(),
            self::icon('skull'),
        ],
            line: static fn (array $r): string => self::amount($r['total'], 'misdaad', 'misdaden'),
            order: 't.sort_order, t.id',
            extra: ', (SELECT COUNT(*) FROM crimes c WHERE c.group_id = t.id) AS total',
            unique: false,
            ties: static fn (array $r): array => [self::some('SELECT COUNT(*) FROM crimes WHERE group_id = ?', [$r['id']], 'misdaad staat in deze groep', 'misdaden staan in deze groep')],
        );
    }

    private static function crimes(): Sheet
    {
        return new Sheet('misdaden', 'Misdaden', 'de misdaad', 'skull', 'Wat een misdaad kost en opbrengt, en hoe groot de kans is dat ze lukt.', 'crimes', [
            self::name(),
            new Field('group_id', 'Groep', 'choice', options: self::list('crime_groups', 'sort_order, id')),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            new Field('will_factor', 'Wilsfactor', 'decimal', 0, 10, 'Kans in procent per punt wil. Bij 0,8 geeft 100 wil 80%.', default: 0.5),
            new Field('level_divisor', 'Leveldeler', 'decimal', 0.1, 1000, 'Level gedeeld door dit getal komt er nog bij. Hoe hoger, hoe minder een level helpt.', default: 4),
            new Field('brave_cost', 'Lef', 'int', 1, 100_000, 'Bepaalt ook vanaf welk level het kan', default: 1),
            new Field('cash_reward', 'Buit in geld', 'money', 0, self::MUCH, 'Een achtste hiervan is ook de ervaring', default: 0),
            new Field('loot_item_id', 'Buit als voorwerp', 'choice', optional: true, options: self::itemsByType(...)),
            new Field('crime_xp', 'Misdaadervaring', 'int', 0, self::MILLION, 'Helpt om anderen uit de cel te bevrijden', default: 10),
            new Field('jail_minutes', 'Minuten cel', 'int', 1, 10080, default: 10),
            new Field('success_text', 'Tekst als het lukt', 'long', 3, 255),
            new Field('fail_text', 'Tekst als het mislukt', 'long', 3, 255),
            new Field('jail_text', 'Tekst als je opgepakt wordt', 'long', 3, 255),
        ],
            line: static fn (array $r): string => num($r['brave_cost']) . ' lef, buit ' . ($r['loot'] ?? cash($r['cash_reward'])) . ', ' . num($r['jail_minutes']) . ' min cel',
            order: 'g.sort_order, g.id, t.brave_cost, t.id',
            extra: ', g.name AS head',
            join: 'JOIN crime_groups g ON g.id = t.group_id',
            unique: false,
            panel: 'inhoud-kans',
            lost: static fn (array $r): ?string => self::some('SELECT COUNT(*) FROM crime_attempts WHERE crime_id = ?', [$r['id']], 'poging verdwijnt uit de statistieken van spelers', 'pogingen verdwijnen uit de statistieken van spelers'),
            wipe: static fn (int $id): mixed => Db::run('DELETE FROM crime_attempts WHERE crime_id = ?', [$id]),
            saved: static fn (int $id): mixed => Db::run('UPDATE crimes c LEFT JOIN items i ON i.id = c.loot_item_id SET c.loot = i.name WHERE c.id = ?', [$id]),
        );
    }

    private static function gangCrimes(): Sheet
    {
        return new Sheet('bendemisdaden', 'Bendemisdaden', 'de bendemisdaad', 'users', 'Grote klussen die een bende samen doet. De buit gaat naar de kas.', 'gang_crimes', [
            self::name(),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            new Field('members_needed', 'Leden nodig', 'int', 1, 1000, default: 2),
            new Field('success_chance', 'Slaagkans', 'chance', 1, 100, default: 50),
            new Field('cash_min', 'Buit, minstens', 'money', 0, self::MUCH),
            new Field('cash_max', 'Buit, hoogstens', 'money', 0, self::MUCH),
            self::icon('users'),
            new Field('start_text', 'Tekst bij het begin', 'long', 3, 500),
            new Field('success_text', 'Tekst als het lukt', 'long', 3, 500),
            new Field('fail_text', 'Tekst als het mislukt', 'long', 3, 500),
        ],
            line: static fn (array $r): string => "{$r['members_needed']} leden, {$r['success_chance']}% kans, " . cash($r['cash_min']) . ' tot ' . cash($r['cash_max']),
            order: 't.members_needed, t.id',
            unique: false,
            ties: static fn (array $r): array => [self::some("SELECT COUNT(*) FROM gang_jobs WHERE crime_id = ? AND outcome = 'busy'", [$r['id']], 'bende bereidt ze nu voor', 'bendes bereiden ze nu voor')],
            lost: static fn (array $r): ?string => self::some('SELECT COUNT(*) FROM gang_jobs WHERE crime_id = ?', [$r['id']], 'verslag van een bende verdwijnt', 'verslagen van bendes verdwijnen'),
            check: static fn (array $v): mixed => $v['cash_min'] <= $v['cash_max'] ?: throw new Refusal('De kleinste buit is groter dan de grootste.'),
        );
    }

    private static function fighters(): Sheet
    {
        return new Sheet('vechttent', 'Vechttent', 'de tegenstander', 'tent', 'Tegenstanders in de vechttent. Elke speler kan ze een keer verslaan voor de prijs.', 'tent_fighters', [
            self::name(),
            new Field('level', 'Level', 'int', 1, 1000, 'Bepaalt de volgorde en de ervaring', default: 1),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            new Field('reward', 'Prijzengeld', 'money', 0, self::MUCH, default: 1000),
            new Field('health', 'Leven', 'int', 1, 100 * self::MILLION, default: 100),
            new Field('strength', 'Kracht', 'int', 1, 1000 * self::MILLION, default: 10),
            new Field('agility', 'Snelheid', 'int', 1, 1000 * self::MILLION, default: 10),
            new Field('guard_skill', 'Verdediging', 'int', 1, 1000 * self::MILLION, default: 10),
            new Field('weapon_name', 'Wapen', 'text', 2, 60),
            new Field('weapon_power', 'Aanval van het wapen', 'int', 0, self::MILLION, default: 0),
            new Field('armor_power', 'Pantser', 'int', 0, self::MILLION, default: 0),
        ],
            line: static fn (array $r): string => "Level {$r['level']}, " . num($r['health']) . ' leven, prijs ' . cash($r['reward']),
            order: 't.level, t.id',
            lost: static fn (array $r): ?string => self::some('SELECT (SELECT COUNT(*) FROM fights WHERE fighter_id = :i) + (SELECT COUNT(*) FROM tent_wins WHERE fighter_id = :i2)', ['i' => $r['id'], 'i2' => $r['id']], 'gevecht of overwinning verdwijnt', 'gevechten en overwinningen verdwijnen'),
        );
    }

    private static function ladders(): Sheet
    {
        return new Sheet('ladders', 'Vechtladders', 'de ladder', 'chart-no-axes-column-increasing', 'Elke week een prijs voor de beste vechters van een ladder. De tweede krijgt de helft, de derde een derde.', 'ladders', [
            self::name(40),
            new Field('min_level', 'Vanaf level', 'int', 1, 10000, default: 1),
            new Field('max_level', 'Tot en met level', 'int', 1, 10000, 'Leeg is geen bovengrens', optional: true),
            new Field('prize_cash', 'Prijs in geld', 'money', 0, self::MUCH, default: 10000),
            new Field('prize_crystals', 'Prijs in kristallen', 'int', 0, self::MILLION, default: 10),
        ],
            line: static fn (array $r): string => "Level {$r['min_level']}" . ($r['max_level'] === null ? ' en hoger' : " tot {$r['max_level']}") . ', prijs ' . cash($r['prize_cash']) . ' en ' . num($r['prize_crystals']) . ' kristallen',
            order: 't.min_level, t.id',
            ties: static fn (array $r): array => [self::some('SELECT COUNT(*) FROM ladder_members WHERE ladder_id = ?', [$r['id']], 'speler doet deze week mee', 'spelers doen deze week mee')],
            lost: static fn (array $r): ?string => self::some('SELECT COUNT(*) FROM ladder_results WHERE ladder_id = ?', [$r['id']], 'uitslag van vroeger verdwijnt', 'uitslagen van vroeger verdwijnen'),
            check: static fn (array $v): mixed => $v['max_level'] === null || $v['max_level'] >= $v['min_level'] ?: throw new Refusal('Het hoogste level is lager dan het laagste.'),
        );
    }

    private static function cities(): Sheet
    {
        return new Sheet('steden', 'Steden', 'de stad', 'map', 'Waar spelers heen kunnen reizen.', 'cities', [
            self::name(),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            new Field('min_level', 'Vanaf level', 'int', 1, 10000, default: 1),
            new Field('travel_minutes', 'Reistijd in minuten', 'int', 0, 1440, 'Met het vliegtuig', default: 5),
        ],
            line: static fn (array $r): string => "Level {$r['min_level']}, {$r['travel_minutes']} min reizen, " . self::amount($r['people'], 'speler', 'spelers') . ', ' . self::amount($r['stores'], 'winkel', 'winkels'),
            order: 't.min_level, t.id',
            extra: ', (SELECT COUNT(*) FROM players p WHERE p.city_id = t.id) AS people, (SELECT COUNT(*) FROM shops s WHERE s.city_id = t.id) AS stores',
            ties: static fn (array $r): array => [
                (int) $r['id'] === 1 ? 'Hier begint elke nieuwe speler.' : null,
                self::some('SELECT COUNT(*) FROM players WHERE city_id = ?', [$r['id']], 'speler is daar nu', 'spelers zijn daar nu'),
                self::some('SELECT COUNT(*) FROM shops WHERE city_id = ?', [$r['id']], 'winkel staat daar nog', 'winkels staan daar nog'),
            ],
            check: static fn (array $v, ?array $old): mixed => (int) ($old['id'] ?? 0) !== 1 || $v['min_level'] <= 1 ?: throw new Refusal('Hier begint elke nieuwe speler: het laagste level moet 1 blijven.'),
        );
    }

    private static function houses(): Sheet
    {
        return new Sheet('huizen', 'Huizen', 'het huis', 'house', 'Een beter huis geeft meer wil, en dus meer kans bij misdaden en meer winst in de sportschool.', 'houses', [
            self::name(),
            new Field('price', 'Prijs', 'money', 0, 1000 * self::MUCH),
            new Field('will_max', 'Hoogste wil', 'int', 100, 1_000_000, 'Bewoners krijgen dit meteen', default: 200),
        ],
            line: static fn (array $r): string => cash($r['price']) . ', ' . num($r['will_max']) . ' wil, ' . self::amount($r['people'], 'bewoner', 'bewoners'),
            order: 't.will_max, t.id',
            extra: ', (SELECT COUNT(*) FROM players p WHERE p.house_id = t.id) AS people',
            ties: static fn (array $r): array => [
                (int) $r['id'] === 1 ? 'Hier begint elke nieuwe speler.' : null,
                self::some('SELECT COUNT(*) FROM players WHERE house_id = ?', [$r['id']], 'speler woont er', 'spelers wonen er'),
            ],
            check: static function (array $v, ?array $old): void {
                $isFirst = (int) ($old['id'] ?? 0) === 1;
                $limit = (int) Db::value($isFirst ? 'SELECT COALESCE(MIN(will_max), 1000000) FROM houses WHERE id <> 1' : 'SELECT will_max FROM houses WHERE id = 1');
                if ($isFirst ? $v['will_max'] >= $limit : $v['will_max'] <= $limit) {
                    throw new Refusal('Het huis waar nieuwe spelers beginnen, moet de laagste wil hebben: ' . ($isFirst ? 'minder' : 'meer') . ' dan ' . num($limit) . '.');
                }
            },
            saved: static function (int $id, array $values, ?array $old): void {
                if ($old !== null && (int) $old['will_max'] !== $values['will_max']) {
                    Db::run('UPDATE players SET will = LEAST(will, ?), will_max = ? WHERE house_id = ?', [$values['will_max'], $values['will_max'], $id]);
                }
            },
        );
    }

    private static function courses(): Sheet
    {
        $gain = static fn (string $name, string $label): Field => new Field($name, $label, 'int', 0, self::MILLION, default: 0);

        return new Sheet('opleidingen', 'Opleidingen', 'de opleiding', 'graduation-cap', 'Wat spelers op school kunnen leren, en wat ze er sterker van worden.', 'courses', [
            self::name(),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            new Field('price', 'Prijs', 'money', 0, self::MUCH, default: 1000),
            new Field('days', 'Dagen', 'int', 1, 365, default: 1),
            $gain('strength', 'Kracht erbij'), $gain('agility', 'Snelheid erbij'), $gain('guard_skill', 'Verdediging erbij'),
            $gain('labour', 'Werkkracht erbij'), $gain('iq', 'IQ erbij'), $gain('rob_skill', 'Roofkunst erbij'),
            self::icon('graduation-cap'),
        ],
            line: static fn (array $r): string => cash($r['price']) . ', ' . self::amount($r['days'], 'dag', 'dagen') . ', ' . (Gains::text(['strength' => (int) $r['strength'], 'agility' => (int) $r['agility'], 'guardSkill' => (int) $r['guard_skill'], 'labour' => (int) $r['labour'], 'iq' => (int) $r['iq'], 'robSkill' => (int) $r['rob_skill']]) ?: 'geen winst'),
            order: 't.price, t.id',
            ties: static fn (array $r): array => [
                self::some('SELECT COUNT(*) FROM players WHERE course_id = ?', [$r['id']], 'speler volgt ze nu', 'spelers volgen ze nu'),
                self::some('SELECT COUNT(*) FROM course_completions WHERE course_id = ?', [$r['id']], 'speler heeft dit diploma', 'spelers hebben dit diploma'),
            ],
            check: static fn (array $v): mixed => $v['strength'] + $v['agility'] + $v['guard_skill'] + $v['labour'] + $v['iq'] + $v['rob_skill'] > 0 ?: throw new Refusal('Een opleiding moet iets opbrengen. Vul minstens een winst in.'),
        );
    }

    private static function jobs(): Sheet
    {
        return new Sheet('banen', 'Banen', 'de baan', 'briefcase', 'Een baan staat pas in het spel als ze minstens een rang heeft.', 'jobs', [
            self::name(),
            new Field('boss', 'Baas', 'text', 2, 60, 'Zoals "dokter Radcliffe"'),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            self::sort(),
            self::icon('briefcase'),
        ],
            line: static fn (array $r): string => (int) $r['total'] === 0 ? 'Nog geen rangen, niet zichtbaar in het spel' : self::amount($r['total'], 'rang', 'rangen'),
            order: 't.sort_order, t.id',
            extra: ', (SELECT COUNT(*) FROM job_ranks j WHERE j.job_id = t.id) AS total',
            ties: static fn (array $r): array => [self::some('SELECT COUNT(*) FROM players p JOIN job_ranks j ON j.id = p.job_rank_id WHERE j.job_id = ?', [$r['id']], 'speler werkt hier', 'spelers werken hier')],
            lost: static fn (array $r): ?string => self::some('SELECT COUNT(*) FROM job_ranks WHERE job_id = ?', [$r['id']], 'rang verdwijnt mee', 'rangen verdwijnen mee'),
        );
    }

    private static function jobRanks(): Sheet
    {
        $number = static fn (string $name, string $label, int $default): Field => new Field($name, $label, 'int', 0, 1000 * self::MILLION, default: $default);

        return new Sheet('baanrangen', 'Rangen van banen', 'de rang', 'medal', 'De stappen binnen een baan, van laag naar hoog loon.', 'job_ranks', [
            self::name(),
            new Field('job_id', 'Baan', 'choice', once: true, options: self::list('jobs', 'sort_order, id')),
            new Field('wage', 'Loon per dag', 'money', 1, 1000 * self::MILLION, default: 100),
            $number('strength_min', 'Kracht nodig', 10), $number('labour_min', 'Werkkracht nodig', 10), $number('iq_min', 'IQ nodig', 10),
            $number('strength_gain', 'Kracht erbij per dag', 0), $number('labour_gain', 'Werkkracht erbij per dag', 5), $number('iq_gain', 'IQ erbij per dag', 0),
        ],
            line: static fn (array $r): string => cash($r['wage']) . ' per dag, vraagt ' . num($r['strength_min']) . ' kracht, ' . num($r['labour_min']) . ' werkkracht en ' . num($r['iq_min']) . ' IQ',
            order: 'j.sort_order, j.id, t.wage',
            extra: ', j.name AS head',
            join: 'JOIN jobs j ON j.id = t.job_id',
            unique: false,
            ties: static fn (array $r): array => [self::some('SELECT COUNT(*) FROM players WHERE job_rank_id = ?', [$r['id']], 'speler heeft deze rang', 'spelers hebben deze rang')],
            check: static fn (array $v): mixed => $v['strength_gain'] + $v['labour_gain'] + $v['iq_gain'] > 0 ?: throw new Refusal('Wie werkt, leert bij. Vul minstens een winst per dag in.'),
        );
    }

    private static function companyTypes(): Sheet
    {
        return new Sheet('bedrijfssoorten', 'Bedrijfssoorten', 'de bedrijfssoort', 'building-2', 'De bedrijven die spelers kunnen beginnen. Een nieuwe soort krijgt meteen een eerste rang.', 'company_types', [
            self::name(),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            new Field('price', 'Prijs', 'money', 0, self::MUCH, 'Bepaalt ook de omzet per nacht', default: 100000),
            new Field('start_spots', 'Plaatsen bij het begin', 'int', 1, 1000, default: 4),
            new Field('growth', 'Groei', 'int', 1, 100, 'Hoe snel de naam van het bedrijf stijgt', default: 1),
            self::icon('building-2'),
        ],
            line: static fn (array $r): string => cash($r['price']) . ', ' . self::amount($r['total'], 'bedrijf', 'bedrijven') . ', ' . self::amount($r['ranks'], 'rang', 'rangen'),
            order: 't.price, t.id',
            extra: ', (SELECT COUNT(*) FROM companies c WHERE c.type_id = t.id) AS total, (SELECT COUNT(*) FROM company_ranks k WHERE k.type_id = t.id) AS ranks',
            ties: static fn (array $r): array => [self::some('SELECT COUNT(*) FROM companies WHERE type_id = ?', [$r['id']], 'bedrijf is van deze soort', 'bedrijven zijn van deze soort')],
            lost: static fn (array $r): ?string => self::some('SELECT COUNT(*) FROM company_ranks WHERE type_id = ?', [$r['id']], 'rang verdwijnt mee', 'rangen verdwijnen mee'),
            saved: static function (int $id, array $values, ?array $old): void {
                if ($old === null) {
                    Db::run('INSERT INTO company_ranks (type_id, name, wage, labour_gain) VALUES (?, ?, 500, 10)', [$id, 'Werknemer']);
                }
            },
        );
    }

    private static function companyRanks(): Sheet
    {
        $gain = static fn (string $name, string $label): Field => new Field($name, $label, 'decimal', 0, 100000, default: 0);

        return new Sheet('bedrijfsrangen', 'Rangen in bedrijven', 'de rang', 'badge-check', 'Wat werknemers verdienen en bijleren. Wie nieuw is, krijgt de rang met het laagste loon.', 'company_ranks', [
            self::name(),
            new Field('type_id', 'Bedrijfssoort', 'choice', once: true, options: self::list('company_types', 'price, id')),
            new Field('wage', 'Gewoon loon per dag', 'money', 1, 1000 * self::MILLION, default: 500),
            $gain('strength_gain', 'Kracht erbij per dag'), $gain('labour_gain', 'Werkkracht erbij per dag'), $gain('iq_gain', 'IQ erbij per dag'),
        ],
            line: static fn (array $r): string => cash($r['wage']) . ' per dag, leert ' . (Gains::text(['strength' => (float) $r['strength_gain'], 'labour' => (float) $r['labour_gain'], 'iq' => (float) $r['iq_gain']]) ?: 'niets'),
            order: 'y.price, y.id, t.wage, t.id',
            extra: ', y.name AS head',
            join: 'JOIN company_types y ON y.id = t.type_id',
            unique: false,
            ties: static fn (array $r): array => [
                self::some('SELECT COUNT(*) FROM company_members WHERE rank_id = ?', [$r['id']], 'werknemer heeft deze rang', 'werknemers hebben deze rang'),
                (int) Db::value('SELECT COUNT(*) FROM company_ranks WHERE type_id = ?', [$r['type_id']]) === 1 ? 'Een bedrijfssoort heeft minstens een rang nodig.' : null,
            ],
        );
    }

    private static function boards(): Sheet
    {
        $who = static fn (): array => ['member' => 'Iedereen', 'staff' => 'De crew', 'admin' => 'Alleen beheerders'];

        return new Sheet('forumborden', 'Forumborden', 'het bord', 'messages-square', 'De rubrieken van het forum.', 'forum_boards', [
            self::name(),
            new Field('description', 'Omschrijving', 'long', 3, 255),
            new Field('read_role', 'Wie mag lezen', 'choice', options: $who, default: 'member'),
            new Field('topic_role', 'Wie mag een onderwerp openen', 'choice', options: $who, default: 'member'),
            self::sort(),
            self::icon('messages-square'),
        ],
            line: static fn (array $r): string => self::amount($r['total'], 'onderwerp', 'onderwerpen') . ', gelezen door ' . lcfirst(['member' => 'Iedereen', 'staff' => 'De crew', 'admin' => 'Beheerders'][$r['read_role']]),
            order: 't.sort_order, t.id',
            extra: ', (SELECT COUNT(*) FROM forum_topics f WHERE f.board_id = t.id) AS total',
            ties: static fn (array $r): array => [self::some('SELECT COUNT(*) FROM forum_topics WHERE board_id = ?', [$r['id']], 'onderwerp staat er nog op', 'onderwerpen staan er nog op')],
            fill: static function (array $values): array {
                $slug = substr(trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower((string) iconv('UTF-8', 'ASCII//TRANSLIT', $values['name']))), '-'), 0, 34) ?: 'bord';
                $taken = Db::value('SELECT 1 FROM forum_boards WHERE slug = ?', [$slug]) !== null;

                return ['slug' => $slug . ($taken ? '-' . random_int(100, 999) : '')];
            },
        );
    }

    private static function name(int $max = 60): Field
    {
        return new Field('name', 'Naam', 'text', 2, $max);
    }

    private static function sort(): Field
    {
        return new Field('sort_order', 'Volgorde', 'int', 0, 1000, 'Laag komt eerst', default: 0);
    }

    private static function icon(string $default = 'tag'): Field
    {
        return new Field('icon', 'Icoon', 'icon', default: $default);
    }

    /** Keuzelijst uit een tabel met namen. */
    private static function list(string $table, string $order = 'id'): \Closure
    {
        return static fn (): array => array_column(Db::all("SELECT id, name FROM {$table} ORDER BY {$order}"), 'name', 'id');
    }

    /** @return array<string, array<int, string>> voorwerpen per soort */
    public static function itemsByType(): array
    {
        $groups = [];
        foreach (Db::all('SELECT i.id, i.name, t.name AS type FROM items i JOIN item_types t ON t.id = i.type_id ORDER BY t.id, GREATEST(i.buy_price, i.sell_price), i.name') as $row) {
            $groups[$row['type']][$row['id']] = $row['name'];
        }

        return $groups;
    }

    /** Zin als een telling niet nul is: "3 spelers hebben het." */
    private static function some(string $sql, array $params, string $one, string $many): ?string
    {
        $count = (int) Db::value($sql, $params);

        return $count === 0 ? null : self::amount($count, $one, $many) . '.';
    }

    private static function amount(int|string $count, string $one, string $many): string
    {
        return num($count) . ' ' . ((int) $count === 1 ? $one : $many);
    }

    /** Waarom een naam van een voorwerp vastligt in de spelregels, of null. */
    private static function fixedName(string $name): ?string
    {
        $places = array_filter([
            isset(config('straat.street.items')[$name]) ? 'de achterbuurt' : null,
            isset(config('casino.box.items')[$name]) ? 'de geluksdoos' : null,
            in_array($name, array_column(config('voorwerpen.vip'), 'item'), true) ? 'een VIP-pakket' : null,
        ]);

        return $places === [] ? null : 'Het zit in ' . implode(' en ', $places) . '.';
    }
}
