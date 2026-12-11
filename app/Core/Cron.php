<?php

/**
 * Taken op vaste tijden: elk bestand in app/cron geeft [naam => [seconden, functie]].
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class Cron
{
    private const string STAMP = ROOT . '/storage/cron.stamp';

    /** Draait de taken na een bezoek, voor wie geen echte cron heeft. */
    public static function afterVisit(): void
    {
        if (is_file(self::STAMP) && time() - filemtime(self::STAMP) < 120) {
            return;
        }
        $lock = @fopen(self::STAMP, 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            return;
        }
        session_write_close();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }
        self::run();
    }

    /** Voert alle taken uit waarvan de tijd om is. */
    public static function run(bool $force = false): array
    {
        @touch(self::STAMP);
        $done = [];
        foreach (glob(ROOT . '/app/cron/*.php') as $file) {
            foreach (require $file as $name => [$seconds, $task]) {
                $last = Db::value('SELECT ran_at FROM cron_runs WHERE name = ?', [$name]);
                if (!$force && $last !== null && time() - strtotime($last) < $seconds) {
                    continue;
                }
                Db::run('INSERT INTO cron_runs (name, ran_at) VALUES (?, NOW()) ON DUPLICATE KEY UPDATE ran_at = NOW()', [$name]);
                try {
                    $task();
                    $done[] = $name;
                } catch (\Throwable $e) {
                    error_log("Cron {$name}: {$e}");
                }
            }
        }

        return $done;
    }
}
