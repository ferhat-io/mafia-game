<?php

/**
 * Instellingen van de speler: profiel, account en gedempte spelers.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, Flash, Mailer, View};
use App\Game\{Avatar, ContactKind, Contacts, PlainText, Profile};

final class SettingsController
{
    public function profile(): void
    {
        View::page('spelers/settings', ['title' => 'Instellingen', 'bio' => (string) Db::value('SELECT bio FROM users WHERE id = ?', [Auth::player()->id])]);
    }

    public function account(): void
    {
        $row = $this->accountRow();
        View::page('spelers/settings-account', ['title' => 'Account', 'email' => $row['email'], 'nameWait' => $this->nameWait($row)]);
    }

    public function muted(): void
    {
        View::page('spelers/settings-muted', ['title' => 'Gedempte spelers', 'muted' => Contacts::list(Auth::player()->id, ContactKind::Muted)]);
    }

    public function avatar(): void
    {
        $error = Avatar::store(Auth::player()->id, is_array($_FILES['foto'] ?? null) ? $_FILES['foto'] : []);
        flash_to('/instellingen', $error === null ? 'good' : 'info', $error ?? 'Je nieuwe foto staat op je profiel.');
    }

    public function removeAvatar(): void
    {
        Avatar::remove(Auth::player()->id);
        flash_to('/instellingen', 'good', 'Je foto is weg.');
    }

    public function bio(): void
    {
        $bio = PlainText::clean(input('bio'));
        $max = (int) config('spelers.bio_max');
        if (mb_strlen($bio) > $max) {
            Flash::keepInput('bio');
            flash_to('/instellingen', 'info', 'Dat is te lang. Hou het onder de ' . num($max) . ' tekens.');
        }
        Db::run('UPDATE users SET bio = ? WHERE id = ?', [$bio === '' ? null : $bio, Auth::player()->id]);
        flash_to('/instellingen', 'good', 'Je tekst is bewaard.');
    }

    public function gender(): void
    {
        $gender = input('personage') === 'female' ? 'female' : 'male';
        Db::run('UPDATE users SET gender = ? WHERE id = ?', [$gender, Auth::player()->id]);
        flash_to('/instellingen', 'good', $gender === 'female' ? 'Je speelt nu als vrouw.' : 'Je speelt nu als man.');
    }

    public function rename(): void
    {
        $row = $this->accountRow();
        $name = input('naam');
        $wait = $this->nameWait($row);
        $error = match (true) {
            $wait !== null => "Je kan pas opnieuw van naam veranderen vanaf {$wait}.",
            !preg_match('/^[A-Za-z0-9_-]{4,20}$/', $name) => 'Kies een naam van 4 tot 20 letters of cijfers.',
            $name === $row['username'] => 'Zo heet je al.',
            Db::value('SELECT 1 FROM users WHERE username = ? AND id <> ?', [$name, $row['id']]) !== null, Profile::nameReserved($name, (int) $row['id']) => 'Deze naam is al bezet. Kies een andere.',
            !$this->passwordOk($row) => 'Je wachtwoord klopt niet.',
            default => null,
        };
        if ($error !== null) {
            Flash::keepInput('naam');
            flash_to('/instellingen/account', 'info', $error);
        }
        Db::transaction(static function () use ($row, $name): void {
            Db::run('UPDATE users SET username = ?, name_changed_at = NOW() WHERE id = ?', [$name, $row['id']]);
            Db::run('INSERT INTO name_changes (user_id, old_name, new_name, created_at) VALUES (?, ?, ?, NOW())', [$row['id'], $row['username'], $name]);
        });
        flash_to('/instellingen/account', 'good', "Je heet nu {$name}. Log voortaan in met deze naam.");
    }

    public function email(): void
    {
        $row = $this->accountRow();
        $email = strtolower(input('email'));
        $error = match (true) {
            filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 190 => 'Dit e-mailadres klopt niet.',
            $email === $row['email'] => 'Dit is al je e-mailadres.',
            !$this->passwordOk($row) => 'Je wachtwoord klopt niet.',
            Db::value('SELECT 1 FROM users WHERE email = ?', [$email]) !== null => 'Dit e-mailadres heeft al een account.',
            default => null,
        };
        if ($error !== null) {
            Flash::keepInput('email');
            flash_to('/instellingen/account', 'info', $error);
        }
        Db::run('UPDATE users SET email = ? WHERE id = ?', [$email, $row['id']]);
        $game = (string) config('name');
        Mailer::later($row['email'], "Je e-mailadres bij {$game} is veranderd", "Dag {$row['username']},\n\nHet e-mailadres van je account bij {$game} is net veranderd.\nWas jij dit niet? Neem dan meteen contact op met de crew.\n\n{$game}");
        flash_to('/instellingen/account', 'good', 'Je e-mailadres is veranderd.');
    }

    public function password(): void
    {
        $row = $this->accountRow();
        $new = is_string($_POST['nieuw'] ?? null) ? $_POST['nieuw'] : '';
        $error = match (true) {
            !$this->passwordOk($row) => 'Je huidige wachtwoord klopt niet.',
            mb_strlen($new) < 8 => 'Kies een wachtwoord van minstens 8 tekens.',
            $new !== ($_POST['herhaal'] ?? null) => 'De twee nieuwe wachtwoorden zijn niet gelijk.',
            default => null,
        };
        if ($error !== null) {
            flash_to('/instellingen/account', 'info', $error);
        }
        Db::run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $row['id']]);
        Auth::remember((int) $row['id']);
        session_regenerate_id(true);
        flash_to('/instellingen/account', 'good', 'Je wachtwoord is veranderd.');
    }

    private function accountRow(): array
    {
        return Db::row('SELECT id, username, email, password_hash, name_changed_at FROM users WHERE id = ?', [Auth::player()->id]);
    }

    private function passwordOk(array $row): bool
    {
        return is_string($_POST['wachtwoord'] ?? null) && password_verify($_POST['wachtwoord'], $row['password_hash']);
    }

    /** Vanaf wanneer een nieuwe naam mag, of null als het nu al kan. */
    private function nameWait(array $row): ?string
    {
        if ($row['name_changed_at'] === null) {
            return null;
        }
        $from = strtotime($row['name_changed_at']) + (int) config('spelers.name_days') * 86400;

        return $from > time() ? day(date('Y-m-d H:i:s', $from)) : null;
    }
}
