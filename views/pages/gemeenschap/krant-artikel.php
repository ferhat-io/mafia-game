<?php

/**
 * Een artikel uit de krant.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 *
 * @var App\Game\Player $player
 * @var array           $article
 */

use App\Game\{Markup, Newspaper};

?>
<div class="mb-4 flex flex-wrap gap-2">
  <a href="/krant" class="knop-zacht"><?= icon('arrow-left', 'size-4') ?> De hele krant</a>
<?php if (App\Game\Admin\Rights::can($player, 'news')): ?>
  <form method="post" action="/krant/artikel/<?= (int) $article['id'] ?>/wissen" data-confirm="Wis je dit artikel? Dat kan je niet terugdraaien."><?= csrf_field() ?><button class="knop-zacht"><?= icon('trash-2', 'size-4') ?> Wissen</button></form>
<?php endif ?>
</div>
<article class="rounded-ui bg-[#e7dfcd] p-4 text-[#1c1813] shadow-2xl shadow-black sm:p-8">
  <?= partial('pages/gemeenschap/krant-kop') ?>
  <h1 class="mt-5 text-3xl font-black break-words sm:text-5xl"><?= e($article['title']) ?></h1>
  <p class="mt-2 font-serif text-sm italic">Door <?= e($article['author'] ?? 'de redactie') ?>, <?= day($article['created_at']) ?></p>
<?php if ($article['image'] !== ''): ?>
  <img src="<?= img($article['image']) ?>" alt="<?= e(Newspaper::PHOTOS[$article['image']] ?? '') ?>" class="mt-3 aspect-[5/2] w-full border border-black/40 object-cover contrast-125 grayscale">
<?php endif ?>
  <div class="opmaak mt-4 max-w-prose space-y-3 font-serif text-lg leading-relaxed [&_a]:!text-blood-700 [&_blockquote]:!text-black/70 [&>p:first-child]:first-letter:float-left [&>p:first-child]:first-letter:mr-2 [&>p:first-child]:first-letter:text-5xl [&>p:first-child]:first-letter:leading-[.85] [&>p:first-child]:first-letter:font-black"><?= Markup::html($article['body']) ?></div>
</article>
