/**
 * Wyświetlanie błędów pól formularza w sposób dostępny: aria-invalid + komunikat powiązany przez aria-describedby.
 * Używane zarówno przy walidacji po stronie przeglądarki, jak i przy błędach 422 z serwera.
 */

function errorId(field) {
  return `${field.id}-error`;
}

export function setFieldError(field, message) {
  let error = document.getElementById(errorId(field));

  if (!error) {
    error = document.createElement('p');
    error.id = errorId(field);
    error.className = 'form-field__error';
    field.insertAdjacentElement('afterend', error);
  }

  error.textContent = message;
  field.setAttribute('aria-invalid', 'true');
  field.closest('.form-field')?.classList.add('form-field--invalid');

  const describedBy = new Set((field.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean));
  describedBy.add(error.id);
  field.setAttribute('aria-describedby', [...describedBy].join(' '));
}

export function clearFieldError(field) {
  document.getElementById(errorId(field))?.remove();
  field.removeAttribute('aria-invalid');
  field.closest('.form-field')?.classList.remove('form-field--invalid');

  const describedBy = (field.getAttribute('aria-describedby') ?? '').split(' ').filter((id) => id && id !== errorId(field));

  if (describedBy.length > 0) {
    field.setAttribute('aria-describedby', describedBy.join(' '));
  } else {
    field.removeAttribute('aria-describedby');
  }
}

export function clearFormErrors(form) {
  form.querySelectorAll('[aria-invalid="true"]').forEach(clearFieldError);
}

/**
 * Pokazuje błędy pól i ustawia fokus na pierwszym błędnym polu.
 *
 * @param {HTMLFormElement} form
 * @param {Object<string, string>} errors nazwa pola => komunikat
 * @returns {boolean} true, gdy był co najmniej jeden błąd
 */
export function showFormErrors(form, errors) {
  let first = null;

  for (const [name, message] of Object.entries(errors)) {
    const field = form.elements.namedItem(name);

    if (field instanceof HTMLElement) {
      setFieldError(field, message);
      first ??= field;
    }
  }

  first?.focus();

  return first !== null;
}
