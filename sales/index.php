<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sale_repository.php';

requireLogin();
requirePermission('sale.read');

$filters = getFilters(['search', 'payment_status', 'date_from', 'date_to', 'customer_id']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'sale/readAll', $filters + ['page' => $page, 'limit' => 25]);
$sales = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));
$pageUrl = fn(int $number) => url('sales/index.php?' . http_build_query($filters + ['page' => $number]));

$pageTitle = 'Ventes';
$activeNav = 'sales';
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0">Ventes<?= isset($filters['customer_id'], $sales[0]['customer_name']) ? ' de ' . e($sales[0]['customer_name']) : '' ?></h2>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= url('sales/returns.php') ?>" class="btn btn-light mb-0">Retours clients</a>
    <?php if (hasPermission('sale.create')): ?>
      <a href="<?= url('sales/create.php') ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouvelle vente</a>
    <?php endif; ?>
  </div>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('sales/index.php') ?>" class="row g-2 align-items-end mb-3">
      <?php if (isset($filters['customer_id'])): ?><input type="hidden" name="customer_id" value="<?= e($filters['customer_id']) ?>"><?php endif; ?>
      <div class="col-6 col-md-3">
        <label for="search" class="small mb-1">Référence</label>
        <input type="search" id="search" name="search" class="form-control form-control-sm" placeholder="VTE-000001" value="<?= e($filters['search'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-2">
        <label for="payment_status" class="small mb-1">Paiement</label>
        <select id="payment_status" name="payment_status" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <?php foreach (SALE_STATES as $status => [, $label]): ?>
            <option value="<?= $status ?>"<?= $status === ($filters['payment_status'] ?? '') ? ' selected' : '' ?>><?= $label ?></option>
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
        <?php if ($filters): ?>
          <a href="<?= url('sales/index.php') ?>" class="btn btn-sm btn-light mb-0">Effacer</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e(saleError($response['error'])) ?></div>
    <?php elseif ($sales): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> vente<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>Vente</th>
              <th class="text-end">Total</th>
              <th class="text-end">Reste à payer</th>
              <th>Paiement</th>
              <th>Client</th>
              <th>Vendeur</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($sales as $sale): ?>
              <?php [$badge, $label] = SALE_STATES[$sale['payment_status']]; ?>
              <tr>
                <td class="text-nowrap">
                  <a href="<?= url('sales/view.php?id=' . (int) $sale['id']) ?>" class="d-block fw-bold"><?= e($sale['reference']) ?></a>
                  <small class="text-muted"><?= e(shortDate($sale['sale_date'])) ?> <?= e(substr($sale['sale_date'], 11, 5)) ?></small>
                </td>
                <td class="text-end text-nowrap fw-bold"><?= e(money($sale['total_amount'], $sale['currency'])) ?></td>
                <td class="text-end text-nowrap"><?= $sale['due_amount'] > 0 ? e(money($sale['due_amount'], $sale['currency'])) : '—' ?></td>
                <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
                <td class="text-wrap"><?= e($sale['customer_name'] ?? '—') ?></td>
                <td><?= e($sale['created_by_name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">
        <?= $filters || $page > 1 ? 'Aucune vente ne correspond à cette recherche.' : 'Aucune vente pour le moment.' ?>
      </p>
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
