<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/stock_repository.php';

requireLogin();
requirePermission('stock.read');

$filters = getFilters(['search', 'category_id', 'state']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$params = array_diff_key($filters, ['state' => 1]);
if (in_array($filters['state'] ?? '', ['low', 'negative'], true)) {
    $params[$filters['state']] = 1;
}
$response = apiRequest('GET', 'stock/readAll', $params + ['page' => $page, 'limit' => 25]);
$stocks = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));

// Les catégories demandent le droit de voir les produits
$categories = hasPermission('product.read') ? getCategoryNames() : [];
$canAdjust = hasPermission('stock.adjust');
$pageUrl = fn(int $number) => url('stock/index.php?' . http_build_query($filters + ['page' => $number]));

$pageTitle = 'Stock';
$activeNav = 'stock';
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0">Stock</h2>
  <a href="<?= url('stock/movements.php') ?>" class="btn btn-light mb-0"><i class="mdi mdi-history"></i> Tous les mouvements</a>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('stock/index.php') ?>" class="row g-2 align-items-end mb-3">
      <div class="col-md-5">
        <label for="search" class="small mb-1">Rechercher</label>
        <input type="search" id="search" name="search" class="form-control form-control-sm" placeholder="Nom, code interne ou code-barres" value="<?= e($filters['search'] ?? '') ?>">
      </div>
      <?php if ($categories): ?>
        <div class="col-6 col-md-3">
          <label for="category_id" class="small mb-1">Catégorie</label>
          <select id="category_id" name="category_id" class="form-control form-control-sm text-dark bg-white">
            <option value="">Toutes</option>
            <?php foreach ($categories as $id => $name): ?>
              <option value="<?= e($id) ?>"<?= (string) $id === ($filters['category_id'] ?? '') ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div class="col-6 col-md-2">
        <label for="state" class="small mb-1">État</label>
        <select id="state" name="state" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <option value="low"<?= ($filters['state'] ?? '') === 'low' ? ' selected' : '' ?>>Bas ou en rupture</option>
          <option value="negative"<?= ($filters['state'] ?? '') === 'negative' ? ' selected' : '' ?>>Négatif</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary text-white mb-0">Filtrer</button>
        <?php if ($filters): ?>
          <a href="<?= url('stock/index.php') ?>" class="btn btn-sm btn-light mb-0">Effacer</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e(stockError($response['error'])) ?></div>
    <?php elseif ($stocks): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> produit<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>Produit</th>
              <th class="text-end">En stock</th>
              <th class="text-end">Minimum</th>
              <th>État</th>
              <?php if ($canAdjust): ?><th class="text-end">Actions</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($stocks as $stock): ?>
              <?php [$color, $state] = stockState($stock); ?>
              <tr>
                <td>
                  <a href="<?= url('stock/movements.php?product_id=' . (int) $stock['product_id']) ?>" class="d-block fw-bold text-wrap" title="Voir les mouvements"><?= e($stock['name']) ?></a>
                  <small class="text-muted"><?= e($stock['sku']) ?><?= $stock['barcode'] ? ' · ' . e($stock['barcode']) : '' ?><?= $stock['is_active'] ? '' : ' · désactivé' ?></small>
                </td>
                <td class="text-end text-nowrap">
                  <span class="fw-bold<?= $stock['quantity'] < 0 ? ' text-danger' : '' ?>"><?= e(quantity($stock['quantity'], $stock['unit'])) ?></span>
                  <?php if ($stock['reserved_quantity'] > 0): ?><br><small class="text-muted">dont <?= e(quantity($stock['reserved_quantity'])) ?> réservé</small><?php endif; ?>
                </td>
                <td class="text-end text-nowrap"><?= e(quantity($stock['min_stock'], $stock['unit'])) ?></td>
                <td><span class="badge <?= $color ?>"><?= $state ?></span></td>
                <?php if ($canAdjust): ?>
                  <td class="text-end text-nowrap">
                    <a href="<?= e(url('stock/adjust.php?' . http_build_query(['id' => $stock['product_id']] + $filters + ['page' => $page]))) ?>" class="btn btn-sm btn-light mb-0" aria-label="Ajuster le stock de <?= e($stock['name']) ?>">Ajuster</a>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">
        <?= $filters || $page > 1 ? 'Aucun produit ne correspond à cette recherche.' : "Vous n'avez pas encore de produit." ?>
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
