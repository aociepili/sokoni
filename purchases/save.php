<?php

// Enregistre l'achat envoyé par assets/js/purchase.js. Répond en JSON : error, ou redirect vers l'achat.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
if (!hasPermission('purchase.create') || !hasPermission('product.cost')) {
    sendJson(['error' => "Votre compte n'a pas le droit d'enregistrer un achat."], 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isCsrfValid()) {
    sendJson(['error' => 'La page a expiré : rechargez-la, votre saisie est conservée.'], 422);
}

$purchase = json_decode(postText('purchase'), true);
if (!is_array($purchase) || empty($purchase['items'])) {
    sendJson(['error' => 'Ajoutez au moins un produit.'], 422);
}

// Seulement les champs attendus ; l'API vérifie leur contenu
$fields = ['supplier_id', 'currency_id', 'purchase_date', 'invoice_number', 'discount', 'additional_costs', 'notes', 'items'];
$data = array_intersect_key($purchase, array_flip($fields));
$id = (int) postText('id');
$response = $id > 0
    ? apiRequest('POST', 'purchase/update', ['id' => $id] + $data)
    : apiRequest('POST', 'purchase/create', $data);

if ($response['status'] === 0 || $response['status'] >= 500) {
    sendJson(['error' => $id > 0
        ? "La réponse n'est pas arrivée. Cliquez de nouveau sur Enregistrer."
        : "La réponse n'est pas arrivée. Regardez d'abord dans la liste des achats s'il est enregistré : recommencer pourrait le créer deux fois."], 503);
}
if ($response['error'] !== null) {
    sendJson(['error' => purchaseError($response['error'])], 422);
}

flashSet('success', $id > 0 ? 'Achat modifié.' : 'Achat enregistré. Le stock augmentera à la réception.');
sendJson(['redirect' => url('purchases/view.php?id=' . ($id ?: (int) $response['data']['id']))]);
