<?php

/**
 * Het ziekenhuis: medicijnen gebruiken en de dokter betalen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Hospital, Inventory, Item, Player};

final class HospitalController
{
    public function index(): void
    {
        $player = Auth::player();
        [$patients, $pager] = Hospital::patients();
        View::page('straat/ziekenhuis', [
            'title' => 'Ziekenhuis',
            'patients' => $patients,
            'pager' => $pager,
            'medicine' => Hospital::medicine($player->id),
            'doctor' => Hospital::doctor($player),
        ]);
    }

    public function treat(string $id): void
    {
        $item = Item::find((int) $id);
        if ($item === null || !Hospital::heals($item)) {
            redirect('/ziekenhuis');
        }

        Player::act(Auth::player()->id, static function (Player $player) use ($item): void {
            if ($player->hospitalSeconds === 0 && $player->health >= $player->healthMax) {
                Flash::add('info', 'Je bent kerngezond. Bewaar dit voor later.');
            } elseif (!Inventory::remove($player->id, $item->id)) {
                Flash::add('info', "Je hebt geen {$item->name} meer.");
            } else {
                $lay = $player->hospitalSeconds > 0;
                Hospital::treat($player, $item);
                Flash::add('good', "{$item->name} gebruikt. " . match (true) {
                    !$lay => 'Je hebt weer ' . num($player->health) . ' leven.',
                    $player->hospitalSeconds > 0 => 'Je bent ' . Hospital::minutes($item) . ' minuten vroeger buiten.',
                    default => 'Je mag het ziekenhuis verlaten.',
                });
            }
        });
        redirect('/ziekenhuis');
    }

    public function doctor(): void
    {
        Player::act(Auth::player()->id, static function (Player $player): void {
            $price = Hospital::doctor($player);
            if ($player->hospitalSeconds === 0) {
                Flash::add('info', 'Je ligt niet in het ziekenhuis.');
            } elseif (!$player->pay($price)) {
                Flash::add('bad', 'Je hebt te weinig geld. De dokter vraagt ' . cash($price) . '.');
            } else {
                $player->hospitalUntil = null;
                Flash::add('good', 'De dokter lapt je op voor ' . cash($price) . '. Je mag naar huis.');
            }
        });
        redirect('/ziekenhuis');
    }
}
