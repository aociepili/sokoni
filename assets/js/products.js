(function () {
  'use strict';

  // Un lecteur de code-barres finit par Entrée : cela ne doit pas envoyer le formulaire
  document.querySelectorAll('input[data-scan]').forEach(function (input) {
    input.addEventListener('keydown', function (event) {
      if (event.key === 'Enter') event.preventDefault();
    });
  });

  // Réduit la photo à 1000 pixels de côté, en JPEG. En cas d'échec, l'original est envoyé
  function resizePhoto(file) {
    return createImageBitmap(file).then(function (photo) {
      var scale = Math.min(1, 1000 / Math.max(photo.width, photo.height));
      var canvas = document.createElement('canvas');
      canvas.width = Math.max(1, Math.round(photo.width * scale));
      canvas.height = Math.max(1, Math.round(photo.height * scale));
      var context = canvas.getContext('2d');
      context.fillStyle = '#fff'; // sinon la transparence devient noire
      context.fillRect(0, 0, canvas.width, canvas.height);
      context.drawImage(photo, 0, 0, canvas.width, canvas.height);
      return new Promise(function (resolve, reject) {
        canvas.toBlob(function (blob) { blob ? resolve(blob) : reject(); }, 'image/jpeg', 0.82);
      });
    });
  }

  document.querySelectorAll('input[data-photo]').forEach(function (input) {
    input.addEventListener('change', function () {
      var file = input.files[0];
      if (!file || !window.createImageBitmap || !window.DataTransfer) return;
      var button = input.form.querySelector('button[type="submit"]');
      button.disabled = true; // attend la photo réduite
      resizePhoto(file).then(function (blob) {
        var files = new DataTransfer();
        files.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
        input.files = files.files;
      }).catch(function () {}).then(function () { button.disabled = false; });
    });
  });
})();
