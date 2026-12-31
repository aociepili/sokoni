<?php
// En-tête des pages avec menu : <head>, barre du haut et menu latéral.
// À charger après requireLogin(). Attend $pageTitle et $activeNav (clé du menu ci-dessous) ; $pageStyles (CSS propres à la page) est facultatif.
// Les variables commencent par $layout pour ne pas écraser celles de la page.

$layoutUser = currentUser();
$layoutFlash = flashGet();
$activeNav = $activeNav ?? '';

// Entrée simple : key, url, icon, label. Groupe repliable : id, icon, label, children (key, url, label).
// main (facultatif) : entrée mise en avant, en bouton.
// permission (facultatif) : l'entrée n'apparaît que si l'utilisateur a ce droit, ou tous ceux d'une liste.
// Icônes : materialdesignicons.com
$layoutNavItems = [
    ['key' => 'new-sale', 'url' => url('sales/create.php'), 'icon' => 'mdi-cart-plus', 'label' => 'Nouvelle vente', 'permission' => 'sale.create', 'main' => true],
    ['key' => 'dashboard', 'url' => url('index.php'), 'icon' => 'mdi-grid-large', 'label' => 'Tableau de bord'],
    ['category' => 'Vendre'],
    ['key' => 'sales', 'url' => url('sales/index.php'), 'icon' => 'mdi-receipt', 'label' => 'Ventes', 'permission' => 'sale.read'],
    ['key' => 'cash', 'url' => url('cash/index.php'), 'icon' => 'mdi-cash-register', 'label' => 'Caisse', 'permission' => 'cash.use'],
    ['key' => 'payments', 'url' => url('payments/index.php'), 'icon' => 'mdi-cash-multiple', 'label' => 'Paiements', 'permission' => 'payment.read'],
    ['key' => 'customers', 'url' => url('customers/index.php'), 'icon' => 'mdi-account-multiple', 'label' => 'Clients', 'permission' => 'customer.read'],
    ['key' => 'credits', 'url' => url('customers/credits.php'), 'icon' => 'mdi-credit-card', 'label' => 'Payer un crédit', 'permission' => ['customer.read', 'payment.receive']],
    ['category' => 'Dépenser'],
    hasPermission('expense.read')
        ? ['key' => 'expenses', 'url' => url('expenses/index.php'), 'icon' => 'mdi-wallet', 'label' => 'Dépenses', 'permission' => 'expense.read']
        : ['key' => 'expenses', 'url' => url('expenses/create.php'), 'icon' => 'mdi-wallet', 'label' => 'Nouvelle dépense', 'permission' => 'expense.create'],
    ['key' => 'purchases', 'url' => url('purchases/index.php'), 'icon' => 'mdi-truck-delivery', 'label' => 'Achats', 'permission' => ['purchase.read', 'product.cost']],
    ['key' => 'suppliers', 'url' => url('suppliers/index.php'), 'icon' => 'mdi-factory', 'label' => 'Fournisseurs', 'permission' => 'supplier.read'],
    ['category' => 'Catalogue'],
    ['key' => 'products', 'url' => url('products/index.php'), 'icon' => 'mdi-package-variant-closed', 'label' => 'Produits', 'permission' => 'product.read'],
    ['key' => 'stock', 'url' => url('stock/index.php'), 'icon' => 'mdi-warehouse', 'label' => 'Stock', 'permission' => 'stock.read'],
    ['key' => 'counts', 'url' => url('counts/index.php'), 'icon' => 'mdi-clipboard-check', 'label' => 'Inventaires', 'permission' => 'stock.read'],
    ['category' => 'Réglages'],
    ['key' => 'shop', 'url' => url('shop/index.php'), 'icon' => 'mdi-store', 'label' => 'Boutique', 'permission' => hasPermission('payment_method.manage') ? 'payment_method.manage' : 'shop.update'],
    ['key' => 'rates', 'url' => url('rates/index.php'), 'icon' => 'mdi-swap-horizontal', 'label' => 'Taux de change'],
    ['key' => 'users', 'url' => url('users/index.php'), 'icon' => 'mdi-account-key', 'label' => 'Utilisateurs', 'permission' => 'user.read'],
    ['key' => 'roles', 'url' => url('roles/index.php'), 'icon' => 'mdi-shield-account', 'label' => 'Rôles', 'permission' => 'role.read'],
];
$layoutNavItems = array_filter($layoutNavItems, fn($layoutItem) => !array_filter((array) ($layoutItem['permission'] ?? []), fn($layoutPermission) => !hasPermission($layoutPermission)));
// Un titre sans entrée visible en dessous n'est pas affiché
$layoutNavItems = array_values($layoutNavItems);
$layoutNavItems = array_filter($layoutNavItems, fn($layoutItem, $layoutIndex) => !isset($layoutItem['category']) || isset($layoutNavItems[$layoutIndex + 1]['key']) || isset($layoutNavItems[$layoutIndex + 1]['children']), ARRAY_FILTER_USE_BOTH);
?>
<!DOCTYPE html>
<html lang="<?= e($pageLang ?? 'fr') ?>">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
  <link rel="stylesheet" href="<?= asset('vendors/feather/feather.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/mdi/css/materialdesignicons.min.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/ti-icons/css/themify-icons.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/typicons/typicons.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/simple-line-icons/css/simple-line-icons.css') ?>">
  <link rel="stylesheet" href="<?= asset('vendors/css/vendor.bundle.base.css') ?>">
  <?php foreach ($pageStyles ?? [] as $layoutStyle): ?>
    <link rel="stylesheet" href="<?= asset($layoutStyle) ?>">
  <?php endforeach; ?>
  <link rel="stylesheet" href="<?= asset('css/vertical-layout-light/style.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/components.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/layout.css') ?>">
  <link rel="stylesheet" href="<?= asset('css/responsive.css') ?>">
  <link rel="shortcut icon" href="<?= asset('images/favicon.png') ?>" />
