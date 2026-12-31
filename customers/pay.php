<?php

// Encaisse une dette, en tout ou en partie. En espèces, ce qui dépasse la dette est rendu en monnaie.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/customer_repository.php';

requireLogin();
requirePermission('customer.read');
requirePermission('payment.receive');

$ids = getFilters(['customer_id', 'credit_id']);
$customerId = (int) ($ids['customer_id'] ?? 0);
$creditId = (int) ($ids['credit_id'] ?? 0);

/** L'API ne donne pas une dette seule : on la cherche parmi celles du client. */
$credit = null;
for ($page = 1; !$credit; $page++) {
    $response = apiRequest('GET', 'customer/credits', ['customer_id' => $customerId, 'unpaid' => 1, 'page' => $page, 'limit' => 200]);
    $credit = array_column($response['data']['data'] ?? [], null, 'id')[$creditId] ?? null;
    if ($response['error'] !== null || $page * 200 >= $response['data']['total']) {
        break;
    }
}
if (!$credit) {
    flashSet('danger', 'Cette dette est introuvable ou déjà réglée.');
    redirect($customerId > 0 ? "customers/view.php?id=$customerId" : 'customers/credits.php');
}

$shop = currentShop();
$methods = array_column(apiRequest('GET', 'payment_method/readActive')['data']['data'] ?? [], null, 'id');
$currencies = isset($shop['currency_id']) ? array_column(getSaleCurrencies($shop), null, 'id') : [];
$creditRate = array_column($currencies, 'rate', 'code')[$credit['currency']] ?? null;
$creditCurrencyId = array_column($currencies, 'id', 'code')[$credit['currency']] ?? 0;

$error = $methods && $currencies ? null : 'Le service est indisponible pour le moment. Réessayez dans quelques instants.';
$input = ['method' => (string) array_key_first($methods), 'amount' => '', 'currency' => (string) $creditCurrencyId, 'change_currency' => (string) ($shop['currency_id'] ?? ''), 'reference' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === null) {
    $input = array_map('postText', array_combine(array_keys($input), array_keys($input)));
    $amount = postAmount('amount');
    $method = $methods[$input['method']] ?? null;
    $currency = $currencies[$input['currency']] ?? null;
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        !$method => 'Choisissez le mode de paiement.',
        !$currency => 'Choisissez la devise.',
        $input['amount'] === '' => 'Saisissez le montant reçu.',
        default => null,
    };

    if ($error === null) {
        $isCash = $method['type'] === 'cash';
        $data = ['customer_credit_id' => $creditId, 'payment_method_id' => $method['id'], 'currency_id' => $currency['id'], 'amount' => $amount];
        if (!$isCash && $input['reference'] !== '') {
            $data['transaction_reference'] = $input['reference'];
        }
        // Un centime de trop dans la devise du paiement vient de l'arrondi, pas d'une monnaie à rendre
        if ($isCash && $creditRate !== null && is_numeric($amount) && round(($amount - 0.01) * $currency['rate'] / $creditRate, 2) >= $credit['balance']) {
            $data['change'] = [['currency_id' => $input['change_currency']]];
        }
        $response = apiRequest('POST', 'payment/payCustomer', $data);

        if ($response['status'] === 0 || $response['status'] >= 500) {
            // Rien ne dit si l'argent a été compté : renvoyer sans vérifier pourrait encaisser deux fois
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez ci-dessous si la dette a baissé avant de recommencer.");
            redirect("customers/view.php?id=$customerId&all=1");
        }
        if ($response['error'] === null) {
            $message = 'Paiement enregistré : ' . money($amount, $currency['code']) . " pour {$credit['sale_reference']}.";
            if ($response['data']['change']) {
                $message .= ' Monnaie à rendre : ' . implode(' + ', array_map(fn($change) => money($change['amount'], $change['currency']), $response['data']['change'])) . '.';
            }
            flashSet('success', $message);
            redirect("customers/view.php?id=$customerId");
        }
        $error = str_contains($response['error'], '(change)')
            ? 'Le montant reçu dépasse la dette. Seules les espèces donnent droit à de la monnaie.'
            : customerError($response['error']);
    }
}

$pageTitle = 'Encaisser une dette';
$activeNav = 'credits';
$pageScripts = ['js/forms.js', 'js/pay.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url("customers/view.php?id=$customerId") ?>">← <?= e($credit['customer_name']) ?></a></p>
<h2 class="h4 fw-bold mb-3">Encaisser la dette de <?= e($credit['customer_name']) ?></h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($methods && $currencies): ?>
<div class="card card-rounded" style="max-width: 640px">
  <div class="card-body">
    <p class="mb-1">Vente <?= e($credit['sale_reference']) ?>, reste à payer</p>
    <p class="h3 fw-bold mb-4"><?= e(money($credit['balance'], $credit['currency'])) ?></p>

    <form method="post" id="pay-form" data-once data-balance="<?= e($credit['balance']) ?>" data-rate="<?= e($creditRate ?? '') ?>" data-currency="<?= e($credit['currency']) ?>">
      <?= csrfField() ?>
      <div class="row">
        <div class="col-md-5 form-group">
          <label for="method">Mode de paiement</label>
          <select id="method" name="method" class="form-control text-dark bg-white">
            <?php foreach ($methods as $methodId => $method): ?>
              <option value="<?= (int) $methodId ?>"<?= $method['type'] === 'cash' ? ' data-cash' : '' ?><?= (string) $methodId === $input['method'] ? ' selected' : '' ?>><?= e($method['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-8 col-md-4 form-group">
          <label for="amount">Montant reçu</label>
          <input type="text" inputmode="decimal" id="amount" name="amount" class="form-control" autocomplete="off" required autofocus value="<?= e($input['amount']) ?>">
          <button type="button" id="exact" class="btn btn-sm btn-link p-0 mb-0 mt-1">Tout payer</button>
        </div>
        <div class="col-4 col-md-3 form-group">
          <label for="currency">Devise</label>
          <select id="currency" name="currency" class="form-control text-dark bg-white">
            <?php foreach ($currencies as $currency): ?>
              <option value="<?= $currency['id'] ?>" data-rate="<?= $currency['rate'] ?>"<?= (string) $currency['id'] === $input['currency'] ? ' selected' : '' ?>><?= e($currency['code']) ?></option>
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
        <label for="change_currency">Rendre la monnaie en</label>
        <select id="change_currency" name="change_currency" class="form-control text-dark bg-white" style="width: 110px">
          <?php foreach ($currencies as $currency): ?>
            <option value="<?= $currency['id'] ?>" data-rate="<?= $currency['rate'] ?>"<?= (string) $currency['id'] === $input['change_currency'] ? ' selected' : '' ?>><?= e($currency['code']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button type="submit" class="btn btn-primary text-white mb-0">Encaisser</button>
      <a href="<?= url("customers/view.php?id=$customerId") ?>" class="btn btn-light mb-0">Annuler</a>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
