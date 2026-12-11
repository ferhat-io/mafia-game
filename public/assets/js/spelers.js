/**
 * Foto verkleinen voor het opladen en de uitnodigingslink kopiëren.
 *
 * @author Ferhat Remory
 * @link   https://steirk.be
 */

// Een foto van de gsm is te zwaar: we sturen een vierkant van 512 pixels door.
document.querySelectorAll('[data-foto]').forEach((input) => input.addEventListener('change', async () => {
  const file = input.files[0];
  if (!file) {
    return;
  }
  try {
    const image = await createImageBitmap(file);
    const side = Math.min(image.width, image.height);
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 512;
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#121212';
    ctx.fillRect(0, 0, 512, 512);
    ctx.drawImage(image, (image.width - side) / 2, (image.height - side) / 2, side, side, 0, 0, 512, 512);
    const blob = await new Promise((done) => { canvas.toBlob(done, 'image/jpeg', 0.9); });
    const data = new DataTransfer();
    data.items.add(new File([blob], 'foto.jpg', { type: 'image/jpeg' }));
    input.files = data.files;
    document.getElementById(input.dataset.foto).src = URL.createObjectURL(blob);
  } catch {
    // Geen beeld of oude browser: de server kijkt het na.
  }
}));

document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
  const field = document.getElementById(button.dataset.copy);
  field.select();
  try {
    await navigator.clipboard.writeText(field.value);
  } catch {
    document.execCommand('copy');
  }
  button.querySelector('span').textContent = 'Gekopieerd';
}));
