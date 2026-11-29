/**
 * Zmiana statusu usterki przez kierownika: Fetch POST /api/faults/{id}/status i aktualizacja strony
 * (znacznik statusu, sekcja zamknięcia, lista dozwolonych kolejnych statusów) bez przeładowania.
 */

import { ApiError, apiRequest } from './api.js';
import { t } from './i18n.js';
import { clearFormErrors, showFormErrors } from './form-validation.js';

const CLOSED = ['RESOLVED', 'REJECTED'];

function updatePage(data) {
  const badge = document.querySelector('[data-fault-status-badge]');

  if (badge) {
    badge.textContent = data.status_label;
  }

  const resolution = document.querySelector('[data-fault-resolution]');

  if (resolution && CLOSED.includes(data.status)) {
    resolution.hidden = false;
    resolution.querySelector('[data-fault-resolver]').textContent = data.resolver ?? '–';
    resolution.querySelector('[data-fault-resolved-at]').textContent = data.resolved_at ?? '–';
    resolution.querySelector('[data-fault-note]').textContent = data.resolution_note ?? '–';
  }
}

function updateOptions(form, allowed) {
  const select = form.elements.namedItem('status');

  select.replaceChildren(
    ...allowed.map(({ value, label }) => {
      const option = document.createElement('option');
      option.value = value;
      option.textContent = label;

      return option;
    }),
  );

  // Ze statusu zamkniętego nie ma już przejść: chowamy formularz.
  form.closest('section').hidden = allowed.length === 0;
}

export function init(form) {
  const message = form.querySelector('[data-form-message]');
  const submit = form.querySelector('[data-submit]');

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFormErrors(form);

    const status = form.elements.namedItem('status').value;
    const note = form.elements.namedItem('resolution_note').value.trim();

    if (CLOSED.includes(status) && note === '' && showFormErrors(form, { resolution_note: t('fault.note_required') })) {
      return;
    }

    submit.disabled = true;
    form.setAttribute('aria-busy', 'true');
    message.className = 'fault-status__message';
    message.textContent = t('fault.sending');

    try {
      const data = await apiRequest(form.dataset.endpoint, { method: 'POST', body: { status, resolution_note: note } });

      updatePage(data);
      updateOptions(form, data.allowed);
      form.elements.namedItem('resolution_note').value = '';
      message.className = 'fault-status__message alert alert--success';
      message.textContent = data.message;
      // Komunikat musi zostać widoczny także wtedy, gdy formularz zniknął (status zamknięty).
      form.closest('section').insertAdjacentElement('beforebegin', message);
    } catch (error) {
      if (error instanceof ApiError && error.status === 422 && showFormErrors(form, error.fields)) {
        message.textContent = '';
        return;
      }

      message.className = 'fault-status__message alert alert--error';
      message.textContent = error.message;
    } finally {
      submit.disabled = false;
      form.removeAttribute('aria-busy');
    }
  });
}
