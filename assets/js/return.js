(function () {
  'use strict';

  // Montant du retour, baisse de la dette et argent à rendre, affichés pendant la saisie ; l'API recalcule tout
  var form = document.getElementById('return-form');
  if (!form) return;
  var cart = window.dukaCart;
  var lines = Array.prototype.slice.call(form.querySelectorAll('[data-line]'));
  var net = parseFloat(form.dataset.net), subtotal = parseFloat(form.dataset.subtotal);
  var due = parseFloat(form.dataset.due), before = parseFloat(form.dataset.before);
  var summary = document.getElementById('summary');

  /** Part d'une ligne pour une quantité rendue, remise et TVA de la vente comprises. */
  function share(line, quantity) {
    return subtotal > 0 ? cart.round(parseFloat(line.dataset.total) * net * quantity / (subtotal * parseFloat(line.dataset.quantity))) : 0;
  }
  function row(label, amount, strong) {
    var node = cart.element('div', 'd-flex justify-content-between gap-3 border-top py-2' + (strong ? ' fw-bold' : ''));
    node.appendChild(cart.element('span', '', label));
    node.appendChild(cart.element('span', 'text-nowrap', window.dukaMoney(amount, form.dataset.currency)));
    summary.appendChild(node);
  }

  function update() {
    var total = 0, some = false, complete = true;
    lines.forEach(function (line) {
      var input = line.querySelector('input[type="text"]');
      var returned = parseFloat(line.dataset.returned);
      var quantity = parseFloat(cart.clean(input.value, 3));
      var valid = quantity >= 0 && returned + quantity <= parseFloat(line.dataset.quantity) + 1e-6;
      input.classList.toggle('is-invalid', !valid);
      if (!valid || returned + quantity < parseFloat(line.dataset.quantity) - 1e-6) complete = false;
      if (valid && quantity > 0) {
        some = true;
        total += share(line, returned + quantity) - share(line, returned);
      }
    });
    // Tout est rendu : le reste exact de la vente, sans écart d'arrondi
    total = cart.round(complete ? net - before : total);
    var credit = Math.min(total, due), refund = cart.round(total - credit);

    summary.textContent = '';
    if (some) {
      row('Montant du retour', total, false);
      if (credit > 0) row('Sa dette baisse de', credit, false);
      row('À rendre au client', refund, true);
    }
    var isCash = form.elements.method.selectedIndex < 0 || form.elements.method.options[form.elements.method.selectedIndex].hasAttribute('data-cash');
    cart.show(document.getElementById('refund-row'), !some || refund > 0);
    cart.show(document.getElementById('reference-row'), !isCash);
    cart.show(document.getElementById('cash-note'), isCash);
  }

  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();
})();
