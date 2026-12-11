<?php

/**
 * Contacten, vrienden of zwarte lijst.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\ContactKind $kind
 */

use App\Game\{ContactKind, PlayerSearch};

$text = match ($kind) {
    ContactKind::Contact => ['Contacten', 'Een <b>contact</b> toevoegen', 'Spelers die je vaak nodig hebt, met een notitie voor jezelf.', 'Nog geen contacten. Voeg hieronder je eerste speler toe.', 'contact', ''],
    ContactKind::Friend => ['Vrienden', 'Een <b>vriend</b> toevoegen', 'Spelers die je vertrouwt. Stuur ze snel geld of een bericht.', 'Nog geen vrienden. Voeg hieronder iemand toe die je vertrouwt.', 'handshake', 'Meest <b>geliefd</b>'],
    default => ['Zwarte lijst', 'Iemand op de <b>zwarte lijst</b>', 'Wie hier staat, kan jou geen post sturen en niets op je prikbord hangen.', 'Je zwarte lijst is leeg. Niemand om wraak op te nemen.', 'ban', 'Meest <b>gehaat</b>'],
};
?>
<?= partial('partials/page-head', ['title' => $text[0], 'intro' => $text[2], 'image' => 'vastgoed', 'tiles' => $tiles]) ?>
<?= partial('partials/tabs', ['tabs' => [['Contacten', '/contacten'], ['Vrienden', '/contacten/vrienden'], ['Zwarte lijst', '/contacten/zwarte-lijst']]]) ?>

<?php if ($rows === []): ?>
<div class="mb-5"><?= partial('partials/empty', ['icon' => $text[4], 'text' => $text[3]]) ?></div>
<?php else: ?>
<section class="kaart mb-5 overflow-hidden">
  <ul>
<?php foreach ($rows as $row): $name = rawurlencode($row['username']); $online = PlayerSearch::isOnline($row['last_seen_at']); ?>
    <li class="rij lg:flex lg:items-center lg:gap-4">
      <div class="flex min-w-0 items-center gap-3 lg:flex-1">
        <span class="relative shrink-0">
          <img src="<?= e(avatar($row['avatar'])) ?>" alt="" class="size-12 rounded-full object-cover" loading="lazy">
<?php if ($online): ?>
          <span class="absolute right-0 bottom-0 size-3.5 rounded-full border-2 border-coal-900 bg-money"></span>
<?php endif ?>
        </span>
        <div class="min-w-0">
          <p class="truncate"><?= player_link($row['username']) ?></p>
          <p class="text-sm text-ash">Level <?= num($row['level']) ?>, <?= e($row['city']) ?>, <span class="<?= $online ? 'text-money' : '' ?>"><?= e(lcfirst(PlayerSearch::seen($row['last_seen_at']))) ?></span></p>
<?php if ($row['note'] !== ''): ?>
          <p class="break-words text-bone/90"><?= e($row['note']) ?></p>
<?php endif ?>
        </div>
      </div>
      <div class="mt-3 grid gap-2 sm:flex lg:mt-0 <?= $kind === ContactKind::Blocked ? 'grid-cols-2' : 'grid-cols-3' ?>">
<?php if ($kind === ContactKind::Blocked): ?>
        <a href="/aanvallen/<?= e($name) ?>" class="knop"><?= icon('swords', 'size-4') ?> Aanvallen</a>
<?php else: ?>
        <a href="/postvak/nieuw?aan=<?= e($name) ?>" class="knop-zacht px-2 sm:px-5"><?= icon('mail', 'size-4') ?> Bericht</a>
        <a href="/overmaken/<?= e($name) ?>" class="knop-zacht px-2 sm:px-5"><?= icon('banknote', 'size-4') ?> Geld</a>
<?php endif ?>
        <button type="button" class="knop-zacht px-2 sm:px-5" data-open="pas-<?= e($row['username']) ?>"><?= icon('pencil', 'size-4') ?> Meer</button>
      </div>
      <dialog id="pas-<?= e($row['username']) ?>" class="m-auto w-[min(26rem,calc(100vw-2rem))]" aria-label="<?= e($row['username']) ?> aanpassen">
        <div class="kaart-rood p-5">
          <div class="mb-3 flex items-center justify-between gap-3"><h2 class="truncate text-xl font-semibold"><?= e($row['username']) ?></h2><button type="button" data-close class="grid size-11 shrink-0 place-items-center rounded-ui hover:bg-white/10" aria-label="Sluiten"><?= icon('x', 'size-6') ?></button></div>
          <form method="post" action="/contacten/notitie" class="grid gap-3">
            <?= csrf_field() ?><input type="hidden" name="lijst" value="<?= $kind->value ?>"><input type="hidden" name="naam" value="<?= e($row['username']) ?>">
            <div><label class="veld-label" for="notitie-<?= e($row['username']) ?>">Notitie, alleen voor jou</label><input class="veld" id="notitie-<?= e($row['username']) ?>" name="notitie" maxlength="<?= (int) config('spelers.note_max') ?>" value="<?= e($row['note']) ?>"></div>
            <button class="knop">Bewaren</button>
          </form>
          <form method="post" action="/contacten/verwijderen" class="mt-2">
            <?= csrf_field() ?><input type="hidden" name="lijst" value="<?= $kind->value ?>"><input type="hidden" name="naam" value="<?= e($row['username']) ?>">
            <button class="knop-zacht w-full"><?= icon('user-minus', 'size-4') ?> Van de lijst halen</button>
          </form>
        </div>
      </dialog>
    </li>
<?php endforeach ?>
  </ul>
</section>
<?= $pager->links() !== '' ? '<div class="mb-5">' . $pager->links() . '</div>' : '' ?>
<?php endif ?>

<div class="grid gap-5 <?= $top === [] ? '' : 'md:grid-cols-2' ?>">
  <section class="kaart p-5">
    <h2 class="kop text-xl"><?= $text[1] ?></h2>
    <form method="post" action="/contacten/toevoegen" class="mt-4 grid gap-3">
      <?= csrf_field() ?>
      <input type="hidden" name="lijst" value="<?= $kind->value ?>">
      <div><label class="veld-label" for="naam">Naam van de speler</label><input class="veld" id="naam" name="naam" required maxlength="20" autocomplete="off" autocapitalize="off" value="<?= e(old('naam')) ?>"></div>
      <div><label class="veld-label" for="notitie">Notitie <span class="font-normal text-ash">(mag leeg, alleen jij ziet ze)</span></label><input class="veld" id="notitie" name="notitie" maxlength="<?= (int) config('spelers.note_max') ?>" value="<?= e(old('notitie')) ?>"></div>
      <button class="knop"><?= icon('user-plus', 'size-4') ?> Toevoegen</button>
    </form>
  </section>
<?php if ($top !== []): ?>
  <section class="kaart flex flex-col overflow-hidden">
    <h2 class="kop kaart-kop"><?= $text[5] ?></h2>
    <ol>
<?php foreach ($top as $i => $row): ?>
      <li class="rij flex items-center justify-between gap-3"><span class="truncate"><span class="mr-2 text-ash"><?= $i + 1 ?></span><?= player_link($row['username']) ?></span><span class="text-sm whitespace-nowrap text-ash"><?= num($row['total']) ?> keer</span></li>
<?php endforeach ?>
    </ol>
  </section>
<?php endif ?>
</div>
