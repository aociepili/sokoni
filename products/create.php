<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/product_repository.php';

requireLogin();
requirePermission('product.create');

$errors = [];
$input = ['name' => '', 'category_id' => '', 'base_unit_id' => '', 'selling_price' => '', 'purchase_price' => '', 'min_stock' => '', 'sku' => '', 'barcode' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = productInput();
    $errors = isCsrfValid() ? productErrors($data) : ['Le formulaire a expiré, veuillez réessayer.'];

    if (!$errors && ($error = createTypedCategory($data))) {
        $errors[] = productError($error);
    }
    if (!$errors) {
        $response = apiRequest('POST', 'product/create', array_filter($data, fn($value) => $value !== ''));
        if ($response['error'] === null) {
            $id = (int) $response['data']['id'];
            $imageError = hasPermission('product.update') ? uploadProductImage($id) : null;
            if ($imageError) {
                flashSet('warning', "Produit créé, mais sans sa photo. $imageError");
                redirect('products/edit.php?id=' . $id);
            }
            flashSet('success', "Produit « {$data['name']} » créé.");
            redirect('products/index.php');
        }
        $errors[] = productError($response['error']);
    }

    // Réaffiche la saisie telle quelle
    $input = array_map('postText', array_combine(array_keys($input), array_keys($input)));
    $input['category_id'] = $data['category_id'];
}

$categories = getCategoryNames();
$units = getUnitNames();
$currency = currentShop()['currency_code'] ?? '';
$image = null;
$isNew = true;

$pageTitle = 'Nouveau produit';
$activeNav = 'products';
$pageScripts = ['js/forms.js', 'js/products.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-3">Nouveau produit</h2>

<?php foreach ($errors as $error): ?>
  <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endforeach; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="post" enctype="multipart/form-data">
      <?= csrfField() ?>
      <?php require __DIR__ . '/_form.php'; ?>
      <button type="submit" class="btn btn-primary text-white">Créer le produit</button>
      <a href="<?= url('products/index.php') ?>" class="btn btn-light">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
