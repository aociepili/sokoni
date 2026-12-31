<?php

// Fiche d'un fournisseur : ce qu'on lui doit, achat par achat.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/purchase_repository.php';

requireLogin();
requirePermission('supplier.read');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'supplier/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Fournisseur introuvable');
    redirect('suppliers/index.php');
}
$supplier = $response['data'];
$debts = array_filter($supplier['debts'], fn($debt) => $debt['balance'] > 0);
$credits = array_filter($supplier['debts'], fn($debt) => $debt['balance'] < 0);

// Par défaut les dettes en cours ; ?all=1 ajoute celles déjà réglées et les avoirs
$all = ($_GET['all'] ?? '') === '1';
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));
$accountList = apiRequest('GET', 'supplier/accounts', ['supplier_id' => $id, 'page' => $page, 'limit' => 25] + ($all ? [] : ['unpaid' => 1]));
$accounts = $accountList['data']['data'] ?? [];
$pages = max(1, (int) ceil(($accountList['data']['total'] ?? 0) / 25));
$pageUrl = fn(int $number) => url('suppliers/view.php?' . http_build_query(['id' => $id] + ($all ? ['all' => 1] : []) + ['page' => $number]));
$showSupplier = false;
$canManage = hasPermission('supplier.manage');

$pageTitle = $supplier['name'];
$activeNav = 'suppliers';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('suppliers/index.php') ?>">← Fournisseurs</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0"><?= e($supplier['name']) ?><?php if (!$supplier['is_active']): ?> <span class="badge bg-white text-dark border ms-2">Désactivé</span><?php endif; ?></h2>
  <div class="d-flex flex-wrap gap-2">
    <?php if (canReadPurchases()): ?>
      <a href="<?= url("purchases/index.php?supplier_id=$id") ?>" class="btn btn-light mb-0">Ses achats</a>
    <?php endif; ?>
    <?php if ($canManage): ?>
      <a href="<?= url("suppliers/edit.php?id=$id") ?>" class="btn btn-light mb-0"><i class="mdi mdi-pencil"></i> Modifier</a>
    <?php endif; ?>
    <?php if ($supplier['is_active'] && canReadPurchases() && hasPermission('purchase.create')): ?>
      <a href="<?= url("purchases/create.php?supplier_id=$id") ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouvel achat</a>
    <?php endif; ?>
  </div>
</div>

<div class="row">
  <div class="col-xl-4 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <p class="mb-1">Vous lui devez</p>
        <?php foreach ($debts as $debt): ?>
          <p class="h3 fw-bold mb-1"><?= e(money($debt['balance'], $debt['currency'])) ?></p>
        <?php endforeach; ?>
        <?php if (!$debts): ?><p class="h3 fw-bold mb-1">Rien</p><?php endif; ?>
        <?php foreach ($credits as $credit): ?>
          <p class="text-success mb-1">Il vous doit <?= e(money(abs($credit['balance']), $credit['currency'])) ?> (avoir)</p>
        <?php endforeach; ?>

        <?php $contacts = array_filter(['Société' => $supplier['company_name'], 'Téléphone' => $supplier['phone'], 'Email' => $supplier['email'], 'Adresse' => $supplier['address'], "Numéro d'impôt" => $supplier['tax_number'], 'Notes' => $supplier['notes']]); ?>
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
            <form method="post" action="<?= url('suppliers/action.php') ?>">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <button type="submit" name="action" value="<?= $supplier['is_active'] ? 'desactive' : 'active' ?>" class="btn btn-sm btn-light mb-0"><?= $supplier['is_active'] ? 'Désactiver' : 'Activer' ?></button>
            </form>
            <form method="post" action="<?= url('suppliers/action.php') ?>" data-confirm="Supprimer le fournisseur « <?= e($supplier['name']) ?> » ?">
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
          <h3 class="h6 fw-bold mb-0"><?= $all ? 'Tous les achats reçus' : 'Dettes en cours' ?></h3>
          <a href="<?= url("suppliers/view.php?id=$id" . ($all ? '' : '&all=1')) ?>" class="small"><?= $all ? 'Seulement en cours' : 'Voir aussi les dettes réglées' ?></a>
        </div>
        <?php if ($accountList['error']): ?>
          <div class="alert alert-danger" role="alert"><?= e($accountList['error']) ?></div>
        <?php elseif ($accounts): ?>
          <?php require __DIR__ . '/_accounts.php'; ?>
        <?php else: ?>
          <p class="text-muted text-center py-5 mb-0"><?= $all ? "Vous n'avez encore rien reçu de ce fournisseur." : 'Vous ne devez rien à ce fournisseur.' ?></p>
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
