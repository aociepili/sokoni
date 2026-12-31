<?php

// Ajoute, modifie ou supprime un conditionnement, puis revient à la fiche du produit.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/product_repository.php';

requireLogin();
requirePermission('product.update');

$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, ['create', 'update', 'delete'], true)) {
    redirect('products/index.php');
}

$error = isCsrfValid() ? null : 'Le formulaire a expiré, veuillez réessayer.';
$data = ['id' => postText('id')];
if ($action !== 'delete') {
    $error ??= priceError('selling_price', 'Prix de vente') ?? priceError('conversion_factor', 'Contenance');
    $data += ['conversion_factor' => postNumber('conversion_factor'), 'selling_price' => postNumber('selling_price'), 'barcode' => postText('barcode')];
}
if ($action === 'create') {
    $data = ['product_id' => postText('product_id'), 'unit_id' => postText('unit_id')] + array_diff_key($data, ['id' => 1]);
}

$error ??= apiRequest('POST', "product_unit/$action", $data)['error'];
$done = ['create' => 'Conditionnement ajouté.', 'update' => 'Conditionnement enregistré.', 'delete' => 'Conditionnement supprimé.'];
flashSet($error ? 'danger' : 'success', $error ? productError($error) : $done[$action]);
redirect('products/edit.php?id=' . (int) postText('product_id'));
