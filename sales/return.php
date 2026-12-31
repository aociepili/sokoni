<?php

// Reprend des produits vendus. L'API réduit d'abord la dette de la vente, puis rembourse ce qui était déjà payé.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sale_repository.php';

requireLogin();
requirePermission('sale.read');
requirePermission('sale.return');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'sale/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Vente introuvable');
    redirect('sales/index.php');
}
$sale = $response['data'];
$currency = $sale['currency'];
$items = returnableItems($sale['items']);
if (!$items) {
    flashSet('danger', 'Tous les produits de cette vente sont déjà rendus.');
    redirect("sales/view.php?id=$id");
}
$methods = array_column(apiRequest('GET', 'payment_method/readActive')['data']['data'] ?? [], null, 'id');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$quantities, $error] = postReturn($items);
    $method = $methods[postText('method')] ?? null;
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $error !== null => $error,
        postText('reason') === '' => 'Saisissez le motif du retour.',
        !$method => 'Choisissez le mode de remboursement.',
        default => null,
    };

    if ($error === null) {
        // Le mode de paiement ne sert que s'il y a de l'argent à rendre
        $data = ['sale_id' => $id, 'reason' => postText('reason'), 'payment_method_id' => $method['id'], 'items' => []];
        foreach ($quantities as $itemId => $quantity) {
            $data['items'][] = ['sale_item_id' => $itemId, 'quantity' => $quantity, 'is_restockable' => !isset($_POST["damaged_$itemId"])];
        }
        if ($method['type'] !== 'cash' && postText('reference') !== '') {
            $data['transaction_reference'] = postText('reference');
        }
        $response = apiRequest('POST', 'sale_return/create', $data);

        if ($response['status'] === 0 || $response['status'] >= 500) {
            // Rien ne dit si le retour est fait : renvoyer sans vérifier pourrait rembourser deux fois
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez ci-dessous si le retour est enregistré avant de recommencer.");
            redirect("sales/view.php?id=$id");
        }
        if ($response['error'] === null) {
            $return = apiRequest('GET', 'sale_return/readById', ['id' => $response['data']['id']])['data'];
            $message = 'Retour enregistré';
            if (isset($return['total_amount'])) {
                $credit = $return['total_amount'] - $return['refund_amount'];
                $message .= ' : ' . money($return['total_amount'], $currency) . '.';
                $message .= $return['refund_amount'] > 0 ? ' À rendre au client : ' . money($return['refund_amount'], $currency) . " ({$method['name']})." : '';
                $message .= $credit > 0.004 ? ' Sa dette a baissé de ' . money($credit, $currency) . '.' : '';
            } else {
                $message .= '. Vérifiez ci-dessous le montant à rendre.';
            }
            flashSet('success', $message);
            redirect("sales/view.php?id=$id");
        }
        $error = strtr(saleError($response['error']), ["Ouvrez d'abord votre caisse dans cette devise" => "Pour rembourser en espèces, ouvrez d'abord votre caisse en $currency (menu Caisse)"]);
    }
}

$pageTitle = 'Retour client';
$activeNav = 'sales';
$pageScripts = ['js/forms.js', 'js/cart.js', 'js/return.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url("sales/view.php?id=$id") ?>">← <?= e($sale['reference']) ?></a></p>
<h2 class="h4 fw-bold mb-1">Retour client</h2>
<p class="text-muted">Vente du <?= e(shortDate($sale['sale_date'])) ?><?= $sale['customer_name'] ? ' à ' . e($sale['customer_name']) : '' ?>, total <?= e(money($sale['total_amount'], $currency)) ?><?= $sale['due_amount'] > 0 ? ', reste à payer ' . e(money($sale['due_amount'], $currency)) : '' ?>.</p>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded" style="max-width: 720px">
  <div class="card-body">
    <form method="post" id="return-form" data-once data-confirm="Enregistrer ce retour ? Il ne s'annule pas."
      data-net="<?= e($sale['total_amount']) ?>" data-subtotal="<?= e($sale['subtotal']) ?>" data-due="<?= e($sale['due_amount']) ?>"
      data-before="<?= e(array_sum(array_column($sale['returns'], 'total_amount'))) ?>" data-currency="<?= e($currency) ?>">
      <?= csrfField() ?>
      <?php foreach ($items as $itemId => $item): ?>
        <?php $itemId = (int) $itemId; ?>
        <div class="border-bottom py-2" data-line data-total="<?= e($item['total']) ?>" data-quantity="<?= e($item['quantity']) ?>" data-returned="<?= e($item['returned_quantity']) ?>">
          <div class="d-flex justify-content-between align-items-center gap-3">
            <label for="quantity_<?= $itemId ?>" class="mb-0" style="overflow-wrap: anywhere"><?= e($item['product_name']) ?><small class="d-block text-muted"><?= e(quantity($item['left'], $item['unit'])) ?> au maximum</small></label>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
              <input type="text" inputmode="decimal" id="quantity_<?= $itemId ?>" name="quantity_<?= $itemId ?>" class="form-control form-control-sm text-end" style="width: 90px" placeholder="0" autocomplete="off" value="<?= e(postText("quantity_$itemId")) ?>">
              <span class="small text-nowrap" style="min-width: 30px"><?= e($item['unit']) ?></span>
            </div>
          </div>
          <label class="small mb-0"><input type="checkbox" name="damaged_<?= $itemId ?>" value="1" class="me-1"<?= isset($_POST["damaged_$itemId"]) ? ' checked' : '' ?>> Abîmé : ne pas remettre en stock</label>
        </div>
      <?php endforeach; ?>

      <div class="form-group mt-4">
        <label for="reason">Motif *</label>
        <input type="text" id="reason" name="reason" class="form-control" maxlength="255" required placeholder="Produit défectueux, erreur de commande…" value="<?= e(postText('reason')) ?>">
      </div>

      <div id="summary" class="mb-3" role="status"></div>
      <div class="row" id="refund-row">
        <div class="col-md-6 form-group">
          <label for="method">Rembourser en</label>
          <select id="method" name="method" class="form-control text-dark bg-white">
            <?php foreach ($methods as $methodId => $method): ?>
              <option value="<?= (int) $methodId ?>"<?= $method['type'] === 'cash' ? ' data-cash' : '' ?><?= (string) $methodId === postText('method') ? ' selected' : '' ?>><?= e($method['name']) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted" id="cash-note">L'argent sort de votre caisse.</small>
        </div>
        <div class="col-md-6 form-group" id="reference-row">
          <label for="reference">Référence de la transaction (facultatif)</label>
          <input type="text" id="reference" name="reference" class="form-control" maxlength="100" value="<?= e(postText('reference')) ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary text-white mb-0">Enregistrer le retour</button>
      <a href="<?= url("sales/view.php?id=$id") ?>" class="btn btn-light mb-0">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
