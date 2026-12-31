// Petits écrans : tableaux en fiches et menu latéral. Styles dans assets/css/responsive.css
(function () {
  'use strict';

  // ---- Tableaux ---- //
  // Chaque cellule reçoit le titre de sa colonne. À une ou deux colonnes, le tableau tient déjà sur un téléphone.
  document.querySelectorAll('.main-panel .table-responsive > .table').forEach(function (table) {
    var titles = Array.from(table.querySelectorAll('thead th')).map(function (th) { return th.textContent.trim(); });
    if (titles.length < 3 || table.closest('details') || table.querySelector('[colspan], [rowspan]')) return;

    // Affichées en blocs, les cellules perdraient leur sens pour les lecteurs d'écran
    table.setAttribute('role', 'table');
    table.querySelectorAll('thead, tbody').forEach(function (group) { group.setAttribute('role', 'rowgroup'); });
    table.querySelectorAll('tr').forEach(function (row) { row.setAttribute('role', 'row'); });
    table.querySelectorAll('thead th').forEach(function (th) { th.setAttribute('role', 'columnheader'); });
    table.querySelectorAll('tbody tr').forEach(function (row) {
      Array.from(row.cells).forEach(function (cell, index) {
        cell.setAttribute('role', 'cell');
        // La première cellule sert de titre à la fiche
        if (index > 0 && titles[index] && titles[index] !== 'Actions') cell.dataset.label = titles[index];
        if (!cell.children.length && !cell.textContent.trim()) cell.classList.add('is-empty');
      });
    });
    table.classList.add('table-cards');
  });

  // ---- Menu latéral ---- //
  // template.js le réduit aux icônes ; le choix est relu en haut de layout_header.php
  document.querySelectorAll('[data-bs-toggle="minimize"]').forEach(function (toggle) {
    toggle.addEventListener('click', function () {
      setTimeout(function () {
        try { localStorage.setItem('duka-menu', document.body.classList.contains('sidebar-icon-only') ? 'icons' : 'full'); } catch (error) {}
      });
    });
  });

  // off-canvas.js l'ouvre et le ferme ; ici, le voile, la touche Échap et l'état du bouton
  var sidebar = document.getElementById('sidebar');
  var button = document.querySelector('[data-toggle="offcanvas"]');
  if (!sidebar || !button) return;

  var backdrop = document.createElement('div');
  backdrop.className = 'sidebar-backdrop d-lg-none';
  button.setAttribute('aria-controls', 'sidebar');
  button.setAttribute('aria-expanded', 'false');

  function close() { sidebar.classList.remove('active'); }

  new MutationObserver(function () {
    var open = sidebar.classList.contains('active');
    if (open === backdrop.isConnected) return;
    button.setAttribute('aria-expanded', String(open));
    document.body.classList.toggle('sidebar-open', open);
    if (open) sidebar.before(backdrop); else backdrop.remove();
  }).observe(sidebar, { attributes: true, attributeFilter: ['class'] });

  backdrop.addEventListener('click', close);
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && sidebar.classList.contains('active')) { close(); button.focus(); }
  });
  // Écran élargi ou téléphone tourné : le menu redevient fixe
  window.matchMedia('(min-width: 992px)').addEventListener('change', close);
})();
