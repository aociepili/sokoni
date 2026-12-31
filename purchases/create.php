<?php

// Nouvel achat : un brouillon, qui ne touche ni au stock ni aux dettes avant la réception.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
foreach (['purchase.read', 'purchase.create', 'product.cost', 'product.read', 'supplier.read'] as $permission) {
    requirePermission($permission);
}

$purchase = null;
$pageTitle = 'Nouvel achat';
$activeNav = 'purchases';
$pageScripts = ['js/forms.js', 'js/cart.js', 'js/purchase.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('purchases/index.php') ?>">← Achats</a></p>
<h2 class="h4 fw-bold mb-3">Nouvel achat</h2>

<?php require __DIR__ . '/_form.php'; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
