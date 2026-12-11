<?php

/**
 * Installatie: controle van de server en de gegevens van de databank.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var list<array{string, bool, string}> $checks
 * @var bool        $ready
 * @var string|null $error
 */

$value = static fn (string $key, string $default = ''): string => e(is_string($_POST[$key] ?? null) ? $_POST[$key] : $default);
?>
<div class="rook min-h-dvh px-4 py-8">
  <main class="mx-auto grid max-w-2xl gap-4">
    <div>
      <?= partial('partials/logo', ['size' => 'text-4xl sm:text-5xl']) ?>
      <h1 class="kop mt-4 text-2xl font-semibold">Zet je eigen <b>spel</b> klaar</h1>
      <p class="mt-1 text-bone/85">Nog een minuut. Je hebt een lege databank nodig; die maak je in het paneel van je hosting.</p>
    </div>
<?php if ($error !== null): ?>
    <div role="alert" class="flex items-start gap-3 rounded-ui border border-blood-500 bg-blood-900/80 px-4 py-3"><?= icon('siren', 'mt-0.5 size-5 text-blood-400') ?><p class="min-w-0 break-words"><?= e($error) ?></p></div>
<?php endif ?>
<?php if (!$ready): ?>
    <section class="kaart-rood p-5">
      <h2 class="text-xl font-semibold">Je server is nog niet klaar</h2>
      <ul class="mt-3 grid gap-3">
<?php foreach ($checks as [$label, $ok, $help]): ?>
        <li class="flex items-start gap-3"><?= $ok ? icon('circle-check', 'mt-0.5 size-5 text-money') : icon('circle-x', 'mt-0.5 size-5 text-blood-400') ?><span><b><?= e($label) ?></b><?= $ok ? '' : '<span class="block text-ash">' . e($help) . '</span>' ?></span></li>
<?php endforeach ?>
      </ul>
      <a href="/" class="knop mt-5">Opnieuw kijken</a>
    </section>
<?php else: ?>
    <form method="post" action="/" class="grid gap-4">
      <?= csrf_field() ?>
      <section class="kaart grid gap-4 p-5 sm:grid-cols-2">
        <h2 class="kop text-xl sm:col-span-2">De <b>databank</b></h2>
        <div><label class="veld-label" for="db_name">Naam</label><input class="veld" id="db_name" name="db_name" required autocomplete="off" value="<?= $value('db_name') ?>"></div>
        <div><label class="veld-label" for="db_user">Gebruiker</label><input class="veld" id="db_user" name="db_user" required autocomplete="off" value="<?= $value('db_user') ?>"></div>
        <div class="sm:col-span-2"><label class="veld-label" for="db_pass">Wachtwoord</label><input class="veld" id="db_pass" name="db_pass" type="password" autocomplete="off"></div>
        <div><label class="veld-label" for="db_host">Server</label><input class="veld" id="db_host" name="db_host" value="<?= $value('db_host', 'localhost') ?>"></div>
        <div><label class="veld-label" for="db_port">Poort</label><input class="veld" id="db_port" name="db_port" inputmode="numeric" value="<?= $value('db_port', '3306') ?>"></div>
      </section>
      <section class="kaart grid gap-4 p-5 sm:grid-cols-2">
        <h2 class="kop text-xl sm:col-span-2">Het spel en <b>jij</b></h2>
        <div class="sm:col-span-2"><label class="veld-label" for="game">Naam van het spel</label><input class="veld" id="game" name="game" maxlength="40" value="<?= $value('game', 'Mafia Game') ?>"></div>
        <div><label class="veld-label" for="name">Jouw naam in het spel</label><input class="veld" id="name" name="name" required minlength="4" maxlength="20" value="<?= $value('name') ?>"></div>
        <div><label class="veld-label" for="email">E-mailadres</label><input class="veld" id="email" name="email" type="email" required value="<?= $value('email') ?>"></div>
        <div class="sm:col-span-2"><label class="veld-label" for="password">Wachtwoord</label><input class="veld" id="password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="Minstens 8 tekens"></div>
        <p class="text-ash sm:col-span-2">Dit wordt de beheerder. Het beheer vind je straks in het menu onder Alles.</p>
      </section>
      <button class="knop !min-h-12 text-lg"><?= icon('play') ?> Installeren</button>
    </form>
<?php endif ?>
  </main>
</div>
