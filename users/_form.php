<?php
// Champs communs à create.php et edit.php. Attend $input (valeurs).
?>
<div class="row">
  <div class="col-md-6 form-group">
    <label for="name">Nom complet *</label>
    <input type="text" id="name" name="name" class="form-control" maxlength="150" required value="<?= e($input['name']) ?>">
  </div>
  <div class="col-md-6 form-group">
    <label for="username">Nom d'utilisateur * (pour se connecter)</label>
    <input type="text" id="username" name="username" class="form-control" maxlength="100" required autocomplete="off" autocapitalize="none" spellcheck="false" value="<?= e($input['username']) ?>">
  </div>
  <div class="col-md-6 form-group">
    <label for="phone">Téléphone</label>
    <input type="tel" id="phone" name="phone" class="form-control" maxlength="30" value="<?= e($input['phone']) ?>">
  </div>
  <div class="col-md-6 form-group">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" class="form-control" maxlength="150" value="<?= e($input['email']) ?>">
  </div>
</div>
