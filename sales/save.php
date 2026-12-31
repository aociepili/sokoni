<?php

// Enregistre la vente envoyée par le panier. Répond en JSON : error, ou redirect vers la vente.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sale_repository.php';

requireLogin();
if (!hasPermission('sale.create')) {
    sendJson(['error' => "Votre compte n'a pas le droit de vendre."], 403);
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isCsrfValid()) {
    sendJson(['error' => 'La page a expiré : rechargez-la, le panier est conservé.'], 422);
}

$sale = json_decode(postText('sale'), true);
if (!is_array($sale) || empty($sale['local_operation_id']) || empty($sale['items'])) {
    sendJson(['error' => 'Le panier est vide.'], 422);
}

// Seulement les champs attendus ; l'API vérifie leur contenu
$fields = ['local_operation_id', 'items', 'payments', 'customer_id', 'due_date', 'discount', 'with_tax', 'notes'];
$response = apiRequest('POST', 'sale/create', array_intersect_key($sale, array_flip($fields)));

if ($response['status'] === 0 || $response['status'] >= 500) {
    sendJson(['error' => "La réponse n'est pas arrivée. Cliquez de nouveau sur Enregistrer, sans rien changer : la vente ne sera pas comptée deux fois."], 503);
}
if ($response['error'] !== null) {
    // Le panier envoie les prix affichés : sans ce droit, un refus veut dire que le catalogue a changé depuis
    $priceChanged = $response['status'] === 403 && !hasPermission('sale.discount') && empty($sale['discount']);
    sendJson(['error' => $priceChanged
        ? "Un prix a changé depuis l'ajout au panier. Retirez les produits et ajoutez-les de nouveau."
        : saleError($response['error'])], 422);
}

$currency = currentShop()['currency_code'] ?? '';
$saved = $response['data'];
$message = "Vente {$saved['reference']} enregistrée : " . money($saved['total_amount'], $currency) . '.';
if ($saved['change']) {
    $message .= ' Monnaie à rendre : ' . implode(' + ', array_map(fn($change) => money($change['amount'], $change['currency']), $saved['change'])) . '.';
}
if ($saved['due_amount'] > 0) {
    $message .= ' À crédit : ' . money($saved['due_amount'], $currency) . '.';
}
$type = 'success';
if (is_numeric($sale['expected_total'] ?? null) && abs($sale['expected_total'] - $saved['total_amount']) > 0.01) {
    $type = 'warning';
    $message .= ' Attention, le panier affichait ' . money($sale['expected_total'], $currency) . ' : vérifiez cette vente.';
}
flashSet($type, $message);
sendJson(['redirect' => url(hasPermission('sale.read') ? 'sales/view.php?id=' . (int) $saved['id'] : 'sales/create.php')]);
