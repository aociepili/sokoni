<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
requirePermission('supplier.read');
requirePermission('supplier.manage');

// ?back=purchase : on vient de la saisie d'un achat, on y retourne avec ce fournisseur
$back = ($_GET['back'] ?? '') === 'purchase';
$error = null;
$input = ['name' => '', 'company_name' => '', 'phone' => '', 'email' => '', 'address' => '', 'tax_number' => '', 'notes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = supplierInput();
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['name'] === '' => 'Saisissez le nom du fournisseur.',
        default => null,
    };
    if ($error === null) {
        $response = apiRequest('POST', 'supplier/create', $input);
        if ($response['status'] === 0 || $response['status'] >= 500) {
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez dans la liste si le fournisseur est créé avant de recommencer.");
            redirect('suppliers/index.php');
        }
        if ($response['error'] === null) {
            flashSet('success', "Fournisseur « {$input['name']} » créé.");
            $id = (int) $response['data']['id'];
            redirect($back ? "purchases/create.php?supplier_id=$id" : "suppliers/view.php?id=$id");
        }
        $error = purchaseError($response['error']);
    }
}

$pageTitle = 'Nouveau fournisseur';
$activeNav = 'suppliers';
$pageScripts = ['js/forms.js'];
$backUrl = url($back ? 'purchases/create.php' : 'suppliers/index.php');
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= $backUrl ?>">← <?= $back ? 'Nouvel achat' : 'Fournisseurs' ?></a></p>
<h2 class="h4 fw-bold mb-3">Nouveau fournisseur</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="post" data-once>
      <?= csrfField() ?>
      <?php require __DIR__ . '/_form.php'; ?>
      <button type="submit" class="btn btn-primary text-white">Créer le fournisseur</button>
      <a href="<?= $backUrl ?>" class="btn btn-light">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
