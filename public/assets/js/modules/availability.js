/**
 * Oś dostępności wózka: po zmianie dnia pobiera zajęte godziny przez Fetch (GET) i rysuje je bez przeładowania strony.
 * Po utworzeniu rezerwacji formularz wysyła zdarzenie "availability:refresh", a oś odświeża się sama.
 */

import { apiRequest } from './api.js';
import { t } from './i18n.js';

const MINUTES_PER_DAY = 24 * 60;

function minutesOf(time) {
  const [hours, minutes] = time.split(':').map(Number);

  return hours * 60 + minutes;
}

function renderTrack(track, busy) {
  track.replaceChildren(
    ...busy.map((slot) => {
      const segment = document.createElement('span');
      const from = minutesOf(slot.from);
      const to = minutesOf(slot.to);

      segment.className = slot.mine ? 'timeline__slot timeline__slot--mine' : 'timeline__slot';
      // Pozycja przez CSSOM, a nie atrybut style: polityka CSP nie dopuszcza stylów inline w HTML.
      segment.style.left = `${(from / MINUTES_PER_DAY) * 100}%`;
      segment.style.width = `${((to - from) / MINUTES_PER_DAY) * 100}%`;

      return segment;
    }),
  );
}

function renderList(list, busy) {
  list.replaceChildren(
    ...busy.map((slot) => {
      const item = document.createElement('li');
      item.textContent = t(slot.mine ? 'availability.slot_mine' : 'availability.slot', { from: slot.from, to: slot.to });

      return item;
    }),
  );
}

export function init(section) {
  const dateInput = section.querySelector('[data-availability-date]');
  const status = section.querySelector('[data-availability-status]');
  const track = section.querySelector('[data-availability-track]');
  const list = section.querySelector('[data-availability-list]');
  let requestId = 0;

  function showError(message) {
    const retry = document.createElement('button');
    retry.type = 'button';
    retry.className = 'button button--ghost';
    retry.textContent = t('retry');
    retry.addEventListener('click', load);

    status.replaceChildren(document.createTextNode(`${message} `), retry);
    status.classList.add('availability__status--error');
  }

  async function load() {
    // Przy szybkim przełączaniu dni liczy się tylko odpowiedź na ostatnie żądanie.
    const current = ++requestId;

    section.setAttribute('aria-busy', 'true');
    status.classList.remove('availability__status--error');
    status.textContent = t('loading');

    try {
      const url = `${section.dataset.endpoint}?date=${encodeURIComponent(dateInput.value)}`;
      const data = await apiRequest(url);

      if (current !== requestId) {
        return;
      }

      renderTrack(track, data.busy);
      renderList(list, data.busy);
      status.textContent = data.busy.length === 0 ? t('availability.free') : t('availability.summary', { count: data.busy.length });
    } catch (error) {
      if (current === requestId) {
        renderTrack(track, []);
        list.replaceChildren();
        showError(error.message);
      }
    } finally {
      if (current === requestId) {
        section.removeAttribute('aria-busy');
      }
    }
  }

  dateInput.addEventListener('change', load);

  document.addEventListener('availability:refresh', (event) => {
    if (event.detail?.date) {
      dateInput.value = event.detail.date;
    }

    load();
  });

  load();
}
