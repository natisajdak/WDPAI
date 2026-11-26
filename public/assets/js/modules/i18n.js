/**
 * Teksty interfejsu dla JavaScriptu. Serwer wstawia je do <script type="application/json" id="i18n-data">
 * w bieżącym języku (klucze js.* z katalogów lang/), więc komunikaty w JS też są tłumaczone.
 */

let messages = null;

function load() {
  if (messages === null) {
    const element = document.getElementById('i18n-data');
    messages = element ? JSON.parse(element.textContent) : {};
  }

  return messages;
}

/**
 * @param {string} key klucz bez prefiksu "js.", np. "availability.free"
 * @param {Object<string, string|number>} params wartości dla znaczników :name
 */
export function t(key, params = {}) {
  let text = load()[`js.${key}`] ?? key;

  for (const [name, value] of Object.entries(params)) {
    text = text.replaceAll(`:${name}`, String(value));
  }

  return text;
}
