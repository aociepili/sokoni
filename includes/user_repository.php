<?php

// Utilisateurs de la boutique et leurs rôles, lus et écrits dans duka-api.
// L'API refuse de gérer un utilisateur ou un rôle qui a plus de droits que soi.

require_once __DIR__ . '/product_repository.php';

const PASSWORD_LENGTH = 8;

/** Titres des groupes de droits, dans l'ordre d'affichage */
const PERMISSION_MODULES = [
    'sale' => 'Ventes', 'cash' => 'Caisse', 'customer' => 'Clients', 'payment' => 'Paiements', 'product' => 'Produits',
    'stock' => 'Stock', 'purchase' => 'Achats et fournisseurs', 'expense' => 'Dépenses', 'dashboard' => 'Tableau de bord',
    'user' => 'Utilisateurs', 'role' => 'Rôles', 'shop' => 'Boutique', 'currency' => 'Devises', 'sync' => 'Hors connexion',
];

/** Droits dont un autre a besoin pour que ses pages s'ouvrent ; cochés avec lui par assets/js/roles.js */
const PERMISSION_NEEDS = [
    'sale.create' => ['product.read'], 'sale.discount' => ['sale.create'], 'sale.return' => ['sale.read'],
    'cash.movement' => ['cash.use'], 'cash.manage' => ['cash.use'],
    'customer.manage' => ['customer.read'], 'customer.credit' => ['customer.read'], 'customer.over_limit' => ['sale.create'],
    'payment.receive' => ['customer.read'], 'payment.disburse' => ['supplier.read'], 'payment.cancel' => ['payment.read'],
    'product.cost' => ['product.read'], 'product.create' => ['product.read'], 'product.update' => ['product.read'],
    'product.delete' => ['product.read'], 'category.manage' => ['product.read'],
    'stock.adjust' => ['stock.read'], 'stock.count' => ['stock.read'], 'stock.validate' => ['stock.read'],
    'supplier.manage' => ['supplier.read'], 'purchase.read' => ['product.cost'], 'purchase.create' => ['purchase.read', 'supplier.read'],
    'purchase.receive' => ['purchase.read'], 'purchase.return' => ['purchase.read'],
    'expense.cancel' => ['expense.read'], 'expense_category.manage' => ['expense.read'],
    'user.create' => ['user.read', 'role.read'], 'user.update' => ['user.read', 'role.read'], 'user.delete' => ['user.update'],
    'role.manage' => ['role.read'],
];

/** Modèles proposés à la création d'un rôle : [nom, description, droits] */
const ROLE_MODELS = [
    'vendeur' => ['Vendeur', 'Vend et tient sa caisse', [
        'sale.create', 'sale.read', 'product.read', 'stock.read', 'cash.use', 'customer.read', 'customer.manage', 'payment.receive',
    ]],
    'magasinier' => ['Magasinier', 'Gère le stock et reçoit les achats', [
        'product.read', 'product.cost', 'stock.read', 'stock.adjust', 'stock.count', 'supplier.read', 'purchase.read', 'purchase.receive',
    ]],
    'gerant' => ['Gérant', 'Fait tout, sauf les utilisateurs, les rôles et les réglages de la boutique', [
        'sale.create', 'sale.read', 'sale.discount', 'sale.return', 'cash.use', 'cash.movement', 'cash.manage',
        'customer.read', 'customer.manage', 'customer.credit', 'customer.over_limit',
        'payment.read', 'payment.receive', 'payment.disburse', 'payment.cancel',
        'product.read', 'product.cost', 'product.create', 'product.update', 'product.delete', 'category.manage',
        'stock.read', 'stock.adjust', 'stock.count', 'stock.validate',
        'supplier.read', 'supplier.manage', 'purchase.read', 'purchase.create', 'purchase.receive', 'purchase.return',
        'expense.read', 'expense.create', 'expense.cancel', 'expense_category.manage', 'exchange_rate.create', 'dashboard.read',
    ]],
];

/** L'utilisateur connecté a-t-il au moins tous ces droits ? Sinon l'API lui refuse de gérer ce compte ou ce rôle. */
function coversPermissions(array $slugs): bool
{
    return !array_diff($slugs, currentUser()['permissions'] ?? []);
}

/** Rôles de la boutique et rôles communs, avec leurs droits (slugs) : [id => rôle] */
function getRoles(): array
{
    $roles = [];
    foreach (apiRequest('GET', 'role/readAll')['data']['data'] ?? [] as $role) {
        $full = apiRequest('GET', 'role/readById', ['id' => $role['id']]);
        if ($full['error'] === null) {
            $roles[$role['id']] = ['permissions' => array_column($full['data']['permissions'], 'slug')] + $role;
        }
    }
    uasort($roles, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));

    return $roles;
}

/** Rôles que l'utilisateur connecté peut donner */
function getAssignableRoles(): array
{
    return array_filter(getRoles(), fn($role) => coversPermissions($role['permissions']));
}

/** A-t-on soi-même ce rôle ? On ne le modifie pas : on pourrait perdre ses propres droits sans pouvoir se les rendre. */
function isOwnRole(int $roleId): bool
{
    return in_array($roleId, array_map('intval', array_column(currentUser()['roles'], 'id')), true);
}

/** Toutes les permissions, par module : ['sale' => [permission, ...]] */
function getPermissionGroups(): array
{
    $groups = array_fill_keys(array_keys(PERMISSION_MODULES), []);
    foreach (apiRequest('GET', 'permission/readAll')['data']['data'] ?? [] as $permission) {
        $groups[$permission['module']][] = $permission;
    }

    return array_filter($groups);
}

/** Cases cochées dans le formulaire d'un rôle ou d'un utilisateur (ids) */
function postIds(string $field): array
{
    $values = is_array($_POST[$field] ?? null) ? $_POST[$field] : [];

    return array_values(array_unique(array_filter(array_map(fn($value) => is_string($value) ? (int) $value : 0, $values))));
}

/**
 * Donne puis retire, un par un, ce qui a changé dans une liste (droits d'un rôle, rôles d'un utilisateur).
 * S'arrête à la première erreur et la renvoie ; null si tout est fait.
 */
function applyChanges(array $before, array $after, string $addRoute, string $removeRoute, callable $params): ?string
{
    foreach ([$addRoute => array_diff($after, $before), $removeRoute => array_diff($before, $after)] as $route => $ids) {
        foreach ($ids as $id) {
            $error = apiRequest('POST', $route, $params($id))['error'];
            if ($error !== null) {
                return $error;
            }
        }
    }

    return null;
}

/** Nouveau mot de passe d'un formulaire, tel quel : les espaces comptent. */
function postPassword(string $field = 'password'): string
{
    return is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
}

function passwordError(string $password): ?string
{
    return match (true) {
        strlen($password) < PASSWORD_LENGTH => 'Le mot de passe doit contenir au moins ' . PASSWORD_LENGTH . ' caractères.',
        strlen($password) > 72 => 'Le mot de passe est trop long : 72 caractères au maximum.',
        default => null,
    };
}

/** Champs du formulaire utilisateur, prêts pour l'API. */
function userInput(): array
{
    return array_map('postText', array_combine($fields = ['name', 'username', 'phone', 'email'], $fields));
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function userError(string $message): string
{
    return strtr($message, [
        'champ name' => 'champ Nom', 'champ username' => "champ Nom d'utilisateur", 'champ role_id' => 'champ Rôle',
        'champ password' => 'champ Mot de passe', 'champ email' => 'champ Email', 'champ description' => 'champ Description',
    ]);
}
