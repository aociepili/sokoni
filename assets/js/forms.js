(function () {
  'use strict';

  /** Montant saisi à la française → nombre, ou null. Avec 2 décimales au maximum, « 50.000 » vaut 50000 */
  window.dukaAmount = function (text) {
    text = text.replace(/[\s\u00a0\u202f]/g, '');
    if (/^[1-9]\d{0,2}([.,]\d{3})+$/.test(text)) text = text.replace(/[.,]/g, '');
    text = text.replace(',', '.');
    return /^\d+(\.\d{1,2})?$/.test(text) ? parseFloat(text) : null;
  };
  /** Montant à afficher avec sa devise : 12 500 CDF */
  window.dukaMoney = function (value, currency) {
    value = Math.round(value * 100) / 100;
    return value.toLocaleString('fr-FR', { minimumFractionDigits: value % 1 === 0 ? 0 : 2, maximumFractionDigits: 2 }).replace(/\u202f/g, '\u00a0') + '\u00a0' + currency;
  };

  // Confirmation avant envoi : <form data-confirm="Supprimer ... ?">
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  // <form data-once> : un double clic ne doit pas enregistrer deux fois la même chose
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    var button = form.querySelector('button[type="submit"]');
    // Sur window, pour passer après les confirmations
    window.addEventListener('submit', function (event) {
      if (event.target === form && !event.defaultPrevented) button.disabled = true;
    });
    // Retour en arrière du navigateur : la page revient telle quelle, bouton compris
    window.addEventListener('pageshow', function () { button.disabled = false; });
  });
})();
