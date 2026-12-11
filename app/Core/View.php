<?php

/**
 * Rendert views in een eigen scope.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function path(): string
    {
        return rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
    }

    /**
     * Toont views/pages/{template}.php in een layout.
     *
     * @param string|null $layout ingame, outgame of bare; standaard naargelang de speler ingelogd is
     */
    public static function page(string $template, array $vars = [], ?string $layout = null): void
    {
        Flash::loadOld();
        $player = Auth::player();
        $layout ??= $player !== null ? 'ingame' : 'outgame';
        $vars += ['player' => $player, 'title' => '', 'flash' => Flash::take()];
        $vars['body'] = self::partial("pages/{$template}", $vars);

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo self::partial('document', ['content' => self::partial("layouts/{$layout}", $vars), 'title' => $vars['title']]);
    }

    public static function partial(string $template, array $vars = []): string
    {
        return (static function (string $__file, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            ob_start();
            try {
                require $__file;

                return (string) ob_get_contents();
            } finally {
                ob_end_clean();
            }
        })(ROOT . "/views/{$template}.php", $vars);
    }
}
