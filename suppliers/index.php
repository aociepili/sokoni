<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
requirePermission('supplier.read');

$filters = getFilters(['search', 'active']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'supplier/readAll', $filters + ['page' => $page, 'limit' => 25]);
$suppliers = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));
$pageUrl = fn(int $number) => url('suppliers/index.php?' . http_build_query($filters + ['page' => $number]));

$pageTitle = 'Fournisseurs';
$activeNav = 'suppliers';
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0">Fournisseurs</h2>
  <div class="d-flex flex-wrap gap-2">
    <a href="<?= url('suppliers/accounts.php') ?>" class="btn btn-light mb-0">Dettes à payer</a>
    <?php if (hasPermission('supplier.manage')): ?>
      <a href="<?= url('suppliers/create.php') ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouveau fournisseur</a>
    <?php endif; ?>
  </div>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('suppliers/index.php') ?>" class="row g-2 align-items-end mb-3">
      <div class="col-md-5">
        <label for="search" class="small mb-1">Rechercher</label>
        <input type="search" id="search" name="search" class="form-control form-control-sm" placeholder="Nom, société ou téléphone" value="<?= e($filters['search'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-3">
        <label for="active" class="small mb-1">État</label>
        <select id="active" name="active" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <option value="1"<?= ($filters['active'] ?? '') === '1' ? ' selected' : '' ?>>Actifs</option>
          <option value="0"<?= ($filters['active'] ?? '') === '0' ? ' selected' : '' ?>>Désactivés</option>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary text-white mb-0">Filtrer</button>
        <?php if ($filters): ?>
          <a href="<?= url('suppliers/index.php') ?>" class="btn btn-sm btn-light mb-0">Effacer</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e($response['error']) ?></div>
    <?php elseif ($suppliers): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> fournisseur<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Fournisseur</th><th>Téléphone</th><th>Société</th></tr></thead>
          <tbody>
            <?php foreach ($suppliers as $supplier): ?>
              <tr>
                <td class="text-wrap">
                  <a href="<?= url('suppliers/view.php?id=' . (int) $supplier['id']) ?>" class="fw-bold"><?= e($supplier['name']) ?></a>
                  <?php if (!$supplier['is_active']): ?><span class="badge bg-white text-dark border ms-1">Désactivé</span><?php endif; ?>
                </td>
                <td class="text-nowrap"><?= e($supplier['phone'] ?? '—') ?></td>
                <td class="text-wrap"><?= e($supplier['company_name'] ?? '—') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">
        <?= $filters || $page > 1 ? 'Aucun fournisseur ne correspond à cette recherche.' : "Vous n'avez pas encore de fournisseur." ?>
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
