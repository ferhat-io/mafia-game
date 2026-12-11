<?php

/**
 * Reisbureau.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Game\{Player, Travel};

final class TravelController
{
    use RunsRule;

    public function index(): void
    {
        $cities = Travel::cities();
        $here = Auth::player()->cityId;
        View::page('werk/travel', [
            'title' => 'Reisbureau',
            'here' => array_find($cities, static fn (array $c): bool => $c['id'] === $here),
            'cities' => array_filter($cities, static fn (array $c): bool => $c['id'] !== $here),
        ]);
    }

    public function go(string $id): void
    {
        $this->run(static fn (Player $p): array => Travel::go($p, (int) $id, input('way')), '/reisbureau');
    }
}
