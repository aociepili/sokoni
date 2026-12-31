<?php
// Formulaire d'ouverture de caisse. Attend $closedCash (devises sans caisse ouverte) et $openBack ('sale' ou '').
?>
<form method="post" action="<?= url('cash/open.php') ?>" class="row g-2 align-items-end" data-once>
  <?= csrfField() ?>
  <input type="hidden" name="back" value="<?= e($openBack) ?>">
  <div class="col-6 col-md-3">
    <label for="opening_amount" class="small mb-1">Argent dans la caisse</label>
    <input type="text" inputmode="decimal" id="opening_amount" name="opening_amount" class="form-control form-control-sm" autocomplete="off" required>
  </div>
  <div class="col-6 col-md-2">
    <label for="cash_currency" class="small mb-1">Devise</label>
    <select id="cash_currency" name="currency_id" class="form-control form-control-sm text-dark bg-white">
      <?php foreach ($closedCash as $currency): ?>
        <option value="<?= $currency['id'] ?>"><?= e($currency['code']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-3"><button type="submit" class="btn btn-sm btn-primary text-white mb-0">Ouvrir la caisse</button></div>
</form>
