/**
 * Checklista kontroli przed jazdą. Pole opisu problemu jest widoczne tylko po wybraniu „NIE OK”,
 * a przed wysłaniem sprawdzamy, czy każda pozycja ma odpowiedź. Formularz wysyła się zwykłym POST:
 * serwer zapisuje kontrolę i przekierowuje na stronę wyniku.
 */

import { t } from './i18n.js';
import { clearFieldError, clearFormErrors, showFormErrors } from './form-validation.js';

function commentFieldFor(form, name) {
  return form.querySelector(`[data-comment-for="${name}"]`);
}

function syncComment(form, name) {
  const wrapper = commentFieldFor(form, name);
  const failed = form.elements.namedItem(name)?.value === 'nok';

  if (!wrapper) {
    return;
  }

  wrapper.hidden = !failed;

  if (!failed) {
    clearFieldError(wrapper.querySelector('textarea'));
  }
}

function questionNames(form) {
  return [...new Set([...form.querySelectorAll('input[type="radio"]')].map((radio) => radio.name))];
}

function validate(form) {
  const errors = {};

  for (const name of questionNames(form)) {
    const value = form.elements.namedItem(name).value;
    const comment = commentFieldFor(form, name)?.querySelector('textarea');

    if (value === '') {
      errors[name] = t('inspection.answer_required');
    } else if (value === 'nok' && comment && comment.value.trim() === '') {
      errors[comment.name] = t('inspection.comment_required');
    }
  }

  return errors;
}

export function init(form) {
  const names = questionNames(form);

  names.forEach((name) => syncComment(form, name));

  form.addEventListener('change', (event) => {
    if (event.target instanceof HTMLInputElement && event.target.type === 'radio') {
      clearFieldError(event.target);
      syncComment(form, event.target.name);
    }
  });

  form.addEventListener('submit', (event) => {
    clearFormErrors(form);

    if (showFormErrors(form, validate(form))) {
      event.preventDefault();
    }
  });
}
