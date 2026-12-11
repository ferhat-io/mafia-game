<?php

/**
 * De gevangenis: borg betalen en spelers bevrijden.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Flash, View};
use App\Game\{Jail, Player};

final class JailController
{
    public function index(): void
    {
        [$inmates, $pager] = Jail::inmates();
        View::page('straat/gevangenis', [
            'title' => 'Gevangenis',
            'inmates' => $inmates,
            'pager' => $pager,
            'bustLock' => Jail::bustLock(Auth::player()),
        ]);
    }

    public function federal(): void
    {
        View::page('straat/federaal', [
            'title' => 'Federale gevangenis',
            'lists' => [
                ['Federale gevangenis', Jail::federal(), 'Niemand zit in de federale gevangenis.'],
                ['Verbod op post', Jail::silenced('mail'), 'Iedereen mag berichten sturen.'],
                ['Verbod op het forum', Jail::silenced('forum'), 'Iedereen mag op het forum schrijven.'],
            ],
        ]);
    }

    public function bust(string $name): void
    {
        $inmate = $this->inmate($name);
        if ($inmate->id === Auth::player()->id) {
            flash_to('/gevangenis', 'info', 'Jezelf bevrijden lukt niet van binnenuit. Betaal je borg of wacht.');
        }

        Player::actBoth(Auth::player()->id, $inmate->id, static function (Player $me, Player $inmate): void {
            $lock = $inmate->jailSeconds === 0 ? "{$inmate->name} zit niet meer vast" : Jail::bustLock($me);
            if ($lock !== null) {
                Flash::add('info', "{$lock}.");
            } elseif (Jail::bust($me, $inmate)) {
                Flash::add('good', "Het lukt. {$inmate->name} is vrij en jij bent weg voor iemand iets merkt.");
            } else {
                Flash::add('bad', 'Een bewaker had je door. Je zit nu zelf ' . Jail::penalty($inmate->level) . ' minuten vast.');
            }
        });
        redirect('/gevangenis');
    }

    public function bail(string $name): void
    {
        $inmate = $this->inmate($name);
        $me = Auth::player();
        if ($inmate->id === $me->id) {
            Player::act($me->id, static function (Player $me): void {
                if ($me->jailSeconds === 0) {
                    Flash::add('info', 'Je zit niet meer vast.');
                } elseif (!$me->pay(Jail::bail($me->level))) {
                    Flash::add('bad', 'Je hebt te weinig geld voor je borg.');
                } else {
                    $me->jailUntil = null;
                    Flash::add('good', 'Je borg is betaald. Je staat weer op straat.');
                }
            });
            redirect('/gevangenis');
        }

        Player::actBoth($me->id, $inmate->id, static function (Player $me, Player $inmate): void {
            if ($inmate->jailSeconds === 0) {
                Flash::add('info', "{$inmate->name} zit niet meer vast.");
            } elseif ($me->blocked !== null) {
                Flash::add('info', $me->blocked['text'] . '. Je kan nu niemand anders vrijkopen.');
            } elseif (!$me->pay(Jail::bail($inmate->level))) {
                Flash::add('bad', 'Je hebt te weinig geld. De borg is ' . cash(Jail::bail($inmate->level)) . '.');
            } else {
                $inmate->jailUntil = null;
                Player::event($inmate->id, 'lock-open', "{$me->name} heeft je borg betaald. Je bent vrij.");
                Flash::add('good', "Je koopt {$inmate->name} vrij voor " . cash(Jail::bail($inmate->level)) . '.');
            }
        });
        redirect('/gevangenis');
    }

    private function inmate(string $name): Player
    {
        return Player::named($name) ?? flash_to('/gevangenis', 'info', 'Die speler bestaat niet.');
    }
}
