<?php

// Catégories de dépenses : ajouter, renommer, désactiver.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/expense_repository.php';

requireLogin();
requirePermission('expense.read');
requirePermission('expense_category.manage');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = postText('action');
    $done = ['create' => 'Catégorie ajoutée.', 'update' => 'Catégorie renommée.', 'active' => 'Catégorie activée.', 'desactive' => 'Catégorie désactivée.'];
    $needsName = in_array($action, ['create', 'update'], true);
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        !isset($done[$action]) => 'Action inconnue.',
        $needsName && postText('name') === '' => 'Saisissez le nom de la catégorie.',
        default => apiRequest('POST', "expense_category/$action", ['id' => postText('id')] + ($needsName ? ['name' => postText('name')] : []))['error'],
    };
    flashSet($error ? 'danger' : 'success', $error ? expenseError($error) : $done[$action]);
    redirect('expenses/categories.php');
}

$response = apiRequest('GET', 'expense_category/readAll');
$categories = $response['data']['data'] ?? [];

$pageTitle = 'Catégories de dépenses';
$activeNav = 'expenses';
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('expenses/index.php') ?>">← Dépenses</a></p>
<h2 class="h4 fw-bold mb-3">Catégories de dépenses</h2>

<div class="card card-rounded" style="max-width: 720px">
  <div class="card-body">
    <?php if ($response['error']): ?><div class="alert alert-danger" role="alert"><?= e($response['error']) ?></div><?php endif; ?>

    <?php foreach ($categories as $category): ?>
      <form method="post" class="d-flex flex-wrap align-items-center gap-2 border-bottom py-2">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
        <input type="text" name="name" class="form-control form-control-sm<?= $category['is_active'] ? '' : ' text-muted' ?>" style="flex: 1 1 180px; width: auto" maxlength="100" required value="<?= e($category['name']) ?>" aria-label="Nom de la catégorie">
        <button type="submit" name="action" value="update" class="btn btn-sm btn-light mb-0">Renommer</button>
        <button type="submit" name="action" value="<?= $category['is_active'] ? 'desactive' : 'active' ?>" class="btn btn-sm btn-light mb-0" style="min-width: 105px"><?= $category['is_active'] ? 'Désactiver' : 'Activer' ?></button>
      </form>
    <?php endforeach; ?>

    <form method="post" class="d-flex flex-wrap align-items-center gap-2 pt-3">
      <?= csrfField() ?>
      <input type="text" name="name" class="form-control form-control-sm" style="flex: 1 1 180px; width: auto" maxlength="100" required placeholder="Nouvelle catégorie" aria-label="Nouvelle catégorie">
      <button type="submit" name="action" value="create" class="btn btn-sm btn-primary text-white mb-0">Ajouter</button>
    </form>
    <p class="small text-muted mt-3 mb-0">Une catégorie désactivée n'est plus proposée. Les dépenses passées la gardent.</p>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
