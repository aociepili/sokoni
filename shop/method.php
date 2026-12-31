<?php

// Ajoute, renomme, active ou désactive un mode de paiement, puis retour aux paramètres.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shop_repository.php';

requireLogin();

// action => message
$actions = [
    'create' => 'Mode de paiement ajouté.',
    'update' => 'Mode de paiement renommé.',
    'active' => 'Mode de paiement activé.',
    'desactive' => 'Mode de paiement désactivé.',
];
$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($actions[$action])) {
    redirect('shop/index.php');
}
requirePermission('payment_method.manage');

$id = (int) postText('id');
$name = postText('name');
$type = postText('type');
$needsName = in_array($action, ['create', 'update'], true);
$list = apiRequest('GET', 'payment_method/readAll');
$others = array_filter($list['data']['data'] ?? [], fn($method) => $action === 'create' || (int) $method['id'] !== $id);

$error = match (true) {
    !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
    $list['error'] !== null => $list['error'],
    $needsName && $name === '' => 'Saisissez le nom du mode de paiement.',
    $needsName && in_array(mb_strtolower($name), array_map('mb_strtolower', array_column($others, 'name')), true) => "Le mode de paiement « $name » existe déjà.",
    $action === 'create' && !isset(METHOD_TYPES[$type]) => 'Choisissez le type du mode de paiement.',
    // Sans aucun mode de paiement, on ne pourrait plus encaisser
    $action === 'desactive' && !array_filter($others, fn($method) => $method['is_active']) => 'Gardez au moins un mode de paiement actif.',
    default => null,
};

if ($error === null) {
    $data = match ($action) {
        // Le code n'est affiché nulle part, il doit seulement être unique
        'create' => ['name' => $name, 'type' => $type, 'code' => strtoupper($type . '_' . bin2hex(random_bytes(4)))],
        'update' => ['id' => $id, 'name' => $name],
        default => ['id' => $id],
    };
    $response = apiRequest('POST', "payment_method/$action", $data);
    if ($response['status'] === 0 || $response['status'] >= 500) {
        flashSet('warning', "La réponse n'est pas arrivée. Vérifiez ci-dessous si le changement est fait avant de recommencer.");
        redirect('shop/index.php');
    }
    $error = $response['error'];
}

flashSet($error ? 'danger' : 'success', $error ? shopError($error) : $actions[$action]);
redirect('shop/index.php');
