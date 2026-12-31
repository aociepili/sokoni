(function () {
  'use strict';

  // Cocher un droit coche ceux dont il a besoin ; décocher un droit décoche ceux qui en ont besoin
  var box = document.getElementById('permissions');
  if (!box) return;
  var inputs = Array.prototype.slice.call(box.querySelectorAll('input[data-slug]'));
  function needs(input) { return input.dataset.needs.split(' '); }

  function apply(input) {
    inputs.forEach(function (other) {
      var changes = input.checked ? needs(input).indexOf(other.dataset.slug) >= 0 : needs(other).indexOf(input.dataset.slug) >= 0;
      if (changes && other.checked !== input.checked) {
        other.checked = input.checked;
        apply(other);
      }
    });
  }
  box.addEventListener('change', function (event) {
    if (event.target.hasAttribute('data-slug')) apply(event.target);
  });
})();
