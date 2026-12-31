<?php

// Client du panier, en JSON : ?q= cherche, POST crée un client avec son nom et son téléphone.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sale_repository.php';

requireLogin();
$isNew = $_SERVER['REQUEST_METHOD'] === 'POST';
if (!hasPermission('sale.create') || !hasPermission($isNew ? 'customer.manage' : 'customer.read')) {
    sendJson(['error' => "Votre compte n'a pas accès aux clients."], 403);
}

if ($isNew) {
    if (!isCsrfValid()) {
        sendJson(['error' => 'La page a expiré : rechargez-la, le panier est conservé.'], 422);
    }
    if (postText('name') === '') {
        sendJson(['error' => 'Saisissez le nom du client.'], 422);
    }
    $response = apiRequest('POST', 'customer/create', ['name' => postText('name'), 'phone' => postText('phone')]);
    if ($response['error'] !== null) {
        sendJson(['error' => saleError($response['error'])], 422);
    }
    sendJson(['customer' => ['id' => (int) $response['data']['id'], 'name' => postText('name')]]);
}

$response = apiRequest('GET', 'customer/readAll', ['search' => getFilters(['q'])['q'] ?? '', 'active' => 1, 'limit' => 8]);
if ($response['error'] !== null) {
    sendJson(['error' => $response['error']], 422);
}
sendJson(['customers' => array_map(fn($customer) => [
    'id' => (int) $customer['id'],
    'name' => $customer['name'],
    'detail' => $customer['phone'] ?? '',
], $response['data']['data'])]);
