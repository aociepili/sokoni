<?php

// Comptage : les produits par page de 25, une quantité par produit. Chaque enregistrement est gardé.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/count_repository.php';

requireLogin();
requirePermission('stock.read');
requirePermission('stock.count');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'stock_count/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Inventaire introuvable');
    redirect('counts/index.php');
}
$count = $response['data'];
if (!isCountOpen($count)) {
    flashSet('danger', 'Cet inventaire est déjà validé ou annulé.');
    redirect("counts/view.php?id=$id");
}
$counted = array_column($count['items'], null, 'product_id');

$tabs = ['left' => 'À compter', 'done' => 'Comptés', 'all' => 'Tous'];
$filters = getFilters(['search', 'category_id', 'show']);
$show = isset($tabs[$filters['show'] ?? '']) ? $filters['show'] : 'left';
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));
$pageUrl = fn(array $changes) => url('counts/count.php?' . http_build_query(['id' => $id] + array_filter($changes + $filters + ['page' => $page], fn($value) => $value !== null)));

[$stocks, $loadError] = getAllStocks(array_diff_key($filters, ['show' => 1]));

$typed = [];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $typed = array_map(fn($text) => is_string($text) ? trim($text) : '', is_array($_POST['quantity'] ?? null) ? $_POST['quantity'] : []);
    $old = is_array($_POST['old'] ?? null) ? $_POST['old'] : [];
    $names = array_column($stocks, 'name', 'product_id');
    $items = [];
    $removed = [];
    foreach ($typed as $productId => $text) {
        // Seulement ce qui a changé à l'écran : renvoyer un comptage relèverait de nouveau le stock attendu,
        // et une case vide peut avoir été comptée entre-temps par quelqu'un d'autre
        if ($text === ($old[$productId] ?? '')) {
            continue;
        }
        $quantity = $text === '' ? null : countQuantity($text);
        if ($text === '') {
            $removed[] = $productId;
        } elseif ($quantity === null) {
            $errors[] = ($names[$productId] ?? 'Produit') . " : « $text » n'est pas une quantité claire. Écrivez les milliers sans point et les décimales avec une virgule.";
        } else {
            $items[] = ['product_id' => $productId, 'physical_quantity' => $quantity];
        }
    }
    if (!isCsrfValid()) {
        $errors = ['Le formulaire a expiré, veuillez réessayer.'];
    } elseif (!$errors && !$items && !$removed) {
        $errors = ['Saisissez au moins une quantité. Écrivez 0 pour un produit qui manque.'];
    }

    if (!$errors) {
        $response = $items ? apiRequest('POST', 'stock_count/saveItems', ['id' => $id, 'items' => $items]) : ['error' => null];
        foreach ($response['error'] === null ? $removed : [] as $productId) {
            $response = apiRequest('POST', 'stock_count/removeItem', ['id' => $id, 'product_id' => $productId]);
            if ($response['error'] !== null) {
                break;
            }
        }
        if ($response['error'] === null) {
            $done = count($items);
            flashSet('success', $done ? "$done produit" . ($done > 1 ? 's comptés.' : ' compté.') : 'Comptage retiré.');
            // Dans « À compter », les suivants remontent d'eux-mêmes ; après une recherche, on revient à la liste
            redirect('counts/count.php?' . http_build_query(['id' => $id] + ($show === 'left' ? array_diff_key($filters, ['search' => 1]) : $filters + ['page' => $page])));
        }
        $errors[] = stockError($response['error']);
    }
}

$total = $loadError === null ? count($stocks) : 0;
$isCounted = fn($stock) => isset($counted[$stock['product_id']]);
$rows = array_values(array_filter($stocks, match (true) {
    // Après une erreur, on garde exactement les lignes saisies
    $errors !== [] && $typed !== [] => fn($stock) => isset($typed[$stock['product_id']]),
    $show === 'left' => fn($stock) => !$isCounted($stock),
    $show === 'done' => $isCounted,
    default => fn($stock) => true,
}));
$pages = max(1, (int) ceil(count($rows) / 25));
$page = $errors ? 1 : min($page, $pages);
$rows = array_slice($rows, ($page - 1) * 25, 25);
$categories = hasPermission('product.read') ? getCategoryNames() : [];
$isSearch = isset($filters['search']);

