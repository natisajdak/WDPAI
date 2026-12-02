/**
 * Przełącznik jasny/ciemny. Motyw to atrybut data-theme na <html>; wybór użytkownika zapisujemy w localStorage.
 * Pierwsze ustawienie (bez zapisanego wyboru) robi skrypt w <head> na podstawie prefers-color-scheme.
 */

const STORAGE_KEY = 'theme';

function currentTheme() {
  return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
}

function save(theme) {
  try {
    localStorage.setItem(STORAGE_KEY, theme);
  } catch {
    // Tryb prywatny albo zablokowany storage: motyw działa do końca wizyty, tylko bez zapamiętania.
  }
}

export function init(button) {
  const sync = () => button.setAttribute('aria-pressed', String(currentTheme() === 'dark'));

  sync();

  button.addEventListener('click', () => {
    const next = currentTheme() === 'dark' ? 'light' : 'dark';

    document.documentElement.setAttribute('data-theme', next);
    save(next);
    sync();
  });
}
