<?php

// Annule le paiement d'une dette (client ou fournisseur), puis revient à sa fiche.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/payment_repository.php';

requireLogin();
requirePermission('payment.read');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('payments/index.php');
}
requirePermission('payment.cancel');

$id = (int) postText('id');
$error = isCsrfValid() ? null : 'Le formulaire a expiré, veuillez réessayer.';
if ($error === null) {
    // Relu ici : un retour a pu être fait depuis l'affichage de la fiche
    $payment = apiRequest('GET', 'payment/readById', ['id' => $id]);
    $error = $payment['error'] ?? ($payment['data']['status'] === 'cancelled' ? 'Ce paiement est déjà annulé.' : paymentDocument($payment['data'])['locked']);
}
if ($error === null) {
    $response = apiRequest('POST', 'payment/cancel', ['id' => $id]);
    if ($response['status'] === 0 || $response['status'] >= 500) {
        flashSet('warning', "La réponse n'est pas arrivée. Vérifiez ci-dessous si le paiement est annulé avant de recommencer.");
        redirect("payments/view.php?id=$id");
    }
    $error = $response['error'];
}

flashSet($error ? 'danger' : 'success', $error ? paymentError($error) : 'Paiement annulé.');
redirect("payments/view.php?id=$id");
