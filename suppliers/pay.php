<?php

// Paie un achat reçu, en tout ou en partie. En espèces, ce qui dépasse la dette revient en monnaie.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
requirePermission('supplier.read');
requirePermission('payment.disburse');

$ids = getFilters(['supplier_id', 'purchase_id']);
$supplierId = (int) ($ids['supplier_id'] ?? 0);
$purchaseId = (int) ($ids['purchase_id'] ?? 0);

// L'API ne donne pas une dette seule : on la cherche parmi celles du fournisseur
$account = null;
for ($page = 1; !$account; $page++) {
    $response = apiRequest('GET', 'supplier/accounts', ['supplier_id' => $supplierId, 'unpaid' => 1, 'page' => $page, 'limit' => 200]);
    $account = array_column($response['data']['data'] ?? [], null, 'purchase_id')[$purchaseId] ?? null;
    if ($response['error'] !== null || $page * 200 >= $response['data']['total']) {
        break;
    }
}
if (!$account) {
    flashSet('danger', 'Cette dette est introuvable ou déjà réglée.');
    redirect($supplierId > 0 ? "suppliers/view.php?id=$supplierId" : 'suppliers/accounts.php');
}

$shop = currentShop();
$methods = array_column(apiRequest('GET', 'payment_method/readActive')['data']['data'] ?? [], null, 'id');
$currencies = isset($shop['currency_id']) ? array_column(getSaleCurrencies($shop), null, 'id') : [];
$changeCurrencies = $currencies;

// Une dette garde le taux du jour de la réception, pas celui d'aujourd'hui
$purchase = canReadPurchases() ? apiRequest('GET', 'purchase/readById', ['id' => $purchaseId])['data'] : null;
if (isset($purchase['exchange_rate'])) {
    $debtCurrencyId = (int) $purchase['currency_id'];
    $debtRate = (float) $purchase['exchange_rate'];
    $currencies = [$debtCurrencyId => ['id' => $debtCurrencyId, 'code' => $account['currency'], 'rate' => $debtRate]] + $currencies;
} else {
    // Sans le droit de lire l'achat, ce taux n'est pas connu : on paie dans la devise de la dette
    $currencies = array_filter($currencies, fn($currency) => $currency['code'] === $account['currency']);
    $debtCurrencyId = (int) array_key_first($currencies);
    $debtRate = $currencies[$debtCurrencyId]['rate'] ?? 1.0;
}

$error = $methods && $currencies ? null : 'Le service est indisponible pour le moment. Réessayez dans quelques instants.';
$input = ['method' => (string) array_key_first($methods), 'amount' => '', 'currency' => (string) $debtCurrencyId, 'change_currency' => (string) (isset($changeCurrencies[$debtCurrencyId]) ? $debtCurrencyId : $shop['currency_id'] ?? ''), 'reference' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === null) {
    $input = array_map('postText', array_combine(array_keys($input), array_keys($input)));
    $amount = postAmount('amount');
    $method = $methods[$input['method']] ?? null;
    $currency = $currencies[$input['currency']] ?? null;
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        !$method => 'Choisissez le mode de paiement.',
        !$currency => 'Choisissez la devise.',
        $input['amount'] === '' => 'Saisissez le montant payé.',
        default => null,
    };

    if ($error === null) {
        $isCash = $method['type'] === 'cash';
        $data = ['purchase_id' => $purchaseId, 'payment_method_id' => $method['id'], 'currency_id' => $currency['id'], 'amount' => $amount];
        if (!$isCash && $input['reference'] !== '') {
            $data['transaction_reference'] = $input['reference'];
        }
        // Un centime de trop dans la devise du paiement vient de l'arrondi, pas d'une monnaie à recevoir
        if ($isCash && is_numeric($amount) && round(($amount - 0.01) * $currency['rate'] / $debtRate, 2) >= $account['balance']) {
            $data['change'] = [['currency_id' => $input['change_currency']]];
        }
        $response = apiRequest('POST', 'payment/paySupplier', $data);

        if ($response['status'] === 0 || $response['status'] >= 500) {
            // Rien ne dit si l'argent a été compté : renvoyer sans vérifier pourrait payer deux fois
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez ci-dessous si la dette a baissé avant de recommencer.");
            redirect("suppliers/view.php?id=$supplierId&all=1");
        }
        if ($response['error'] === null) {
            $message = 'Paiement enregistré : ' . money($amount, $currency['code']) . " pour {$account['purchase_reference']}.";
            if ($response['data']['change']) {
                $message .= ' Monnaie à recevoir : ' . implode(' + ', array_map(fn($change) => money($change['amount'], $change['currency']), $response['data']['change'])) . '.';
            }
            flashSet('success', $message);
            redirect("suppliers/view.php?id=$supplierId");
        }
        $error = str_contains($response['error'], '(change)')
            ? 'Le montant payé dépasse la dette. Seules les espèces donnent droit à de la monnaie.'
            : purchaseError($response['error']);
    }
}

