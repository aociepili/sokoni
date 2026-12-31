<?php

// Une vente et son reçu : à l'impression, seul le reçu sort (assets/css/receipt.css).

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sale_repository.php';

requireLogin();
requirePermission('sale.read');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'sale/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Vente introuvable');
    redirect('sales/index.php');
}
$sale = $response['data'];
$shop = currentShop();
$currency = $sale['currency'];
[$badge, $label] = SALE_STATES[$sale['payment_status']];

// Lignes de total : [texte, montant]
$totals = [];
if ($sale['discount'] > 0 || $sale['tax_amount'] > 0) {
    $totals[] = ['Sous-total', money($sale['subtotal'], $currency)];
}
if ($sale['discount'] > 0) {
    $totals[] = ['Remise', "\u{2212}" . money($sale['discount'], $currency)];
}
$tax = ['TVA ' . number($sale['tax_rate']) . ' %', money($sale['tax_amount'], $currency)];
if ($sale['tax_rate'] > 0 && !$sale['tax_included']) {
    $totals[] = $tax;
}

$pageTitle = $sale['reference'];
$activeNav = 'sales';
$pageStyles = ['css/receipt.css'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('sales/index.php') ?>">← Ventes</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0"><?= e($sale['reference']) ?> <span class="badge <?= $badge ?> ms-2"><?= $label ?></span></h2>
  <div class="d-flex flex-wrap gap-2">
    <?php if (hasPermission('sale.return') && returnableItems($sale['items'])): ?>
      <a href="<?= url("sales/return.php?id=$id") ?>" class="btn btn-light mb-0">Retour client</a>
    <?php endif; ?>
    <button type="button" class="btn btn-light mb-0" onclick="window.print()"><i class="mdi mdi-printer"></i> Imprimer</button>
    <?php if (hasPermission('sale.create')): ?>
      <a href="<?= url('sales/create.php') ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouvelle vente</a>
    <?php endif; ?>
  </div>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <div class="receipt">
      <div class="text-center mb-3">
        <strong class="d-block"><?= e($shop['name'] ?? '') ?></strong>
        <?php foreach (array_filter([$shop['address'] ?? null, $shop['phone'] ?? null, empty($shop['tax_number']) ? null : "N° fiscal : {$shop['tax_number']}"]) as $line): ?>
          <span class="d-block" style="white-space: pre-line"><?= e($line) ?></span>
        <?php endforeach; ?>
      </div>
      <p class="mb-2">
        <?= e($sale['reference']) ?> · <?= e(shortDate($sale['sale_date'])) ?> <?= e(substr($sale['sale_date'], 11, 5)) ?><br>
        Vendeur : <?= e($sale['created_by_name']) ?>
        <?php if ($sale['customer_name']): ?><br>Client : <?= e($sale['customer_name']) ?><?php endif; ?>
      </p>

      <div class="receipt-block">
        <?php foreach ($sale['items'] as $item): ?>
          <div class="mb-1">
            <?= e($item['product_name']) ?>
            <div class="receipt-row"><span><?= e(quantity($item['quantity'], $item['unit'])) ?> × <?= e(number($item['unit_price'])) ?><?= $item['discount'] > 0 ? e(" \u{2212} " . number($item['discount'])) : '' ?></span><span><?= e(number($item['total'])) ?></span></div>
            <?php if ($item['returned_quantity'] > 0): ?><small>dont <?= e(quantity($item['returned_quantity'], $item['unit'])) ?> rendu</small><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="receipt-block">
        <?php foreach ($totals as [$text, $amount]): ?>
          <div class="receipt-row"><span><?= e($text) ?></span><span><?= e($amount) ?></span></div>
        <?php endforeach; ?>
        <div class="receipt-row receipt-total"><span>Total</span><span><?= e(money($sale['total_amount'], $currency)) ?></span></div>
        <?php if ($sale['tax_rate'] > 0 && $sale['tax_included']): ?>
          <div class="receipt-row"><span>dont <?= e($tax[0]) ?></span><span><?= e($tax[1]) ?></span></div>
        <?php endif; ?>
        <?php foreach ($sale['returns'] as $return): ?>
          <div class="receipt-row"><span>Retour <?= e($return['reference']) ?></span><span>−<?= e(money($return['total_amount'], $currency)) ?></span></div>
        <?php endforeach; ?>
      </div>

      <div class="receipt-block">
        <?php foreach ($sale['payments'] as $payment): ?>
          <?php $isOut = $payment['transaction_type'] === 'disbursement'; ?>
          <div class="receipt-row"><span><?= $isOut ? 'Remboursé, ' : '' ?><?= e($payment['method_name']) ?><?= $payment['status'] === 'cancelled' ? ' (annulé)' : '' ?></span><span><?= $isOut ? '−' : '' ?><?= e(money($payment['amount'], $payment['currency'])) ?></span></div>
          <?php foreach ($payment['change'] as $change): ?>
            <div class="receipt-row"><span>Monnaie rendue</span><span>−<?= e(money($change['amount'], $change['currency'])) ?></span></div>
          <?php endforeach; ?>
        <?php endforeach; ?>
        <?php if ($sale['due_amount'] > 0): ?>
          <div class="receipt-row fw-bold"><span>Reste à payer<?= empty($sale['credit']['due_date']) ? '' : ' avant le ' . e(shortDate($sale['credit']['due_date'])) ?></span><span><?= e(money($sale['due_amount'], $currency)) ?></span></div>
        <?php endif; ?>
      </div>
      <p class="text-center mt-3 mb-0">Merci de votre visite</p>
    </div>
  </div>
</div>

<?php if ($sale['payments'] && hasPermission('payment.read')): ?>
  <div class="mt-4">
    <div class="card card-rounded">
      <div class="card-body">
        <h3 class="h6 fw-bold">Paiements</h3>
        <?php foreach ($sale['payments'] as $payment): ?>
          <div class="d-flex justify-content-between gap-3 border-top py-2">
            <span><a href="<?= url('payments/view.php?id=' . (int) $payment['id']) ?>"><?= e($payment['reference']) ?></a>, <?= e(shortDate($payment['payment_date'])) ?><small class="d-block text-muted"><?= e($payment['method_name']) ?><?= $payment['status'] === 'cancelled' ? ' · annulé' : '' ?></small></span>
            <span class="text-nowrap fw-bold<?= $payment['status'] === 'cancelled' ? ' text-muted text-decoration-line-through' : '' ?>"><?= $payment['transaction_type'] === 'disbursement' ? '−' : '' ?><?= e(money($payment['amount'], $payment['currency'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php if ($sale['returns']): ?>
  <div class="mt-4">
    <div class="card card-rounded">
      <div class="card-body">
        <h3 class="h6 fw-bold">Retours</h3>
        <?php foreach ($sale['returns'] as $return): ?>
          <div class="d-flex justify-content-between gap-3 border-top py-2">
            <span style="overflow-wrap: anywhere"><?= e($return['reference']) ?>, <?= e(shortDate($return['return_date'])) ?><small class="d-block text-muted"><?= e($return['reason']) ?></small></span>
            <span class="text-end text-nowrap"><strong><?= e(money($return['total_amount'], $currency)) ?></strong><small class="d-block text-muted"><?= $return['refund_amount'] > 0 ? 'remboursé : ' . e(money($return['refund_amount'], $currency)) : 'déduit de la dette' ?></small></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
