<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
requirePermission('supplier.read');
requirePermission('supplier.manage');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'supplier/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Fournisseur introuvable');
    redirect('suppliers/index.php');
}
$supplier = $response['data'];
$input = $supplier;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = supplierInput();
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['name'] === '' => 'Saisissez le nom du fournisseur.',
        default => apiRequest('POST', 'supplier/update', ['id' => $id] + $input)['error'],
    };
    if ($error === null) {
        flashSet('success', 'Fournisseur enregistré.');
        redirect("suppliers/view.php?id=$id");
    }
    $error = purchaseError($error);
}

$pageTitle = $supplier['name'];
$activeNav = 'suppliers';
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url("suppliers/view.php?id=$id") ?>">← <?= e($supplier['name']) ?></a></p>
<h2 class="h4 fw-bold mb-3">Modifier le fournisseur</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="post">
      <?= csrfField() ?>
      <?php require __DIR__ . '/_form.php'; ?>
      <button type="submit" class="btn btn-primary text-white">Enregistrer</button>
      <a href="<?= url("suppliers/view.php?id=$id") ?>" class="btn btn-light">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
