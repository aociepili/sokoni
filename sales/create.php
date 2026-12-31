<?php

// Nouvelle vente : panier et encaissement. Tout se passe dans assets/js/sale.js, puis save.php enregistre.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sale_repository.php';

requireLogin();
requirePermission('sale.create');
requirePermission('product.read');

$shop = currentShop();
$methods = apiRequest('GET', 'payment_method/readActive');
$isReady = isset($shop['currency_id']) && $methods['error'] === null;

if ($isReady) {
    $currencies = getSaleCurrencies($shop);
    $canUseCash = hasPermission('cash.use');
    $openCash = $canUseCash ? array_column(apiRequest('GET', 'cash_session/current')['data']['data'] ?? [], 'currency', 'currency_id') : [];
    $closedCash = array_filter($currencies, fn($currency) => !isset($openCash[$currency['id']]));
    $mainCashOpen = isset($openCash[$shop['currency_id']]);

    $config = [
        'user' => currentUser()['id'],
        'uuid' => newUuid(),
        'currencies' => $currencies,
        'methods' => array_map(fn($method) => ['id' => (int) $method['id'], 'name' => $method['name'], 'cash' => $method['type'] === 'cash'], $methods['data']['data']),
        'openCash' => array_map('intval', array_keys($openCash)),
        'taxRate' => (float) $shop['tax_rate'],
        'taxIncluded' => (bool) $shop['prices_include_tax'],
        'canDiscount' => hasPermission('sale.discount'),
        'urls' => ['product' => url('sales/product.php'), 'customer' => url('sales/customer.php'), 'save' => url('sales/save.php')],
    ];
    $pageScripts = ['js/forms.js', 'js/cart.js', 'js/sale.js'];
}

$pageTitle = 'Nouvelle vente';
$activeNav = 'new-sale';
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-3">Nouvelle vente</h2>

<?php if (!$isReady): ?>
  <div class="alert alert-danger" role="alert"><?= e($methods['error'] ?? 'Le service est indisponible pour le moment. Réessayez dans quelques instants.') ?></div>
<?php else: ?>

<?php if (!$canUseCash): ?>
  <div class="alert alert-info">Votre compte ne peut pas ouvrir de caisse : les paiements en espèces seront refusés.</div>
<?php elseif ($closedCash): ?>
  <details class="card card-rounded mb-3"<?= $mainCashOpen ? '' : ' open' ?>>
    <summary class="card-body py-3"><?= $openCash ? 'Caisse ouverte : ' . e(implode(', ', $openCash)) . '. Ouvrir une autre devise' : '<strong>Ouvrez votre caisse</strong> pour encaisser des espèces' ?></summary>
    <div class="px-4 pb-4"><?php $openBack = 'sale'; require __DIR__ . '/../cash/_open_form.php'; ?></div>
  </details>
<?php endif; ?>

<div class="row" id="sale" data-config="<?= e(json_encode($config, JSON_UNESCAPED_UNICODE)) ?>">
  <div class="col-lg-7 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <div class="position-relative">
          <label for="product-search" class="visually-hidden">Ajouter un produit</label>
          <input type="search" id="product-search" class="form-control" placeholder="Nom du produit ou code-barres" autocomplete="off" autofocus>
          <div id="product-results" class="list-group position-absolute w-100 shadow d-none" style="z-index: 20; max-height: 340px; overflow-y: auto"></div>
        </div>
        <p id="product-message" class="small text-danger mt-2 mb-0" role="alert"></p>
        <div id="lines" class="mt-3"></div>
        <p id="empty" class="text-muted text-center py-5 mb-0">Cherchez un produit ou scannez son code-barres.</p>
      </div>
    </div>
  </div>

  <div class="col-lg-5 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <?php if (hasPermission('customer.read')): ?>
          <div class="mb-3">
            <span class="small d-block mb-1">Client (obligatoire à crédit)</span>
            <div id="customer-chosen" class="d-flex justify-content-between align-items-center d-none">
              <strong id="customer-name"></strong>
              <button type="button" id="customer-remove" class="btn btn-sm btn-light mb-0">Retirer</button>
            </div>
            <div id="customer-picker" class="position-relative">
              <input type="search" id="customer-search" class="form-control form-control-sm" placeholder="Nom ou téléphone" aria-label="Chercher un client" autocomplete="off">
              <div id="customer-results" class="list-group position-absolute w-100 shadow d-none" style="z-index: 20"></div>
              <?php if (hasPermission('customer.manage')): ?>
                <details class="mt-2">
                  <summary class="small">Nouveau client</summary>
                  <form id="customer-form" class="row g-2 mt-0">
                    <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Nom" aria-label="Nom du client" maxlength="150" required></div>
                    <div class="col-6"><input type="tel" name="phone" class="form-control form-control-sm" placeholder="Téléphone" aria-label="Téléphone du client" maxlength="30"></div>
                    <div class="col-12"><button type="submit" class="btn btn-sm btn-light mb-0">Créer et choisir</button></div>
                  </form>
                </details>
              <?php endif; ?>
            </div>
            <p id="customer-message" class="small text-danger mt-1 mb-0" role="alert"></p>
          </div>
        <?php endif; ?>

        <form id="sale-form">
          <?= csrfField() ?>
          <div class="d-flex justify-content-between py-1"><span>Sous-total</span><span id="subtotal"></span></div>
          <?php if ($config['canDiscount']): ?>
            <div class="d-flex justify-content-between align-items-center py-1">
              <label for="discount" class="mb-0">Remise</label>
              <input type="text" inputmode="decimal" id="discount" class="form-control form-control-sm text-end" style="width: 130px" autocomplete="off" placeholder="0">
            </div>
          <?php endif; ?>
          <?php if ($config['taxRate'] > 0): ?>
            <div class="d-flex justify-content-between py-1">
              <label class="mb-0"><input type="checkbox" id="with-tax" class="me-1"> Avec TVA (<?= e(number($config['taxRate'])) ?> %<?= $config['taxIncluded'] ? ', comprise' : '' ?>)</label>
              <span id="tax"></span>
            </div>
          <?php endif; ?>
          <div class="d-flex justify-content-between align-items-center border-top mt-2 pt-2 h4 fw-bold"><span>Total</span><span id="total"></span></div>

          <h3 class="h6 fw-bold mt-4">Paiement</h3>
          <div id="payments"></div>
          <button type="button" id="add-payment" class="btn btn-sm btn-light mb-0">Ajouter un paiement</button>

          <div class="d-flex justify-content-between align-items-center mt-3 fw-bold" id="balance-row"><span id="balance-label"></span><span id="balance"></span></div>
          <div id="change-row" class="d-flex justify-content-between align-items-center mt-1 d-none">
            <label for="change-currency" class="mb-0 small">Rendre en</label>
            <select id="change-currency" class="form-control form-control-sm text-dark bg-white" style="width: 90px"></select>
          </div>
          <div id="due-row" class="d-flex justify-content-between align-items-center mt-1 d-none">
            <label for="due-date" class="mb-0 small">À payer avant le (facultatif)</label>
            <input type="date" id="due-date" class="form-control form-control-sm" style="width: 150px">
          </div>

          <p id="sale-message" class="text-danger mt-3 mb-0" role="alert"></p>
          <button type="submit" id="save" class="btn btn-primary text-white w-100 mt-3 mb-0">Enregistrer la vente</button>
          <button type="button" id="clear" class="btn btn-sm btn-link text-muted w-100 mb-0">Vider le panier</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
