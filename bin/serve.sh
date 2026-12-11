#!/bin/sh
# Start het spel op je eigen computer: http://127.0.0.1:8398
cd "$(dirname "$0")/.." || exit 1
echo "Het spel draait op http://127.0.0.1:8398 (stoppen met Ctrl+C)"
PHP_CLI_SERVER_WORKERS=4 exec php -S 127.0.0.1:8398 -t public bin/dev-router.php
