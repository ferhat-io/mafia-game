/**
 * Aftellingen, vensters en korte meldingen.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

const pad = (n) => String(n).padStart(2, '0');

// Aftelling: bij nul laadt de pagina opnieuw.
document.querySelectorAll('[data-countdown]').forEach((el) => {
  const end = Date.now() + Number(el.dataset.countdown) * 1000;
  const tick = () => {
    const s = Math.max(0, Math.round((end - Date.now()) / 1000));
    if (s === 0) {
      location.reload();
      return;
    }
    const h = Math.floor(s / 3600);
    const m = Math.floor((s % 3600) / 60);
    el.textContent = s < 60 ? `${s} sec` : h ? `${h}:${pad(m)}:${pad(s % 60)}` : `${m}:${pad(s % 60)}`;
    setTimeout(tick, 1000);
  };
  tick();
});

// Vensters openen en sluiten.
document.addEventListener('click', (event) => {
  const open = event.target.closest('[data-open]');
  if (open) {
    document.getElementById(open.dataset.open)?.showModal();
  }
  const close = event.target.closest('[data-close]');
  if (close || event.target.tagName === 'DIALOG') {
    (close ?? event.target).closest('dialog')?.close();
  }
});

// Tabbladen: knoppen met data-tab tonen het vak met dat id.
document.querySelectorAll('[data-tabs]').forEach((group) => {
  const buttons = group.querySelectorAll('[data-tab]');
  const show = (id) => buttons.forEach((b) => {
    const on = b.dataset.tab === id;
    b.setAttribute('aria-selected', on);
    document.getElementById(b.dataset.tab).hidden = !on;
  });
  buttons.forEach((b) => b.addEventListener('click', () => show(b.dataset.tab)));
});

// Het gekozen tabblad schuift in beeld.
document.querySelectorAll('nav .tab[aria-current]').forEach((tab) => {
  tab.parentElement.scrollLeft = tab.offsetLeft - tab.parentElement.offsetLeft - (tab.parentElement.clientWidth - tab.clientWidth) / 2;
});

// Energie kiezen in de sportschool.
document.querySelectorAll('[data-energy]').forEach((b) => b.addEventListener('click', () => {
  b.closest('form').elements.energy.value = b.dataset.energy;
}));

// Formulieren met data-confirm vragen eerst een bevestiging; daarna maar één keer versturen.
document.querySelectorAll('form').forEach((form) => form.addEventListener('submit', (event) => {
  const text = event.submitter?.dataset.confirm ?? form.dataset.confirm;
  if (text && !form.dataset.ok) {
    event.preventDefault();
    const box = document.getElementById('bevestig');
    document.getElementById('bevestig-tekst').textContent = text;
    box.returnValue = '';
    box.onclose = () => {
      if (box.returnValue === 'ja') {
        form.dataset.ok = '1';
        form.requestSubmit(event.submitter);
      }
    };
    box.showModal();
    return;
  }
  form.querySelectorAll('button:not([type=button])').forEach((b) => setTimeout(() => { b.disabled = true; }));
}));

let timer;
function toast(text) {
  const box = document.getElementById('toast');
  box.textContent = text;
  box.hidden = false;
  clearTimeout(timer);
  timer = setTimeout(() => { box.hidden = true; }, 2600);
}

// Knoppen die een getal invullen: data-fill="veldnaam:waarde".
document.querySelectorAll('[data-fill]').forEach((b) => b.addEventListener('click', () => {
  const [name, value] = b.dataset.fill.split(':');
  b.closest('form').elements[name].value = value;
}));

document.querySelectorAll('dialog[data-show]').forEach((d) => d.showModal());
