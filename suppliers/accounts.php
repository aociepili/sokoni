<?php

// Toutes les dettes à payer, celles qui arrivent à échéance en premier.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
requirePermission('supplier.read');

$overdue = ($_GET['overdue'] ?? '') === '1' ? ['overdue' => 1] : [];
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'supplier/accounts', ['unpaid' => 1, 'page' => $page, 'limit' => 25] + $overdue);
$accounts = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));
$pageUrl = fn(int $number) => url('suppliers/accounts.php?' . http_build_query($overdue + ['page' => $number]));
$showSupplier = true;

$pageTitle = 'Dettes aux fournisseurs';
$activeNav = 'suppliers';
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('suppliers/index.php') ?>">← Fournisseurs</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0">Dettes à payer</h2>
  <div class="d-flex gap-2">
    <a href="<?= url('suppliers/accounts.php') ?>" class="btn btn-sm mb-0 <?= $overdue ? 'btn-light' : 'btn-primary text-white' ?>">Toutes</a>
    <a href="<?= url('suppliers/accounts.php?overdue=1') ?>" class="btn btn-sm mb-0 <?= $overdue ? 'btn-primary text-white' : 'btn-light' ?>">En retard</a>
  </div>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e($response['error']) ?></div>
    <?php elseif ($accounts): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> dette<?= $total > 1 ? 's' : '' ?></p>
      <?php require __DIR__ . '/_accounts.php'; ?>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0"><?= $overdue ? 'Aucune dette en retard.' : 'Aucune dette à payer.' ?></p>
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
