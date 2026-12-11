<?php

/**
 * Spelers zoeken, hun dossier bekijken en aanpassen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Game\Admin\{Catalog, Credit, Dossier, LogBook, Notes, PlayerEdit, Punishment, Refusal, Rights, StaffLog};
use App\Game\{GangRefusal, Markup, Player};

final class AdminPlayerController extends AdminBaseController
{
    public function index(): void
    {
        $this->need('players');
        $name = self::query('naam');
        $filter = isset(Dossier::FILTERS[self::query('toon')]) ? self::query('toon') : 'alle';
        [$rows, $pager] = Dossier::search($name, $filter, Rights::can($this->me(), 'edit'));
        $this->screen('spelers', 'Spelers', ['rows' => $rows, 'pager' => $pager, 'name' => $name, 'filter' => $filter]);
    }

    public function address(): void
    {
        $this->need('players');
        $ip = self::query('ip');
        $this->screen('ip', 'IP-adres', ['ip' => $ip, 'rows' => $ip === '' ? [] : Dossier::usedBy($ip)]);
    }

    public function punishAddress(): void
    {
        $this->need('jail');
        $ip = input('ip');
        $this->attempt('/beheer/ip?ip=' . rawurlencode($ip), fn (): string => Punishment::address($this->me(), $ip, (int) input('hours'), self::line('reason')));
    }

    public function create(): void
    {
        $this->need('edit');
        $this->screen('speler-nieuw', 'Nieuw account');
    }

    public function store(): void
    {
        $this->need('edit');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        unset($_POST['password']);
        $this->attempt('/beheer/spelers/nieuw', fn (): string => PlayerEdit::create($this->me(), input('name'), input('email'), $password, input('gender')));
    }

    public function show(string $id): void
    {
        $target = $this->target($id);
        $this->dossier('speler', $target, [
            'account' => Dossier::account($target->id),
            'counts' => Dossier::counts($target->id),
            'addresses' => Dossier::addresses($target->id),
            'notes' => Notes::of($target->id),
            'logs' => StaffLog::latest(8, $target->id),
        ]);
    }

    public function note(string $id): void
    {
        $target = $this->target($id);
        $this->attempt("/beheer/speler/{$target->id}#notities", fn (): string => Notes::add($this->me(), Markup::clean(input('body'), 1000), $target));
    }

    public function history(string $id): void
    {
        $target = $this->target($id);
        $this->need('logs');
        $logs = [];
        foreach (['overdrachten', 'gevechten', 'handel', 'misdaden'] as $key) {
            $logs[$key] = array_slice(LogBook::find($key)->page($target->name, '', 0)[0], 0, 8);
        }
        $this->dossier('speler-geschiedenis', $target, ['events' => Dossier::events($target->id), 'logs' => $logs]);
    }

    public function credit(string $id): void
    {
        $target = $this->target($id);
        $this->need('credit');
        $this->dossier('speler-crediteren', $target, ['items' => Dossier::items($target), 'choices' => Catalog::itemsByType()]);
    }

    public function giveMoney(string $id): void
    {
        $this->need('credit');
        $this->onlyOnce(self::path($id, 'crediteren'));
        $this->attempt(self::path($id, 'crediteren'), fn (): string => Credit::money($this->me(), $this->target($id)->id, input('way') === 'take', amount('cash'), amount('crystals'), self::line('reason')));
    }

    public function giveItem(string $id): void
    {
        $this->need('credit');
        $this->onlyOnce(self::path($id, 'crediteren'));
        $this->attempt(self::path($id, 'crediteren'), fn (): string => Credit::item($this->me(), $this->target($id)->id, input('way') === 'take', (int) input('item'), amount('quantity'), self::line('reason')));
    }

    public function punishments(string $id): void
    {
        $target = $this->target($id);
        $this->dossier('speler-straffen', $target, ['running' => Punishment::running($target)]);
    }

    public function punish(string $id): void
    {
        $this->attempt(self::path($id, 'straffen'), fn (): string => Punishment::give($this->me(), $this->target($id)->id, input('kind'), preg_match('/^\d{1,4}$/', input('hours')) ? (int) input('hours') : -1, self::line('reason')));
    }

    public function pardon(string $id): void
    {
        $this->attempt(self::path($id, 'straffen'), fn (): string => Punishment::lift($this->me(), $this->target($id)->id, input('kind')));
    }

    public function logout(string $id): void
    {
        $this->need('ban');
        $this->attempt(self::path($id, 'straffen'), fn (): string => Punishment::logout($this->me(), $this->target($id)->id));
    }

    public function edit(string $id): void
    {
        $target = $this->target($id);
        $this->need('edit');
        $this->dossier('speler-aanpassen', $target, ['account' => Dossier::account($target->id), 'fields' => PlayerEdit::fields(), 'oldNames' => PlayerEdit::oldNames($target->id)]);
    }

    public function saveStats(string $id): void
    {
        $this->editing($id, fn (Player $t): string => PlayerEdit::stats($this->me(), $t->id, $_POST));
    }

    public function saveRole(string $id): void
    {
        $this->editing($id, fn (Player $t): string => PlayerEdit::role($this->me(), $t->id, input('role')));
    }

    public function saveVip(string $id): void
    {
        $this->editing($id, fn (Player $t): string => PlayerEdit::vip($this->me(), $t->id, input('stop') === '1' ? 0 : max(1, (int) input('days'))));
    }

    public function saveName(string $id): void
    {
        $this->editing($id, fn (Player $t): string => PlayerEdit::rename($this->me(), $t->id, input('name')));
    }

    public function freeName(string $id): void
    {
        $this->editing($id, fn (Player $t): string => PlayerEdit::freeNames($this->me(), $t->id));
    }

    public function saveEmail(string $id): void
    {
        $this->editing($id, fn (Player $t): string => PlayerEdit::email($this->me(), $t->id, input('email')));
    }

    public function remove(string $id): void
    {
        $this->need('delete');
        $target = $this->target($id);
        $done = false;
        $path = self::path($id, 'aanpassen');
        try {
            $text = PlayerEdit::remove($this->me(), $target->id, input('typed'));
            $done = true;
        } catch (Refusal|GangRefusal $e) {
            $text = $e->getMessage();
        }
        flash_to($done ? '/beheer/spelers' : $path, $done ? 'good' : 'info', $text);
    }

    private function editing(string $id, callable $fn): never
    {
        $this->need('edit');
        $target = $this->target($id);
        $this->attempt(self::path($id, 'aanpassen'), static fn (): string => $fn($target));
    }

    private static function path(string $id, string $tab): string
    {
        return '/beheer/speler/' . (int) $id . "/{$tab}";
    }

    private function target(string $id): Player
    {
        $this->need('players');

        return (ctype_digit($id) ? Player::load((int) $id) : null) ?? flash_to('/beheer/spelers', 'info', 'Die speler bestaat niet.');
    }

    private function dossier(string $screen, Player $target, array $vars): void
    {
        $this->screen($screen, $target->name, $vars + ['target' => $target, 'mine' => Rights::over($this->me(), $target->id, $target->role)]);
    }
}
