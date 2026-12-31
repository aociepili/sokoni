<?php

// Commande, réceptionne ou annule un achat, puis revient à sa fiche.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();

// action (et route de l'API) => [droit, message]
$actions = [
    'order' => ['purchase.create', 'Achat marqué comme commandé.'],
    'receive' => ['purchase.receive', 'Achat reçu : le stock et le coût des produits sont à jour. Pensez à vérifier vos prix de vente.'],
    'cancel' => ['purchase.create', 'Achat annulé.'],
];
$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($actions[$action])) {
    redirect('purchases/index.php');
}
[$permission, $done] = $actions[$action];
requirePermission($permission);

$id = (int) postText('id');
$data = ['id' => $id];
if ($action === 'receive' && postText('due_date') !== '') {
    $data['due_date'] = postText('due_date');
}
$response = isCsrfValid()
    ? apiRequest('POST', "purchase/$action", $data)
    : ['status' => 422, 'error' => 'Le formulaire a expiré, veuillez réessayer.'];

if ($response['status'] === 0 || $response['status'] >= 500) {
    flashSet('warning', "La réponse n'est pas arrivée. Vérifiez l'état de l'achat ci-dessous avant de recommencer.");
} else {
    flashSet($response['error'] ? 'danger' : 'success', $response['error'] ? purchaseError($response['error']) : $done);
}
redirect("purchases/view.php?id=$id");
