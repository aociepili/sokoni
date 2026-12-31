<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/product_repository.php';

requireLogin();
requirePermission('product.update');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'product/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Produit introuvable');
    redirect('products/index.php');
}
$product = $response['data'];
$self = 'products/edit.php?id=' . $id;

$errors = [];
$input = array_intersect_key($product, array_flip(['name', 'category_id', 'base_unit_id', 'sku', 'barcode', 'description']));
$input['selling_price'] = inputNumber($product['selling_price']);
$input['purchase_price'] = inputNumber($product['purchase_price'] ?? '');
$input['min_stock'] = quantity($product['min_stock']);
$isActive = (bool) $product['is_active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = productInput();
    $errors = isCsrfValid() ? productErrors($data) : ['Le formulaire a expiré, veuillez réessayer.'];

    if (!$errors && ($error = createTypedCategory($data))) {
        $errors[] = productError($error);
    }
    if (!$errors) {
        $response = apiRequest('POST', 'product/update', ['id' => $id] + $data);
        if ($response['error'] !== null) {
            $errors[] = productError($response['error']);
        }
    }
    if (!$errors) {
        // Le produit est enregistré : une erreur ici n'annule pas le reste
        $warnings = [];
        if (isset($_POST['is_active']) !== $isActive) {
            $warnings[] = apiRequest('POST', isset($_POST['is_active']) ? 'product/active' : 'product/desactive', ['id' => $id])['error'];
        }
        $hasFile = ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($hasFile) {
            $warnings[] = uploadProductImage($id);
        } elseif (isset($_POST['delete_image'])) {
            $warnings[] = apiRequest('POST', 'product/deleteImage', ['id' => $id])['error'];
        }
        $warnings = array_filter($warnings);
        flashSet($warnings ? 'warning' : 'success', $warnings ? 'Produit enregistré, sauf : ' . implode(' ', $warnings) : 'Produit enregistré.');
        redirect($self);
    }

    foreach (array_keys($input) as $field) {
        $input[$field] = postText($field);
    }
    $input['category_id'] = $data['category_id'];
    $isActive = isset($_POST['is_active']);
}

$categories = getCategoryNames();
// L'unité actuelle reste proposée même si elle a été désactivée depuis
$units = getUnitNames() + [$product['base_unit_id'] => $product['base_unit_name']];
$currency = currentShop()['currency_code'] ?? '';
$image = $product['image'];
$isNew = false;

