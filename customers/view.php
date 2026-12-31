<?php

// Fiche d'un client : ce qu'il doit, sa limite de crédit et ses dettes vente par vente.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/customer_repository.php';

requireLogin();
requirePermission('customer.read');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'customer/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Client introuvable');
    redirect('customers/index.php');
}
$customer = $response['data'];
$currency = currentShop()['currency_code'] ?? '';
$left = $customer['credit_limit'] - $customer['outstanding'];

// Par défaut les dettes en cours ; ?all=1 ajoute celles déjà réglées
$all = ($_GET['all'] ?? '') === '1';
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));
$creditList = apiRequest('GET', 'customer/credits', ['customer_id' => $id, 'page' => $page, 'limit' => 25] + ($all ? [] : ['unpaid' => 1]));
$credits = $creditList['data']['data'] ?? [];
$pages = max(1, (int) ceil(($creditList['data']['total'] ?? 0) / 25));
$pageUrl = fn(int $number) => url('customers/view.php?' . http_build_query(['id' => $id] + ($all ? ['all' => 1] : []) + ['page' => $number]));
$showCustomer = false;
$canManage = hasPermission('customer.manage');

$pageTitle = $customer['name'];
$activeNav = 'customers';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('customers/index.php') ?>">← Clients</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0"><?= e($customer['name']) ?><?php if (!$customer['is_active']): ?> <span class="badge bg-white text-dark border ms-2">Désactivé</span><?php endif; ?></h2>
  <div class="d-flex flex-wrap gap-2">
    <?php if (hasPermission('sale.read')): ?>
      <a href="<?= url("sales/index.php?customer_id=$id") ?>" class="btn btn-light mb-0">Ses ventes</a>
    <?php endif; ?>
    <?php if ($canManage): ?>
      <a href="<?= url("customers/edit.php?id=$id") ?>" class="btn btn-light mb-0"><i class="mdi mdi-pencil"></i> Modifier</a>
    <?php endif; ?>
  </div>
</div>

<div class="row">
  <div class="col-xl-4 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <p class="mb-1">Doit en tout</p>
        <p class="h3 fw-bold mb-3"><?= e(money($customer['outstanding'], $currency)) ?></p>
        <?php if (count($customer['debts']) > 1 || ($customer['debts'] && $customer['debts'][0]['currency'] !== $currency)): ?>
          <p class="small text-muted">Soit <?= e(implode(' + ', array_map(fn($debt) => money($debt['balance'], $debt['currency']), $customer['debts']))) ?></p>
        <?php endif; ?>
        <div class="d-flex justify-content-between border-top pt-2"><span>Limite de crédit</span><span><?= $customer['credit_limit'] > 0 ? e(money($customer['credit_limit'], $currency)) : 'Pas de crédit' ?></span></div>
        <?php if ($customer['credit_limit'] > 0): ?>
          <div class="d-flex justify-content-between pt-1"><span><?= $left < 0 ? 'Limite dépassée de' : 'Encore possible' ?></span><span class="<?= $left < 0 ? 'text-danger fw-bold' : '' ?>"><?= e(money(abs($left), $currency)) ?></span></div>
        <?php endif; ?>

        <?php if (hasPermission('customer.credit')): ?>
          <details class="mt-3">
            <summary class="small">Changer la limite</summary>
            <form method="post" action="<?= url('customers/action.php') ?>" class="mt-2">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <label for="credit_limit" class="small mb-1">Nouvelle limite (<?= e($currency) ?>), 0 pour ne plus vendre à crédit</label>
              <input type="text" inputmode="decimal" id="credit_limit" name="credit_limit" class="form-control form-control-sm mb-2" autocomplete="off" required value="<?= e(number($customer['credit_limit'])) ?>">
              <label for="reason" class="small mb-1">Motif (facultatif)</label>
              <input type="text" id="reason" name="reason" class="form-control form-control-sm mb-2" maxlength="255">
              <button type="submit" name="action" value="limit" class="btn btn-sm btn-primary text-white mb-0">Enregistrer</button>
            </form>
          </details>
        <?php endif; ?>

        <?php $contacts = array_filter(['Téléphone' => $customer['phone'], 'Email' => $customer['email'], 'Adresse' => $customer['address'], 'Notes' => $customer['notes']]); ?>
        <?php if ($contacts): ?>
          <dl class="border-top mt-3 pt-3 mb-0 ps-0">
            <?php foreach ($contacts as $label => $value): ?>
              <dt class="small fw-normal text-muted"><?= $label ?></dt>
              <dd style="overflow-wrap: anywhere"><?= nl2br(e($value)) ?></dd>
            <?php endforeach; ?>
          </dl>
        <?php endif; ?>

        <?php if ($canManage): ?>
          <div class="d-flex gap-2 border-top mt-3 pt-3">
            <form method="post" action="<?= url('customers/action.php') ?>">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <button type="submit" name="action" value="<?= $customer['is_active'] ? 'desactive' : 'active' ?>" class="btn btn-sm btn-light mb-0"><?= $customer['is_active'] ? 'Désactiver' : 'Activer' ?></button>
            </form>
            <form method="post" action="<?= url('customers/action.php') ?>" data-confirm="Supprimer le client « <?= e($customer['name']) ?> » ? Ses ventes passées sont conservées.">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <button type="submit" name="action" value="delete" class="btn btn-sm btn-light text-danger mb-0">Supprimer</button>
            </form>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-8 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
          <h3 class="h6 fw-bold mb-0"><?= $all ? 'Toutes ses dettes' : 'Dettes en cours' ?></h3>
          <a href="<?= url("customers/view.php?id=$id" . ($all ? '' : '&all=1')) ?>" class="small"><?= $all ? 'Seulement en cours' : 'Voir aussi les dettes réglées' ?></a>
        </div>
        <?php if ($creditList['error']): ?>
          <div class="alert alert-danger" role="alert"><?= e($creditList['error']) ?></div>
        <?php elseif ($credits): ?>
          <?php require __DIR__ . '/_credits.php'; ?>
        <?php else: ?>
          <p class="text-muted text-center py-5 mb-0"><?= $all ? "Ce client n'a jamais acheté à crédit." : 'Ce client ne doit rien.' ?></p>
        <?php endif; ?>
        <?php if ($pages > 1): ?>
          <nav class="d-flex justify-content-center align-items-center gap-3 mt-4" aria-label="Pages">
            <?php if ($page > 1): ?><a href="<?= e($pageUrl(min($page - 1, $pages))) ?>" class="btn btn-sm btn-light mb-0">Précédent</a><?php endif; ?>
            <span class="small">Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= e($pageUrl($page + 1)) ?>" class="btn btn-sm btn-light mb-0">Suivant</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
