(function () {
  'use strict';

  // Reste ou monnaie affichés pendant la saisie ; l'API recalcule tout
  var form = document.getElementById('pay-form');
  if (!form) return;
  var balance = parseFloat(form.dataset.balance);
  var creditRate = parseFloat(form.dataset.rate);
  var fields = form.elements;
  var result = document.getElementById('result');

  function chosen(select) { return select.options[select.selectedIndex]; }
  function rate(select) { return parseFloat(chosen(select).dataset.rate); }

  function update() {
    var isCash = chosen(fields.method).hasAttribute('data-cash');
    document.getElementById('reference-row').classList.toggle('d-none', isCash);
    var note = document.getElementById('cash-note');
    if (note) note.classList.toggle('d-none', !isCash);

    var amount = window.dukaAmount(fields.amount.value);
    var left = balance - amount * rate(fields.currency) / creditRate;
    var hasChange = false;
    result.textContent = '';
    result.className = 'fw-bold';
    if (amount !== null && amount > 0 && !isNaN(left)) {
      if (left >= 0.005) {
        result.textContent = 'Restera à payer : ' + window.dukaMoney(left, form.dataset.currency);
      } else if (balance - (amount - 0.01) * rate(fields.currency) / creditRate >= 0.005) {
        result.textContent = 'La dette sera soldée.';
      } else if (isCash) {
        hasChange = true;
        // La monnaie est au taux du jour (data-today), même si la dette garde un ancien taux
        var extra = -left * creditRate / rate(fields.currency) * parseFloat(chosen(fields.currency).dataset.today || rate(fields.currency));
        result.textContent = (form.dataset.changeLabel || 'Monnaie à rendre') + ' : ' + window.dukaMoney(extra / rate(fields.change_currency), chosen(fields.change_currency).text);
      } else {
        result.className = 'fw-bold text-danger';
        result.textContent = 'Le montant dépasse la dette. Seules les espèces donnent droit à de la monnaie.';
      }
    }
    document.getElementById('change-row').classList.toggle('d-none', !hasChange || fields.change_currency.options.length < 2);
  }

  document.getElementById('exact').addEventListener('click', function () {
    // Dans une autre devise, arrondi au centime supérieur
    var amount = Math.ceil(balance * creditRate / rate(fields.currency) * 100 - 1e-6) / 100;
    if (!isNaN(amount)) fields.amount.value = String(amount).replace('.', ',');
    update();
  });
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();
})();