</head>

<body>
  <script>
    // Menu réduit : garder le choix d'une page à l'autre, avant l'affichage
    try { if (localStorage.getItem('duka-menu') === 'icons') document.body.classList.add('sidebar-icon-only'); } catch (error) {}
  </script>
  <div class="container-scroller">
    <!-- barre du haut -->
    <nav class="navbar default-layout col-lg-12 col-12 p-0 fixed-top d-flex align-items-top flex-row">
      <div class="text-center navbar-brand-wrapper d-flex align-items-center justify-content-start">
        <div class="me-3">
          <button class="navbar-toggler navbar-toggler align-self-center" type="button" data-bs-toggle="minimize" aria-label="Réduire le menu">
            <span class="icon-menu"></span>
          </button>
        </div>
        <div>
          <a class="navbar-brand brand-logo" href="<?= url('index.php') ?>">
            <span class="fw-bold text-primary"><?= e(APP_NAME) ?></span>
          </a>
          <a class="navbar-brand brand-logo-mini" href="<?= url('index.php') ?>">
            <span class="fw-bold text-primary" aria-label="<?= e(APP_NAME) ?>"><?= e(mb_substr(APP_NAME, 0, 1)) ?></span>
          </a>
        </div>
      </div>
      <div class="navbar-menu-wrapper d-flex align-items-top"> 
        <ul class="navbar-nav">
          <li class="nav-item font-weight-semibold d-none d-lg-block ms-0">
            <p class="welcome-text"><?= e(currentShop()['name'] ?? APP_NAME) ?></p>
            <p class="welcome-sub-text">Bonjour, <?= e($layoutUser['name']) ?></p>
          </li>
        </ul>
        <ul class="navbar-nav ms-auto">
          <li class="nav-item dropdown user-dropdown">
            <a class="nav-link" id="UserDropdown" href="#" data-bs-toggle="dropdown" aria-expanded="false">
              <span class="img-xs rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" title="<?= e($layoutUser['name']) ?>"><?= e(userInitials($layoutUser['name'])) ?></span> </a>
            <div class="dropdown-menu dropdown-menu-right navbar-dropdown" aria-labelledby="UserDropdown">
              <div class="dropdown-header text-center">
                <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width: 60px; height: 60px; font-size: 1.25rem"><?= e(userInitials($layoutUser['name'])) ?></span>
                <p class="mb-1 mt-3 font-weight-semibold"><?= e($layoutUser['name']) ?></p>
                <p class="fw-light text-muted mb-0"><?= e($layoutUser['email'] ?: $layoutUser['username']) ?></p>
                <p class="fw-light text-muted mb-0"><?= e(implode(', ', array_column($layoutUser['roles'], 'name'))) ?></p>
              </div>
              <a href="<?= url('users/profile.php') ?>" class="dropdown-item"><i class="dropdown-item-icon mdi mdi-account text-primary me-2"></i>Modifier mes informations</a>
              <a href="<?= url('users/password.php') ?>" class="dropdown-item"><i class="dropdown-item-icon mdi mdi-lock text-primary me-2"></i>Changer mon mot de passe</a>
              <form method="post" action="<?= url('logout.php') ?>" id="logout-form">
                <?= csrfField() ?>
                <button type="submit" class="dropdown-item"><i class="dropdown-item-icon mdi mdi-power text-primary me-2"></i>Se déconnecter</button>
              </form>
            </div>
          </li>
        </ul>
        <button class="navbar-toggler navbar-toggler-right d-lg-none align-self-center" type="button" data-toggle="offcanvas" aria-label="Menu">
          <span class="mdi mdi-menu"></span>
        </button>
      </div>
    </nav>

    <div class="container-fluid page-body-wrapper">
      <!-- menu latéral -->
      <nav class="sidebar sidebar-offcanvas" id="sidebar" aria-label="Menu principal">
        <ul class="nav">
          <?php foreach ($layoutNavItems as $layoutItem): ?>
            <?php if (isset($layoutItem['category'])): ?>
              <li class="nav-item nav-category"><?= e($layoutItem['category']) ?></li>
            <?php elseif (isset($layoutItem['children'])): ?>
              <?php $layoutOpen = in_array($activeNav, array_column($layoutItem['children'], 'key'), true); ?>
              <li class="nav-item<?= $layoutOpen ? ' active' : '' ?>">
                <a class="nav-link" data-bs-toggle="collapse" href="#<?= e($layoutItem['id']) ?>" aria-expanded="<?= $layoutOpen ? 'true' : 'false' ?>" aria-controls="<?= e($layoutItem['id']) ?>">
                  <i class="menu-icon mdi <?= e($layoutItem['icon']) ?>"></i>
                  <span class="menu-title"><?= e($layoutItem['label']) ?></span>
                  <i class="menu-arrow"></i>
                </a>
                <div class="collapse<?= $layoutOpen ? ' show' : '' ?>" id="<?= e($layoutItem['id']) ?>">
                  <ul class="nav flex-column sub-menu">
                    <?php foreach ($layoutItem['children'] as $layoutChild): ?>
                      <li class="nav-item"> <a class="nav-link<?= $layoutChild['key'] === $activeNav ? ' active' : '' ?>" href="<?= e($layoutChild['url']) ?>"><?= e($layoutChild['label']) ?></a></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </li>
            <?php else: ?>
              <li class="nav-item<?= isset($layoutItem['main']) ? ' nav-main' : '' ?><?= $layoutItem['key'] === $activeNav ? ' active' : '' ?>">
                <a class="nav-link" href="<?= e($layoutItem['url']) ?>" title="<?= e($layoutItem['label']) ?>"<?= $layoutItem['key'] === $activeNav ? ' aria-current="page"' : '' ?>>
                  <i class="menu-icon mdi <?= e($layoutItem['icon']) ?>"></i>
                  <span class="menu-title"><?= e($layoutItem['label']) ?></span>
                </a>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
          <li class="nav-item nav-logout">
            <!-- envoie le formulaire du menu utilisateur, en haut -->
            <button type="submit" form="logout-form" class="nav-link" title="Se déconnecter">
              <i class="menu-icon mdi mdi-power"></i>
              <span class="menu-title">Se déconnecter</span>
            </button>
          </li>
        </ul>
      </nav>

      <div class="main-panel">
        <div class="content-wrapper">
          <?php if ($layoutFlash): ?>
            <div class="alert alert-<?= e($layoutFlash['type']) ?>" role="<?= $layoutFlash['type'] === 'success' ? 'status' : 'alert' ?>"><?= e($layoutFlash['message']) ?></div>
          <?php endif; ?>
