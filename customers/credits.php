<?php

// Espace où un client vient payer son crédit : on le cherche, puis on encaisse. Les échéances les plus proches en premier.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/customer_repository.php';

requireLogin();
requirePermission('customer.read');

$overdue = ($_GET['overdue'] ?? '') === '1' ? ['overdue' => 1] : [];
$search = getFilters(['search']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'customer/credits', ['unpaid' => 1, 'page' => $page, 'limit' => 25] + $overdue + $search);
$credits = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));
$pageUrl = fn(int $number) => url('customers/credits.php?' . http_build_query($overdue + $search + ['page' => $number]));
$tabUrl = fn(array $filter) => url('customers/credits.php?' . http_build_query($filter + $search));
$showCustomer = true;

// Sans le droit d'encaisser, la page reste une simple liste
$canPay = hasPermission('payment.receive');
$pageTitle = $canPay ? 'Payer un crédit' : 'Dettes des clients';
$activeNav = $canPay ? 'credits' : 'customers';
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <div>
    <h2 class="h4 fw-bold mb-1"><?= e($pageTitle) ?></h2>
    <?php if ($canPay): ?><p class="text-muted mb-0">Cherchez le client, puis appuyez sur « Encaisser ».</p><?php endif; ?>
  </div>
  <div class="d-flex gap-2">
    <a href="<?= e($tabUrl([])) ?>" class="btn btn-sm mb-0 <?= $overdue ? 'btn-light' : 'btn-primary text-white' ?>">Toutes</a>
    <a href="<?= e($tabUrl(['overdue' => 1])) ?>" class="btn btn-sm mb-0 <?= $overdue ? 'btn-primary text-white' : 'btn-light' ?>">En retard</a>
  </div>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('customers/credits.php') ?>" class="row g-2 align-items-end mb-3" role="search">
      <?php if ($overdue): ?><input type="hidden" name="overdue" value="1"><?php endif; ?>
      <div class="col-md-6">
        <label for="search" class="small mb-1">Rechercher un client</label>
        <input type="search" id="search" name="search" class="form-control" placeholder="Nom, téléphone ou numéro de vente" autocomplete="off" value="<?= e($search['search'] ?? '') ?>">
      </div>
      <div class="col-md-4 d-flex gap-2">
        <button type="submit" class="btn btn-primary text-white mb-0">Rechercher</button>
        <?php if ($search): ?><a href="<?= url('customers/credits.php' . ($overdue ? '?overdue=1' : '')) ?>" class="btn btn-light mb-0">Effacer</a><?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e($response['error']) ?></div>
    <?php elseif ($credits): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> dette<?= $total > 1 ? 's' : '' ?></p>
      <?php require __DIR__ . '/_credits.php'; ?>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0"><?= $search ? 'Aucune dette à payer ne correspond à cette recherche.' : ($overdue ? 'Aucune dette en retard.' : 'Aucune dette à encaisser.') ?></p>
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
