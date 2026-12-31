<?php

// Ouvre la caisse de l'utilisateur dans une devise, puis revient aux caisses ou à la vente en cours.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cash_repository.php';

requireLogin();
requirePermission('cash.use');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = postAmount('opening_amount');
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        postText('opening_amount') === '' => "Saisissez l'argent présent dans la caisse, 0 si elle est vide.",
        default => apiRequest('POST', 'cash_session/open', ['currency_id' => postText('currency_id'), 'opening_amount' => $amount])['error'],
    };
    flashSet($error ? 'danger' : 'success', $error ? cashError($error) : 'Caisse ouverte avec ' . number($amount) . '.');
}
redirect(postText('back') === 'sale' ? 'sales/create.php' : 'cash/index.php');
