<?php

// Recherche du panier, en JSON : ?q= (liste), ?barcode= ou ?id= (un produit complet).

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sale_repository.php';

requireLogin();
if (!hasPermission('sale.create') || !hasPermission('product.read')) {
    sendJson(['error' => "Votre compte n'a pas accès aux produits."], 403);
}

$filters = getFilters(['q', 'barcode', 'id']);

if (isset($filters['barcode']) || isset($filters['id'])) {
    $response = isset($filters['barcode'])
        ? apiRequest('GET', 'product/readByBarcode', ['barcode' => $filters['barcode']])
        : apiRequest('GET', 'product/readById', ['id' => $filters['id']]);
    if ($response['status'] === 404) {
        sendJson(['product' => null]);
    }
    if ($response['error'] !== null) {
        sendJson(['error' => $response['error']], 422);
    }
    if (!$response['data']['is_active']) {
        sendJson(['error' => "{$response['data']['name']} est désactivé : il ne peut pas être vendu."], 422);
    }
    sendJson(['product' => saleProduct($response['data'])]);
}

$response = apiRequest('GET', 'product/readAll', ['search' => $filters['q'] ?? '', 'active' => 1, 'limit' => 12]);
if ($response['error'] !== null) {
    sendJson(['error' => $response['error']], 422);
}
sendJson(['products' => array_map(fn($product) => [
    'id' => (int) $product['id'],
    'name' => $product['name'],
    'detail' => $product['sku'],
    'price' => money($product['selling_price'], currentShop()['currency_code'] ?? '') . ' / ' . $product['base_unit_abbreviation'],
], $response['data']['data'])]);
