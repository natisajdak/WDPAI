/**
 * Punkt wejścia JavaScriptu. Każdy element z atrybutem data-module="nazwa" dostaje swój moduł.
 * Moduły są ładowane tylko na stronach, które ich potrzebują.
 */

const modules = {
  'nav-toggle': () => import('./modules/nav-toggle.js'),
  'theme-toggle': () => import('./modules/theme-toggle.js'),
  availability: () => import('./modules/availability.js'),
  'reservation-form': () => import('./modules/reservation-form.js'),
  'inspection-form': () => import('./modules/inspection-form.js'),
  'fault-form': () => import('./modules/fault-form.js'),
  'fault-status': () => import('./modules/fault-status.js'),
};

document.querySelectorAll('[data-module]').forEach(async (element) => {
  const loader = modules[element.dataset.module];

  if (!loader) {
    return;
  }

  const module = await loader();
  module.init(element);
});
