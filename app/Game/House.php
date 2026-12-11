<?php

/**
 * Huis: hoe beter je woont, hoe meer wil je kan hebben.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

final readonly class House
{
    private function __construct(
        public int $id,
        public string $name,
        public int $price,
        public int $willMax,
    ) {
    }

    /** @return list<self> van klein naar groot */
    public static function all(): array
    {
        return array_map(
            static fn (array $r): self => new self((int) $r['id'], $r['name'], (int) $r['price'], (int) $r['will_max']),
            Db::all('SELECT id, name, price, will_max FROM houses ORDER BY will_max, price'),
        );
    }

    public static function find(int $id): ?self
    {
        return array_find(self::all(), static fn (self $h): bool => $h->id === $id);
    }

    /** Waar iedereen begint. */
    public static function first(): self
    {
        return array_first(self::all());
    }

    /** Adres van de foto, of null. */
    public function photo(): ?string
    {
        return is_file(PUBLIC_ROOT . "/assets/img/huizen/{$this->id}.webp") ? img("huizen/{$this->id}") : null;
    }

    public function resale(): int
    {
        return (int) floor($this->price * (float) config('werk.house_resale'));
    }

    /** Wat je bijlegt als je je huidige huis inruilt. */
    public function cost(self $current): int
    {
        return max(0, $this->price - $current->resale());
    }

    /** Gemiddelde slaagkans met volle wil, over alle misdaden die de speler aankan. */
    public function chance(Player $player): int
    {
        $probe = clone $player;
        $probe->will = $this->willMax;
        $chances = array_map(
            static fn (Crime $c): int => $c->chance($probe),
            array_filter(Crime::all(), static fn (Crime $c): bool => $c->brave <= $player->braveMax),
        );

        return $chances === [] ? 0 : (int) round(array_sum($chances) / count($chances));
    }

    /** Hoeveel procent meer je wint in de sportschool dan in het andere huis, met volle wil. */
    public function gymBonus(self $current): int
    {
        return (int) round((($this->willMax + 20) / ($current->willMax + 20) - 1) * 100);
    }

    /** @return array{string, string} */
    public function buy(Player $player): array
    {
        $current = self::find($player->houseId);
        if ($this->willMax <= $current->willMax) {
            return ['info', 'Je woont al beter dan dat.'];
        }
        $cost = $this->cost($current);
        if (!$player->pay($cost)) {
            return ['info', 'Je komt nog ' . cash($cost - $player->cash) . " tekort voor {$this->name}."];
        }
        $this->moveIn($player);

        return ['good', "Je woont nu in: {$this->name}. Je wil kan stijgen tot " . num($this->willMax) . '.'];
    }

    /** @return array{string, string} */
    public static function sell(Player $player, int $houseId): array
    {
        $current = self::find($player->houseId);
        $first = self::first();
        if ($current->id === $first->id || $current->id !== $houseId) {
            return ['info', 'Dat huis is niet van jou.'];
        }
        $player->cash += $current->resale();
        $first->moveIn($player);

        return ['good', "Je verkocht je huis voor " . cash($current->resale()) . ". Je slaapt weer in: {$first->name}."];
    }

    private function moveIn(Player $player): void
    {
        $player->houseId = $this->id;
        $player->willMax = $this->willMax;
        $player->will = min($player->will, $this->willMax);
    }
}
