# Duka

Interface web en PHP simple, sur la même organisation que `csc-admin` : une page = un fichier.
Habillage : template Star Admin 2 de [BootstrapDash](https://www.bootstrapdash.com/) (Bootstrap 5).

Avec XAMPP (PHP 8), placez le dossier dans `htdocs` et ouvrez http://localhost/duka/. Rien à installer.
La connexion demande que `duka-api` et MySQL soient démarrés.

```
index.php        tableau de bord
login.php        connexion avec un compte de duka-api
logout.php       déconnexion
products/        produits : liste, create, edit, delete, unit (conditionnements), _form (champs communs)
sales/           ventes : liste, create (panier), view (reçu), return (retour client), returns (liste des retours) ;
                 save, product, customer : appels du panier
cash/            caisses : liste, view (mouvements et fermeture) ; open, movement, close, _open_form
payments/        paiements : liste, view (ce qu'il règle) ; cancel (annulation)
customers/       clients : liste, create, edit, view (fiche), credits (espace « Payer un crédit » : recherche et dettes), pay (encaissement) ; action, _form, _credits
expenses/        dépenses : liste, create, view (paiement et annulation), categories ; action
purchases/       achats : liste, create et edit (saisie), view (réception, retours), return ; save, product : appels de la saisie ; action, _form
suppliers/       fournisseurs : liste, create, edit, view (fiche), accounts (dettes), pay (paiement) ; action, _form, _accounts
stock/           stock : liste, adjust (entrée, sortie, casse, perte), movements (historique)
counts/          inventaires : liste, count (comptage), view (écarts et validation) ; action
shop/            paramètres de la boutique : coordonnées, TVA, monnaie, modes de paiement ; method : actions sur ces modes
rates/           taux de change : taux en cours, nouveau taux (saisi ou pris en ligne) et historique
users/           utilisateurs : liste, create, edit (coordonnées, rôles, accès), profile et password (son propre compte) ; action, _form
roles/           rôles : liste, create (avec modèles), edit (droits), delete ; _form
includes/        functions.php (e, url, asset, json, number, quantity, money, shortDate, getFilters)
                 auth.php : session, requireLogin, requirePermission, currentUser, currentShop,
                   hasPermission, messages (flashSet), formulaires (csrfField)
                 api.php : apiRequest, qui appelle duka-api
                 layout_header.php, layout_footer.php : pages avec menu
                 guest_header.php, guest_footer.php : pages sans menu
                 dashboard_repository.php : chiffres du tableau de bord, lus dans duka-api
                 product_repository.php : produits, catégories, unités et saisie des nombres
                 sale_repository.php : états, devises et produits du panier (le panier est dans assets/js/sale.js,
                   ses outils communs avec purchase.js dans cart.js)
                 cash_repository.php : types de mouvement et écarts de caisse
                 customer_repository.php : clients et états des dettes
                 expense_repository.php : états des dépenses et conversion de devise
                 purchase_repository.php : états des achats, fournisseurs et produits à acheter
                 stock_repository.php : types de mouvement et états du stock
                 count_repository.php : états des inventaires et saisie des quantités comptées
                 rate_repository.php : taux du jour sur internet
                 payment_repository.php : sens des paiements et document réglé
                 shop_repository.php : paramètres de la boutique et types de paiement
                 user_repository.php : utilisateurs, rôles, droits liés entre eux et modèles de rôles
config/          paths.php : nom et adresse du projet, api.php : adresses de duka-api et des taux en ligne
assets/          css, js, images, fonts, vendors
                 css propres à duka, chargés après le thème : components.css (couleurs, cartes, tableaux, boutons, formulaires),
                   layout.css (menu et barre du haut), responsive.css (petits écrans), dashboard.css, receipt.css
```

## Ajouter une page

Créez par exemple `customers/index.php` :

```php
<?php

require_once __DIR__ . '/../includes/auth.php';

requireLogin();
requirePermission('customer.read');

$response = apiRequest('GET', 'customer/readAll');
$customers = $response['data']['data'] ?? [];

$pageTitle = 'Clients';
$activeNav = 'customers';
require __DIR__ . '/../includes/layout_header.php';
?>

<?php if ($response['error']): ?>
  <div class="alert alert-danger"><?= e($response['error']) ?></div>
<?php endif; ?>

<?php foreach ($customers as $customer): ?>
  <p><?= e($customer['name']) ?></p>
<?php endforeach; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
```

Ajoutez ensuite son lien dans `$layoutNavItems` (`includes/layout_header.php`), avec la même clé que `$activeNav`.
CSS et JS propres à la page : `$pageStyles` et `$pageScripts`, avant `layout_header.php`.

## Modifier le CSS

Le thème (`assets/css/vertical-layout-light/style.css`) ne se modifie pas. Les changements vont dans les fichiers css propres à duka, listés plus haut.
