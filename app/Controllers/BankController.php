<?php

/**
 * Bank en cyberbank: openen, storten, opnemen en overschrijven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{BankAccount, Player};

final class BankController
{
    use RunsRule;

    private readonly BankAccount $account;

    public function __construct()
    {
        $this->account = str_starts_with(View::path(), '/cyberbank') ? BankAccount::Cyber : BankAccount::Bank;
    }

    public function index(): void
    {
        $player = Auth::player();
        View::page('werk/bank', [
            'title' => $this->account->label(),
            'account' => $this->account,
            'balance' => $this->account->balance($player),
            'entries' => $this->account->entries($player->id),
        ]);
    }

    public function open(): void
    {
        $this->run($this->account->open(...), $this->account->path());
    }

    public function deposit(): void
    {
        $this->run(fn (Player $p): array => $this->account->deposit($p, amount('amount')), $this->account->path());
    }

    public function withdraw(): void
    {
        $this->run(fn (Player $p): array => $this->account->withdraw($p, amount('amount')), $this->account->path());
    }

    public function send(): void
    {
        $me = Auth::player();
        $to = Player::named(input('name'));
        if ($to === null || $to->id === $me->id) {
            flash_to($this->account->path(), 'info', $to === null ? 'Die speler bestaat niet.' : 'Naar jezelf overschrijven heeft geen zin.');
        }
        Flash::add(...Player::actBoth($me->id, $to->id, fn (Player $from, Player $to): array => $this->account->send($from, $to, amount('amount'))));
        redirect($this->account->path());
    }
}
