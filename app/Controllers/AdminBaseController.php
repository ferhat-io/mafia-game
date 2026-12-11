<?php

/**
 * Wat alle pagina's van het beheer delen: rechten, menu en meldingen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{GangRefusal, Markup, Player};
use App\Game\Admin\{Refusal, Reports, Rights};

abstract class AdminBaseController
{
    protected function me(): Player
    {
        return Auth::player();
    }

    /** Stuurt weg wie dit recht niet heeft. */
    protected function need(string $right): void
    {
        if (!Rights::can($this->me(), $right)) {
            flash_to('/beheer', 'bad', Rights::closed($right) . '.');
        }
    }

    /** Toont een scherm binnen het kader met het beheermenu. */
    protected function screen(string $screen, string $title, array $vars = []): void
    {
        View::page('beheer/kader', [
            'title' => $title,
            'screen' => $screen,
            'open' => array_sum(Reports::open()),
            'inner' => $vars + ['title' => $title, 'me' => $this->me(), 'once' => self::ticket()],
        ]);
    }

    /** Voert een actie uit, zet de melding klaar en stuurt door. */
    protected function attempt(string $path, callable $fn): never
    {
        try {
            Flash::add('good', $fn());
        } catch (Refusal|GangRefusal $e) {
            Flash::add('info', $e->getMessage());
            Flash::keepInput(...array_diff(array_map(strval(...), array_keys($_POST)), ['_token', 'once']));
        }
        redirect($path);
    }

    /** Laat een formulier met geld maar een keer door, ook na dubbel klikken. */
    protected function onlyOnce(string $path): void
    {
        $ticket = input('once');
        if (!isset($_SESSION['tickets'][$ticket])) {
            flash_to($path, 'info', 'Dit formulier was al verstuurd. Kijk eerst na of het gelukt is.');
        }
        unset($_SESSION['tickets'][$ticket]);
    }

    /** Een regel tekst uit een formulier, opgeschoond. */
    protected static function line(string $key): string
    {
        return Markup::clean(str_replace(["\r", "\n"], ' ', input($key)), 1000);
    }

    protected static function query(string $key): string
    {
        return is_string($_GET[$key] ?? null) ? mb_substr(trim(mb_scrub($_GET[$key])), 0, 190) : '';
    }

    private static function ticket(): string
    {
        $ticket = bin2hex(random_bytes(8));
        $_SESSION['tickets'] = array_slice(($_SESSION['tickets'] ?? []) + [$ticket => true], -40, null, true);

        return $ticket;
    }
}
