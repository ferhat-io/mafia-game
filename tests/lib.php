<?php

/**
 * Testhulp: proefspelers die via HTTP spelen tegen de draaiende server.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Db;
use App\Game\{Player, Role};

define('BASE', getenv('SPEL_URL') ?: 'http://127.0.0.1:8398');

final class Client
{
    private array $cookies = [];
    public string $html = '';
    public int $status = 0;
    public string $path = '';

    /** @var list<string> extra kopregels bij elke aanvraag */
    public array $headers = [];

    public function __construct(public readonly int $id = 0, public readonly string $name = '')
    {
    }

    public function get(string $path): self
    {
        return $this->request($path);
    }

    /** Verstuurt een formulier met de juiste sleutel. */
    public function post(string $path, array $data = [], bool $token = true): self
    {
        if ($token) {
            preg_match('/name="_token" value="([^"]+)"/', $this->request('/')->html, $m);
            $data['_token'] = $m[1] ?? '';
        }

        return $this->request($path, $data);
    }

    /** Tekst van de meldingen bovenaan. */
    public function flash(): string
    {
        preg_match_all('#<div role="status"[^>]*>(.*?)</div>#s', $this->html, $m);

        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(implode(' ', $m[1])))));
    }

    /** Zichtbare tekst van de pagina. */
    public function text(): string
    {
        return trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $this->html)))));
    }

    /** Kolom van deze speler in de databank. */
    public function stat(string $column): mixed
    {
        return Db::value("SELECT {$column} FROM players WHERE user_id = ?", [$this->id]);
    }

    /** Past kolommen van deze speler aan. */
    public function set(array $columns): self
    {
        foreach ($columns as $column => $value) {
            Db::run("UPDATE players SET {$column} = ? WHERE user_id = ?", [$value, $this->id]);
        }

        return $this;
    }

    private function request(string $path, ?array $data = null, int $hops = 0): self
    {
        $curl = curl_init(BASE . $path);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => $this->headers,
            CURLOPT_COOKIE => implode('; ', array_map(static fn (string $k, string $v): string => "{$k}={$v}", array_keys($this->cookies), $this->cookies)),
        ]);
        if ($data !== null) {
            $files = array_filter($data, static fn (mixed $v): bool => $v instanceof CURLFile) !== [];
            curl_setopt($curl, CURLOPT_POSTFIELDS, $files ? $data : http_build_query($data));
        }
        $raw = (string) curl_exec($curl);
        $size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
        $this->status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $headers = substr($raw, 0, $size);
        $this->html = substr($raw, $size);
        $this->path = $path;
        preg_match_all('/^set-cookie:\s*([^=]+)=([^;]*)/mi', $headers, $m, PREG_SET_ORDER);
        foreach ($m as [, $k, $v]) {
            $this->cookies[$k] = $v;
        }
        if (preg_match('/^location:\s*(\S+)/mi', $headers, $m) && $hops < 5) {
            return $this->request(str_replace(BASE, '', $m[1]), null, $hops + 1);
        }
        if ($this->status >= 500 || preg_match('/(Warning|Notice|Deprecated|Fatal error|Uncaught)\b.{0,160}/', $this->html, $e)) {
            check("geen PHP-fout op {$path}", false, $e[0] ?? (string) $this->status);
        }

        return $this;
    }
}

$GLOBALS['__test'] = ['ok' => 0, 'fail' => 0, 'players' => []];

/** Maakt een verse proefspeler en logt hem in; kies een naam die met je groep begint. */
function player(string $name, array $set = [], Role $role = Role::Member): Client
{
    Db::run('DELETE FROM users WHERE username = ?', [$name]);
    $password = bin2hex(random_bytes(8));
    $id = Player::create($name, strtolower($name) . '@example.test', $password, 'male', $role);
    $GLOBALS['__test']['players'][] = $id;
    $client = new Client($id, $name);
    $client->set($set);
    $client->post('/inloggen', ['username' => $name, 'password' => $password]);
    check("{$name} is ingelogd", str_contains($client->html, 'Uitloggen'));

    return $client;
}

function check(string $label, bool $ok, string $detail = ''): void
{
    $GLOBALS['__test'][$ok ? 'ok' : 'fail']++;
    if (!$ok) {
        echo "FOUT  {$label}", $detail !== '' ? "  ({$detail})" : '', "\n";
    }
}

register_shutdown_function(static function (): void {
    foreach ($GLOBALS['__test']['players'] as $id) {
        Db::run('DELETE FROM users WHERE id = ?', [$id]);
    }
    echo basename($_SERVER['argv'][0] ?? ''), ": {$GLOBALS['__test']['ok']} goed, {$GLOBALS['__test']['fail']} fout\n";
    if ($GLOBALS['__test']['fail'] > 0) {
        exit(1);
    }
});
