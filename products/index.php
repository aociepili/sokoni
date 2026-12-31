<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/product_repository.php';

requireLogin();
requirePermission('product.read');

// Filtres : seulement du texte, le reste est ignoré
$filters = [];
foreach (['search', 'category_id', 'active'] as $field) {
    if (is_string($_GET[$field] ?? null) && trim($_GET[$field]) !== '') {
        $filters[$field] = trim($_GET[$field]);
    }
}
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'product/readAll', $filters + ['page' => $page, 'limit' => 25]);
$products = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));

$categories = getCategoryNames();
$currency = currentShop()['currency_code'] ?? '';
$canUpdate = hasPermission('product.update');
$canDelete = hasPermission('product.delete');
$canSeeCost = hasPermission('product.cost');
$pageUrl = fn(int $number) => url('products/index.php?' . http_build_query($filters + ['page' => $number]));

$pageTitle = 'Produits';
$activeNav = 'products';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0">Produits</h2>
  <?php if (hasPermission('product.create')): ?>
    <a href="<?= url('products/create.php') ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouveau produit</a>
  <?php endif; ?>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('products/index.php') ?>" class="row g-2 align-items-end mb-3">
      <div class="col-md-5">
        <label for="search" class="small mb-1">Rechercher</label>
        <input type="search" id="search" name="search" class="form-control form-control-sm" placeholder="Nom, code interne ou code-barres" value="<?= e($filters['search'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-3">
        <label for="category_id" class="small mb-1">Catégorie</label>
        <select id="category_id" name="category_id" class="form-control form-control-sm text-dark bg-white">
          <option value="">Toutes</option>
          <?php foreach ($categories as $id => $name): ?>
            <option value="<?= e($id) ?>"<?= (string) $id === ($filters['category_id'] ?? '') ? ' selected' : '' ?>><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label for="active" class="small mb-1">État</label>
        <select id="active" name="active" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <option value="1"<?= ($filters['active'] ?? '') === '1' ? ' selected' : '' ?>>En vente</option>
          <option value="0"<?= ($filters['active'] ?? '') === '0' ? ' selected' : '' ?>>Désactivés</option>
        </select>
      </div>
      <div class="col-md-2 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary text-white mb-0">Filtrer</button>
        <?php if ($filters): ?>
          <a href="<?= url('products/index.php') ?>" class="btn btn-sm btn-light mb-0">Effacer</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e(productError($response['error'])) ?></div>
    <?php elseif ($products): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> produit<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>Produit</th>
              <th>Catégorie</th>
              <th>Unité</th>
              <?php if ($canSeeCost): ?><th class="text-end">Achat (<?= e($currency) ?>)</th><?php endif; ?>
              <th class="text-end">Vente (<?= e($currency) ?>)</th>
              <th>État</th>
              <?php if ($canUpdate || $canDelete): ?><th class="text-end">Actions</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($products as $product): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-3">
                    <?php if ($product['image']): ?>
                      <img src="<?= e(apiImage($product['image'])) ?>" alt="" loading="lazy" style="width: 40px; height: 40px; object-fit: cover; border-radius: 6px">
                    <?php else: ?>
                      <span class="bg-light text-muted d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 40px; height: 40px; border-radius: 6px"><i class="mdi mdi-image"></i></span>
                    <?php endif; ?>
                    <div>
                      <div class="fw-bold text-wrap"><?= e($product['name']) ?></div>
                      <small class="text-muted"><?= e($product['sku']) ?><?= $product['barcode'] ? ' · ' . e($product['barcode']) : '' ?></small>
                    </div>
                  </div>
                </td>
                <td><?= e($categories[$product['category_id']] ?? $product['category_name'] ?? '—') ?></td>
                <td><?= e($product['base_unit_name']) ?></td>
                <?php if ($canSeeCost): ?><td class="text-end"><?= e(number($product['purchase_price'])) ?></td><?php endif; ?>
                <td class="text-end fw-bold"><?= e(number($product['selling_price'])) ?></td>
                <td><span class="badge <?= $product['is_active'] ? 'badge-opacity-success' : 'bg-white text-dark border' ?>"><?= $product['is_active'] ? 'En vente' : 'Désactivé' ?></span></td>
                <?php if ($canUpdate || $canDelete): ?>
                  <td class="text-end text-nowrap">
                    <?php if ($canUpdate): ?>
                      <a href="<?= url('products/edit.php?id=' . (int) $product['id']) ?>" class="btn btn-sm btn-light mb-0" title="Modifier" aria-label="Modifier <?= e($product['name']) ?>"><i class="mdi mdi-pencil"></i></a>
                    <?php endif; ?>
                    <?php if ($canDelete): ?>
                      <form method="post" action="<?= url('products/delete.php') ?>" class="d-inline" data-confirm="Supprimer « <?= e($product['name']) ?> » ?">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $product['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-light text-danger mb-0" title="Supprimer" aria-label="Supprimer <?= e($product['name']) ?>"><i class="mdi mdi-delete"></i></button>
                      </form>
                    <?php endif; ?>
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
