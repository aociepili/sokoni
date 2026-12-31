(function () {
  'use strict';

  // Écart affiché pendant la saisie de l'argent compté ; l'API le recalcule à la fermeture
  var form = document.getElementById('close-form');
  if (!form) return;
  var input = form.elements.closing_amount;
  var output = document.getElementById('difference');

  function difference() {
    var amount = window.dukaAmount(input.value);
    return amount === null ? null : Math.round((amount - parseFloat(form.dataset.expected)) * 100) / 100;
  }
  function label(value) {
    var money = window.dukaMoney(Math.abs(value), form.dataset.currency);
    return value === 0 ? 'Aucun écart' : value < 0 ? 'Il manque ' + money : money + ' en trop';
  }

  input.addEventListener('input', function () {
    var value = difference();
    output.textContent = value === null ? '' : label(value);
    output.className = 'fw-bold mt-2 mb-0 ' + (value === 0 ? 'text-success' : value < 0 ? 'text-danger' : 'text-warning');
  });
  form.addEventListener('submit', function (event) {
    var value = difference();
    if (!window.confirm('Fermer définitivement cette caisse ?' + (value === null ? '' : ' ' + label(value) + '.'))) event.preventDefault();
  });
})();
