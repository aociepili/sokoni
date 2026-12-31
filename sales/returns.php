<?php

// Liste des retours clients. Un retour se fait depuis la vente (return.php).

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/sale_repository.php';

requireLogin();
requirePermission('sale.read');

$filters = getFilters(['date_from', 'date_to']);
$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));
$response = apiRequest('GET', 'sale_return/readAll', $filters + ['page' => $page, 'limit' => 25]);
$returns = $response['data']['data'] ?? [];
$total = $response['data']['total'] ?? 0;
$pages = max(1, (int) ceil($total / 25));
$pageUrl = fn(int $number) => url('sales/returns.php?' . http_build_query($filters + ['page' => $number]));

$pageTitle = 'Retours clients';
$activeNav = 'sales';
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('sales/index.php') ?>">← Ventes</a></p>
<h2 class="h4 fw-bold mb-1">Retours clients</h2>
<?php if (hasPermission('sale.return')): ?><p class="text-muted">Pour reprendre un produit, ouvrez la vente dans la liste des <a href="<?= url('sales/index.php') ?>">ventes</a>, puis « Retour client ».</p><?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="get" action="<?= url('sales/returns.php') ?>" class="row g-2 align-items-end mb-3">
      <div class="col-6 col-md-3">
        <label for="date_from" class="small mb-1">Du</label>
        <input type="date" id="date_from" name="date_from" class="form-control form-control-sm" value="<?= e($filters['date_from'] ?? '') ?>">
      </div>
      <div class="col-6 col-md-3">
        <label for="date_to" class="small mb-1">Au</label>
        <input type="date" id="date_to" name="date_to" class="form-control form-control-sm" value="<?= e($filters['date_to'] ?? '') ?>">
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button type="submit" class="btn btn-sm btn-primary text-white mb-0">Filtrer</button>
        <?php if ($filters): ?><a href="<?= url('sales/returns.php') ?>" class="btn btn-sm btn-light mb-0">Effacer</a><?php endif; ?>
      </div>
    </form>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e(saleError($response['error'])) ?></div>
    <?php elseif ($returns): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> retour<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Vente</th><th class="text-end">Montant</th><th class="text-end">Remboursé</th><th>Retour</th><th>Client</th><th>Motif</th></tr></thead>
          <tbody>
            <?php foreach ($returns as $return): ?>
              <tr>
                <td class="text-nowrap"><a href="<?= url('sales/view.php?id=' . (int) $return['sale_id']) ?>" class="fw-bold"><?= e($return['sale_reference']) ?></a></td>
                <td class="text-end text-nowrap"><?= e(money($return['total_amount'], $return['currency'])) ?></td>
                <td class="text-end text-nowrap"><?= $return['refund_amount'] > 0 ? e(money($return['refund_amount'], $return['currency'])) : '—' ?></td>
                <td class="text-nowrap"><?= e($return['reference']) ?><small class="d-block text-muted"><?= e(shortDate($return['return_date'])) ?></small></td>
                <td class="text-wrap"><?= e($return['customer_name'] ?? '—') ?></td>
                <td class="text-wrap"><?= e($return['reason']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0"><?= $filters || $page > 1 ? 'Aucun retour sur cette période.' : 'Aucun retour pour le moment.' ?></p>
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

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
