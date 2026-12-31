<?php

// Un inventaire : ses écarts, puis sa validation ou son annulation.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/count_repository.php';

requireLogin();
requirePermission('stock.read');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'stock_count/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Inventaire introuvable');
    redirect('counts/index.php');
}
$count = $response['data'];
$items = $count['items'];
$isOpen = isCountOpen($count);
[$badge, $label] = COUNT_STATES[$count['status']];

$less = count(array_filter($items, fn($item) => $item['difference'] < 0));
$more = count(array_filter($items, fn($item) => $item['difference'] > 0));

// Produits pas encore comptés : à la validation, leur stock ne bouge pas
$left = 0;
if ($isOpen) {
    $total = apiRequest('GET', 'stock/readAll', ['limit' => 1])['data']['total'] ?? 0;
    $left = max(0, $total - count($items));
}

// Par défaut les écarts seulement ; ?all=1 montre tous les produits comptés
$all = ($_GET['all'] ?? '') === '1';
$rows = $all ? $items : array_values(array_filter($items, fn($item) => $item['difference'] != 0));
$pages = max(1, (int) ceil(count($rows) / 50));
$page = min($pages, max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1)));
$rows = array_slice($rows, ($page - 1) * 50, 50);
$pageUrl = fn(int $number) => url('counts/view.php?' . http_build_query(['id' => $id] + ($all ? ['all' => 1] : []) + ['page' => $number]));

$pageTitle = $count['reference'];
$activeNav = 'counts';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('counts/index.php') ?>">← Inventaires</a></p>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0"><?= e($count['reference']) ?> <span class="badge <?= $badge ?> ms-2"><?= $label ?></span></h2>
  <?php if ($isOpen && hasPermission('stock.count')): ?>
    <a href="<?= url("counts/count.php?id=$id") ?>" class="btn <?= $items ? 'btn-light' : 'btn-primary text-white' ?> mb-0"><?= $items ? 'Continuer le comptage' : 'Compter' ?></a>
  <?php endif; ?>
</div>

<div class="row">
  <div class="col-xl-4 order-xl-2 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <?php
        $lines = [
            'Produits comptés' => number(count($items)),
            'Justes' => number(count($items) - $less - $more),
            'En moins' => number($less),
            'En plus' => number($more),
        ] + ($isOpen ? ['Pas encore comptés' => number($left)] : []) + array_filter([
            'Date' => shortDate($count['count_date']),
            'Validé le' => $count['validated_at'] ? shortDate($count['validated_at']) : null,
            'Note' => $count['notes'],
        ]);
        ?>
        <?php foreach ($lines as $name => $value): ?>
          <div class="d-flex justify-content-between gap-3 border-bottom py-2"><span class="text-muted text-nowrap"><?= $name ?></span><span class="text-end" style="overflow-wrap: anywhere"><?= e($value) ?></span></div>
        <?php endforeach; ?>

        <?php if ($isOpen && hasPermission('stock.validate')): ?>
          <?php if ($items): ?>
            <p class="small text-muted mt-3">La validation corrige le stock selon les écarts et ne s'annule pas.<?php if ($left > 0): ?> Le stock des <?= $left > 1 ? e(number($left)) . ' produits non comptés' : 'produits non comptés' ?> ne changera pas.<?php endif; ?></p>
            <form method="post" action="<?= url('counts/action.php') ?>" data-once data-confirm="Valider l'inventaire <?= e($count['reference']) ?> ? Le stock de <?= $less + $more ?> produit(s) sera corrigé.<?= $left > 0 ? ' ' . $left . ' produit(s) ne sont pas comptés et ne changeront pas.' : '' ?>">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="action" value="validate">
              <button type="submit" class="btn btn-primary text-white w-100 mb-0">Valider l'inventaire</button>
            </form>
          <?php endif; ?>
          <form method="post" action="<?= url('counts/action.php') ?>" class="mt-3" data-once data-confirm="Annuler l'inventaire <?= e($count['reference']) ?> ? Les comptages ne serviront pas et le stock ne changera pas.">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="cancel">
            <button type="submit" class="btn btn-sm btn-light text-danger mb-0">Annuler l'inventaire</button>
          </form>
        <?php elseif ($isOpen): ?>
          <p class="small text-muted mt-3 mb-0">Un responsable doit valider cet inventaire pour corriger le stock.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-8 order-xl-1 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center gap-3 mb-2">
          <h3 class="h6 fw-bold mb-0"><?= $all ? 'Produits comptés' : 'Écarts' ?></h3>
          <?php if ($items): ?><a href="<?= url("counts/view.php?id=$id" . ($all ? '' : '&all=1')) ?>" class="small"><?= $all ? 'Seulement les écarts' : 'Voir tous les produits comptés' ?></a><?php endif; ?>
        </div>
        <?php if ($rows): ?>
          <div class="table-responsive">
            <table class="table mb-0">
              <thead><tr><th>Produit</th><th class="text-end">Écart</th><th class="text-end">Compté</th><th class="text-end">Attendu</th></tr></thead>
              <tbody>
                <?php foreach ($rows as $item): ?>
                  <tr>
                    <td class="text-wrap"><a href="<?= url('stock/movements.php?product_id=' . (int) $item['product_id']) ?>"><?= e($item['product_name']) ?></a></td>
                    <td class="text-end text-nowrap fw-bold<?= $item['difference'] < 0 ? ' text-danger' : '' ?>"><?= $item['difference'] == 0 ? 'Juste' : e(differenceText($item['difference'], $item['unit'])) ?></td>
                    <td class="text-end text-nowrap"><?= e(quantity($item['physical_quantity'], $item['unit'])) ?></td>
                    <td class="text-end text-nowrap"><?= e(quantity($item['theoretical_quantity'], $item['unit'])) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="text-muted text-center py-5 mb-0"><?= $items ? 'Aucun écart : le stock compté est juste.' : 'Aucun produit compté pour le moment.' ?></p>
        <?php endif; ?>
        <?php if ($pages > 1): ?>
          <nav class="d-flex justify-content-center align-items-center gap-3 mt-4" aria-label="Pages">
            <?php if ($page > 1): ?><a href="<?= e($pageUrl($page - 1)) ?>" class="btn btn-sm btn-light mb-0">Précédent</a><?php endif; ?>
            <span class="small">Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= e($pageUrl($page + 1)) ?>" class="btn btn-sm btn-light mb-0">Suivant</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