$pageTitle = $product['name'];
$activeNav = 'products';
$pageScripts = ['js/forms.js', 'js/products.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('products/index.php') ?>">← Produits</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0"><?= e($product['name']) ?></h2>
  <?php if (hasPermission('stock.read')): ?>
    <a href="<?= url('stock/movements.php?product_id=' . $id) ?>" class="btn btn-light mb-0"><i class="mdi mdi-history"></i> Stock et mouvements</a>
  <?php endif; ?>
</div>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card card-rounded grid-margin">
  <div class="card-body">
    <form method="post" enctype="multipart/form-data">
      <?= csrfField() ?>
      <?php require __DIR__ . '/_form.php'; ?>
      <div class="form-check"><label class="form-check-label"><input type="checkbox" class="form-check-input" name="is_active" value="1"<?= $isActive ? ' checked' : '' ?>> En vente</label></div>
      <button type="submit" class="btn btn-primary text-white">Enregistrer</button>
      <a href="<?= url('products/index.php') ?>" class="btn btn-light">Annuler</a>
    </form>
  </div>
</div>

<div class="card card-rounded" id="conditionnements">
  <div class="card-body">
    <h3 class="h5 fw-bold">Conditionnements</h3>
    <p class="text-muted">Pour vendre aussi par lot, avec un prix propre. Exemple : un carton contient 24 pièces.</p>

    <?php if ($product['units']): ?>
      <div class="table-responsive mb-4">
        <table class="table mb-0">
          <thead><tr><th>Unité</th><th>Contient (<?= e($product['base_unit_abbreviation']) ?>)</th><th>Prix de vente (<?= e($currency) ?>)</th><th>Code-barres</th><th></th></tr></thead>
          <tbody>
            <?php foreach ($product['units'] as $unit): ?>
              <?php $formId = 'unit-' . (int) $unit['id']; ?>
              <tr>
                <td class="fw-bold"><?= e($unit['unit_name']) ?></td>
                <td><input type="text" inputmode="decimal" form="<?= $formId ?>" name="conversion_factor" class="form-control form-control-sm" style="min-width: 90px" required value="<?= e(inputNumber($unit['conversion_factor'])) ?>" aria-label="Contenance"></td>
                <td><input type="text" inputmode="decimal" form="<?= $formId ?>" name="selling_price" class="form-control form-control-sm" style="min-width: 110px" required value="<?= e(inputNumber($unit['selling_price'])) ?>" aria-label="Prix de vente"></td>
                <td><input type="text" form="<?= $formId ?>" name="barcode" class="form-control form-control-sm" style="min-width: 130px" maxlength="100" value="<?= e($unit['barcode']) ?>" aria-label="Code-barres" data-scan></td>
                <td class="text-end text-nowrap">
                  <form method="post" action="<?= url('products/unit.php') ?>" id="<?= $formId ?>" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="product_id" value="<?= $id ?>">
                    <input type="hidden" name="id" value="<?= (int) $unit['id'] ?>">
                    <button type="submit" name="action" value="update" class="btn btn-sm btn-light mb-0">Enregistrer</button>
                  </form>
                  <form method="post" action="<?= url('products/unit.php') ?>" class="d-inline" data-confirm="Supprimer le conditionnement « <?= e($unit['unit_name']) ?> » ?">
                    <?= csrfField() ?>
                    <input type="hidden" name="product_id" value="<?= $id ?>">
                    <input type="hidden" name="id" value="<?= (int) $unit['id'] ?>">
                    <button type="submit" name="action" value="delete" class="btn btn-sm btn-light text-danger mb-0" title="Supprimer" aria-label="Supprimer <?= e($unit['unit_name']) ?>"><i class="mdi mdi-delete"></i></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <?php $newUnits = array_diff_key($units, [$product['base_unit_id'] => 1], array_column($product['units'], null, 'unit_id')); ?>
    <form method="post" action="<?= url('products/unit.php') ?>" class="row g-2 align-items-end">
      <?= csrfField() ?>
      <input type="hidden" name="product_id" value="<?= $id ?>">
      <div class="col-6 col-md-3">
        <label for="new_unit_id" class="small mb-1">Unité</label>
        <select id="new_unit_id" name="unit_id" class="form-control form-control-sm text-dark bg-white" required>
          <option value="">Choisir…</option>
          <?php foreach ($newUnits as $unitId => $name): ?>
            <option value="<?= e($unitId) ?>"><?= e($name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label for="new_factor" class="small mb-1">Contient (<?= e($product['base_unit_abbreviation']) ?>)</label>
        <input type="text" inputmode="decimal" id="new_factor" name="conversion_factor" class="form-control form-control-sm" placeholder="24" required>
      </div>
      <div class="col-6 col-md-2">
        <label for="new_price" class="small mb-1">Prix de vente (<?= e($currency) ?>)</label>
        <input type="text" inputmode="decimal" id="new_price" name="selling_price" class="form-control form-control-sm" required>
      </div>
      <div class="col-6 col-md-3">
        <label for="new_barcode" class="small mb-1">Code-barres</label>
        <input type="text" id="new_barcode" name="barcode" class="form-control form-control-sm" maxlength="100" data-scan>
      </div>
      <div class="col-md-2"><button type="submit" name="action" value="create" class="btn btn-sm btn-primary text-white mb-0">Ajouter</button></div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
