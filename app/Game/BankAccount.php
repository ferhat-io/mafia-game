<?php

/**
 * Rekening bij de bank of de cyberbank.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Game;

use App\Core\Db;

enum BankAccount: string
{
    case Bank = 'bank';
    case Cyber = 'cyber';

    public function label(): string
    {
        return match ($this) {
            self::Bank => 'Bank',
            self::Cyber => 'Cyberbank',
        };
    }

    public function path(): string
    {
        return match ($this) {
            self::Bank => '/bank',
            self::Cyber => '/cyberbank',
        };
    }

    public function rule(string $key): int|float
    {
        return config("werk.{$this->value}.{$key}");
    }

    /** Percentage als tekst, zoals 2%. */
    public function percent(string $key): string
    {
        return str_replace('.', ',', (string) round($this->rule($key) * 100, 2)) . '%';
    }

    /** Saldo, of null zonder rekening. */
    public function balance(Player $player): ?int
    {
        return $player->{$this->property()};
    }

    public function fee(int $amount): int
    {
        return (int) min($this->rule('fee_max'), ceil(round($amount * $this->rule('fee'), 4)));
    }

    /** Rente voor een nacht. */
    public function interest(int $balance): int
    {
        return (int) min($this->rule('interest_max'), floor(round($balance * $this->rule('interest'), 4)));
    }

    /** @return array{string, string} */
    public function open(Player $player): array
    {
        if ($this->balance($player) !== null) {
            return ['info', 'Je hebt hier al een rekening.'];
        }
        $price = (int) $this->rule('price');
        if (!$player->pay($price)) {
            return ['info', 'Een rekening kost ' . cash($price) . '. Je komt nog ' . cash($price - $player->cash) . ' tekort.'];
        }
        $player->{$this->property()} = 0;
        $this->log($player, 'open', $price);

        return ['good', "Je rekening bij de {$this->name()} is open. Je geld is hier veilig en brengt elke nacht {$this->percent('interest')} op."];
    }

    /** @return array{string, string} */
    public function deposit(Player $player, int $amount): array
    {
        if ($this->balance($player) === null) {
            return ['info', 'Je hebt hier nog geen rekening.'];
        }
        if ($amount < 1) {
            return ['info', 'Vul in hoeveel je wil storten.'];
        }
        $fee = $this->fee($amount);
        if ($fee >= $amount) {
            return ['info', 'Dat is te weinig om te storten.'];
        }
        if (!$player->pay($amount)) {
            return ['info', 'Zoveel geld heb je niet op zak.'];
        }
        $this->change($player, $amount - $fee);
        $this->log($player, 'deposit', $amount - $fee, $fee);

        return ['good', 'Er staat ' . cash($amount - $fee) . ' bij op je rekening. De bank hield ' . cash($fee) . ' in.'];
    }

    /** @return array{string, string} */
    public function withdraw(Player $player, int $amount): array
    {
        if ($this->balance($player) === null) {
            return ['info', 'Je hebt hier nog geen rekening.'];
        }
        if ($amount < 1) {
            return ['info', 'Vul in hoeveel je wil opnemen.'];
        }
        if ($amount > $this->balance($player)) {
            return ['info', 'Zoveel staat er niet op je rekening.'];
        }
        $this->change($player, -$amount);
        $player->cash += $amount;
        $this->log($player, 'withdraw', $amount);

        return ['good', 'Je neemt ' . cash($amount) . ' op.'];
    }

    /** @return array{string, string} */
    public function send(Player $from, Player $to, int $amount): array
    {
        if ($this->balance($from) === null) {
            return ['info', 'Je hebt hier nog geen rekening.'];
        }
        if ($this->balance($to) === null) {
            return ['info', "{$to->name} heeft geen rekening bij de {$this->name()}."];
        }
        if ($amount < 1) {
            return ['info', 'Vul in hoeveel je wil overschrijven.'];
        }
        if ($amount > $this->balance($from)) {
            return ['info', 'Zoveel staat er niet op je rekening.'];
        }
        $this->change($from, -$amount);
        $this->change($to, $amount);
        $this->log($from, 'sent', $amount, other: $to->name);
        $this->log($to, 'received', $amount, other: $from->name);
        MoneyTransfer::log($this->value, $from, $to, $amount);
        Player::event($to->id, 'landmark', "{$from->name} schreef " . cash($amount) . " over naar je rekening bij de {$this->name()}.");

        return ['good', 'Je schreef ' . cash($amount) . " over naar {$to->name}."];
    }

    /** @return list<array> Laatste verrichtingen. */
    public function entries(int $playerId, int $limit = 8): array
    {
        return Db::all("SELECT kind, amount, fee, other_name, created_at FROM bank_entries WHERE user_id = ? AND account = ? ORDER BY id DESC LIMIT {$limit}", [$playerId, $this->value]);
    }

    /** Zet de rente van deze nacht op elke rekening. */
    public static function payInterest(): void
    {
        foreach (Db::all('SELECT user_id FROM players WHERE bank > 0 OR cyber_bank > 0') as $row) {
            try {
                Player::act((int) $row['user_id'], self::addInterest(...));
            } catch (\Throwable $e) {
                error_log("Rente van speler {$row['user_id']}: {$e}");
            }
        }
    }

    public static function addInterest(Player $player): void
    {
        foreach (self::cases() as $account) {
            $interest = $account->interest($account->balance($player) ?? 0);
            if ($interest > 0) {
                $account->change($player, $interest);
                $account->log($player, 'interest', $interest);
            }
        }
    }

    private function name(): string
    {
        return strtolower($this->label());
    }

    private function property(): string
    {
        return match ($this) {
            self::Bank => 'bank',
            self::Cyber => 'cyberBank',
        };
    }

    private function change(Player $player, int $amount): void
    {
        $player->{$this->property()} += $amount;
    }

    private function log(Player $player, string $kind, int $amount, int $fee = 0, ?string $other = null): void
    {
        Db::run(
            'INSERT INTO bank_entries (user_id, account, kind, amount, fee, other_name, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())',
            [$player->id, $this->value, $kind, $amount, $fee, $other],
        );
    }
}
