(function () {
  'use strict';

  // Outils communs au panier de vente (sale.js) et à la saisie d'un achat (purchase.js)
  var $ = function (id) { return document.getElementById(id); };

  // ---- Nombres ---- //

  function find(list, id) { return list.filter(function (item) { return item.id === id; })[0]; }
  function round(value) { return Math.round(value * 100 + 1e-6) / 100; }

  /** Saisie française → écriture de l'API, ou null si elle n'est pas claire. Vide : '0' */
  function clean(text, decimals) {
    text = String(text).replace(/[\s\u00a0\u202f]/g, '');
    if (text === '') return '0';
    // « 1.500 » : 1500 ou 1,5 ? Sans doute possible seulement avec 2 décimales au maximum (montants)
    if (/^[1-9]\d{0,2}([.,]\d{3})+$/.test(text) && decimals === 2) text = text.replace(/[.,]/g, '');
    if (/^[1-9]\d{0,2}(\.\d{3})+$/.test(text)) return null;
    text = text.replace(',', '.');
    return new RegExp('^\\d{1,11}(\\.\\d{1,' + decimals + '})?$').test(text) ? text : null;
  }

  function format(value, decimals) {
    return value.toLocaleString('fr-FR', { maximumFractionDigits: decimals === undefined ? 2 : decimals }).replace(/\u202f/g, '\u00a0').replace('-', '\u2212');
  }
  function inputText(number) { return String(parseFloat(number)).replace('.', ','); }

  // ---- Éléments de page ---- //

  function element(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }
  function field(value, label, mode) {
    var input = element('input', 'form-control form-control-sm');
    input.type = 'text';
    input.value = value;
    input.autocomplete = 'off';
    input.setAttribute('aria-label', label);
    if (mode) input.inputMode = mode;
    return input;
  }
  function select(options, value, label) {
    var node = element('select', 'form-control form-control-sm text-dark bg-white');
    node.setAttribute('aria-label', label);
    options.forEach(function (option) { node.appendChild(new Option(option.text, option.value, false, option.value === value)); });
    return node;
  }
  function show(node, visible) { if (node) node.classList.toggle('d-none', !visible); }

  // ---- Appels au serveur ---- //

  function request(url, body) {
    return fetch(url, { method: body ? 'POST' : 'GET', body: body }).then(function (response) {
      if (response.redirected) throw new Error('Votre session est terminée. Rechargez la page pour vous reconnecter : votre saisie est conservée.');
      return response.json().catch(function () { throw new Error('Le service est indisponible pour le moment. Réessayez dans quelques instants.'); });
    }, function () {
      throw new Error('Pas de connexion au serveur. Vérifiez le réseau puis réessayez, sans rien changer.');
    }).then(function (data) {
      if (data.error) throw new Error(data.error);
      return data;
    });
  }

  /** Champ de recherche avec liste ; onEnter (facultatif) traite la touche Entrée en premier. */
  function searchBox(input, list, message, options) {
    var timer, last = 0;
    function close() { show(list, false); list.textContent = ''; }
    function search() {
      var text = input.value.trim();
      var number = ++last;
      if (text === '') { close(); return Promise.resolve(); }
      return request(options.url(text)).then(function (data) {
        if (number !== last) return; // une recherche plus récente est partie
        list.textContent = '';
        options.rows(data).forEach(function (row) {
          var button = element('button', 'list-group-item list-group-item-action d-flex justify-content-between gap-3');
          button.type = 'button';
          var name = element('span', '', row.name);
          if (row.detail) name.appendChild(element('small', 'text-muted ms-2', row.detail));
          button.appendChild(name);
          if (row.price) button.appendChild(element('span', 'text-nowrap', row.price));
          button.addEventListener('click', function () { reset(); options.choose(row); });
          list.appendChild(button);
        });
        if (!list.children.length) list.appendChild(element('div', 'list-group-item text-muted', options.none));
        show(list, true);
      }).catch(function (error) { if (number === last) message.textContent = error.message; });
    }
    function reset() { clearTimeout(timer); last++; input.value = ''; message.textContent = ''; close(); }
    input.addEventListener('input', function () {
      message.textContent = '';
      clearTimeout(timer);
      timer = setTimeout(search, 250);
    });
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') close();
      if (event.key === 'ArrowDown' && list.querySelector('button')) { event.preventDefault(); list.querySelector('button').focus(); }
      if (event.key !== 'Enter') return;
      event.preventDefault();
      clearTimeout(timer);
      var text = input.value.trim();
      if (text === '') return;
      if (options.onEnter) { last++; reset(); options.onEnter(text, search); } else search();
    });
    list.addEventListener('keydown', function (event) {
      var next = event.key === 'ArrowDown' ? 'nextElementSibling' : event.key === 'ArrowUp' ? 'previousElementSibling' : null;
      if (event.key === 'Escape') { close(); input.focus(); }
      if (!next) return;
      event.preventDefault();
      (document.activeElement[next] || input).focus();
    });
    document.addEventListener('click', function (event) { if (!list.contains(event.target) && event.target !== input) close(); });
  }

  /** Recherche d'un produit par nom ou code-barres, dans #product-search ; add reçoit le produit complet. */
  function productSearch(url, add) {
    function fetchProduct(query) {
      return request(url + '?' + query);
    }
    searchBox($('product-search'), $('product-results'), $('product-message'), {
      url: function (text) { return url + '?q=' + encodeURIComponent(text); },
      rows: function (data) { return data.products; },
      none: 'Aucun produit actif ne correspond.',
      choose: function (row) {
        fetchProduct('id=' + row.id).then(function (data) {
          if (data.product) add(data.product);
        }).catch(function (error) { $('product-message').textContent = error.message; });
      },
      // Un lecteur de code-barres finit par Entrée. Sinon, on cherche par nom
      onEnter: function (text, search) {
        fetchProduct('barcode=' + encodeURIComponent(text)).then(function (data) {
          if (data.product) { add(data.product); return; }
          if ($('product-search').value === '') { $('product-search').value = text; search(); }
          else $('product-message').textContent = 'Aucun produit avec le code-barres ' + text + '.';
        }).catch(function (error) { $('product-message').textContent = error.message; });
      }
    });
  }

  window.dukaCart = {
    find: find, round: round, clean: clean, format: format, inputText: inputText,
    element: element, field: field, select: select, show: show,
    request: request, searchBox: searchBox, productSearch: productSearch
  };
})();
