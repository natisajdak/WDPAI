/**
 * Wyświetlanie błędów pól formularza w sposób dostępny: aria-invalid + komunikat powiązany przez aria-describedby.
 * Używane zarówno przy walidacji po stronie przeglądarki, jak i przy błędach 422 z serwera.
 *
 * Dla grupy przycisków radio komunikat trafia na koniec jej <fieldset>, a aria-describedby dostaje fieldset
 * (tak samo renderuje to serwer w szablonie checklisty).
 */

function isRadio(field) {
  return field instanceof HTMLInputElement && field.type === 'radio';
}

function errorId(field) {
  return isRadio(field) ? `${field.name}-error` : `${field.id}-error`;
}

/** Element, który opisuje komunikat: samo pole albo fieldset grupy radio. */
function describedElement(field) {
  return isRadio(field) ? field.closest('fieldset') ?? field : field;
}

/** Wszystkie pola, które dostają aria-invalid: pole albo każdy przycisk w grupie radio. */
function invalidTargets(field) {
  return isRadio(field) ? [...field.form.elements.namedItem(field.name)] : [field];
}

function addDescribedBy(element, id) {
  const ids = new Set((element.getAttribute('aria-describedby') ?? '').split(' ').filter(Boolean));
  ids.add(id);
  element.setAttribute('aria-describedby', [...ids].join(' '));
}

function removeDescribedBy(element, id) {
  const ids = (element.getAttribute('aria-describedby') ?? '').split(' ').filter((value) => value && value !== id);

  if (ids.length > 0) {
    element.setAttribute('aria-describedby', ids.join(' '));
  } else {
    element.removeAttribute('aria-describedby');
  }
}

export function setFieldError(field, message) {
  const id = errorId(field);
  let error = document.getElementById(id);

  if (!error) {
    error = document.createElement('p');
    error.id = id;
    error.className = 'form-field__error';

    if (isRadio(field) && field.closest('fieldset')) {
      field.closest('fieldset').querySelector('.radio-group')?.insertAdjacentElement('afterend', error);
    } else {
      field.insertAdjacentElement('afterend', error);
    }
  }

  error.textContent = message;
  invalidTargets(field).forEach((target) => target.setAttribute('aria-invalid', 'true'));
  field.closest('.form-field')?.classList.add('form-field--invalid');
  addDescribedBy(describedElement(field), id);
}

export function clearFieldError(field) {
  const id = errorId(field);

  document.getElementById(id)?.remove();
  invalidTargets(field).forEach((target) => target.removeAttribute('aria-invalid'));
  field.closest('.form-field')?.classList.remove('form-field--invalid');
  removeDescribedBy(describedElement(field), id);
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
    const item = form.elements.namedItem(name);
    // Grupa radio zwraca RadioNodeList: błąd przypinamy do pierwszego przycisku (i jego fieldsetu).
    const field = item instanceof RadioNodeList ? item[0] : item;

    if (field instanceof HTMLElement) {
      setFieldError(field, message);
      first ??= field;
    }
  }

  first?.focus();

  return first !== null;
}
