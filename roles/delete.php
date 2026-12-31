<?php

// Supprime un rôle que plus personne n'a.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('roles/index.php');
}
requirePermission('role.manage');

$id = (int) postText('id');
$error = 'Le formulaire a expiré, veuillez réessayer.';
if (isCsrfValid()) {
    $response = apiRequest('POST', 'role/delete', ['id' => $id]);
    $error = $response['status'] === 409
        ? "Des utilisateurs ont encore ce rôle : donnez-leur-en un autre avant de le supprimer."
        : $response['error'];
}
flashSet($error ? 'danger' : 'success', $error ? userError($error) : 'Rôle supprimé.');
redirect($error ? "roles/edit.php?id=$id" : 'roles/index.php');
