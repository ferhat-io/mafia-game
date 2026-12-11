/**
 * Speelt in het casino zonder de pagina te herladen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
const screen = document.getElementById('scherm');
let busy = false;

// Het gekozen tabblad in beeld op gsm.
document.querySelector('.tab[aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' });

const buttons = (off) => document.querySelectorAll('form[data-casino] button').forEach((b) => { b.disabled = off; });
const wait = (ms) => new Promise((done) => { setTimeout(done, ms); });

// Boven de 10.000 eerst vragen, een keer per inzet.
document.querySelectorAll('form[data-casino] [name="bet"]').forEach((field) => {
  const form = field.form;
  const ask = () => {
    const bet = Number.parseInt(field.value.replace(/\D/g, ''), 10) || 0;
    const text = `Zet je $${new Intl.NumberFormat('nl-BE').format(bet)} in?`;
    if (form.dataset.confirm !== text) {
      delete form.dataset.ok;
      delete form.dataset.confirm;
    }
    if (bet > 10000) {
      form.dataset.confirm = text;
    }
  };
  form.addEventListener('input', ask);
  form.addEventListener('click', (event) => { if (event.target.closest('[data-fill]')) setTimeout(ask); });
  ask();
});

document.addEventListener('submit', async (event) => {
  const form = event.target.closest('form[data-casino]');
  if (!form || !screen || event.defaultPrevented) {
    return;
  }
  event.preventDefault();
  if (busy) {
    return;
  }
  busy = true;
  const body = new URLSearchParams(new FormData(form, event.submitter));
  const path = form.getAttribute('action');
  const box = screen.getBoundingClientRect();
  if (!screen.contains(form) && (box.top < 100 || box.top > innerHeight / 3)) {
    screen.scrollIntoView({ block: 'start', behavior: calm ? 'auto' : 'smooth' });
  }
  screen.classList.add('draait');
  buttons(true);

  try {
    const [response] = await Promise.all([fetch(path, { method: 'POST', body, headers: { 'X-Casino': '1' } }), wait(calm ? 0 : 250)]);
    const answer = await response.json();
    screen.innerHTML = answer.screen;
    screen.classList.remove('draait');
    buttons(true);
    await wait(calm ? 0 : Number(screen.firstElementChild?.dataset.wacht ?? 0));
    const cash = document.querySelector('header .text-money');
    if (cash) {
      cash.textContent = answer.cash;
    }
    const crystals = cash?.nextElementSibling?.lastChild;
    if (crystals) {
      crystals.textContent = answer.crystals;
    }
    buttons(false);
    busy = false;
    if (screen.contains(document.activeElement) || document.activeElement === document.body) {
      screen.querySelector(`form[action="${path}"] button`)?.focus({ preventScroll: true });
    }
  } catch {
    // Sessie verlopen of in de cel: de pagina legt het uit.
    location.reload();
  }
});
