<?php

// Rend au fournisseur des produits d'un achat reçu : le stock sort et la dette diminue.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
foreach (['purchase.read', 'product.cost', 'purchase.return'] as $permission) {
    requirePermission($permission);
}

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'purchase/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Achat introuvable');
    redirect('purchases/index.php');
}
$purchase = $response['data'];

// Lignes qu'on peut encore rendre, avec leur reste
$items = returnableItems($purchase['items']);
if (!$purchase['account'] || !$items) {
    flashSet('danger', $purchase['account'] ? 'Tous les produits de cet achat sont déjà rendus.' : "Cet achat n'a pas été reçu.");
    redirect("purchases/view.php?id=$id");
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$quantities, $error] = postReturn($items);
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $error !== null => $error,
        postText('reason') === '' => 'Saisissez le motif du retour.',
        default => null,
    };

    if ($error === null) {
        $response = apiRequest('POST', 'purchase_return/create', ['purchase_id' => $id, 'reason' => postText('reason'), 'items' => array_map(fn($itemId, $quantity) => ['purchase_item_id' => $itemId, 'quantity' => $quantity], array_keys($quantities), $quantities)]);
        if ($response['status'] === 0 || $response['status'] >= 500) {
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez ci-dessous si le retour est enregistré avant de recommencer.");
            redirect("purchases/view.php?id=$id");
        }
        if ($response['error'] === null) {
            flashSet('success', 'Retour enregistré : les produits sont sortis du stock et la dette a diminué.');
            redirect("purchases/view.php?id=$id");
        }
        $error = purchaseError($response['error']);
    }
}

$pageTitle = 'Retour au fournisseur';
$activeNav = 'purchases';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url("purchases/view.php?id=$id") ?>">← <?= e($purchase['reference']) ?></a></p>
<h2 class="h4 fw-bold mb-1">Rendre des produits à <?= e($purchase['supplier_name']) ?></h2>
<p class="text-muted">Les produits sortent du stock et la dette diminue. Si l'achat est déjà payé, le fournisseur vous doit la différence. Un retour ne s'annule pas.</p>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded" style="max-width: 720px">
  <div class="card-body">
    <form method="post" data-once data-confirm="Enregistrer ce retour ? Il ne s'annule pas.">
      <?= csrfField() ?>
      <?php foreach ($items as $itemId => $item): ?>
        <div class="d-flex justify-content-between align-items-center gap-3 border-bottom py-2">
          <label for="quantity_<?= (int) $itemId ?>" class="mb-0"><?= e($item['product_name']) ?><small class="d-block text-muted"><?= e(quantity($item['left'], $item['unit'])) ?> au maximum</small></label>
          <div class="d-flex align-items-center gap-2">
            <input type="text" inputmode="decimal" id="quantity_<?= (int) $itemId ?>" name="quantity_<?= (int) $itemId ?>" class="form-control form-control-sm text-end" style="width: 90px" placeholder="0" autocomplete="off" value="<?= e(postText("quantity_$itemId")) ?>">
            <span class="small text-nowrap" style="min-width: 30px"><?= e($item['unit']) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
      <div class="form-group mt-4">
        <label for="reason">Motif *</label>
        <input type="text" id="reason" name="reason" class="form-control" maxlength="255" required placeholder="Produits abîmés, erreur de livraison…" value="<?= e(postText('reason')) ?>">
      </div>
      <button type="submit" class="btn btn-primary text-white mb-0">Enregistrer le retour</button>
      <a href="<?= url("purchases/view.php?id=$id") ?>" class="btn btn-light mb-0">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
