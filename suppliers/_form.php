<?php
// Champs communs à create.php et edit.php. Attend $input (valeurs).
?>
<div class="row">
  <div class="col-md-6 form-group">
    <label for="name">Nom *</label>
    <input type="text" id="name" name="name" class="form-control" maxlength="150" required value="<?= e($input['name']) ?>">
  </div>
  <div class="col-md-6 form-group">
    <label for="company_name">Société</label>
    <input type="text" id="company_name" name="company_name" class="form-control" maxlength="150" value="<?= e($input['company_name']) ?>">
  </div>
  <div class="col-md-6 form-group">
    <label for="phone">Téléphone</label>
    <input type="tel" id="phone" name="phone" class="form-control" maxlength="30" value="<?= e($input['phone']) ?>">
  </div>
  <div class="col-md-6 form-group">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" class="form-control" maxlength="150" value="<?= e($input['email']) ?>">
  </div>
  <div class="col-md-6 form-group">
    <label for="address">Adresse</label>
    <input type="text" id="address" name="address" class="form-control" maxlength="255" value="<?= e($input['address']) ?>">
  </div>
  <div class="col-md-6 form-group">
    <label for="tax_number">Numéro d'impôt</label>
    <input type="text" id="tax_number" name="tax_number" class="form-control" maxlength="100" value="<?= e($input['tax_number']) ?>">
  </div>
  <div class="col-12 form-group">
    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" class="form-control" rows="3" style="height: auto"><?= e($input['notes']) ?></textarea>
  </div>
</div>
