<?php

// Enregistre ou annule un apport, un retrait ou un dépôt, puis revient à la caisse.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cash_repository.php';

requireLogin();
requirePermission('cash.use');
requirePermission('cash.movement');

$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, ['create', 'cancel'], true)) {
    redirect('cash/index.php');
}

$category = postText('category');
$error = match (true) {
    !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
    $action === 'cancel' => null,
    !isset(CASH_MOVEMENTS[$category]) => 'Choisissez le mouvement.',
    postText('amount') === '' => 'Saisissez le montant.',
    in_array($category, ['other_in', 'other_out'], true) && postText('description') === '' => 'Décrivez ce mouvement.',
    default => null,
};

if ($error === null && $action === 'create') {
    $response = apiRequest('POST', 'cash_movement/create', [
        'category' => $category,
        'amount' => postAmount('amount'),
        'currency_id' => postText('currency_id'),
        'description' => postText('description'),
    ]);
    $error = $response['error'];
    $done = $error ? '' : "Mouvement {$response['data']['reference']} enregistré : " . CASH_MOVEMENTS[$category][1] . ', ' . number(postAmount('amount'))
        . '. La caisse doit maintenant contenir ' . number($response['data']['expected_amount']) . '.';
} elseif ($error === null) {
    $error = apiRequest('POST', 'cash_movement/cancel', ['id' => postText('id')])['error'];
    $done = 'Mouvement annulé.';
}

flashSet($error ? 'danger' : 'success', $error ? cashError($error) : $done);
redirect('cash/view.php?id=' . (int) postText('session_id'));
