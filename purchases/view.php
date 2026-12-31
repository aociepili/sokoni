<?php

// Un achat : ses produits, puis selon son état la réception, le paiement et les retours.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
requirePermission('purchase.read');
requirePermission('product.cost');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'purchase/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Achat introuvable');
    redirect('purchases/index.php');
}
$purchase = $response['data'];
$currency = $purchase['currency'];
$account = $purchase['account'];
[$badge, $label] = PURCHASE_STATES[$purchase['status']];

$isOpen = in_array($purchase['status'], ['draft', 'pending'], true);
$canEdit = $isOpen && hasPermission('purchase.create');
$canReceive = $isOpen && hasPermission('purchase.receive');
$hasReturns = (bool) $purchase['returns'];
$canReturn = $account && hasPermission('purchase.return')
    && array_filter($purchase['items'], fn($item) => $item['quantity'] > $item['returned_quantity']);

// À la réception, l'API prend le taux du jour ; ensuite, l'achat garde le sien
$shop = currentShop();
$shopCurrency = $shop['currency_code'] ?? '';
$isForeign = $currency !== $shopCurrency;
$rate = (float) $purchase['exchange_rate'];
if ($isForeign && $isOpen && isset($shop['currency_id'])) {
    $rate = array_column(getSaleCurrencies($shop), 'rate', 'code')[$currency] ?? null;
}

$pageTitle = $purchase['reference'];
$activeNav = 'purchases';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('purchases/index.php') ?>">← Achats</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0"><?= e($purchase['reference']) ?> <span class="badge <?= $badge ?> ms-2"><?= $label ?></span></h2>
  <div class="d-flex flex-wrap gap-2">
    <?php if ($canEdit && hasPermission('product.read') && hasPermission('supplier.read')): ?>
      <a href="<?= url("purchases/edit.php?id=$id") ?>" class="btn btn-light mb-0"><i class="mdi mdi-pencil"></i> Modifier</a>
    <?php endif; ?>
    <?php if ($canReturn): ?>
      <a href="<?= url("purchases/return.php?id=$id") ?>" class="btn btn-light mb-0">Retourner des produits</a>
    <?php endif; ?>
  </div>
</div>

