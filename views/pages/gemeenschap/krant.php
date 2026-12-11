<?php

/**
 * De krant: artikels, het politierapport en zoekertjes.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var list<array>     $articles
 * @var App\Core\Pager  $pager
 * @var list<array>     $ads
 * @var array           $report
 */

use App\Game\{Markup, Newspaper};

$lead = $pager->page === 1 ? array_shift($articles) : null;
$ink = 'font-bold text-blood-700 underline underline-offset-2 hover:text-blood-500';
$facts = array_filter([
    $report['loot'] === null ? null : 'Grootste slag van de dag: ' . player_link($report['loot']['username'], $ink) . ' haalde <b>' . cash($report['loot']['cash']) . '</b> binnen met ' . e($report['loot']['crime']) . '.',
    $report['jailed'] === 0 ? 'Vandaag werd er niemand opgepakt. De politie noemt dat een succes.' : 'De politie pakte vandaag <b>' . num($report['jailed']) . '</b> ' . ($report['jailed'] === 1 ? 'verdachte' : 'verdachten') . ' op.',
    $report['newest'] === null ? null : 'Net aangekomen in de stad: ' . player_link($report['newest'], $ink) . '. Hou je portefeuille vast.',
]);
?>
<?= partial('partials/page-head', [
    'title' => 'Krant',
    'intro' => 'Lees wat er in de stad gebeurt of zet zelf een advertentie. Iedereen die de krant openslaat, ziet ze.',
    'image' => 'krant',
    'tiles' => [['Zoekertjes', num(count($ads)), 'megaphone'], ['Prijs advertentie', cash(config('gemeenschap.ad_price')), 'banknote']],
]) ?>
<div class="mb-4 flex flex-wrap gap-2">
  <a href="/krant/adverteren" class="knop"><?= icon('megaphone', 'size-4') ?> Adverteren</a>
<?php if ($ads !== []): ?>
  <a href="#zoekertjes" class="knop-zacht"><?= icon('tag', 'size-4') ?> Zoekertjes</a>
<?php endif ?>
</div>

<div class="krantpapier rounded-ui bg-[#e7dfcd] p-4 text-[#1c1813] shadow-2xl shadow-black sm:p-8">
  <?= partial('pages/gemeenschap/krant-kop') ?>
  <div class="mt-5 grid gap-x-8 gap-y-6 md:grid-cols-[minmax(0,1fr)_15rem]">
    <div class="min-w-0">
<?php if ($lead !== null): ?>
      <article>
        <h2 class="text-3xl font-black sm:text-5xl"><a href="/krant/artikel/<?= (int) $lead['id'] ?>" class="hover:underline"><?= e($lead['title']) ?></a></h2>
        <p class="mt-2 font-serif text-sm italic">Door <?= e($lead['author'] ?? 'de redactie') ?>, <?= day($lead['created_at']) ?></p>
<?php if ($lead['image'] !== ''): ?>
        <img src="<?= img($lead['image']) ?>" alt="<?= e(Newspaper::PHOTOS[$lead['image']] ?? '') ?>" class="mt-3 aspect-[5/2] w-full border border-black/40 object-cover contrast-125 grayscale">
<?php endif ?>
        <div class="opmaak mt-4 space-y-3 font-serif text-base leading-relaxed lg:columns-2 lg:gap-8 [&_a]:!text-blood-700 [&_blockquote]:!text-black/70 [&>p:first-child]:first-letter:float-left [&>p:first-child]:first-letter:mr-2 [&>p:first-child]:first-letter:text-5xl [&>p:first-child]:first-letter:leading-[.85] [&>p:first-child]:first-letter:font-black"><?= Markup::html($lead['body']) ?></div>
      </article>
<?php elseif ($articles === []): ?>
      <p class="py-6 font-serif text-lg italic">De drukpers staat stil. De redactie werkt aan een nieuw verhaal.</p>
<?php endif ?>
    </div>
    <aside class="flex flex-col border-y-2 border-black/80 py-3 md:border-y-0 md:border-l md:border-black/40 md:py-0 md:pl-6">
      <h3 class="text-xl font-black">Politierapport</h3>
      <ul class="mt-2 grid gap-3 font-serif">
<?php foreach ($facts as $fact): ?>
        <li class="border-t border-black/30 pt-3"><?= $fact ?></li>
