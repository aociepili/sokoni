<?php
// Tableau de dettes, une par achat reçu. Attend $accounts et $showSupplier (colonne du fournisseur).
$canPay = hasPermission('payment.disburse');
$canSeePurchases = canReadPurchases();
?>
<div class="table-responsive">
  <table class="table mb-0">
    <thead>
      <tr>
        <?php if ($showSupplier): ?><th>Fournisseur</th><?php endif; ?>
        <th>Achat</th>
        <th class="text-end">Reste à payer</th>
        <th>État</th>
        <th>Échéance</th>
        <th class="text-end">Montant de l'achat</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($accounts as $account): ?>
        <?php [$badge, $label] = accountState($account); ?>
        <tr>
          <?php if ($showSupplier): ?>
            <td class="text-wrap"><a href="<?= url('suppliers/view.php?id=' . (int) $account['supplier_id']) ?>" class="fw-bold"><?= e($account['supplier_name']) ?></a></td>
          <?php endif; ?>
          <td class="text-nowrap">
            <?php if ($canSeePurchases): ?><a href="<?= url('purchases/view.php?id=' . (int) $account['purchase_id']) ?>"><?= e($account['purchase_reference']) ?></a><?php else: ?><?= e($account['purchase_reference']) ?><?php endif; ?>
            <?php if ($account['invoice_number']): ?><small class="d-block text-muted">Facture <?= e($account['invoice_number']) ?></small><?php endif; ?>
          </td>
          <td class="text-end text-nowrap fw-bold">
            <?= e(money($account['balance'], $account['currency'])) ?>
            <?php if ($canPay && $account['balance'] > 0): ?><div class="mt-1"><a href="<?= e(url('suppliers/pay.php?' . http_build_query(['supplier_id' => $account['supplier_id'], 'purchase_id' => $account['purchase_id']]))) ?>" class="btn btn-sm btn-primary text-white mb-0" aria-label="Payer <?= e($account['purchase_reference']) ?>">Payer</a></div><?php endif; ?>
          </td>
          <td><span class="badge <?= $badge ?>"><?= e($label) ?></span></td>
          <td class="text-nowrap"><?= $account['due_date'] ? e(shortDate($account['due_date'])) : '—' ?></td>
          <td class="text-end text-nowrap"><?= e(money($account['total_amount'], $account['currency'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
