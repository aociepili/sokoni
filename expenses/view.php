<?php

// Une dépense : son paiement, ou le formulaire pour la payer, et son annulation.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/expense_repository.php';

requireLogin();
requirePermission('expense.read');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'expense/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Dépense introuvable');
    redirect('expenses/index.php');
}
$expense = $response['data'];
$payment = $expense['payment'];
[$badge, $label] = EXPENSE_STATES[$expense['status']];

// Pour payer : le montant exact dans chaque devise utilisable, la devise de la dépense d'abord
$shop = currentShop();
$canPay = $expense['status'] === 'pending' && hasPermission('expense.create') && isset($shop['currency_id']);
if ($canPay) {
    $methods = apiRequest('GET', 'payment_method/readActive')['data']['data'] ?? [];
    $currencies = array_column(getSaleCurrencies($shop), null, 'id');
    $expenseRate = $currencies[$expense['currency_id']]['rate'] ?? null;
    $amounts = [$expense['currency_id'] => money($expense['amount'], $expense['currency'])];
    foreach ($expenseRate === null ? [] : $currencies as $currency) {
        $amounts += [$currency['id'] => money(convertAmount($expense['amount'], $expenseRate, $currency['rate']), $currency['code'])];
    }
}

$pageTitle = $expense['reference'];
$activeNav = 'expenses';
$pageScripts = ['js/forms.js', 'js/expense.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('expenses/index.php') ?>">← Dépenses</a></p>
<h2 class="h4 fw-bold mb-3"><?= e($expense['description']) ?> <span class="badge <?= $badge ?> ms-2"><?= $label ?></span></h2>

<div class="row">
  <div class="col-lg-6 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <p class="h3 fw-bold mb-3"><?= e(money($expense['amount'], $expense['currency'])) ?></p>
        <?php
        $lines = [
            'Référence' => $expense['reference'],
            'Catégorie' => $expense['category_name'],
            'Date' => shortDate($expense['expense_date']),
            'Enregistrée par' => $expense['created_by_name'],
        ];
        if ($payment) {
            $lines[$payment['status'] === 'cancelled' ? 'Paiement annulé' : 'Payée le'] = shortDate($payment['payment_date']) . ', ' . $payment['method_name'];
            $lines['Par'] = $payment['received_by_name'];
            if ($payment['currency'] !== $expense['currency']) {
                $lines['Montant payé'] = money($payment['amount'], $payment['currency']);
            }
            $lines += array_filter(['Transaction' => $payment['transaction_reference']]);
        }
        ?>
        <?php foreach ($lines as $name => $value): ?>
          <div class="d-flex justify-content-between gap-3 border-top py-2"><span class="text-muted"><?= $name ?></span><span class="text-end" style="overflow-wrap: anywhere"><?= e($value) ?></span></div>
        <?php endforeach; ?>

        <?php if ($expense['status'] !== 'cancelled' && hasPermission('expense.cancel')): ?>
          <form method="post" action="<?= url('expenses/action.php') ?>" class="border-top pt-3" data-once data-confirm="Annuler cette dépense ?<?= $payment ? ' Son paiement sera annulé aussi. En espèces, l\'argent revient dans votre caisse.' : '' ?>">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="btn btn-sm btn-light text-danger mb-0">Annuler la dépense</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <?php if ($canPay): ?>
    <div class="col-lg-6 grid-margin">
      <div class="card card-rounded">
        <div class="card-body">
          <h3 class="h6 fw-bold">Payer cette dépense</h3>
          <p class="small text-muted">En une seule fois. En espèces, l'argent sort de votre caisse.</p>
          <form method="post" action="<?= url('expenses/action.php') ?>" data-once>
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="pay">
            <div class="form-group">
              <label for="payment_method_id">Mode de paiement</label>
              <select id="payment_method_id" name="payment_method_id" class="form-control text-dark bg-white" required>
                <?php foreach ($methods as $method): ?>
                  <option value="<?= (int) $method['id'] ?>"<?= $method['type'] === 'cash' ? '' : ' data-reference' ?>><?= e($method['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <?php if (count($amounts) > 1): ?>
              <div class="form-group">
                <label for="currency_id">Montant payé</label>
                <select id="currency_id" name="currency_id" class="form-control text-dark bg-white">
                  <?php foreach ($amounts as $currencyId => $text): ?>
                    <option value="<?= (int) $currencyId ?>"><?= e($text) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>
            <div class="form-group d-none" data-reference-row>
              <label for="transaction_reference">Référence de la transaction (facultatif)</label>
              <input type="text" id="transaction_reference" name="transaction_reference" class="form-control" maxlength="100">
            </div>
            <button type="submit" class="btn btn-primary text-white mb-0">Payer</button>
          </form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
