<?php

/**
 * Installatie in de browser, zolang config/local.php nog niet bestaat.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

use App\Game\{Player, Role};

final class Installer
{
    private const string FILE = ROOT . '/config/local.php';

    public static function needed(): bool
    {
        return !is_file(self::FILE);
    }

    public static function handle(): void
    {
        $error = null;
        $checks = self::checks();
        $ready = array_all($checks, static fn (array $c): bool => $c[1]);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $ready) {
            $error = Csrf::valid() ? self::install() : 'De pagina was verlopen. Probeer het nog eens.';
        }

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        $content = View::partial('install', ['checks' => $checks, 'ready' => $ready, 'error' => $error]);
        echo View::partial('document', ['content' => $content, 'title' => 'Installatie']);
    }

    /** @return list<array{string, bool, string}> wat nodig is, of het in orde is, en wat je anders doet */
    private static function checks(): array
    {
        $writable = static fn (string $dir): bool => (is_dir(ROOT . $dir) || @mkdir(ROOT . $dir, 0775, true)) && is_writable(ROOT . $dir);

        return [
            ['PHP 8.5 of nieuwer', PHP_VERSION_ID >= 80500, 'Jouw versie is ' . PHP_VERSION . '. Kies een nieuwere in het paneel van je hosting.'],
            ['MySQL of MariaDB (pdo_mysql)', extension_loaded('pdo_mysql'), 'Zet de PHP-extensie pdo_mysql aan.'],
            ['Tekst met accenten (mbstring)', extension_loaded('mbstring'), 'Zet de PHP-extensie mbstring aan.'],
            ['Profielfoto\'s (gd met webp)', function_exists('imagewebp'), 'Zet de PHP-extensie gd aan.'],
            ['Map config is schrijfbaar', $writable('/config'), 'Geef de map config schrijfrechten (755 of 775).'],
            ['Map storage is schrijfbaar', $writable('/storage/logs'), 'Geef de map storage schrijfrechten (755 of 775).'],
            ['Map voor foto\'s is schrijfbaar', $writable('/' . basename(PUBLIC_ROOT) . '/uploads/avatars'), 'Geef de map uploads/avatars schrijfrechten (755 of 775).'],
        ];
    }

    /** Geeft een foutmelding terug, of logt de nieuwe beheerder in en stuurt door. */
    private static function install(): string
    {
        $db = ['host' => input('db_host') ?: 'localhost', 'port' => (int) (input('db_port') ?: 3306), 'name' => input('db_name'), 'user' => input('db_user'), 'pass' => is_string($_POST['db_pass'] ?? null) ? $_POST['db_pass'] : ''];
        $name = input('name');
        $email = strtolower(input('email'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $error = match (true) {
            $db['name'] === '' || $db['user'] === '' => 'Vul de naam en de gebruiker van je databank in.',
            !preg_match('/^[A-Za-z0-9_-]{4,20}$/', $name) => 'Kies een spelersnaam van 4 tot 20 letters of cijfers.',
            filter_var($email, FILTER_VALIDATE_EMAIL) === false => 'Dit e-mailadres klopt niet.',
            mb_strlen($password) < 8 => 'Kies een wachtwoord van minstens 8 tekens.',
            default => null,
        };
        if ($error !== null) {
            return $error;
        }

        set_time_limit(120);
        Config::set('db', $db);
        try {
            if (Migrator::tables() !== []) {
                return 'In deze databank staan al tabellen. Kies een lege databank.';
            }
        } catch (\PDOException $e) {
            return 'Geen verbinding met de databank. Kijk de gegevens na. (' . $e->getMessage() . ')';
        }
        try {
            Migrator::run();
            if (input('game') !== '') {
                Settings::set('name', mb_substr(input('game'), 0, 40));
            }
            $id = Player::create($name, $email, $password, 'male', Role::Admin);
        } catch (\Throwable $e) {
            error_log((string) $e);

            return 'De tabellen aanmaken is niet gelukt. Maak de databank leeg en probeer opnieuw. (' . $e->getMessage() . ')';
        }

        $host = preg_replace('/[^a-z0-9.:-]/i', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
        $local = preg_match('/^(localhost|127\.0\.0\.1)(:|$)/', $host) === 1;
        $https = !in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['', 'off'], true) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $config = [
            'debug' => false,
            'site_url' => ($https ? 'https://' : 'http://') . $host,
            'mail_driver' => $local ? 'log' : 'mail',
            'mail_from' => 'noreply@' . preg_replace('/^www\.|:\d+$/', '', $host),
            'db' => $db,
        ];
        file_put_contents(self::FILE, "<?php\n\n/**\n * Instellingen van deze server; hoort niet in git.\n */\n\nreturn " . var_export($config, true) . ";\n", LOCK_EX);
        @chmod(self::FILE, 0640);

        Auth::login($id);
        redirect('/');
    }
}
