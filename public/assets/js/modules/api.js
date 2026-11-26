/**
 * Wspólny wrapper na Fetch API: JSON w obie strony, token CSRF w nagłówku i jednolita obsługa błędów.
 */

import { t } from './i18n.js';

export class ApiError extends Error {
  /**
   * @param {number} status kod HTTP (0 = brak połączenia)
   * @param {string} message komunikat do pokazania użytkownikowi
   * @param {Object<string, string>} fields błędy poszczególnych pól (odpowiedź 422)
   */
  constructor(status, message, fields = {}) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.fields = fields;
  }
}

function csrfToken() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

/**
 * @param {string} url
 * @param {{method?: string, body?: object}} options
 * @returns {Promise<any>} sparsowana odpowiedź JSON
 * @throws {ApiError}
 */
export async function apiRequest(url, { method = 'GET', body } = {}) {
  const headers = { Accept: 'application/json' };

  if (body !== undefined) {
    headers['Content-Type'] = 'application/json';
  }

  if (method !== 'GET') {
    headers['X-CSRF-Token'] = csrfToken();
  }

  let response;

  try {
    response = await fetch(url, {
      method,
      headers,
      body: body === undefined ? undefined : JSON.stringify(body),
      credentials: 'same-origin',
    });
  } catch {
    throw new ApiError(0, t('network_error'));
  }

  const isJson = response.headers.get('Content-Type')?.includes('application/json');
  const data = isJson ? await response.json() : null;

  if (!response.ok) {
    const message = response.status === 401 ? t('error.session_expired') : (data?.error?.message ?? t('error.generic'));

    throw new ApiError(response.status, message, data?.error?.fields ?? {});
  }

  return data;
}
