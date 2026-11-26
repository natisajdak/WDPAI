/**
 * Formularz rezerwacji: walidacja w przeglądarce, wysyłka przez Fetch (POST JSON), komunikaty sukcesu i błędu
 * bez przeładowania strony. Serwer sprawdza wszystkie reguły ponownie, więc walidacja tutaj służy tylko wygodzie.
 */

import { ApiError, apiRequest } from './api.js';
import { t } from './i18n.js';
import { clearFormErrors, showFormErrors } from './form-validation.js';

const PAST_TOLERANCE_MS = 5 * 60 * 1000;

function validate(form) {
  const errors = {};
  const startValue = form.elements.starts_at.value;
  const endValue = form.elements.ends_at.value;

  if (!startValue) {
    errors.starts_at = t('validation.required');
  }

  if (!endValue) {
    errors.ends_at = t('validation.required');
  }

  if (!startValue || !endValue) {
    return errors;
  }

  // Wartości datetime-local to czas lokalny, a tylko różnice i porównanie z "teraz" są tu potrzebne.
  const start = new Date(startValue);
  const end = new Date(endValue);
  const minutes = (end - start) / 60000;
  const minMinutes = Number(form.dataset.minMinutes);
  const maxMinutes = Number(form.dataset.maxMinutes);

  if (start.getTime() < Date.now() - PAST_TOLERANCE_MS) {
    errors.starts_at = t('validation.start_in_past');
  } else if (minutes <= 0) {
    errors.ends_at = t('validation.end_after_start');
  } else if (minutes < minMinutes) {
    errors.ends_at = t('validation.too_short', { min: minMinutes });
  } else if (minutes > maxMinutes) {
    errors.ends_at = t('validation.too_long', { hours: maxMinutes / 60 });
  }

  return errors;
}

function showMessage(element, text, type, link = null) {
  element.className = `booking__message alert alert--${type}`;
  element.textContent = text;

  if (link) {
    const anchor = document.createElement('a');
    anchor.href = link.href;
    anchor.textContent = link.text;
    element.append(' ', anchor);
  }
}

export function init(form) {
  const message = form.querySelector('[data-form-message]');
  const submit = form.querySelector('[data-submit]');

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFormErrors(form);
    message.className = 'booking__message';
    message.textContent = '';

    if (showFormErrors(form, validate(form))) {
      return;
    }

    submit.disabled = true;
    form.setAttribute('aria-busy', 'true');
    message.textContent = t('booking.sending');

    try {
      const data = await apiRequest(form.dataset.endpoint, {
        method: 'POST',
        body: {
          forklift_id: Number(form.dataset.forkliftId),
          starts_at: form.elements.starts_at.value,
          ends_at: form.elements.ends_at.value,
        },
      });

      const startDate = form.elements.starts_at.value.slice(0, 10);
      form.reset();
      showMessage(message, data.message, 'success', { href: '/reservations', text: t('booking.view_list') });
      document.dispatchEvent(new CustomEvent('availability:refresh', { detail: { date: startDate } }));
    } catch (error) {
      if (error instanceof ApiError && error.status === 401) {
        window.location.assign('/login');
        return;
      }

      if (error instanceof ApiError && error.status === 422 && showFormErrors(form, error.fields)) {
        message.textContent = '';
        return;
      }

      showMessage(message, error.message, 'error');
    } finally {
      submit.disabled = false;
      form.removeAttribute('aria-busy');
    }
  });
}
