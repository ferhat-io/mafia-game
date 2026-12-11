<?php

/**
 * Instellingen die de crew mag veranderen; de lijst staat in config/beheer.php.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\{Db, Settings};
use App\Game\Player;

final class GameSettings
{
    /** Waarden die in volgorde moeten staan: laagste => hoogste. */
    private const array PAIRS = [
        'straat.fight.mug_percent.0' => 'straat.fight.mug_percent.1',
        'straat.fight.mug_minutes.0' => 'straat.fight.mug_minutes.1',
        'straat.fight.beat_minutes.0' => 'straat.fight.beat_minutes.1',
        'straat.fight.leave_minutes.0' => 'straat.fight.leave_minutes.1',
        'werk.company.rob_jail.0' => 'werk.company.rob_jail.1',
        'bendes.capacity_start' => 'bendes.capacity_max',
    ];

    /** @return array<string, array{label: string, icon: string, text: string, changed: int}> */
    public static function parts(): array
    {
        $changed = self::changed();

        return array_map(static fn (array $part): array => [
            'label' => $part[0],
            'icon' => $part[1],
            'text' => $part[2],
            'changed' => count(array_intersect(array_keys(array_merge(...array_values($part[3]))), $changed)),
        ], config('beheer.settings'));
    }

    /** @return array<string, list<Field>>|null kop => velden; de naam van een veld is de sleutel van de instelling */
    public static function fields(string $part): ?array
    {
        $groups = config('beheer.settings')[$part][3] ?? null;

        return $groups === null ? null : array_map(
            static fn (array $fields): array => array_map(
                static fn (string $key, array $f): Field => new Field($key, $f[0], $f[1], $f[2], $f[3], $f[4] ?? ''),
                array_keys($fields),
                $fields,
            ),
            $groups,
        );
    }

    /** @return list<string> sleutels die niet meer op hun standaard staan */
    public static function changed(): array
    {
        return array_column(Db::all('SELECT name FROM settings'), 'name');
    }

    /** Veilige naam voor een invulveld: punten worden streepjes. */
    public static function input(string $key): string
    {
        return str_replace('.', '-', $key);
    }

    /** Bewaart een onderdeel; geeft het aantal gewijzigde waarden. */
    public static function save(Player $actor, string $part, array $input): int
    {
        $new = [];
        $labels = [];
        foreach (array_merge(...array_values(self::fields($part) ?? throw new Refusal('Dat onderdeel bestaat niet.'))) as $field) {
            $sent = $input[self::input($field->name)] ?? null;
            $now = config($field->name);
            // Alleen wat echt anders is, wordt bewaard.
            if (!is_string($sent) || trim($sent) === $field->show($now)) {
                continue;
            }
            $value = $field->read($sent);
            if ($field->show($value) !== $field->show($now)) {
                $new[$field->name] = $value;
                $labels[$field->name] = "{$field->label}: {$field->say($now)} werd {$field->say($value)}";
            }
        }
        foreach (self::PAIRS as $low => $high) {
            if ((isset($new[$low]) || isset($new[$high])) && ($new[$low] ?? config($low)) > ($new[$high] ?? config($high))) {
                throw new Refusal('De laagste waarde kan niet boven de hoogste liggen.');
            }
        }
        Db::transaction(static function () use ($actor, $new, $labels): void {
            foreach ($new as $key => $value) {
                Settings::set($key, $value);
                StaffLog::add($actor, 'instelling', "veranderde een instelling. {$labels[$key]}");
            }
        });

        return count($new);
    }

    /** Zet een instelling terug op wat in het configbestand staat. */
    public static function reset(Player $actor, string $part, string $key): string
    {
        $field = array_find(array_merge(...array_values(self::fields($part) ?? [[]])), static fn (Field $f): bool => $f->name === $key) ?? throw new Refusal('Die instelling bestaat niet.');
        if (Db::run('DELETE FROM settings WHERE name = ?', [$key])->rowCount() === 0) {
            throw new Refusal("{$field->label} staat al op de standaard.");
        }
        $default = $field->say(self::standard($key));
        StaffLog::add($actor, 'instelling', "zette een instelling terug op de standaard. {$field->label}: {$default}");

        return "{$field->label} staat weer op {$default}.";
    }

    /** Waarde uit het configbestand, zonder wat de crew veranderde. */
    public static function standard(string $key): mixed
    {
        static $files = [];
        $path = explode('.', $key);
        $inApp = !isset($path[1]) || $path[0] === 'regen';
        $file = $inApp ? 'app' : array_shift($path);
        $value = $files[$file] ??= require ROOT . '/config/' . basename($file) . '.php';
        foreach ($path as $step) {
            $value = $value[$step] ?? null;
        }

        return $value;
    }
}
