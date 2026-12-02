/**
 * Menu na telefonie: przycisk „Menu” rozwija i zwija listę (aria-expanded), Escape zamyka i oddaje fokus przyciskowi.
 * Bez JavaScriptu menu jest po prostu zawsze rozwinięte (klasa .js ustawiana w <head>).
 */

export function init(button) {
  const menu = document.getElementById(button.getAttribute('aria-controls'));

  if (!menu) {
    return;
  }

  const setOpen = (open) => {
    button.setAttribute('aria-expanded', String(open));
    menu.dataset.open = String(open);
  };

  button.addEventListener('click', () => setOpen(button.getAttribute('aria-expanded') !== 'true'));

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && button.getAttribute('aria-expanded') === 'true') {
      setOpen(false);
      button.focus();
    }
  });
}
