(function () {
  'use strict';

  var form = document.getElementById('purchase-form');
  if (!form) return;
  var config = JSON.parse(form.dataset.config);
  var shopCurrency = config.currencies[0];
  var storageKey = 'duka-purchase-' + config.user + '-' + (config.id || 'new');
  var headerFields = ['supplier', 'currency', 'date', 'invoice', 'discount', 'fees', 'notes'];
  var $ = function (id) { return document.getElementById(id); };

  // Outils de cart.js
  var cart = window.dukaCart;
  var find = cart.find, round = cart.round, clean = cart.clean, inputText = cart.inputText;
  var element = cart.element, field = cart.field, select = cart.select, show = cart.show;

  // Saisie en cours, gardée dans l'onglet jusqu'à l'enregistrement. Une ligne : id, name, units, unit,
  // quantity, cost (null tant que l'utilisateur garde le coût proposé), discount
  function original() {
    return config.purchase || { supplier: config.supplier, currency: String(shopCurrency.id), date: config.today, invoice: '', discount: '', fees: '', notes: '', lines: [] };
  }
  function load() {
    try {
      var saved = JSON.parse(sessionStorage.getItem(storageKey));
      // L'achat a été modifié ailleurs depuis : la saisie gardée ne vaut plus rien
      return saved && saved.version === config.version ? saved.purchase : null;
    } catch (error) { return null; }
  }
  function store() {
    try { sessionStorage.setItem(storageKey, JSON.stringify({ version: config.version, purchase: purchase })); } catch (error) { /* navigation privée : tant pis */ }
  }
  function forget() {
    try { sessionStorage.removeItem(storageKey); } catch (error) { /* idem */ }
  }
  var purchase = load();
  if (purchase) {
    if (config.supplier && (!purchase.supplier || !purchase.lines.length)) purchase.supplier = config.supplier;
    if (!find(config.currencies, Number(purchase.currency))) purchase.currency = String(shopCurrency.id);
    show($('restored'), purchase.lines.length > 0);
  } else {
    purchase = JSON.parse(JSON.stringify(original()));
  }

  function currency() { return find(config.currencies, Number(purchase.currency)); }
  function money(value) { return window.dukaMoney(value, currency().code); }

  // ---- Lignes ---- //

  /** Coût actuel d'une unité, converti dans la devise de l'achat ; null s'il n'est pas connu. */
  function knownCost(line) {
    var cost = parseFloat(find(line.units, line.unit).cost) / currency().rate;
    return cost > 0 ? cost : null;
  }
  function costText(line) {
    if (line.cost !== null) return line.cost;
    var cost = knownCost(line);
    return cost === null ? '' : inputText(cost.toFixed(4));
  }
  function lineCost(line) {
    var text = costText(line);
    return text.trim() === '' ? null : clean(text, 4);
  }
  function lineTotal(line) {
    var quantity = clean(line.quantity, 3), cost = lineCost(line), discount = clean(line.discount, 2);
    if (quantity === null || parseFloat(quantity) <= 0 || cost === null || discount === null) return null;
    var total = round(round(parseFloat(quantity) * parseFloat(cost)) - parseFloat(discount));
    return total < 0 ? null : total;
  }

  function addProduct(product) {
    var line = purchase.lines.filter(function (item) { return item.id === product.id && item.unit === product.unit_id; })[0];
    var quantity = line ? clean(line.quantity, 3) : null;
    if (line && quantity !== null) {
      line.quantity = inputText((parseFloat(quantity) + 1).toFixed(3));
    } else if (!line) {
      var unit = find(product.units, product.unit_id) || product.units[0];
      line = { id: product.id, name: product.name, units: product.units, unit: unit.id, quantity: '1', cost: null, discount: '' };
      purchase.lines.push(line);
    }
    renderLines();
    update();
    $('product-search').focus();
  }

  function renderLines() {
    var box = $('lines');
    box.textContent = '';
    purchase.lines.forEach(function (line) {
      var row = element('div', 'border-bottom py-3');
      var top = element('div', 'd-flex justify-content-between gap-3');
      top.appendChild(element('strong', '', line.name));
      var totalNode = element('strong', 'text-nowrap');
      top.appendChild(totalNode);
      row.appendChild(top);

      var fields = element('div', 'd-flex flex-wrap align-items-center gap-2 mt-2');
      var quantityNode = field(line.quantity, 'Quantité de ' + line.name, 'decimal');
      quantityNode.style.width = '80px';
      quantityNode.addEventListener('input', function () { line.quantity = quantityNode.value; update(); });
      quantityNode.addEventListener('focus', function () { quantityNode.select(); });
      fields.appendChild(quantityNode);

      if (line.units.length > 1) {
        var units = select(line.units.map(function (unit) { return { text: unit.name, value: unit.id === null ? '' : unit.id }; }), line.unit === null ? '' : line.unit, 'Unité');
        units.style.width = 'auto';
        units.addEventListener('change', function () {
          line.unit = units.value === '' ? null : Number(units.value);
          line.cost = null; // le prix saisi était celui de l'autre unité
          renderLines();
          update();
        });
        fields.appendChild(units);
      } else {
        fields.appendChild(element('span', 'small', line.units[0].name));
      }

      fields.appendChild(element('span', '', '×'));
      var costNode = field(costText(line), 'Prix d\'achat de ' + line.name, 'decimal');
      costNode.placeholder = 'Prix d\'achat';
      costNode.style.width = '110px';
      costNode.addEventListener('input', function () { line.cost = costNode.value; update(); });
      costNode.addEventListener('focus', function () { costNode.select(); });
      fields.appendChild(costNode);

      fields.appendChild(element('span', 'small', 'remise'));
      var discountNode = field(line.discount, 'Remise sur ' + line.name, 'decimal');
      discountNode.placeholder = '0';
      discountNode.style.width = '80px';
      discountNode.addEventListener('input', function () { line.discount = discountNode.value; update(); });
      fields.appendChild(discountNode);

      var remove = element('button', 'btn btn-sm btn-light text-danger mb-0 ms-auto');
      remove.type = 'button';
      remove.setAttribute('aria-label', 'Retirer ' + line.name);
      remove.appendChild(element('i', 'mdi mdi-delete'));
      remove.addEventListener('click', function () { purchase.lines.splice(purchase.lines.indexOf(line), 1); renderLines(); update(); });
      fields.appendChild(remove);
      row.appendChild(fields);

      var hint = element('small', 'text-muted d-block mt-1');
      row.appendChild(hint);
      box.appendChild(row);

      line.refresh = function () {
        var total = lineTotal(line), quantity = clean(line.quantity, 3), known = knownCost(line);
        totalNode.textContent = total === null ? '—' : money(total);
        quantityNode.classList.toggle('is-invalid', quantity === null || parseFloat(quantity) <= 0);
        costNode.classList.toggle('is-invalid', lineCost(line) === null);
        discountNode.classList.toggle('is-invalid', clean(line.discount, 2) === null || (total === null && lineCost(line) !== null && parseFloat(quantity) > 0));
        hint.textContent = known === null ? 'Pas encore de coût connu' : 'Coût actuel : ' + (known < 10 ? inputText(known.toFixed(4)) + '\u00a0' + currency().code : money(known));
      };
    });
    show($('empty'), !purchase.lines.length);
  }

  // ---- Total : estimation affichée, l'API recalcule tout ---- //

  function compute() {
    var result = { error: '', subtotal: 0 };
    function fail(message) { result.error = result.error || message; }

    if (!purchase.supplier) fail('Choisissez le fournisseur.');
    if (!purchase.date) fail('Choisissez la date de l\'achat.');
    if (!purchase.lines.length) fail('Ajoutez au moins un produit.');
    purchase.lines.forEach(function (line) {
      var total = lineTotal(line);
      if (total === null) {
        fail(costText(line).trim() === ''
          ? 'Saisissez le prix d\'achat de « ' + line.name + ' » (0 si c\'est gratuit).'
          : 'Vérifiez la quantité, le prix et la remise de « ' + line.name + ' ». Écrivez les milliers sans point.');
      }
      result.subtotal += total || 0;
    });
    result.subtotal = round(result.subtotal);

    result.discount = clean(purchase.discount, 2);
    result.fees = clean(purchase.fees, 2);
    result.discountOk = result.discount !== null && parseFloat(result.discount) <= result.subtotal;
    if (result.discount === null) fail('Vérifiez la remise.');
    else if (!result.discountOk) fail('La remise dépasse le montant de l\'achat.');
    if (result.fees === null) fail('Vérifiez les frais.');
    result.total = round(Math.max(0, result.subtotal - (parseFloat(result.discount) || 0)) + (parseFloat(result.fees) || 0));
    return result;
  }

  function update() {
    var result = compute();
    purchase.lines.forEach(function (line) { line.refresh(); });
    $('discount').classList.toggle('is-invalid', !result.discountOk);
    $('fees').classList.toggle('is-invalid', result.fees === null);
    $('subtotal').textContent = money(result.subtotal);
    $('total').textContent = money(result.total);
    $('shop-total').textContent = currency().id === shopCurrency.id ? '' : 'Environ ' + window.dukaMoney(result.total * currency().rate, shopCurrency.code) + '. Le taux sera celui du jour de la réception.';
    $('purchase-message').textContent = '';
    store();
  }

  // ---- Démarrage ---- //

  headerFields.forEach(function (name) {
    var node = $(name);
    node.value = purchase[name];
    purchase[name] = node.value; // vide si le fournisseur a été désactivé entre-temps
    node.addEventListener('input', function () {
      purchase[name] = node.value;
      if (name === 'currency') renderLines(); // les coûts proposés changent de devise
      update();
    });
  });
  cart.productSearch(config.urls.product, addProduct);

  $('discard').addEventListener('click', function () { forget(); location.reload(); });
  $('cancel').addEventListener('click', forget);

  form.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && event.target.tagName === 'INPUT') event.preventDefault();
  });
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    if ($('save').disabled) return;
    var result = compute();
    if (result.error) { $('purchase-message').textContent = result.error; return; }

    var data = {
      purchase_date: purchase.date,
      invoice_number: purchase.invoice.trim(),
      discount: result.discount,
      additional_costs: result.fees,
      notes: purchase.notes.trim(),
      items: purchase.lines.map(function (line) {
        return { product_id: line.id, product_unit_id: line.unit, quantity: clean(line.quantity, 3), unit_cost: lineCost(line), discount: clean(line.discount, 2) };
      })
    };
    // Inchangés, on ne les renvoie pas : l'API refuserait un fournisseur désactivé ou une devise sans taux
    if (!config.purchase || purchase.supplier !== config.purchase.supplier) data.supplier_id = purchase.supplier;
    if (!config.purchase || purchase.currency !== config.purchase.currency) data.currency_id = purchase.currency;

    var body = new FormData();
    body.append('csrf_token', form.elements.csrf_token.value);
    if (config.id) body.append('id', config.id);
    body.append('purchase', JSON.stringify(data));
    $('save').disabled = true;
    $('save').textContent = 'Enregistrement…';
    $('purchase-message').textContent = '';
    cart.request(config.urls.save, body).then(function (response) {
      forget();
      location.href = response.redirect;
    }).catch(function (error) {
      $('purchase-message').textContent = error.message;
      $('save').disabled = false;
      $('save').textContent = 'Enregistrer';
    });
  });
  // Bouton Précédent après l'enregistrement : la page revient avec l'ancienne saisie, on la recharge
  window.addEventListener('pageshow', function (event) { if (event.persisted) location.reload(); });

  renderLines();
  update();
})();
