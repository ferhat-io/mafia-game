<?php

/**
 * Filmische voorpagina, formulieren in een venster.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

$show = match (true) {
    old('new_username') !== '' || old('new_email') !== '' => 'meedoen',
    old('username') !== '' || isset($_GET['inloggen']) => 'inloggen',
    isset($_GET['meedoen']) => 'meedoen',
    default => '',
};
?>
<div class="relative isolate flex min-h-[calc(100dvh-var(--kop))] flex-col overflow-hidden bg-black">
  <img src="<?= img('skyline') ?>" alt="" class="absolute inset-x-0 top-0 -z-20 h-full w-full object-cover object-top opacity-90">
  <img src="<?= img('stralen') ?>" alt="" class="absolute bottom-0 left-1/2 -z-10 w-[1500px] max-w-none -translate-x-1/2 opacity-35">
  <header class="flex items-center justify-between px-5 py-4 sm:px-8">
    <p class="flex items-center gap-2 text-bone/90"><span class="size-2 rounded-full bg-money"></span><?= num($counts['online']) ?> spelers online</p>
    <button type="button" data-open="inloggen" class="knop-zacht !min-h-10 !px-4"><?= icon('log-in', 'size-4') ?> Inloggen</button>
  </header>

  <section class="flex flex-col items-center px-5 pt-6 text-center sm:pt-10">
<?php if ($show === '' && $flash !== []): ?>
    <div class="w-full max-w-md text-left"><?= partial('partials/flash', ['flash' => $flash]) ?></div>
<?php endif ?>
    <h1><?= partial('partials/logo', ['size' => 'text-[clamp(3.6rem,15vw,9rem)]']) ?></h1>
    <p class="mt-3 font-serif text-xl text-bone sm:text-2xl"><?= e(config('slogan')) ?></p>
    <button type="button" data-open="meedoen" class="knop mt-7 !min-h-14 !px-10 text-lg"><?= icon('play') ?> Speel gratis</button>
    <p class="mt-3 text-ash">Je begint met honderd dollar. De rest steel je zelf.</p>
  </section>

  <div class="relative mx-auto mt-auto flex w-full max-w-5xl items-end justify-center pt-6">
    <img src="<?= img('gangster') ?>" alt="" class="-mr-16 h-[clamp(170px,30vh,400px)] w-auto shrink-0 sm:-mr-[9%] sm:h-[clamp(170px,38vh,400px)]">
    <div class="relative z-10 -mb-2 w-[clamp(230px,46vw,500px)] shrink-0">
      <img src="<?= img('auto-voor') ?>" alt="" class="w-full">
      <span class="absolute top-[4%] left-[12.5%] aspect-square w-[26%] animate-pulse rounded-full bg-[radial-gradient(circle,rgb(255_240_205/.9),rgb(255_220_150/.25)_35%,transparent_68%)] mix-blend-screen"></span>
      <span class="absolute top-[4%] right-[16.5%] aspect-square w-[26%] animate-pulse rounded-full bg-[radial-gradient(circle,rgb(255_240_205/.9),rgb(255_220_150/.25)_35%,transparent_68%)] mix-blend-screen"></span>
    </div>
    <img src="<?= img('dame') ?>" alt="" class="-ml-16 h-[clamp(165px,29vh,390px)] w-auto shrink-0 sm:-ml-[6%] sm:h-[clamp(165px,37vh,390px)]">
  </div>
  <footer class="relative z-20 border-t border-blood-700 bg-black px-4 py-3"><?= partial('partials/footer-links') ?><?= partial('partials/credit') ?></footer>
</div>

<?php foreach (['inloggen' => ['Welkom <b>terug</b>', 'login-form', 'meedoen', 'Nog geen account?'], 'meedoen' => ['Word een <b>maffioso</b>', 'register-form', 'inloggen', 'Ik heb al een account']] as $id => [$head, $form, $other, $link]): ?>
<dialog id="<?= $id ?>" aria-label="<?= $id === 'inloggen' ? 'Inloggen' : 'Account maken' ?>" <?= $show === $id ? 'data-show' : '' ?> class="m-auto w-[min(26rem,calc(100vw-2rem))] max-h-[calc(100dvh-2rem)] overflow-y-auto">
  <div class="kaart-rood p-6">
    <div class="mb-4 flex items-center justify-between"><h2 class="kop text-2xl font-semibold"><?= $head ?></h2><button type="button" data-close class="grid size-11 place-items-center rounded-ui hover:bg-white/10" aria-label="Sluiten"><?= icon('x', 'size-6') ?></button></div>
<?php if ($show === $id): ?><?= partial('partials/flash', ['flash' => $flash]) ?><?php endif ?>
    <?= partial('partials/' . $form) ?>
    <button type="button" data-close data-open="<?= $other ?>" class="mt-4 w-full text-center text-ash underline underline-offset-4 hover:text-white"><?= $link ?></button>
  </div>
</dialog>
<?php endforeach ?>
