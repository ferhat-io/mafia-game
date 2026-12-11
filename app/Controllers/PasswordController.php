<?php

/**
 * Wachtwoord vergeten: link aanvragen en een nieuw wachtwoord kiezen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Flash, View};
use App\Game\PasswordReset;

final class PasswordController
{
    public function forgot(): void
    {
        View::page('spelers/forgot', ['title' => 'Wachtwoord vergeten'], 'outgame');
    }

    public function request(): void
    {
        $email = strtolower(input('email'));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            Flash::keepInput('email');
            flash_to('/wachtwoord-vergeten', 'info', 'Dit e-mailadres klopt niet.');
        }
        if (PasswordReset::tooMany($ip)) {
            flash_to('/wachtwoord-vergeten', 'info', 'Te veel aanvragen. Wacht een kwartier en probeer het dan opnieuw.');
        }
        PasswordReset::request($email, $ip);
        flash_to('/wachtwoord-vergeten', 'good', 'Hoort er een account bij dit adres, dan krijg je zo een mail met een link. Kijk ook bij je ongewenste mail.');
    }

    public function choose(string $token): void
    {
        View::page('spelers/reset', ['title' => 'Nieuw wachtwoord', 'token' => $token, 'user' => PasswordReset::find($token)], 'outgame');
    }

    public function save(string $token): void
    {
        $password = is_string($_POST['nieuw'] ?? null) ? $_POST['nieuw'] : '';
        $error = match (true) {
            mb_strlen($password) < 8 => 'Kies een wachtwoord van minstens 8 tekens.',
            $password !== ($_POST['herhaal'] ?? null) => 'De twee wachtwoorden zijn niet gelijk.',
            default => null,
        };
        if ($error !== null) {
            flash_to('/wachtwoord-herstellen/' . rawurlencode($token), 'info', $error);
        }
        if (!PasswordReset::complete($token, $password)) {
            flash_to('/wachtwoord-vergeten', 'info', 'Deze link werkt niet meer. Vraag een nieuwe aan.');
        }
        flash_to('/?inloggen', 'good', 'Je nieuwe wachtwoord is bewaard. Log ermee in.');
    }
}
