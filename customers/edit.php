<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/customer_repository.php';

requireLogin();
requirePermission('customer.read');
requirePermission('customer.manage');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'customer/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Client introuvable');
    redirect('customers/index.php');
}
$customer = $response['data'];
$input = $customer;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = customerInput();
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['name'] === '' => 'Saisissez le nom du client.',
        default => apiRequest('POST', 'customer/update', ['id' => $id] + $input)['error'],
    };
    if ($error === null) {
        flashSet('success', 'Client enregistré.');
        redirect("customers/view.php?id=$id");
    }
    $error = customerError($error);
}

$pageTitle = $customer['name'];
$activeNav = 'customers';
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url("customers/view.php?id=$id") ?>">← <?= e($customer['name']) ?></a></p>
<h2 class="h4 fw-bold mb-3">Modifier le client</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="post">
      <?= csrfField() ?>
      <?php require __DIR__ . '/_form.php'; ?>
      <button type="submit" class="btn btn-primary text-white">Enregistrer</button>
      <a href="<?= url("customers/view.php?id=$id") ?>" class="btn btn-light">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
