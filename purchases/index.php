<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
requirePermission('purchase.read');
requirePermission('product.cost');

$filters = getFilters(['search', 'supplier_id', 'status', 'date_from', 'date_to']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'purchase/readAll', $filters + ['page' => $page, 'limit' => 25]);
$purchases = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));
$pageUrl = fn(int $number) => url('purchases/index.php?' . http_build_query($filters + ['page' => $number]));
$suppliers = hasPermission('supplier.read') ? getSupplierNames() : [];

$pageTitle = 'Achats';
$activeNav = 'purchases';
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0">Achats</h2>
  <?php if (hasPermission('purchase.create') && hasPermission('supplier.read') && hasPermission('product.read')): ?>
    <a href="<?= url('purchases/create.php') ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouvel achat</a>
  <?php endif; ?>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('purchases/index.php') ?>" class="row g-2 align-items-end mb-3">
      <?php // Une ligne sur grand écran ; dessous, des lignes pleines avec les boutons au bout ?>
      <div class="<?= $suppliers ? 'col-md-6' : 'col-md-12' ?> col-xl">
        <label for="search" class="small mb-1">Rechercher</label>
        <input type="search" id="search" name="search" class="form-control form-control-sm" placeholder="Référence ou facture" value="<?= e($filters['search'] ?? '') ?>">
      </div>
      <?php if ($suppliers): ?>
        <div class="col-6 col-md-6 col-xl">
          <label for="supplier_id" class="small mb-1">Fournisseur</label>
          <select id="supplier_id" name="supplier_id" class="form-control form-control-sm text-dark bg-white">
            <option value="">Tous</option>
            <?php foreach ($suppliers as $supplierId => $name): ?>
              <option value="<?= (int) $supplierId ?>"<?= (string) $supplierId === ($filters['supplier_id'] ?? '') ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div class="<?= $suppliers ? 'col-6' : 'col-12' ?> col-md-3 col-xl-auto">
        <label for="status" class="small mb-1">État</label>
        <select id="status" name="status" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <?php foreach (PURCHASE_STATES as $status => [, $label]): ?>
            <option value="<?= $status ?>"<?= $status === ($filters['status'] ?? '') ? ' selected' : '' ?>><?= $label ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3 col-xl-auto">
        <label for="date_from" class="small mb-1">Du</label>
        <input type="date" id="date_from" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-3 col-xl-auto">
        <label for="date_to" class="small mb-1">Au</label>
        <input type="date" id="date_to" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to'] ?? '') ?>">
      </div>
      <div class="col-md-3 col-xl-auto d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary text-white flex-fill mb-0">Filtrer</button>
        <?php if ($filters): ?>
          <a href="<?= url('purchases/index.php') ?>" class="btn btn-sm btn-light flex-fill mb-0">Effacer</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e(purchaseError($response['error'])) ?></div>
    <?php elseif ($purchases): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> achat<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Achat</th><th class="text-end">Total</th><th>État</th><th>Fournisseur</th><th>Facture</th></tr></thead>
          <tbody>
            <?php foreach ($purchases as $purchase): ?>
              <?php [$badge, $label] = PURCHASE_STATES[$purchase['status']]; ?>
              <tr>
                <td class="text-nowrap">
                  <a href="<?= url('purchases/view.php?id=' . (int) $purchase['id']) ?>" class="fw-bold"><?= e($purchase['reference']) ?></a>
                  <small class="d-block text-muted"><?= e(shortDate($purchase['purchase_date'])) ?></small>
                </td>
                <td class="text-end text-nowrap"><?= e(money($purchase['total_amount'], $purchase['currency'])) ?></td>
                <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
                <td class="text-wrap"><?= e($purchase['supplier_name']) ?></td>
                <td class="text-nowrap"><?= e($purchase['invoice_number'] ?? '—') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">
        <?= $filters || $page > 1 ? 'Aucun achat ne correspond à cette recherche.' : "Vous n'avez pas encore d'achat." ?>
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
