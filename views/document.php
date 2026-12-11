<?php

/**
 * Omhulsel van elke pagina.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var string $content
 * @var string $title
 */

?>
<!doctype html>
<html lang="nl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#050505">
  <title><?= e($title === '' ? config('name') : $title . ' · ' . config('name')) ?></title>
  <link rel="icon" href="/favicon.ico">
  <link rel="preload" href="/assets/fonts/anton.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
  <script type="module" src="<?= asset('js/app.js') ?>"></script>
</head>
<body class="[--kop:0px]">
<?= $content ?>
<div id="toast" role="status" hidden class="fixed inset-x-4 bottom-24 z-50 mx-auto w-max max-w-[calc(100%-2rem)] rounded-ui border border-coal-600 bg-coal-800 px-4 py-3 text-sm font-semibold shadow-xl"></div>
<dialog id="bevestig" class="m-auto w-[min(24rem,calc(100vw-2rem))]" aria-labelledby="bevestig-tekst">
  <form method="dialog" class="kaart-rood p-6 text-center">
    <p id="bevestig-tekst" class="text-lg"></p>
    <div class="mt-5 grid grid-cols-2 gap-3"><button value="nee" class="knop-zacht">Annuleren</button><button value="ja" class="knop">Doorgaan</button></div>
  </form>
</dialog>
</body>
</html>
