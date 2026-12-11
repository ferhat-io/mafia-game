/**
 * Beheer: bevestigingen die zeggen wat er precies gebeurt, en een voorbeeld van de slaagkans.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

const num = (n) => new Intl.NumberFormat('nl-BE').format(n);
const whole = (field) => Number.parseInt(String(field?.value ?? '').replace(/\D/g, ''), 10) || 0;
const picked = (select) => (select.selectedOptions[0]?.textContent ?? '').trim();
const isTake = (form) => form.elements.way.value === 'take';

// Bijvoorbeeld "$5.000 en 3 kristallen".
const money = (form) => {
  const cash = whole(form.elements.cash);
  const crystals = whole(form.elements.crystals);
  const parts = [cash > 0 ? `$${num(cash)}` : '', crystals > 0 ? `${num(crystals)} ${crystals === 1 ? 'kristal' : 'kristallen'}` : ''];
  return parts.filter(Boolean).join(' en ') || 'niets';
};

// Per soort formulier de zin voor het bevestigingsvenster.
const sentences = {
  geld: (form, name) => (isTake(form) ? `Neem je ${money(form)} af van ${name}?` : `Geef je ${money(form)} aan ${name}?`),
  voorwerp: (form, name) => {
    const what = `${num(whole(form.elements.quantity))} x ${picked(form.elements.namedItem('item'))}`;
    return isTake(form) ? `Neem je ${what} af van ${name}?` : `Geef je ${what} aan ${name}?`;
  },
  straf: (form, name) => {
    const kind = form.querySelector('[name=kind]:checked')?.closest('label').querySelector('b').textContent ?? '';
    return `Geef je ${name} deze straf: ${kind.toLowerCase()}, ${picked(form.elements.hours).split(',')[0].toLowerCase()}?`;
  },
  rol: (form, name) => `Geef je ${name} de rol van ${picked(form.elements.role).toLowerCase()}?`,
  iedereen: (form) => `Geef je ${money(form)} aan: ${picked(form.elements.group).toLowerCase()}? Dat kan je niet terugdraaien.`,
  bericht: (form) => `Stuur je dit als ${form.elements.way.value === 'mail' ? 'post' : 'gebeurtenis'} naar: ${picked(form.elements.to).toLowerCase()}?`,
};

document.querySelectorAll('form[data-zin]').forEach((form) => {
  const update = () => { form.dataset.confirm = sentences[form.dataset.zin](form, form.dataset.naam); };
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();
});

// De slaagkans van een misdaad, terwijl je de getallen aanpast.
document.querySelectorAll('[data-kans]').forEach((box) => {
  const form = box.closest('form');
  const read = (name) => Number.parseFloat(form.elements[name].value.replace(',', '.')) || 0;
  const update = () => box.querySelectorAll('[data-will]').forEach((el) => {
    const chance = Number(el.dataset.will) * read('will_factor') + Number(el.dataset.level) / Math.max(0.1, read('level_divisor'));
    el.textContent = `${Math.floor(Math.min(100, Math.max(0, chance)))}%`;
  });
  form.addEventListener('input', update);
  update();
});
