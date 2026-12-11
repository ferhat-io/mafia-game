<?php

/**
 * Casino: gokkast, magische kasten, roulette, geluksdoos en blackjack.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, View};
use App\Game\Casino\{Blackjack, LuckyBox, MagicSlots, Roulette, Slots};
use App\Game\Player;

final class CasinoController
{
    public function index(): void
    {
        $player = Auth::player();
        View::page('voorwerpen/casino', [
            'title' => 'Casino',
            'boxes' => LuckyBox::left($player->id),
            'pot' => max(array_column(MagicSlots::machines(), 'pot')),
        ]);
    }

    public function slots(): void
    {
        $this->game('gokkast', 'Gokkast', ['odds' => Slots::odds()]);
    }

    public function playSlots(): void
    {
        $this->answer('gokkast', Slots::play(Auth::player()->id, amount('bet')));
    }

    public function magic(): void
    {
        $this->game('magisch', 'Magische kasten', ['machines' => MagicSlots::machines()]);
    }

    public function playMagic(string $machine): void
    {
        $this->answer('magisch', MagicSlots::play(Auth::player()->id, $machine) + ['machine' => $machine]);
    }

    public function roulette(): void
    {
        $this->game('roulette', 'Roulette');
    }

    public function playRoulette(): void
    {
        $this->answer('roulette', Roulette::play(Auth::player()->id, input('on'), amount('bet')) + ['on' => input('on')]);
    }

    public function box(): void
    {
        $this->game('geluksdoos', 'Geluksdoos');
    }

    public function playBox(): void
    {
        $this->answer('geluksdoos', LuckyBox::play(Auth::player()->id));
    }

    public function blackjack(): void
    {
        $this->game('blackjack', 'Blackjack');
    }

    public function playBlackjack(): void
    {
        $id = Auth::player()->id;
        $this->answer('blackjack', input('move') === 'delen' ? Blackjack::deal($id, amount('bet')) : Blackjack::move($id, input('move')));
    }

    /** Toont een spel met de uitslag van de vorige beurt. */
    private function game(string $game, string $title, array $vars = []): void
    {
        $last = $_SESSION['casino'][$game] ?? null;
        unset($_SESSION['casino'][$game]);
        View::page("voorwerpen/{$game}", $vars + ['title' => $title, 'last' => $last, 'game' => $game]);
    }

    /** Stuurt alleen het nieuwe scherm naar het script, of herlaadt de pagina als er geen script is. */
    private function answer(string $game, array $result): never
    {
        if (($_SERVER['HTTP_X_CASINO'] ?? '') !== '1') {
            $_SESSION['casino'][$game] = $result;
            flash_to("/casino/{$game}", $result['type'], $result['text']);
        }
        $player = Player::load(Auth::player()->id);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'screen' => View::partial("pages/voorwerpen/scherm-{$game}", ['last' => $result, 'player' => $player]),
            'cash' => cash($player->cash),
            'crystals' => num($player->crystals),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
