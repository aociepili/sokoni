<?php
// Tableau de dettes. Attend $credits et $showCustomer (colonne du client).
$canReceive = hasPermission('payment.receive');
$canSeeSales = hasPermission('sale.read');
?>
<div class="table-responsive">
  <table class="table mb-0">
    <thead>
      <tr>
        <?php if ($showCustomer): ?><th>Client</th><?php endif; ?>
        <th>Vente</th>
        <th class="text-end">Reste à payer</th>
        <th>État</th>
        <th>Échéance</th>
        <th class="text-end">Dette de départ</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($credits as $credit): ?>
        <?php [$badge, $label] = creditState($credit); ?>
        <tr>
          <?php if ($showCustomer): ?>
            <td class="text-wrap"><a href="<?= url('customers/view.php?id=' . (int) $credit['customer_id']) ?>" class="fw-bold"><?= e($credit['customer_name']) ?></a><small class="d-block text-muted"><?= e($credit['phone'] ?? '') ?></small></td>
          <?php endif; ?>
          <td class="text-nowrap">
            <?php if ($canSeeSales): ?><a href="<?= url('sales/view.php?id=' . (int) $credit['sale_id']) ?>"><?= e($credit['sale_reference']) ?></a><?php else: ?><?= e($credit['sale_reference']) ?><?php endif; ?>
            <small class="d-block text-muted"><?= e(shortDate($credit['created_at'])) ?></small>
          </td>
          <td class="text-end text-nowrap fw-bold">
            <?= e(money($credit['balance'], $credit['currency'])) ?>
            <?php if ($canReceive && $credit['balance'] > 0): ?><div class="mt-1"><a href="<?= e(url('customers/pay.php?' . http_build_query(['customer_id' => $credit['customer_id'], 'credit_id' => $credit['id']]))) ?>" class="btn btn-sm btn-primary text-white mb-0" aria-label="Encaisser <?= e($credit['sale_reference']) ?>">Encaisser</a></div><?php endif; ?>
          </td>
          <td><span class="badge <?= $badge ?>"><?= e($label) ?></span></td>
          <td class="text-nowrap"><?= $credit['due_date'] ? e(shortDate($credit['due_date'])) : '—' ?></td>
          <td class="text-end text-nowrap"><?= e(money($credit['initial_amount'], $credit['currency'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
