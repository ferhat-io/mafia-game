<?php

/**
 * Voert een spelregel uit, toont het antwoord en stuurt door.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\Player;

trait RunsRule
{
    /** @param callable(Player): array{string, string} $rule geeft soort melding en tekst */
    private function run(callable $rule, string $to): never
    {
        Flash::add(...Player::act(Auth::player()->id, $rule));
        redirect($to);
    }

    private function missing(): never
    {
        http_response_code(404);
        View::page('not-found', ['title' => 'Niet gevonden']);
        exit;
    }
}
