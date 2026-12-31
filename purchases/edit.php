<?php

// Modifie un achat tant qu'il n'est pas reçu.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
foreach (['purchase.read', 'purchase.create', 'product.cost', 'product.read', 'supplier.read'] as $permission) {
    requirePermission($permission);
}

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'purchase/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Achat introuvable');
    redirect('purchases/index.php');
}
$purchase = $response['data'];
if (!in_array($purchase['status'], ['draft', 'pending'], true)) {
    flashSet('danger', 'Cet achat est déjà reçu ou annulé : il ne peut plus être modifié.');
    redirect("purchases/view.php?id=$id");
}

$pageTitle = $purchase['reference'];
$activeNav = 'purchases';
$pageScripts = ['js/forms.js', 'js/cart.js', 'js/purchase.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url("purchases/view.php?id=$id") ?>">← <?= e($purchase['reference']) ?></a></p>
<h2 class="h4 fw-bold mb-3">Modifier l'achat</h2>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
