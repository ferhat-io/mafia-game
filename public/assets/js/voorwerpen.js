/**
 * Totaalprijs en bevestiging bij kopen, verkopen en geven.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

const num = (n) => new Intl.NumberFormat('nl-BE').format(n);
const read = (field) => Number.parseInt(String(field?.value ?? '').replace(/\D/g, ''), 10) || 0;

// Het gekozen tabblad in beeld op gsm.
document.querySelector('.tab[aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' });

// data-prijs = prijs per stuk, data-eenheid = munt als het geen geld is, data-grens = vraag alleen boven dit bedrag.
document.querySelectorAll('form[data-prijs], form[data-vraag]').forEach((form) => {
  const { quantity, to } = form.elements;
  const update = () => {
    const amount = read(quantity) || (quantity ? 0 : 1);
    const total = amount * Number(form.dataset.prijs ?? 0);
    const text = form.dataset.eenheid ? `${num(total)} ${form.dataset.eenheid}` : `$${num(total)}`;
    form.querySelectorAll('[data-totaal]').forEach((el) => { el.textContent = text; });
    if (form.dataset.vraag && (form.dataset.grens === undefined || total > Number(form.dataset.grens))) {
      form.dataset.confirm = form.dataset.vraag.replace('{aantal}', num(amount)).replace('{totaal}', text).replace('{aan}', to?.value.trim() ?? '');
    } else {
      delete form.dataset.confirm;
    }
  };
  form.addEventListener('input', update);
  form.addEventListener('click', () => setTimeout(update));
  update();
});