<div class="row">
  <div class="col-xl-4 order-xl-2 grid-margin">
    <?php if ($account): ?>
      <?php [$accountBadge, $accountLabel] = accountState($account + ['is_overdue' => $account['balance'] > 0 && $account['due_date'] && $account['due_date'] < shopToday()]); ?>
      <div class="card card-rounded mb-3">
        <div class="card-body">
          <p class="mb-1"><?= $account['balance'] < 0 ? 'Le fournisseur vous doit' : 'Reste à payer' ?> <span class="badge <?= $accountBadge ?> ms-1"><?= $accountLabel ?></span></p>
          <p class="h3 fw-bold mb-3"><?= e(money(abs($account['balance']), $currency)) ?></p>
          <?php if ($account['balance'] > 0 && hasPermission('payment.disburse') && hasPermission('supplier.read')): ?>
            <a href="<?= e(url('suppliers/pay.php?' . http_build_query(['supplier_id' => $purchase['supplier_id'], 'purchase_id' => $id]))) ?>" class="btn btn-primary text-white w-100 mb-3">Payer</a>
          <?php endif; ?>
          <?php $lines = ['Montant dû' . ($hasReturns ? ', retours déduits' : '') => money($account['total_amount'], $currency), 'Déjà payé' => money($account['paid_amount'], $currency)] + ($account['due_date'] ? ['Échéance' => shortDate($account['due_date'])] : []); ?>
          <?php foreach ($lines as $name => $value): ?>
            <div class="d-flex justify-content-between gap-3 border-top py-2"><span class="text-muted"><?= $name ?></span><span class="text-end"><?= e($value) ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php elseif ($canReceive || $canEdit): ?>
      <div class="card card-rounded mb-3">
        <div class="card-body">
          <?php if ($canReceive): ?>
            <h3 class="h6 fw-bold">Les produits sont arrivés ?</h3>
            <p class="small text-muted">La réception ajoute tout l'achat au stock, recalcule le coût des produits et ouvre la dette. Vérifiez les quantités avant : elle ne s'annule pas.</p>
            <form method="post" action="<?= url('purchases/action.php') ?>" data-once data-confirm="Réceptionner tout l'achat <?= e($purchase['reference']) ?> ? Cette action ne s'annule pas.">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="action" value="receive">
              <div class="form-group mb-3">
                <label for="due_date">À payer avant le (facultatif)</label>
                <input type="date" id="due_date" name="due_date" class="form-control">
              </div>
              <button type="submit" class="btn btn-primary text-white w-100 mb-0">Réceptionner</button>
            </form>
          <?php endif; ?>
          <?php if ($canEdit): ?>
            <div class="d-flex flex-wrap gap-2<?= $canReceive ? ' border-top mt-3 pt-3' : '' ?>">
              <?php if ($purchase['status'] === 'draft'): ?>
                <form method="post" action="<?= url('purchases/action.php') ?>" data-once>
                  <?= csrfField() ?>
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <input type="hidden" name="action" value="order">
                  <button type="submit" class="btn btn-sm btn-light mb-0">Marquer comme commandé</button>
                </form>
              <?php endif; ?>
              <form method="post" action="<?= url('purchases/action.php') ?>" data-once data-confirm="Annuler l'achat <?= e($purchase['reference']) ?> ?">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="action" value="cancel">
                <button type="submit" class="btn btn-sm btn-light text-danger mb-0">Annuler l'achat</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="card card-rounded">
      <div class="card-body">
        <?php
        $lines = array_filter([
            'Fournisseur' => $purchase['supplier_name'],
            'Date' => shortDate($purchase['purchase_date']),
            'Facture' => $purchase['invoice_number'],
            'Reçu le' => $purchase['received_at'] ? shortDate($purchase['received_at']) : null,
            'Enregistré par' => $purchase['created_by_name'],
            'Taux' => $isForeign ? ($rate ? "1 $currency = " . money($rate, $shopCurrency) . ($isOpen ? " (aujourd'hui)" : '') : 'aucun taux de change') : null,
            'Notes' => $purchase['notes'],
        ]);
        ?>
        <?php foreach ($lines as $name => $value): ?>
          <div class="d-flex justify-content-between gap-3 border-bottom py-2">
            <span class="text-muted text-nowrap"><?= $name ?></span>
            <span class="text-end" style="overflow-wrap: anywhere"><?php if ($name === 'Fournisseur' && hasPermission('supplier.read')): ?><a href="<?= url('suppliers/view.php?id=' . (int) $purchase['supplier_id']) ?>"><?= e($value) ?></a><?php else: ?><?= nl2br(e($value)) ?><?php endif; ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-8 order-xl-1 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead><tr><th>Produit</th><th class="text-end">Quantité</th><th class="text-end">Prix d'achat</th><th class="text-end">Total (<?= e($currency) ?>)</th></tr></thead>
            <tbody>
              <?php foreach ($purchase['items'] as $item): ?>
                <tr>
                  <td class="text-wrap"><?= e($item['product_name']) ?></td>
                  <td class="text-end text-nowrap">
                    <?= e(quantity($item['quantity'], $item['unit'])) ?>
                    <?php if ($item['returned_quantity'] > 0): ?><small class="d-block text-danger">rendu : <?= e(quantity($item['returned_quantity'], $item['unit'])) ?></small><?php endif; ?>
                  </td>
                  <td class="text-end text-nowrap"><?= e(unitCost($item['unit_cost'])) ?></td>
                  <td class="text-end text-nowrap">
                    <?= e(number($item['total'])) ?>
                    <?php if ($item['discount'] > 0): ?><small class="d-block text-muted">remise <?= e(number($item['discount'])) ?></small><?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="ms-auto mt-3" style="max-width: 320px">
          <?php if ($purchase['discount'] > 0 || $purchase['additional_costs'] > 0): ?>
            <div class="d-flex justify-content-between py-1"><span>Sous-total</span><span><?= e(money($purchase['subtotal'], $currency)) ?></span></div>
            <?php if ($purchase['discount'] > 0): ?><div class="d-flex justify-content-between py-1"><span>Remise</span><span>−<?= e(money($purchase['discount'], $currency)) ?></span></div><?php endif; ?>
            <?php if ($purchase['additional_costs'] > 0): ?><div class="d-flex justify-content-between py-1"><span>Frais</span><span><?= e(money($purchase['additional_costs'], $currency)) ?></span></div><?php endif; ?>
          <?php endif; ?>
          <div class="d-flex justify-content-between h5 fw-bold mb-0 pt-2"><span>Total</span><span><?= e(money($purchase['total_amount'], $currency)) ?></span></div>
          <?php if ($isForeign && $rate): ?><p class="small text-muted text-end mb-0">Soit <?= e(money($purchase['total_amount'] * $rate, $shopCurrency)) ?></p><?php endif; ?>
        </div>
      </div>
    </div>

    <?php if ($hasReturns): ?>
      <div class="card card-rounded mt-3">
        <div class="card-body">
          <h3 class="h6 fw-bold">Retours au fournisseur</h3>
          <?php foreach ($purchase['returns'] as $return): ?>
            <div class="d-flex justify-content-between gap-3 border-top py-2">
              <span style="overflow-wrap: anywhere"><?= e($return['reference']) ?>, <?= e(shortDate($return['return_date'])) ?><small class="d-block text-muted"><?= e($return['reason']) ?></small></span>
              <span class="text-nowrap fw-bold">−<?= e(money($return['total_amount'], $currency)) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
