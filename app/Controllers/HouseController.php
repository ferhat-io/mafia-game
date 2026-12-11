<?php

/**
 * Huizen bekijken, kopen en verkopen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Game\{House, Player};

final class HouseController
{
    use RunsRule;

    public function index(): void
    {
        $houses = House::all();
        $current = array_find($houses, static fn (House $h): bool => $h->id === Auth::player()->houseId);
        View::page('werk/houses', [
            'title' => 'Vastgoed',
            'current' => $current,
            'better' => array_filter($houses, static fn (House $h): bool => $h->willMax > $current->willMax) |> array_values(...),
            'first' => array_first($houses),
        ]);
    }

    public function buy(string $id): void
    {
        $house = House::find((int) $id);
        $house === null ? redirect('/vastgoed') : $this->run($house->buy(...), '/vastgoed');
    }

    public function sell(): void
    {
        $this->run(static fn (Player $p): array => House::sell($p, (int) input('house')), '/vastgoed');
    }
}
