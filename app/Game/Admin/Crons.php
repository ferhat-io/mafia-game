<?php

/**
 * Taken die vanzelf lopen: wanneer ze laatst liepen, en ze nu draaien.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game\Admin;

use App\Core\Db;
use App\Game\{Duration, Player};

final class Crons
{
    /** Wat elke taak doet, in gewone taal. */
    private const array LABELS = [
        'bendes.misdaden' => ['Bendemisdaden', 'Voert klussen uit waarvan de voorbereiding klaar is'],
        'bendes.herstel' => ['Bendes zonder leider', 'Wijst een nieuwe leider aan en ruimt lege bendes op'],
        'spelers-opruimen' => ['Herstellinks opruimen', 'Wist oude herstellinks en foute wachtwoordpogingen'],
        'straat.beurten' => ['Achterbuurt', 'Geeft iedereen elke dag nieuwe beurten'],
        'straat.ladder' => ['Vechtladders', 'Betaalt elke maandag de prijzen uit'],
        'casino opruimen' => ['Casino opruimen', 'Wist casinobeurten van meer dan 30 dagen oud'],
        'werk.loon' => ['Loon', 'Betaalt wie een volle dag gewerkt heeft'],
        'werk.school' => ['School', 'Geeft diploma\'s aan wie klaar is'],
        'werk.rente' => ['Rente', 'Schrijft een keer per nacht rente bij'],
        'werk.bedrijven' => ['Bedrijven', 'Rekent een keer per nacht omzet en lonen af'],
        'beheer.opruimen' => ['Aanmeldingen opruimen', 'Wist aanmeldingen van meer dan een jaar oud'],
    ];

    /** @return list<array{name: string, label: string, text: string, every: string, ran: ?string, late: bool}> */
    public static function all(): array
    {
        $runs = array_column(Db::all('SELECT name, ran_at FROM cron_runs'), 'ran_at', 'name');
        $list = [];
        foreach (self::tasks() as $name => [$seconds]) {
            $ran = $runs[$name] ?? null;
            $list[] = [
                'name' => $name,
                'label' => self::LABELS[$name][0] ?? ucfirst(str_replace(['.', '-'], ' ', $name)),
                'text' => self::LABELS[$name][1] ?? '',
                'every' => match ($seconds) {
                    60 => 'Elke minuut',
                    3600 => 'Elk uur',
                    86400 => 'Elke dag',
                    default => 'Om de ' . Duration::text($seconds),
                },
                'ran' => $ran,
                // Wie twee beurten mist, loopt achter.
                'late' => $ran === null || time() - strtotime($ran) > $seconds * 2 + 300,
            ];
        }

        return $list;
    }

    public static function run(Player $actor, string $name): string
    {
        Rights::need($actor, 'settings');
        $task = self::tasks()[$name] ?? throw new Refusal('Die taak bestaat niet.');
        Db::run('INSERT INTO cron_runs (name, ran_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE ran_at = NOW()', [$name]);
        $label = self::LABELS[$name][0] ?? $name;
        StaffLog::add($actor, 'instelling', "draaide de taak {$label}");
        try {
            $task[1]();
        } catch (\Throwable $e) {
            error_log("Cron {$name}: {$e}");
            throw new Refusal("De taak {$label} is mislukt. Meer uitleg staat in het foutenlogboek op de server.");
        }

        return "De taak {$label} is gedraaid.";
    }

    /** @return array<string, array{int, callable}> */
    private static function tasks(): array
    {
        $tasks = [];
        foreach (glob(ROOT . '/app/cron/*.php') as $file) {
            $tasks += require $file;
        }

        return $tasks;
    }
}
