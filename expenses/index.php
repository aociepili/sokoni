<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/expense_repository.php';

requireLogin();
requirePermission('expense.read');

$filters = getFilters(['search', 'expense_category_id', 'status', 'date_from', 'date_to']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));

$response = apiRequest('GET', 'expense/readAll', $filters + ['page' => $page, 'limit' => 25]);
$expenses = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));
$pageUrl = fn(int $number) => url('expenses/index.php?' . http_build_query($filters + ['page' => $number]));
$categories = apiRequest('GET', 'expense_category/readAll')['data']['data'] ?? [];

$pageTitle = 'Dépenses';
$activeNav = 'expenses';
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0">Dépenses</h2>
  <div class="d-flex flex-wrap gap-2">
    <?php if (hasPermission('expense_category.manage')): ?>
      <a href="<?= url('expenses/categories.php') ?>" class="btn btn-light mb-0">Catégories</a>
    <?php endif; ?>
    <?php if (hasPermission('expense.create')): ?>
      <a href="<?= url('expenses/create.php') ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouvelle dépense</a>
    <?php endif; ?>
  </div>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('expenses/index.php') ?>" class="row g-2 align-items-end mb-3">
      <?php // Une ligne sur grand écran ; dessous, des lignes pleines avec les boutons au bout ?>
      <div class="col-md-6 col-xl">
        <label for="search" class="small mb-1">Rechercher</label>
        <input type="search" id="search" name="search" class="form-control form-control-sm" placeholder="Description ou référence" value="<?= e($filters['search'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-6 col-xl">
        <label for="expense_category_id" class="small mb-1">Catégorie</label>
        <select id="expense_category_id" name="expense_category_id" class="form-control form-control-sm text-dark bg-white">
          <option value="">Toutes</option>
          <?php foreach ($categories as $category): ?>
            <option value="<?= (int) $category['id'] ?>"<?= (string) $category['id'] === ($filters['expense_category_id'] ?? '') ? ' selected' : '' ?>><?= e($category['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-3 col-xl-auto">
        <label for="status" class="small mb-1">État</label>
        <select id="status" name="status" class="form-control form-control-sm text-dark bg-white">
          <option value="">Tous</option>
          <?php foreach (EXPENSE_STATES as $status => [, $label]): ?>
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
          <a href="<?= url('expenses/index.php') ?>" class="btn btn-sm btn-light flex-fill mb-0">Effacer</a>
        <?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e(expenseError($response['error'])) ?></div>
    <?php elseif ($expenses): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> dépense<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Dépense</th><th class="text-end">Montant</th><th>État</th><th>Catégorie</th><th>Date</th><th>Par</th></tr></thead>
          <tbody>
            <?php foreach ($expenses as $expense): ?>
              <?php [$badge, $label] = EXPENSE_STATES[$expense['status']]; ?>
              <tr>
                <td class="text-wrap">
                  <a href="<?= url('expenses/view.php?id=' . (int) $expense['id']) ?>" class="fw-bold"><?= e($expense['description']) ?></a>
                  <small class="d-block text-muted text-nowrap"><?= e($expense['reference']) ?></small>
                </td>
                <td class="text-end text-nowrap fw-bold<?= $expense['status'] === 'cancelled' ? ' text-decoration-line-through' : '' ?>"><?= e(money($expense['amount'], $expense['currency'])) ?></td>
                <td><span class="badge <?= $badge ?>"><?= $label ?></span></td>
                <td><?= e($expense['category_name']) ?></td>
                <td class="text-nowrap"><?= e(shortDate($expense['expense_date'])) ?></td>
                <td><?= e($expense['created_by_name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">
        <?= $filters || $page > 1 ? 'Aucune dépense ne correspond à cette recherche.' : 'Aucune dépense pour le moment.' ?>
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
