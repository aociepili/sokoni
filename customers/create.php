<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/customer_repository.php';

requireLogin();
requirePermission('customer.read');
requirePermission('customer.manage');

$canSetLimit = hasPermission('customer.credit');
$error = null;
$input = ['name' => '', 'phone' => '', 'email' => '', 'address' => '', 'notes' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = customerInput();
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['name'] === '' => 'Saisissez le nom du client.',
        default => null,
    };
    if ($error === null) {
        // L'identifiant du formulaire évite de créer deux fois le même client
        $response = apiRequest('POST', 'customer/create', $input + ['local_operation_id' => postText('form_id')] + ($canSetLimit ? ['credit_limit' => postAmount('credit_limit')] : []));
        if ($response['error'] === null) {
            flashSet('success', "Client « {$input['name']} » créé.");
            redirect('customers/view.php?id=' . (int) $response['data']['id']);
        }
        $error = customerError($response['error']);
    }
}

$currency = currentShop()['currency_code'] ?? '';

$pageTitle = 'Nouveau client';
$activeNav = 'customers';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('customers/index.php') ?>">← Clients</a></p>
<h2 class="h4 fw-bold mb-3">Nouveau client</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="post" data-once>
      <?= csrfField() ?>
      <input type="hidden" name="form_id" value="<?= e(postText('form_id') ?: newUuid()) ?>">
      <?php require __DIR__ . '/_form.php'; ?>
      <?php if ($canSetLimit): ?>
        <div class="form-group">
          <label for="credit_limit">Limite de crédit (<?= e($currency) ?>)</label>
          <input type="text" inputmode="decimal" id="credit_limit" name="credit_limit" class="form-control" style="max-width: 300px" placeholder="0" autocomplete="off" value="<?= e(postText('credit_limit')) ?>">
          <small class="text-muted">La dette maximale du client. À 0, il paie tout de suite.</small>
        </div>
      <?php endif; ?>
      <button type="submit" class="btn btn-primary text-white">Créer le client</button>
      <a href="<?= url('customers/index.php') ?>" class="btn btn-light">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
