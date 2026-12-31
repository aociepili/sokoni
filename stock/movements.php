<?php

// Historique des mouvements : toute la boutique, ou un seul produit (?product_id=).

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/stock_repository.php';

requireLogin();
requirePermission('stock.read');

$filters = getFilters(['product_id', 'type', 'date_from', 'date_to']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'stock/movements', $filters + ['page' => $page, 'limit' => 25]);
$movements = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));

// Un produit supprimé garde son historique, mais n'a plus de fiche de stock
$productId = (int) ($filters['product_id'] ?? 0);
$stock = $productId > 0 ? apiRequest('GET', 'stock/readByProduct', ['product_id' => $productId])['data'] : [];
$productName = $productId > 0 ? $stock['name'] ?? $movements[0]['product_name'] ?? null : null;
$unit = $stock['unit'] ?? '';

$self = 'stock/movements.php' . ($productId > 0 ? "?product_id=$productId" : '');
$hasFilters = array_diff_key($filters, ['product_id' => 1]) !== [];
$pageUrl = fn(int $number) => url('stock/movements.php?' . http_build_query($filters + ['page' => $number]));

$pageTitle = 'Mouvements de stock';
$activeNav = 'stock';
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('stock/index.php') ?>">← Stock</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <div>
    <h2 class="h4 fw-bold mb-0"><?= e($productName ?? 'Mouvements de stock') ?></h2>
    <?php if (isset($stock['quantity'])): ?>
      <p class="mb-0 mt-1">En stock : <strong><?= e(quantity($stock['quantity'], $unit)) ?></strong> · <a href="<?= url('stock/movements.php') ?>">Voir tous les produits</a></p>
    <?php endif; ?>
  </div>
  <?php if (isset($stock['quantity']) && hasPermission('stock.adjust')): ?>
    <a href="<?= url("stock/adjust.php?id=$productId") ?>" class="btn btn-primary text-white mb-0">Ajuster</a>
  <?php endif; ?>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('stock/movements.php') ?>" class="row g-2 align-items-end mb-3">
      <?php if ($productId > 0): ?><input type="hidden" name="product_id" value="<?= $productId ?>"><?php endif; ?>
      <div class="col-md-4">
        <label for="type" class="small mb-1">Mouvement</label>
        <select id="type" name="type" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <?php foreach (STOCK_MOVEMENTS as $type => $label): ?>
            <option value="<?= $type ?>"<?= $type === ($filters['type'] ?? '') ? ' selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3">
        <label for="date_from" class="small mb-1">Du</label>
        <input type="date" id="date_from" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-3">
        <label for="date_to" class="small mb-1">Au</label>
        <input type="date" id="date_to" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to'] ?? '') ?>">
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary text-white mb-0">Filtrer</button>
        <?php if ($hasFilters): ?>
          <a href="<?= url($self) ?>" class="btn btn-sm btn-light mb-0">Effacer</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e(stockError($response['error'])) ?></div>
    <?php elseif ($movements): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> mouvement<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>Date</th>
              <?php if (!$productId): ?><th>Produit</th><?php endif; ?>
              <th>Mouvement</th>
              <th class="text-end">Quantité</th>
              <th class="text-end">Stock après</th>
              <th>Motif</th>
              <th>Par</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($movements as $movement): ?>
              <?php $isIn = $movement['quantity_in'] > 0; ?>
              <tr>
                <td class="text-nowrap"><?= e(shortDate($movement['created_at'])) ?> <span class="text-muted"><?= e(substr($movement['created_at'], 11, 5)) ?></span></td>
                <?php if (!$productId): ?>
                  <td class="text-wrap"><a href="<?= url('stock/movements.php?product_id=' . (int) $movement['product_id']) ?>"><?= e($movement['product_name']) ?></a></td>
                <?php endif; ?>
                <td class="text-nowrap"><?= e(STOCK_MOVEMENTS[$movement['movement_type']] ?? $movement['movement_type']) ?></td>
                <td class="text-end text-nowrap fw-bold <?= $isIn ? 'text-success' : 'text-danger' ?>"><?= $isIn ? '+' : '−' ?><?= e(quantity($isIn ? $movement['quantity_in'] : $movement['quantity_out'], $unit)) ?></td>
                <td class="text-end text-nowrap"><?= e(quantity($movement['balance_after'], $unit)) ?></td>
                <td class="text-wrap"><?= e($movement['reason'] ?? '—') ?></td>
                <td><?= e($movement['created_by_name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">
        <?= $hasFilters || $page > 1 ? 'Aucun mouvement ne correspond à cette recherche.' : 'Aucun mouvement pour le moment.' ?>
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
