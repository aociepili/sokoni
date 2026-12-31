<?php

// Tous les paiements : argent reçu des clients, payé aux fournisseurs, dépensé ou remboursé.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/payment_repository.php';

requireLogin();
requirePermission('payment.read');

$filters = getFilters(['type', 'payment_method_id', 'date_from', 'date_to']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'payment/readAll', $filters + ['page' => $page, 'limit' => 25]);
$payments = $response['data']['data'] ?? [];
$methods = apiRequest('GET', 'payment_method/readAll')['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));
$pageUrl = fn(int $number) => url('payments/index.php?' . http_build_query($filters + ['page' => $number]));

$pageTitle = 'Paiements';
$activeNav = 'payments';
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-3">Paiements</h2>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('payments/index.php') ?>" class="row g-2 align-items-end mb-3">
      <div class="col-6 col-md-2">
        <label for="type" class="small mb-1">Sens</label>
        <select id="type" name="type" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <?php foreach (PAYMENT_TYPES as $type => [$label]): ?>
            <option value="<?= $type ?>"<?= $type === ($filters['type'] ?? '') ? ' selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label for="payment_method_id" class="small mb-1">Mode</label>
        <select id="payment_method_id" name="payment_method_id" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <?php foreach ($methods as $method): ?>
            <option value="<?= (int) $method['id'] ?>"<?= (string) $method['id'] === ($filters['payment_method_id'] ?? '') ? ' selected' : '' ?>><?= e($method['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label for="date_from" class="small mb-1">Du</label>
        <input type="date" id="date_from" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-2">
        <label for="date_to" class="small mb-1">Au</label>
        <input type="date" id="date_to" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to'] ?? '') ?>">
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary text-white mb-0">Filtrer</button>
        <?php if ($filters): ?><a href="<?= url('payments/index.php') ?>" class="btn btn-sm btn-light mb-0">Effacer</a><?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e(paymentError($response['error'])) ?></div>
    <?php elseif ($payments): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> paiement<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Paiement</th><th class="text-end">Montant</th><th>Sens</th><th>Mode</th><th>Enregistré par</th></tr></thead>
          <tbody>
            <?php foreach ($payments as $payment): ?>
              <?php
              [$label, $sign, $color] = PAYMENT_TYPES[$payment['transaction_type']];
              $isCancelled = $payment['status'] === 'cancelled';
              ?>
              <tr>
                <td class="text-nowrap">
                  <a href="<?= url('payments/view.php?id=' . (int) $payment['id']) ?>" class="d-block fw-bold"><?= e($payment['reference']) ?></a>
                  <small class="text-muted"><?= e(shortDate($payment['payment_date'])) ?> <?= e(substr($payment['payment_date'], 11, 5)) ?></small>
                </td>
                <td class="text-end text-nowrap">
                  <span class="fw-bold <?= $isCancelled ? 'text-muted text-decoration-line-through' : $color ?>"><?= $sign ?><?= e(money($payment['amount'], $payment['currency'])) ?></span>
                  <?php foreach ($payment['change'] as $change): ?><small class="d-block text-muted">monnaie : <?= e(money($change['amount'], $change['currency'])) ?></small><?php endforeach; ?>
                </td>
                <td><?= $label ?><?php if ($isCancelled): ?> <span class="badge bg-white text-dark border ms-1">Annulé</span><?php endif; ?></td>
                <td class="text-wrap"><?= e($payment['method_name']) ?><?php if ($payment['transaction_reference']): ?><small class="d-block text-muted"><?= e($payment['transaction_reference']) ?></small><?php endif; ?></td>
                <td><?= e($payment['received_by_name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0"><?= $filters || $page > 1 ? 'Aucun paiement ne correspond à cette recherche.' : 'Aucun paiement pour le moment.' ?></p>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
      <nav class="d-flex justify-content-center align-items-center gap-3 mt-4" aria-label="Pages">
        <?php if ($page > 1): ?><a href="<?= e($pageUrl(min($page - 1, $pages))) ?>" class="btn btn-sm btn-light mb-0">Précédent</a><?php endif; ?>
        <span class="small">Page <?= $page ?> sur <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="<?= e($pageUrl($page + 1)) ?>" class="btn btn-sm btn-light mb-0">Suivant</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
