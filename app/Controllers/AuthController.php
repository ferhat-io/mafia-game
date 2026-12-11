<?php

/**
 * Inloggen, uitloggen en een account maken.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Auth, Db, Flash};
use App\Game\{Invite, Player, Profile};

final class AuthController
{
    public function login(): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $tries = (int) Db::value('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE', [$ip]);
        if ($tries >= config('login_attempts')) {
            $this->fail('Te veel pogingen. Wacht een kwartier en probeer het dan opnieuw.', 'username');
        }

        $user = Db::row("SELECT id, password_hash FROM users WHERE username = ? AND role <> 'npc'", [input('username')]);
        if ($user === null || !password_verify($_POST['password'] ?? '', $user['password_hash'])) {
            Db::run('INSERT INTO login_attempts (ip, created_at) VALUES (?, NOW())', [$ip]);
            $this->fail('Deze naam en dit wachtwoord horen niet bij elkaar.', 'username');
        }

        Auth::login((int) $user['id']);
        redirect('/');
    }

    public function register(): void
    {
        $name = input('new_username');
        $email = strtolower(input('new_email'));
        $password = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $gender = input('new_gender') === 'female' ? 'female' : 'male';

        $error = match (true) {
            !preg_match('/^[A-Za-z0-9_-]{4,20}$/', $name) => 'Kies een naam van 4 tot 20 letters of cijfers.',
            filter_var($email, FILTER_VALIDATE_EMAIL) === false => 'Dit e-mailadres klopt niet.',
            mb_strlen($password) < 8 => 'Kies een wachtwoord van minstens 8 tekens.',
            Db::value('SELECT 1 FROM users WHERE username = ?', [$name]) !== null, Profile::nameReserved($name) => 'Deze naam is al bezet. Kies een andere.',
            Db::value('SELECT 1 FROM users WHERE email = ?', [$email]) !== null => 'Dit e-mailadres heeft al een account. Log in.',
            default => null,
        };
        if ($error !== null) {
            $this->fail($error, 'new_username', 'new_email', 'new_gender');
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $id = Player::create($name, $email, $password, $gender);
        Db::run('UPDATE users SET register_ip = ? WHERE id = ?', [$ip, $id]);
        Invite::registered($id, $name, $ip);

        Auth::login($id);
        redirect('/');
    }

    public function logout(): void
    {
        Auth::logout();
        redirect('/');
    }

    private function fail(string $text, string ...$keep): never
    {
        Flash::add('bad', $text);
        Flash::keepInput(...$keep);
        redirect('/');
    }
}