<?php endforeach ?>
      </ul>
      <a href="/krant/adverteren" class="mt-4 grid flex-1 place-items-center border-2 border-dashed border-black/50 px-4 py-5 text-center font-serif hover:bg-black/5"><span><b class="block text-lg">Hier kon jouw advertentie staan</b><span class="text-sm italic"><?= cash(config('gemeenschap.ad_price')) ?> voor <?= (int) config('gemeenschap.ad_days') ?> dagen</span></span></a>
    </aside>
  </div>

<?php if ($articles !== []): ?>
  <div class="mt-6 grid gap-x-8 gap-y-6 border-t-2 border-black/80 pt-5 sm:grid-cols-2">
<?php foreach ($articles as $article): ?>
    <article>
      <h3 class="text-xl font-black"><a href="/krant/artikel/<?= (int) $article['id'] ?>" class="hover:underline"><?= e($article['title']) ?></a></h3>
<?php if ($article['image'] !== ''): ?>
      <img src="<?= img($article['image']) ?>" alt="<?= e(Newspaper::PHOTOS[$article['image']] ?? '') ?>" loading="lazy" class="mt-2 aspect-[5/2] w-full border border-black/40 object-cover contrast-125 grayscale">
<?php endif ?>
      <p class="mt-2 font-serif"><?= e(Markup::plain($article['body'], $article['image'] === '' ? 420 : 190)) ?></p>
      <a href="/krant/artikel/<?= (int) $article['id'] ?>" class="inline-flex min-h-11 items-center <?= $ink ?>">Lees verder</a>
    </article>
<?php endforeach ?>
  </div>
<?php endif ?>

  <section id="zoekertjes" class="mt-6 scroll-mt-32 border-t-4 border-double border-black/80 pt-5">
    <h2 class="text-2xl font-black">Zoekertjes</h2>
<?php if ($ads === []): ?>
    <p class="mt-2 font-serif italic">Deze ruimte is nog te huur. Voor <?= cash(config('gemeenschap.ad_price')) ?> staat jouw advertentie hier <?= (int) config('gemeenschap.ad_days') ?> dagen.</p>
<?php else: ?>
    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
<?php foreach ($ads as $ad): $own = (int) $ad['user_id'] === $player->id; ?>
      <div class="flex min-w-0 flex-col border-2 border-black/70 p-4">
        <h3 class="text-lg font-black break-words"><?= e($ad['title']) ?></h3>
        <p class="mt-1 flex-1 font-serif break-words"><?= nl2br(e($ad['body']), false) ?></p>
        <p class="mt-3 border-t border-black/30 pt-2 text-sm"><?= player_link($ad['username'], $ink) ?>, <?= ago($ad['created_at']) ?></p>
<?php if ($own || $player->role->isStaff()): ?>
        <form method="post" action="/krant/advertentie/<?= (int) $ad['id'] ?>/wissen" data-confirm="Haal je deze advertentie weg? Het geld krijg je niet terug."><?= csrf_field() ?><button class="inline-flex min-h-11 items-center gap-1.5 text-sm <?= $ink ?>"><?= icon('trash-2', 'size-4') ?> Weghalen</button></form>
<?php endif ?>
      </div>
<?php endforeach ?>
    </div>
<?php endif ?>
  </section>
</div>
<?= $pager->links() ?>

<?php if (App\Game\Admin\Rights::can($player, 'news')): ?>
<form id="crew" method="post" action="/krant/artikel" class="kaart mt-5 grid scroll-mt-32 gap-4 p-5">
  <h2 class="kop text-xl">Nieuw <b>artikel</b></h2>
  <?= csrf_field() ?>
  <div>
    <label class="veld-label" for="title">Titel</label>
    <input class="veld" id="title" name="title" required maxlength="120" value="<?= e(old('title')) ?>">
  </div>
  <div>
    <label class="veld-label" for="image">Foto</label>
    <select class="veld" id="image" name="image">
      <option value="">Geen foto</option>
<?php foreach (Newspaper::PHOTOS as $file => $caption): ?>
      <option value="<?= e($file) ?>" <?= old('image') === $file ? 'selected' : '' ?>><?= e($caption) ?></option>
<?php endforeach ?>
    </select>
  </div>
  <?= partial('pages/gemeenschap/tekstveld', ['label' => 'Tekst', 'value' => old('body')]) ?>
  <div><button class="knop max-sm:w-full"><?= icon('newspaper', 'size-4') ?> In de krant zetten</button></div>
</form>
<?php endif ?>
