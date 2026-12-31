(function () {
  'use strict';

  // La référence de transaction ne concerne pas les espèces
  var method = document.getElementById('payment_method_id');
  var row = document.querySelector('[data-reference-row]');
  if (!method || !row) return;
  function update() {
    var option = method.options[method.selectedIndex];
    var visible = !!option && option.hasAttribute('data-reference');
    row.classList.toggle('d-none', !visible);
    if (!visible) row.querySelector('input').value = '';
  }
  method.addEventListener('change', update);
  update();
})();