$pageTitle = "Comptage {$count['reference']}";
$activeNav = 'counts';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('counts/index.php') ?>">← Inventaires</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <div>
    <h2 class="h4 fw-bold mb-0">Comptage <?= e($count['reference']) ?></h2>
    <?php if ($count['notes']): ?><p class="text-muted mb-0"><?= e($count['notes']) ?></p><?php endif; ?>
  </div>
  <a href="<?= url("counts/view.php?id=$id") ?>" class="btn btn-light mb-0">Voir les écarts (<?= count($counted) ?> compté<?= count($counted) > 1 ? 's' : '' ?>)</a>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('counts/count.php') ?>" class="row g-2 align-items-end mb-3">
      <input type="hidden" name="id" value="<?= $id ?>">
      <input type="hidden" name="show" value="<?= $show ?>">
      <div class="col-md-5">
        <label for="search" class="small mb-1">Rechercher ou scanner</label>
        <input type="search" id="search" name="search" class="form-control form-control-sm" placeholder="Nom, code interne ou code-barres" value="<?= e($filters['search'] ?? '') ?>"<?= $isSearch && $rows ? '' : ' autofocus' ?>>
      </div>
      <?php if ($categories): ?>
        <div class="col-7 col-md-4">
          <label for="category_id" class="small mb-1">Catégorie</label>
          <select id="category_id" name="category_id" class="form-control form-control-sm text-dark bg-white">
            <option value="">Toutes</option>
            <?php foreach ($categories as $categoryId => $name): ?>
              <option value="<?= e($categoryId) ?>"<?= (string) $categoryId === ($filters['category_id'] ?? '') ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>
      <div class="col-5 col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary text-white mb-0">Filtrer</button>
        <?php if ($isSearch || isset($filters['category_id'])): ?><a href="<?= url("counts/count.php?id=$id&show=$show") ?>" class="btn btn-sm btn-light mb-0">Effacer</a><?php endif; ?>
      </div>
    </form>

    <div class="d-flex flex-wrap gap-2 mb-3">
      <?php foreach ($tabs as $key => $label): ?>
        <a href="<?= e($pageUrl(['show' => $key, 'page' => null])) ?>" class="btn btn-sm mb-0 <?= $key === $show ? 'btn-primary text-white' : 'btn-light' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($loadError): ?>
      <div class="alert alert-danger" role="alert"><?= e(stockError($loadError)) ?></div>
    <?php elseif ($rows): ?>
      <p class="small text-muted">Comptez, puis enregistrez tout de suite : une vente entre les deux fausserait l'écart. Pour 3 cartons de 12 et 5 pièces, écrivez <strong>3x12+5</strong>. Écrivez 0 si le produit manque, laissez vide si vous ne l'avez pas compté.</p>
      <form method="post" action="<?= e($pageUrl([])) ?>" data-once>
        <?= csrfField() ?>
        <?php foreach ($rows as $index => $stock): ?>
          <?php
          $productId = (int) $stock['product_id'];
          $item = $counted[$productId] ?? null;
          $saved = $item ? countText($item['physical_quantity']) : '';
          // Après une erreur, l'ancienne valeur reste celle que l'utilisateur avait sous les yeux
          $shown = isset($typed[$productId]) && is_string($_POST['old'][$productId] ?? null) ? $_POST['old'][$productId] : $saved;
          ?>
          <div class="d-flex justify-content-between align-items-center gap-3 border-top py-2">
            <label for="quantity-<?= $productId ?>" class="mb-0" style="overflow-wrap: anywhere">
              <?= e($stock['name']) ?>
              <small class="d-block text-muted"><?= e($stock['sku']) ?><?= $stock['is_active'] ? '' : ' · désactivé' ?></small>
              <?php if ($item): ?>
                <small class="d-block">Attendu : <?= e(quantity($item['theoretical_quantity'], $stock['unit'])) ?><?php if ($item['difference'] != 0): ?>, écart <strong class="<?= $item['difference'] < 0 ? 'text-danger' : '' ?>"><?= e(differenceText($item['difference'], $stock['unit'])) ?></strong><?php else: ?>, juste<?php endif; ?></small>
              <?php endif; ?>
            </label>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <input type="hidden" name="old[<?= $productId ?>]" value="<?= e($shown) ?>">
              <input type="text" id="quantity-<?= $productId ?>" name="quantity[<?= $productId ?>]" class="form-control form-control-sm text-end" style="width: 110px" autocomplete="off" value="<?= e($typed[$productId] ?? $saved) ?>"<?= $isSearch && $index === 0 ? ' autofocus' : '' ?>>
              <span class="small" style="min-width: 32px"><?= e($stock['unit']) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
        <button type="submit" class="btn btn-primary text-white mt-3 mb-0">Enregistrer le comptage</button>
      </form>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">
        <?php if ($isSearch || isset($filters['category_id'])): ?>
          Aucun produit <?= ['left' => 'à compter', 'done' => 'compté', 'all' => ''][$show] ?> ne correspond.
        <?php elseif ($show === 'left' && $total > 0): ?>
          Tous les produits sont comptés. <a href="<?= url("counts/view.php?id=$id") ?>">Voir les écarts et valider</a>
        <?php else: ?>
          <?= $show === 'done' ? 'Aucun produit compté pour le moment.' : "Vous n'avez pas encore de produit." ?>
        <?php endif; ?>
      </p>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
      <nav class="d-flex justify-content-center align-items-center gap-3 mt-4" aria-label="Pages">
        <?php if ($page > 1): ?><a href="<?= e($pageUrl(['page' => $page - 1])) ?>" class="btn btn-sm btn-light mb-0">Précédent</a><?php endif; ?>
        <span class="small">Page <?= $page ?> sur <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="<?= e($pageUrl(['page' => $page + 1])) ?>" class="btn btn-sm btn-light mb-0">Suivant</a><?php endif; ?>
      </nav>
      <p class="small text-muted text-center mt-2 mb-0">Enregistrez avant de changer de page.</p>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
