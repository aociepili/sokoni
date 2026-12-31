<?php

// Commence, valide ou annule un inventaire.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/count_repository.php';

requireLogin();

$actions = ['create' => 'stock.count', 'validate' => 'stock.validate', 'cancel' => 'stock.validate'];
$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($actions[$action])) {
    redirect('counts/index.php');
}
requirePermission($actions[$action]);

$id = (int) postText('id');
$back = $action === 'create' ? 'counts/index.php' : "counts/view.php?id=$id";
if (!isCsrfValid()) {
    flashSet('danger', 'Le formulaire a expiré, veuillez réessayer.');
    redirect($back);
}

$response = apiRequest('POST', "stock_count/$action", $action === 'create' ? ['notes' => postText('notes')] : ['id' => $id]);
if ($response['status'] === 0 || $response['status'] >= 500) {
    flashSet('warning', "La réponse n'est pas arrivée. Vérifiez l'état de l'inventaire ci-dessous avant de recommencer.");
    redirect($back);
}
if ($response['error'] !== null) {
    $message = stockError($response['error']);
    if ($action === 'validate' && str_starts_with($message, 'Stock insuffisant')) {
        $message .= ' : ce produit a trop bougé depuis son comptage. Videz sa quantité, enregistrez, puis comptez-le de nouveau.';
    }
    flashSet('danger', $message);
    redirect($back);
}
if ($action === 'create') {
    redirect('counts/count.php?id=' . (int) $response['data']['id']);
}
$adjusted = (int) ($response['data']['adjusted'] ?? 0);
flashSet('success', match (true) {
    $action === 'cancel' => "Inventaire annulé. Le stock n'a pas changé.",
    $adjusted === 0 => 'Inventaire validé : aucun écart, le stock était juste.',
    default => "Inventaire validé : le stock de $adjusted produit" . ($adjusted > 1 ? 's est corrigé.' : ' est corrigé.'),
});
redirect($back);
