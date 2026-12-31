<?php

// Ferme une caisse avec l'argent compté. C'est définitif : l'écart est calculé par l'API.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cash_repository.php';

requireLogin();
requirePermission('cash.use');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cash/index.php');
}

$id = (int) postText('id');
if (!isCsrfValid()) {
    flashSet('danger', 'Le formulaire a expiré, veuillez réessayer.');
} elseif (postText('closing_amount') === '') {
    flashSet('danger', "Saisissez l'argent compté, 0 si la caisse est vide.");
} else {
    $response = apiRequest('POST', 'cash_session/close', ['id' => $id, 'closing_amount' => postAmount('closing_amount')]);
    if ($response['error'] !== null) {
        flashSet('danger', cashError($response['error']));
    } else {
        flashSet($response['data']['difference'] == 0 ? 'success' : 'warning', 'Caisse fermée.');
    }
}
redirect("cash/view.php?id=$id");