$pageTitle = 'Payer un fournisseur';
$activeNav = 'suppliers';
$pageScripts = ['js/forms.js', 'js/pay.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url("suppliers/view.php?id=$supplierId") ?>">← <?= e($account['supplier_name']) ?></a></p>
<h2 class="h4 fw-bold mb-3">Payer <?= e($account['supplier_name']) ?></h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($methods && $currencies): ?>
<div class="card card-rounded" style="max-width: 640px">
  <div class="card-body">
    <p class="mb-1">Achat <?= e($account['purchase_reference']) ?><?= $account['invoice_number'] ? ', facture ' . e($account['invoice_number']) : '' ?>, reste à payer</p>
    <p class="h3 fw-bold mb-1"><?= e(money($account['balance'], $account['currency'])) ?></p>
    <?php if (count($currencies) > 1 && $debtRate !== 1.0): ?>
      <p class="small text-muted mb-0">Au taux de la réception : 1 <?= e($account['currency']) ?> = <?= e(money($debtRate, $shop['currency_code'])) ?></p>
    <?php endif; ?>

    <form method="post" id="pay-form" class="mt-4" data-once data-balance="<?= e($account['balance']) ?>" data-rate="<?= $debtRate ?>" data-currency="<?= e($account['currency']) ?>" data-change-label="Monnaie à recevoir">
      <?= csrfField() ?>
      <div class="row">
        <div class="col-md-5 form-group">
          <label for="method">Mode de paiement</label>
          <select id="method" name="method" class="form-control text-dark bg-white">
            <?php foreach ($methods as $methodId => $method): ?>
              <option value="<?= (int) $methodId ?>"<?= $method['type'] === 'cash' ? ' data-cash' : '' ?><?= (string) $methodId === $input['method'] ? ' selected' : '' ?>><?= e($method['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <small id="cash-note" class="text-muted">L'argent sort de votre caisse.</small>
        </div>
        <div class="col-8 col-md-4 form-group">
          <label for="amount">Montant payé</label>
          <input type="text" inputmode="decimal" id="amount" name="amount" class="form-control" autocomplete="off" required autofocus value="<?= e($input['amount']) ?>">
          <button type="button" id="exact" class="btn btn-sm btn-link p-0 mb-0 mt-1">Tout payer</button>
        </div>
        <div class="col-4 col-md-3 form-group">
          <label for="currency">Devise</label>
          <select id="currency" name="currency" class="form-control text-dark bg-white">
            <?php foreach ($currencies as $currency): ?>
              <option value="<?= $currency['id'] ?>" data-rate="<?= $currency['rate'] ?>" data-today="<?= $changeCurrencies[$currency['id']]['rate'] ?? $currency['rate'] ?>"<?= (string) $currency['id'] === $input['currency'] ? ' selected' : '' ?>><?= e($currency['code']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="form-group d-none" id="reference-row">
        <label for="reference">Référence de la transaction (facultatif)</label>
        <input type="text" id="reference" name="reference" class="form-control" maxlength="100" value="<?= e($input['reference']) ?>">
      </div>
      <p id="result" class="fw-bold" role="status"></p>
      <div class="form-group d-none" id="change-row">
        <label for="change_currency">Monnaie rendue en</label>
        <select id="change_currency" name="change_currency" class="form-control text-dark bg-white" style="width: 110px">
          <?php foreach ($changeCurrencies as $currency): ?>
            <option value="<?= $currency['id'] ?>" data-rate="<?= $currency['rate'] ?>"<?= (string) $currency['id'] === $input['change_currency'] ? ' selected' : '' ?>><?= e($currency['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary text-white mb-0">Payer</button>
      <a href="<?= url("suppliers/view.php?id=$supplierId") ?>" class="btn btn-light mb-0">Annuler</a>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
