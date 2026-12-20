/**
 * Morning Soul — comportements globaux (CSP-safe).
 *
 * Remplace les gestionnaires inline (onclick / onsubmit) qui sont bloqués
 * par la Content-Security-Policy. Tous les comportements sont branchés
 * en délégation d'évènements : aucun handler inline dans les templates.
 *
 * Convention d'attributs data-* :
 *   data-confirm="message"      → confirmation avant soumission de formulaire
 *   data-toggle="#cible"        → bascule la classe 'visible' (ou data-toggle-class)
 *   data-toggle-class="x"       → classe basculée par data-toggle (défaut : visible)
 *   data-redirect="/url"        → redirection JS
 *   data-dismiss                → masque le conteneur parent (fermeture de flash)
 *   data-filter-letter="A"      → filtre .user-item par initiale (dashboard)
 *   data-filter-reset           → réinitialise le filtre (dashboard)
 */
(function () {
  'use strict';

  /** Confirmation avant soumission : <form data-confirm="..."> */
  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (form instanceof HTMLFormElement && form.hasAttribute('data-confirm')) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    }
  });

  /** Clics : collapse, toggle, redirection, fermeture, filtres dashboard */
  document.addEventListener('click', function (event) {
    var target = event.target;
    if (!(target instanceof Element)) {
      return;
    }

    // Boutons de collapse de section (forum) : bascule le .collapsible-body sibling
    var collapseBtn = target.closest('.collapse-btn');
    if (collapseBtn) {
      var parent = collapseBtn.closest('div');
      var body = parent ? parent.querySelector('.collapsible-body') : null;
      if (body) {
        var isVisible = window.getComputedStyle(body).display !== 'none';
        body.style.display = isVisible ? 'none' : 'block';
        collapseBtn.textContent = isVisible ? '+' : '\u2212';
      }
      return;
    }

    // Bascule générique : data-toggle="#selecteur" [+ data-toggle-class]
    var toggle = target.closest('[data-toggle]');
    if (toggle) {
      var toggleTarget = document.querySelector(toggle.getAttribute('data-toggle'));
      if (toggleTarget) {
        toggleTarget.classList.toggle(toggle.getAttribute('data-toggle-class') || 'visible');
      }
      return;
    }

    // Redirection JS : data-redirect="/url"
    var redirect = target.closest('[data-redirect]');
    if (redirect) {
      window.location.href = redirect.getAttribute('data-redirect');
      return;
    }

    // Fermeture de message : data-dismiss (masque le conteneur parent)
    var dismiss = target.closest('[data-dismiss]');
    if (dismiss && dismiss.parentElement) {
      dismiss.parentElement.style.display = 'none';
      return;
    }

    // Filtrage alphabétique des utilisateurs (dashboard)
    var letterBtn = target.closest('[data-filter-letter]');
    if (letterBtn) {
      var letter = letterBtn.getAttribute('data-filter-letter').toUpperCase();
      document.querySelectorAll('.user-item').forEach(function (user) {
        var username = (user.dataset.username || '').toUpperCase();
        user.style.display = username.startsWith(letter) ? 'block' : 'none';
      });
      return;
    }

    var resetBtn = target.closest('[data-filter-reset]');
    if (resetBtn) {
      document.querySelectorAll('.user-item').forEach(function (user) {
        user.style.display = 'block';
      });
    }
  });
})();