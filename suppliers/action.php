<?php

// Active, désactive ou supprime un fournisseur, puis revient à sa fiche.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();

// action (et route de l'API) => message
$actions = [
    'active' => 'Fournisseur activé.',
    'desactive' => 'Fournisseur désactivé : on ne peut plus rien lui acheter, mais vous pouvez payer vos dettes.',
    'delete' => 'Fournisseur supprimé.',
];
$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($actions[$action])) {
    redirect('suppliers/index.php');
}
requirePermission('supplier.manage');

$id = (int) postText('id');
$error = 'Le formulaire a expiré, veuillez réessayer.';
if (isCsrfValid()) {
    $response = apiRequest('POST', "supplier/$action", ['id' => $id]);
    $error = $action === 'delete' && $response['status'] === 409
        ? 'Ce fournisseur a déjà des achats : il ne peut pas être supprimé. Désactivez-le.'
        : $response['error'];
}
flashSet($error ? 'danger' : 'success', $error ? purchaseError($error) : $actions[$action]);
redirect($action === 'delete' && !$error ? 'suppliers/index.php' : "suppliers/view.php?id=$id");
