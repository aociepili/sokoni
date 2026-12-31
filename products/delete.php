<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/product_repository.php';

requireLogin();
requirePermission('product.delete');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = isCsrfValid()
        ? apiRequest('POST', 'product/delete', ['id' => postText('id')])['error']
        : 'Le formulaire a expiré, veuillez réessayer.';
    flashSet($error ? 'danger' : 'success', $error ?? 'Produit supprimé.');
}

redirect('products/index.php');
