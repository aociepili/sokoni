<?php

// Entrée, sortie, casse ou perte d'un produit.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/stock_repository.php';

requireLogin();
requirePermission('stock.read');
requirePermission('stock.adjust');

// Après l'enregistrement, on revient à la liste telle qu'elle était filtrée
$list = 'stock/index.php?' . http_build_query(getFilters(['search', 'category_id', 'state', 'page']));

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'stock/readByProduct', ['product_id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Produit introuvable');
    redirect($list);
}
$stock = $response['data'];

$errors = [];
$input = ['type' => '', 'quantity' => '', 'product_unit_id' => '', 'reason' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($input) as $field) {
        $input[$field] = postText($field);
    }
    $errors = isCsrfValid() ? array_values(array_filter([
        isset(STOCK_ADJUSTMENTS[$input['type']]) ? null : 'Choisissez le mouvement.',
        $input['quantity'] === '' ? 'Saisissez la quantité.' : quantityError('quantity', 'Quantité'),
        $input['reason'] === '' ? 'Saisissez le motif.' : null,
    ])) : ['Le formulaire a expiré, veuillez réessayer.'];

    if (!$errors) {
        $data = ['product_id' => $id, 'type' => $input['type'], 'quantity' => postNumber('quantity'), 'reason' => $input['reason']];
        if ($input['product_unit_id'] !== '') {
            $data['product_unit_id'] = $input['product_unit_id'];
        }
        $response = apiRequest('POST', 'stock/adjust', $data);
        if ($response['error'] === null) {
            $sign = $input['type'] === 'adjustment_in' ? '+' : '−';
            flashSet('success', "{$stock['name']} : $sign" . quantity($response['data']['base_quantity'], $stock['unit'])
                . '. Nouveau stock : ' . quantity($response['data']['balance'], $stock['unit']) . '.');
            redirect($list);
        }
        $errors[] = stockError($response['error']);
    }
}

// Conditionnements du produit, si l'utilisateur peut voir les produits
$product = hasPermission('product.read') ? apiRequest('GET', 'product/readById', ['id' => $id])['data'] : [];
$units = ['' => $product['base_unit_name'] ?? $stock['unit']];
foreach ($product['units'] ?? [] as $unit) {
    $units[$unit['id']] = "{$unit['unit_name']} (" . quantity($unit['conversion_factor'], $stock['unit']) . ')';
}

$pageTitle = 'Ajuster le stock';
$activeNav = 'stock';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= e(url($list)) ?>">← Stock</a></p>
<h2 class="h4 fw-bold mb-1"><?= e($stock['name']) ?></h2>
<p class="mb-3">En stock : <strong><?= e(quantity($stock['quantity'], $stock['unit'])) ?></strong> · <a href="<?= url('stock/movements.php?product_id=' . $id) ?>">Mouvements</a></p>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="post" data-once>
      <?= csrfField() ?>
      <div class="row">
        <div class="col-md-4 form-group">
          <label for="type">Mouvement</label>
          <select id="type" name="type" class="form-control text-dark bg-white" required>
            <option value="">Choisir…</option>
            <?php foreach (STOCK_ADJUSTMENTS as $type => $label): ?>
              <option value="<?= $type ?>"<?= $type === $input['type'] ? ' selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-4 form-group">
          <label for="quantity">Quantité</label>
          <input type="text" inputmode="decimal" id="quantity" name="quantity" class="form-control" autocomplete="off" required value="<?= e($input['quantity']) ?>">
        </div>
        <div class="col-6 col-md-4 form-group">
          <label for="product_unit_id">Unité</label>
          <?php if (count($units) > 1): ?>
            <select id="product_unit_id" name="product_unit_id" class="form-control text-dark bg-white">
              <?php foreach ($units as $unitId => $name): ?>
                <option value="<?= e($unitId) ?>"<?= (string) $unitId === $input['product_unit_id'] ? ' selected' : '' ?>><?= e($name) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="text" id="product_unit_id" class="form-control" value="<?= e($units['']) ?>" disabled>
          <?php endif; ?>
        </div>
      </div>
      <div class="form-group">
        <label for="reason">Motif</label>
        <input type="text" id="reason" name="reason" class="form-control" maxlength="255" required placeholder="Exemple : stock de départ, bouteilles cassées" value="<?= e($input['reason']) ?>">
      </div>
      <button type="submit" class="btn btn-primary text-white">Enregistrer</button>
      <a href="<?= e(url($list)) ?>" class="btn btn-light">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
