/**
 * Formularz zgłoszenia usterki: podgląd wybranych zdjęć i ich wstępna kontrola (liczba, rozmiar, typ),
 * zanim duże pliki pójdą na serwer. Serwer i tak sprawdza je ponownie (UploadPolicy).
 */

import { t } from './i18n.js';
import { clearFieldError, setFieldError } from './form-validation.js';

const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

function validateFiles(files, maxFiles, maxBytes) {
  if (files.length > maxFiles) {
    return t('photos.too_many', { max: maxFiles });
  }

  for (const file of files) {
    if (!ALLOWED_TYPES.includes(file.type)) {
      return t('photos.type', { name: file.name });
    }

    if (file.size > maxBytes) {
      return t('photos.too_large', { name: file.name, size: Math.floor(maxBytes / (1024 * 1024)) });
    }
  }

  return null;
}

function renderPreview(list, files) {
  // Zwalniamy adresy blob: poprzedniego podglądu, żeby nie trzymać plików w pamięci.
  list.querySelectorAll('img').forEach((img) => URL.revokeObjectURL(img.src));

  list.replaceChildren(
    ...[...files].map((file) => {
      const item = document.createElement('li');
      const img = document.createElement('img');
      img.src = URL.createObjectURL(file);
      img.alt = t('photos.alt', { name: file.name });
      img.width = 120;
      item.append(img);

      return item;
    }),
  );
}

export function init(form) {
  const input = form.elements.namedItem('photos[]');
  const preview = form.querySelector('[data-photo-preview]');
  const maxFiles = Number(form.dataset.maxFiles);
  const maxBytes = Number(form.dataset.maxBytes);

  input.addEventListener('change', () => {
    clearFieldError(input);
    const error = validateFiles(input.files, maxFiles, maxBytes);

    if (error) {
      setFieldError(input, error);
      preview.replaceChildren();
      return;
    }

    renderPreview(preview, input.files);
  });

  form.addEventListener('submit', (event) => {
    const error = validateFiles(input.files, maxFiles, maxBytes);

    if (error) {
      event.preventDefault();
      setFieldError(input, error);
      input.focus();
    }
  });
}
