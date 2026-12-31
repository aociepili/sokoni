<?php
// Saisie d'un achat, commune à create.php et edit.php. Attend $purchase (null pour un nouvel achat).
// Tout se passe dans assets/js/purchase.js, puis save.php enregistre.

$shop = currentShop();
$suppliers = getSupplierNames(true);
$currencies = isset($shop['currency_id']) ? getSaleCurrencies($shop) : [];
if ($purchase) {
    // Fournisseur désactivé ou devise sans taux depuis : l'achat les garde
    $suppliers += [$purchase['supplier_id'] => $purchase['supplier_name']];
    if ($currencies && !in_array((int) $purchase['currency_id'], array_column($currencies, 'id'), true)) {
        $currencies[] = ['id' => (int) $purchase['currency_id'], 'code' => $purchase['currency'], 'rate' => (float) $purchase['exchange_rate']];
    }
}
$cancelUrl = url($purchase ? 'purchases/view.php?id=' . (int) $purchase['id'] : 'purchases/index.php');

$config = [
    'user' => currentUser()['id'],
    'id' => $purchase ? (int) $purchase['id'] : null,
    'version' => $purchase['updated_at'] ?? '',
    'purchase' => $purchase ? purchaseForm($purchase) : null,
    'today' => shopToday(),
    'supplier' => getFilters(['supplier_id'])['supplier_id'] ?? '',
    'currencies' => $currencies,
    'urls' => ['product' => url('purchases/product.php'), 'save' => url('purchases/save.php')],
];
?>
<?php if (!$currencies): ?>
  <div class="alert alert-danger" role="alert">Le service est indisponible pour le moment. Réessayez dans quelques instants.</div>
<?php else: ?>

<div id="restored" class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 d-none">
  <span>Voici la saisie que vous n'aviez pas enregistrée.</span>
  <button type="button" id="discard" class="btn btn-sm btn-light mb-0">L'effacer</button>
</div>

<form id="purchase-form" class="row" data-config="<?= e(json_encode($config, JSON_UNESCAPED_UNICODE)) ?>">
  <?= csrfField() ?>
  <div class="col-xl-4 order-xl-2 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <div class="form-group mb-3">
          <label for="supplier">Fournisseur *</label>
          <select id="supplier" class="form-control text-dark bg-white">
            <option value="">Choisir</option>
            <?php foreach ($suppliers as $supplierId => $name): ?>
              <option value="<?= (int) $supplierId ?>"><?= e($name) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (!$purchase && hasPermission('supplier.manage')): ?>
            <a href="<?= url('suppliers/create.php?back=purchase') ?>" class="small">Nouveau fournisseur</a>
          <?php endif; ?>
        </div>
        <div class="row">
          <div class="col-7 form-group mb-3">
            <label for="date">Date de l'achat</label>
            <input type="date" id="date" class="form-control" required>
          </div>
          <div class="col-5 form-group mb-3">
            <label for="currency">Devise</label>
            <select id="currency" class="form-control text-dark bg-white">
              <?php foreach ($currencies as $currency): ?>
                <option value="<?= $currency['id'] ?>"><?= e($currency['code']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group mb-3">
          <label for="invoice">N° de facture</label>
          <input type="text" id="invoice" class="form-control" maxlength="100" autocomplete="off">
        </div>
        <div class="form-group mb-0">
          <label for="notes">Notes</label>
          <textarea id="notes" class="form-control" rows="2" style="height: auto"></textarea>
        </div>
      </div>
    </div>
  </div>

  <div class="col-xl-8 order-xl-1 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <div class="position-relative">
          <label for="product-search" class="visually-hidden">Ajouter un produit</label>
          <input type="search" id="product-search" class="form-control" placeholder="Nom du produit ou code-barres" autocomplete="off">
          <div id="product-results" class="list-group position-absolute w-100 shadow d-none" style="z-index: 20; max-height: 340px; overflow-y: auto"></div>
        </div>
        <p id="product-message" class="small text-danger mt-2 mb-0" role="alert"></p>
        <div id="lines" class="mt-3"></div>
        <p id="empty" class="text-muted text-center py-5 mb-0">Cherchez un produit ou scannez son code-barres.</p>

        <div class="ms-auto mt-3" style="max-width: 360px">
          <div class="d-flex justify-content-between py-1"><span>Sous-total</span><span id="subtotal"></span></div>
          <div class="d-flex justify-content-between align-items-center py-1">
            <label for="discount" class="mb-0">Remise sur la facture</label>
            <input type="text" inputmode="decimal" id="discount" class="form-control form-control-sm text-end" style="width: 130px" autocomplete="off" placeholder="0">
          </div>
          <div class="d-flex justify-content-between align-items-center py-1">
            <label for="fees" class="mb-0">Frais (transport…)</label>
            <input type="text" inputmode="decimal" id="fees" class="form-control form-control-sm text-end" style="width: 130px" autocomplete="off" placeholder="0">
          </div>
          <small class="text-muted">La remise et les frais sont répartis dans le coût des produits. N'ajoutez que des frais à payer à ce fournisseur.</small>
          <div class="d-flex justify-content-between align-items-center border-top mt-2 pt-2 h4 fw-bold mb-0"><span>Total</span><span id="total"></span></div>
          <p id="shop-total" class="small text-muted text-end mb-0"></p>

          <p id="purchase-message" class="text-danger mt-3 mb-0" role="alert"></p>
          <button type="submit" id="save" class="btn btn-primary text-white w-100 mt-3 mb-0">Enregistrer</button>
          <a href="<?= $cancelUrl ?>" id="cancel" class="btn btn-sm btn-link text-muted w-100 mb-0">Annuler</a>
        </div>
      </div>
    </div>
  </div>
</form>

<?php endif; ?>
