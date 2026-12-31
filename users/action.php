<?php

// Rôles, mot de passe, activation ou suppression d'un utilisateur, puis retour à sa fiche.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();

// action => message
$actions = [
    'roles' => 'Rôles enregistrés.',
    'password' => 'Mot de passe remplacé : donnez-lui le nouveau.',
    'active' => 'Utilisateur activé.',
    'desactive' => 'Utilisateur désactivé.',
    'delete' => 'Utilisateur supprimé.',
];
$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($actions[$action])) {
    redirect('users/index.php');
}
requirePermission($action === 'delete' ? 'user.delete' : 'user.update');

$id = (int) postText('id');
$error = match (true) {
    !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
    // L'API demanderait l'ancien mot de passe : c'est password.php qui s'en charge
    $id === (int) currentUser()['id'] => 'Vous ne pouvez pas faire cette opération sur votre propre compte.',
    $action === 'password' => passwordError(postPassword()),
    $action === 'roles' && !postIds('roles') => "Choisissez au moins un rôle. Pour retirer tout accès, désactivez l'utilisateur.",
    default => null,
};

if ($error === null && $action === 'roles') {
    $user = apiRequest('GET', 'user/readById', ['id' => $id]);
    $error = $user['error'] ?? applyChanges(
        array_map('intval', array_column($user['data']['roles'], 'id')),
        postIds('roles'),
        'user/addRole',
        'user/removeRole',
        fn($roleId) => ['user_id' => $id, 'role_id' => $roleId]
    );
} elseif ($error === null && $action === 'password') {
    $error = apiRequest('POST', 'user/updatePassword', ['id' => $id, 'password' => postPassword()])['error'];
} elseif ($error === null) {
    $response = apiRequest('POST', "user/$action", ['id' => $id]);
    $error = $action === 'delete' && $response['status'] === 409
        ? 'Cet utilisateur a déjà travaillé dans la boutique : il ne peut pas être supprimé. Désactivez-le.'
        : $response['error'];
}

flashSet($error ? 'danger' : 'success', $error ? userError($error) : $actions[$action]);
redirect($action === 'delete' && !$error ? 'users/index.php' : "users/edit.php?id=$id");
