<?php

/**
 * Koppelt paden aan controllers en bewaakt de toegang.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    /**
     * @param string $access player, guest, staff, admin of any
     * @param bool   $free   alleen voor spelers die niet vastzitten, in het ziekenhuis liggen of reizen
     */
    public function get(string $path, array $handler, string $access = 'player', bool $free = false): void
    {
        $this->routes['GET'][$path] = [$handler, $access, $free];
    }

    public function post(string $path, array $handler, string $access = 'player', bool $free = false): void
    {
        $this->routes['POST'][$path] = [$handler, $access, $free];
    }

    public function dispatch(string $method, string $path): void
    {
        [$handler, $access, $free, $params] = $this->match($method === 'HEAD' ? 'GET' : $method, $path) ?? [null, 'any', false, []];
        $player = Auth::player();

        if ($handler === null) {
            http_response_code(404);
            View::page('not-found', ['title' => 'Niet gevonden']);

            return;
        }
        if ($method === 'POST' && !Csrf::valid()) {
            Flash::add('bad', 'Je sessie was verlopen. Probeer het nog eens.');
            redirect('/');
        }
        if ($access === 'guest' && $player !== null) {
            redirect('/');
        }
        if (!in_array($access, ['any', 'guest'], true)) {
            if ($player === null) {
                Flash::add('info', 'Log eerst in om verder te spelen.');
                redirect('/?inloggen');
            }
            if ($player->fedSeconds > 0 && $path !== '/uitloggen') {
                View::page('fed-jail', ['title' => 'Federale gevangenis']);

                return;
            }
            $allowed = match ($access) {
                'staff' => $player->role->isStaff(),
                'admin' => $player->role === \App\Game\Role::Admin,
                default => true,
            };
            if (!$allowed) {
                http_response_code(404);
                View::page('not-found', ['title' => 'Niet gevonden']);

                return;
            }
            if ($free && $player->blocked !== null) {
                if ($method === 'POST') {
                    Flash::add('info', $player->blocked['text'] . '. Dat kan nu niet.');
                    redirect('/');
                }
                View::page('blocked', ['title' => $player->blocked['text'], 'blocked' => $player->blocked]);

                return;
            }
        }

        [$class, $action] = $handler;
        (new $class())->$action(...$params);
    }

    private function match(string $method, string $path): ?array
    {
        foreach ($this->routes[$method] ?? [] as $pattern => [$handler, $access, $free]) {
            $regex = '#^' . preg_replace('#\{\w+\}#', '([^/]+)', $pattern) . '$#';
            if (preg_match($regex, $path, $m)) {
                return [$handler, $access, $free, array_map(rawurldecode(...), array_slice($m, 1))];
            }
        }

        return null;
    }
}
