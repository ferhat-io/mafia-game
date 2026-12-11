/**
 * Knoppen boven een tekstveld die opmaak rond de selectie zetten.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

document.querySelectorAll('[data-markup]').forEach((bar) => {
  const field = document.getElementById(bar.dataset.markup);
  bar.hidden = false;
  bar.addEventListener('click', (event) => {
    const button = event.target.closest('[data-wrap]');
    if (!button) {
      return;
    }
    const [before, after] = button.dataset.wrap.split('|');
    const { selectionStart: start, selectionEnd: end, value } = field;
    let text = value.slice(start, end);
    let head = before;
    let tail = after;
    if (before === '- ') {
      // Elke gekozen regel wordt een punt van de lijst.
      head = start > 0 && value[start - 1] !== '\n' ? '\n- ' : '- ';
      text = text.replace(/\n(?=.)/g, '\n- ');
    } else if (before.startsWith('[link') && text) {
      tail = `]${text}[/link]`;
      text = '';
    }
    field.setRangeText(head + text + tail, start, end, 'end');
    const caret = start + head.length + text.length;
    field.setSelectionRange(caret, caret);
    field.focus();
    field.dispatchEvent(new Event('input', { bubbles: true }));
  });
});

// Een citaat staat al klaar: cursor aan het einde.
if (location.search.includes('citeer=')) {
  const field = document.getElementById('body');
  field?.focus();
  field?.setSelectionRange(field.value.length, field.value.length);
}
