(function () {
  'use strict';

  var root = document.getElementById('sale');
  if (!root) return;
  var config = JSON.parse(root.dataset.config);
  var shopCurrency = config.currencies[0];
  var storageKey = 'duka-sale-' + config.user;
  var $ = function (id) { return document.getElementById(id); };

  // Outils de cart.js
  var cart = window.dukaCart;
  var find = cart.find, round = cart.round, clean = cart.clean, format = cart.format, inputText = cart.inputText;
  var element = cart.element, field = cart.field, select = cart.select, show = cart.show;
  var request = cart.request, searchBox = cart.searchBox;

  // Vente en cours, gardée dans l'onglet : recharger la page ou ouvrir sa caisse ne vide pas le panier
  function newSale() {
    return { uuid: config.uuid, lines: [], customer: null, discount: '', tax: false, dueDate: '', changeCurrency: shopCurrency.id, payments: [newPayment()] };
  }
  function newPayment() {
    var method = config.methods.filter(function (item) { return item.cash; })[0] || config.methods[0];
    return { method: method ? method.id : null, currency: shopCurrency.id, amount: '', reference: '' };
  }
  function load() {
    try { return JSON.parse(sessionStorage.getItem(storageKey)) || newSale(); } catch (error) { return newSale(); }
  }
  function store() {
    try { sessionStorage.setItem(storageKey, JSON.stringify(sale)); } catch (error) { /* navigation privée : tant pis */ }
  }
  var sale = load();
  // Mode ou devise retirés depuis : on repart d'un paiement vide
  sale.payments = sale.payments.filter(function (payment) { return find(config.methods, payment.method) && find(config.currencies, payment.currency); });
  if (!sale.payments.length) sale.payments.push(newPayment());
  if (!find(config.currencies, sale.changeCurrency)) sale.changeCurrency = shopCurrency.id;

  function money(value, code) {
    var text = value % 1 === 0 ? format(value) : value.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).replace(/\u202f/g, '\u00a0');
    return text + '\u00a0' + (code || shopCurrency.code);
  }

  // ---- Panier ---- //

  function addProduct(product) {
    var line = sale.lines.filter(function (item) { return item.id === product.id && item.unit === product.unit_id; })[0];
    var quantity = line ? clean(line.quantity, 3) : null;
    if (line && quantity !== null) {
      line.quantity = inputText((parseFloat(quantity) + 1).toFixed(3));
      line.stock = product.stock;
    } else if (!line) {
      var unit = find(product.units, product.unit_id) || product.units[0];
      sale.lines.push({ id: product.id, name: product.name, baseUnit: product.base_unit, stock: product.stock, units: product.units, unit: unit.id, quantity: '1', price: unit.price, typedPrice: null });
    }
    renderLines();
    update();
    $('product-search').focus();
  }

  function linePrice(line) { return line.typedPrice === null ? line.price : clean(line.typedPrice, 4); }
  function lineTotal(line) {
    var quantity = clean(line.quantity, 3), price = linePrice(line);
    return quantity === null || price === null || parseFloat(quantity) <= 0 ? null : round(parseFloat(quantity) * parseFloat(price));
  }

  function renderLines() {
    var box = $('lines');
    box.textContent = '';
    sale.lines.forEach(function (line) {
      var row = element('div', 'border-bottom py-3');
      var top = element('div', 'd-flex justify-content-between gap-3');
      top.appendChild(element('strong', '', line.name));
      line.totalNode = element('strong', 'text-nowrap');
      top.appendChild(line.totalNode);
      row.appendChild(top);

      var fields = element('div', 'd-flex flex-wrap align-items-center gap-2 mt-2');
      line.quantityNode = field(line.quantity, 'Quantité de ' + line.name, 'decimal');
      line.quantityNode.style.width = '80px';
      line.quantityNode.addEventListener('input', function () { line.quantity = line.quantityNode.value; update(); });
      line.quantityNode.addEventListener('focus', function () { line.quantityNode.select(); });
      fields.appendChild(line.quantityNode);

      if (line.units.length > 1) {
        var units = select(line.units.map(function (unit) { return { text: unit.name, value: unit.id === null ? '' : unit.id }; }), line.unit === null ? '' : line.unit, 'Unité');
        units.style.width = 'auto';
        units.addEventListener('change', function () {
          line.unit = units.value === '' ? null : Number(units.value);
          line.price = find(line.units, line.unit).price;
          line.typedPrice = null;
          renderLines();
          update();
        });
        fields.appendChild(units);
      } else {
        fields.appendChild(element('span', 'small', line.units[0].name));
      }

      fields.appendChild(element('span', '', '×'));
      if (config.canDiscount) {
        line.priceNode = field(line.typedPrice === null ? inputText(line.price) : line.typedPrice, 'Prix de ' + line.name, 'decimal');
        line.priceNode.style.width = '110px';
        line.priceNode.addEventListener('input', function () { line.typedPrice = line.priceNode.value; update(); });
        fields.appendChild(line.priceNode);
      } else {
        fields.appendChild(element('span', '', money(parseFloat(line.price))));
      }

      var remove = element('button', 'btn btn-sm btn-light text-danger mb-0 ms-auto');
      remove.type = 'button';
      remove.setAttribute('aria-label', 'Retirer ' + line.name);
      remove.appendChild(element('i', 'mdi mdi-delete'));
      remove.addEventListener('click', function () { sale.lines.splice(sale.lines.indexOf(line), 1); renderLines(); update(); });
      fields.appendChild(remove);
      row.appendChild(fields);

      line.stockNode = element('small', 'd-block mt-1');
      row.appendChild(line.stockNode);
      box.appendChild(row);
    });
    show($('empty'), !sale.lines.length);
  }

  // ---- Paiements ---- //

  function renderPayments() {
    var box = $('payments');
    box.textContent = '';
    sale.payments.forEach(function (payment) {
      var row = element('div', 'mb-2');
      var fields = element('div', 'd-flex gap-2');
      var method = select(config.methods.map(function (item) { return { text: item.name, value: item.id }; }), payment.method, 'Mode de paiement');
      method.addEventListener('change', function () { payment.method = Number(method.value); renderPayments(); update(); });
      fields.appendChild(method);

      payment.node = field(payment.amount, 'Montant reçu', 'decimal');
      payment.node.placeholder = 'Montant reçu';
      payment.node.addEventListener('input', function () { payment.amount = payment.node.value; update(); });
      fields.appendChild(payment.node);

      if (config.currencies.length > 1) {
        var currency = select(config.currencies.map(function (item) { return { text: item.code, value: item.id }; }), payment.currency, 'Devise');
        currency.style.width = '80px';
        currency.style.flexShrink = '0';
        currency.addEventListener('change', function () { payment.currency = Number(currency.value); update(); });
        fields.appendChild(currency);
      } else {
        fields.appendChild(element('span', 'align-self-center small', shopCurrency.code));
      }
      if (sale.payments.length > 1) {
        var remove = element('button', 'btn btn-sm btn-light text-danger mb-0 px-2');
        remove.type = 'button';
        remove.setAttribute('aria-label', 'Retirer ce paiement');
        remove.appendChild(element('i', 'mdi mdi-delete'));
        remove.addEventListener('click', function () { sale.payments.splice(sale.payments.indexOf(payment), 1); renderPayments(); update(); });
        fields.appendChild(remove);
      }
      row.appendChild(fields);

      var extra = element('div', 'd-flex align-items-center gap-2 mt-1');
      var exact = element('button', 'btn btn-sm btn-link p-0 mb-0', 'Montant exact');
      exact.type = 'button';
      exact.addEventListener('click', function () {
        payment.amount = '';
        var left = compute().left, rate = find(config.currencies, payment.currency).rate;
        // Dans une autre devise, arrondi au centime supérieur : l'API accepte ce dépassement
        payment.amount = left > 0 ? inputText((Math.ceil(left / rate * 100 - 1e-6) / 100).toFixed(2)) : '';
        payment.node.value = payment.amount;
        update();
      });
      extra.appendChild(exact);
      if (!find(config.methods, payment.method).cash) {
        var reference = field(payment.reference, 'Référence de la transaction');
        reference.placeholder = 'Référence (facultatif)';
        reference.maxLength = 100;
        reference.addEventListener('input', function () { payment.reference = reference.value; store(); });
        extra.appendChild(reference);
      }
      row.appendChild(extra);
      box.appendChild(row);
    });
  }

  // ---- Calcul : estimation affichée, l'API recalcule tout ---- //

  function compute() {
    var result = { error: '', subtotal: 0, tax: 0, payments: [], left: 0, change: 0 };
    function fail(message) { result.error = result.error || message; }

    if (!sale.lines.length) fail('Ajoutez au moins un produit.');
    sale.lines.forEach(function (line) {
      var total = lineTotal(line);
      if (total === null) fail('Vérifiez la quantité et le prix de « ' + line.name + ' ». Écrivez les milliers sans point.');
      result.subtotal += total || 0;
    });
    result.subtotal = round(result.subtotal);

    var discount = config.canDiscount ? clean(sale.discount, 2) : '0';
    result.discountOk = discount !== null && parseFloat(discount) <= result.subtotal;
    if (discount === null) fail('Vérifiez la remise.');
    else if (!result.discountOk) fail('La remise dépasse le montant de la vente.');
    result.discount = discount;
    var net = round(Math.max(0, result.subtotal - (parseFloat(discount) || 0)));
    if (sale.tax && config.taxRate > 0) {
      result.tax = Math.round(net * config.taxRate * 100 / (100 + (config.taxIncluded ? config.taxRate : 0)) + 1e-6) / 100;
    }
    result.total = config.taxIncluded ? net : round(net + result.tax);

    var paid = 0;
    sale.payments.forEach(function (payment) {
      var amount = clean(payment.amount, 2);
      payment.valid = amount !== null;
      if (amount === null) { fail('Vérifiez le montant reçu.'); return; }
      if (parseFloat(amount) === 0) return;
      var currency = find(config.currencies, payment.currency), method = find(config.methods, payment.method);
      var item = { source: payment, amount: amount, currency: currency, cash: method.cash, value: round(parseFloat(amount) * currency.rate) };
      if (method.cash && config.openCash.indexOf(currency.id) < 0) fail('Ouvrez d\'abord votre caisse en ' + currency.code + ' pour recevoir des espèces.');
      paid += item.value;
      result.payments.push(item);
    });

    // La monnaie se rend sur le dernier paiement : le plus gros en espèces
    result.payments.sort(function (a, b) { return a.cash - b.cash || a.value - b.value; });
    result.left = round(result.total - paid);
    if (result.left < 0) {
      var last = result.payments[result.payments.length - 1];
      var before = result.total - (paid - last.value);
      if (before > 0 && round((parseFloat(last.amount) - 0.01) * last.currency.rate) < before) {
        result.left = 0; // moins d'un centime de trop dans la devise du paiement
      } else if (before <= 0) {
        fail('Les paiements dépassent le total : retirez une ligne.');
      } else if (!last.cash) {
        fail('Le montant reçu dépasse le total. Seules les espèces donnent droit à de la monnaie.');
      } else {
        var changeCurrency = find(config.currencies, sale.changeCurrency);
        result.change = round(-result.left / changeCurrency.rate);
        if (config.openCash.indexOf(changeCurrency.id) < 0) fail('Ouvrez d\'abord votre caisse en ' + changeCurrency.code + ' pour rendre la monnaie.');
        if (result.change <= 0) fail('La monnaie est trop petite pour être rendue en ' + changeCurrency.code + '.');
      }
    }
    if (result.left > 0 && !sale.customer) fail('Il reste ' + money(result.left) + ' à payer : encaissez-les ou choisissez un client.');
    return result;
  }

  function update() {
    var result = compute();
    var needed = {};
    sale.lines.forEach(function (line) {
      needed[line.id] = (needed[line.id] || 0) + (parseFloat(clean(line.quantity, 3)) || 0) * find(line.units, line.unit).factor;
    });
    sale.lines.forEach(function (line) {
      var total = lineTotal(line), quantity = clean(line.quantity, 3);
      line.totalNode.textContent = total === null ? '—' : money(total);
      line.quantityNode.classList.toggle('is-invalid', quantity === null || parseFloat(quantity) <= 0);
      if (line.priceNode) line.priceNode.classList.toggle('is-invalid', linePrice(line) === null);
      var short = line.stock !== null && needed[line.id] > line.stock + 1e-6;
      line.stockNode.className = 'd-block mt-1 ' + (short ? 'text-danger' : 'text-muted');
      line.stockNode.textContent = line.stock === null ? '' : (short ? 'Stock insuffisant : ' : 'En stock : ') + format(line.stock, 3) + '\u00a0' + line.baseUnit;
    });
    sale.payments.forEach(function (payment) { payment.node.classList.toggle('is-invalid', !payment.valid); });
    if ($('discount')) $('discount').classList.toggle('is-invalid', !result.discountOk);

    $('subtotal').textContent = money(result.subtotal);
    if ($('tax')) $('tax').textContent = sale.tax ? money(result.tax) : '';
    $('total').textContent = money(result.total);
    var hasChange = result.change > 0;
    show($('balance-row'), sale.lines.length > 0);
    $('balance-label').textContent = hasChange ? 'Monnaie à rendre' : result.left > 0 ? (sale.customer ? 'À crédit' : 'Reste à payer') : 'Payé';
    $('balance').textContent = hasChange ? money(result.change, find(config.currencies, sale.changeCurrency).code) : result.left > 0 ? money(result.left) : '✓';
    show($('change-row'), hasChange && config.currencies.length > 1);
    show($('due-row'), result.left > 0 && !!sale.customer);
    $('sale-message').textContent = '';
    store();
  }

  // ---- Client ---- //

  function renderCustomer() {
    if (!$('customer-picker')) return;
    show($('customer-chosen'), !!sale.customer);
    show($('customer-picker'), !sale.customer);
    $('customer-name').textContent = sale.customer ? sale.customer.name : '';
  }
  function chooseCustomer(customer) {
    sale.customer = customer ? { id: customer.id, name: customer.name } : null;
    renderCustomer();
    update();
  }

  // ---- Démarrage ---- //

  cart.productSearch(config.urls.product, addProduct);

  if ($('customer-picker')) {
    searchBox($('customer-search'), $('customer-results'), $('customer-message'), {
      url: function (text) { return config.urls.customer + '?q=' + encodeURIComponent(text); },
      rows: function (data) { return data.customers; },
      none: 'Aucun client ne correspond.',
      choose: chooseCustomer
    });
    $('customer-remove').addEventListener('click', function () { chooseCustomer(null); });
  }
  if ($('customer-form')) {
    $('customer-form').addEventListener('submit', function (event) {
      event.preventDefault();
      var form = event.target, button = form.querySelector('button'), body = new FormData(form);
      body.append('csrf_token', $('sale-form').elements.csrf_token.value);
      button.disabled = true;
      $('customer-message').textContent = '';
      request(config.urls.customer, body).then(function (data) {
        form.reset();
        chooseCustomer(data.customer);
      }).catch(function (error) { $('customer-message').textContent = error.message; }).then(function () { button.disabled = false; });
    });
  }

  if ($('discount')) {
    $('discount').value = sale.discount;
    $('discount').addEventListener('input', function () { sale.discount = $('discount').value; update(); });
  }
  if ($('with-tax')) {
    $('with-tax').checked = sale.tax;
    $('with-tax').addEventListener('change', function () { sale.tax = $('with-tax').checked; update(); });
  }
  config.currencies.forEach(function (currency) { $('change-currency').appendChild(new Option(currency.code, currency.id, false, currency.id === sale.changeCurrency)); });
  $('change-currency').addEventListener('change', function () { sale.changeCurrency = Number($('change-currency').value); update(); });
  $('due-date').value = sale.dueDate;
  $('due-date').addEventListener('input', function () { sale.dueDate = $('due-date').value; store(); });
  $('add-payment').addEventListener('click', function () { sale.payments.push(newPayment()); renderPayments(); update(); });
  $('clear').addEventListener('click', function () {
    if (sale.lines.length && !window.confirm('Vider le panier ?')) return;
    sessionStorage.removeItem(storageKey);
    location.reload(); // nouvel identifiant de vente
  });

  // Entrée dans un champ ne doit pas enregistrer la vente par mégarde
  $('sale-form').addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && event.target.tagName === 'INPUT') event.preventDefault();
  });
  $('sale-form').addEventListener('submit', function (event) {
    event.preventDefault();
    if ($('save').disabled) return;
    var result = compute();
    if (result.error) { $('sale-message').textContent = result.error; return; }

    var data = {
      local_operation_id: sale.uuid,
      expected_total: result.total,
      items: sale.lines.map(function (line) {
        return { product_id: line.id, product_unit_id: line.unit, quantity: clean(line.quantity, 3), unit_price: linePrice(line) };
      }),
      payments: result.payments.map(function (payment, index) {
        var row = { payment_method_id: payment.source.method, currency_id: payment.currency.id, amount: payment.amount };
        if (!payment.cash && payment.source.reference) row.transaction_reference = payment.source.reference;
        if (result.change > 0 && index === result.payments.length - 1) row.change = [{ currency_id: sale.changeCurrency }];
        return row;
      })
    };
    if (sale.customer) data.customer_id = sale.customer.id;
    if (result.left > 0 && sale.dueDate) data.due_date = sale.dueDate;
    if (parseFloat(result.discount) > 0) data.discount = result.discount;
    if (sale.tax) data.with_tax = true;

    var body = new FormData();
    body.append('csrf_token', $('sale-form').elements.csrf_token.value);
    body.append('sale', JSON.stringify(data));
    $('save').disabled = true;
    $('save').textContent = 'Enregistrement…';
    $('sale-message').textContent = '';
    request(config.urls.save, body).then(function (response) {
      sessionStorage.removeItem(storageKey);
      location.href = response.redirect;
    }).catch(function (error) {
      $('sale-message').textContent = error.message;
      $('save').disabled = false;
      $('save').textContent = 'Enregistrer la vente';
    });
  });
  // Bouton Précédent après une vente : la page revient avec l'ancien panier, on la recharge
  window.addEventListener('pageshow', function (event) { if (event.persisted) location.reload(); });

  renderLines();
  renderPayments();
  renderCustomer();
  update();
})();
