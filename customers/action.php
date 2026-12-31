<?php

// Change la limite de crédit, active, désactive ou supprime un client, puis revient à sa fiche.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/customer_repository.php';

requireLogin();

// action => [droit, route de l'API, message]
$actions = [
    'limit' => ['customer.credit', 'customer/setCreditLimit', 'Limite de crédit modifiée.'],
    'active' => ['customer.manage', 'customer/active', 'Client activé.'],
    'desactive' => ['customer.manage', 'customer/desactive', 'Client désactivé : on ne peut plus lui vendre, mais il peut payer ses dettes.'],
    'delete' => ['customer.manage', 'customer/delete', 'Client supprimé.'],
];
$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($actions[$action])) {
    redirect('customers/index.php');
}
[$permission, $route, $done] = $actions[$action];
requirePermission($permission);

$data = ['id' => postText('id')];
if ($action === 'limit') {
    $data += ['credit_limit' => postAmount('credit_limit'), 'reason' => postText('reason')];
}
$error = match (true) {
    !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
    $action === 'limit' && postText('credit_limit') === '' => 'Saisissez la limite, 0 pour ne plus vendre à crédit.',
    default => apiRequest('POST', $route, $data)['error'],
};
flashSet($error ? 'danger' : 'success', $error ? customerError($error) : $done);
redirect($action === 'delete' && !$error ? 'customers/index.php' : 'customers/view.php?id=' . (int) postText('id'));
