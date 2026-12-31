<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/count_repository.php';

requireLogin();
requirePermission('stock.read');

$page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));
$response = apiRequest('GET', 'stock_count/readAll', ['page' => $page, 'limit' => 25]);
$counts = $response['data']['data'] ?? [];
$pages = max(1, (int) ceil(($response['data']['total'] ?? 0) / 25));
$canCount = hasPermission('stock.count');

$pageTitle = 'Inventaires';
$activeNav = 'counts';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-3">Inventaires</h2>

<?php if ($canCount): ?>
  <div class="card card-rounded mb-4">
    <div class="card-body">
      <h3 class="h6 fw-bold">Compter mes produits</h3>
      <p class="small text-muted">Vous comptez à votre rythme, en plusieurs fois si besoin. Le stock ne change qu'à la validation.</p>
      <form method="post" action="<?= url('counts/action.php') ?>" class="d-flex flex-wrap align-items-end gap-2" data-once>
        <?= csrfField() ?>
        <input type="hidden" name="action" value="create">
        <div style="flex: 1 1 220px; max-width: 420px">
          <label for="notes" class="small mb-1">Note (facultatif)</label>
          <input type="text" id="notes" name="notes" class="form-control" maxlength="255" placeholder="Exemple : fin d'année, rayon boissons" autocomplete="off">
        </div>
        <button type="submit" class="btn btn-primary text-white mb-0">Commencer un inventaire</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <?php if ($response['error']): ?>
      <div class="alert alert-danger mb-0" role="alert"><?= e($response['error']) ?></div>
    <?php elseif ($counts): ?>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Inventaire</th><th>État</th><th>Note</th><th>Commencé par</th></tr></thead>
          <tbody>
            <?php foreach ($counts as $count): ?>
              <?php [$badge, $label] = COUNT_STATES[$count['status']]; ?>
              <tr>
                <td class="text-nowrap">
                  <a href="<?= url('counts/view.php?id=' . (int) $count['id']) ?>" class="fw-bold"><?= e($count['reference']) ?></a>
                  <small class="d-block text-muted"><?= e(shortDate($count['count_date'])) ?></small>
                </td>
                <td>
                  <span class="badge <?= $badge ?>"><?= $label ?></span>
                  <?php if ($canCount && isCountOpen($count)): ?><div class="mt-1"><a href="<?= url('counts/count.php?id=' . (int) $count['id']) ?>" class="btn btn-sm btn-primary text-white mb-0" aria-label="Compter pour <?= e($count['reference']) ?>">Compter</a></div><?php endif; ?>
                </td>
                <td class="text-wrap"><?= e($count['notes'] ?? '—') ?></td>
                <td class="text-wrap"><?= e($count['created_by_name']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">Aucun inventaire pour le moment.</p>
    <?php endif; ?>

    <?php if ($pages > 1): ?>
      <nav class="d-flex justify-content-center align-items-center gap-3 mt-4" aria-label="Pages">
        <?php if ($page > 1): ?><a href="<?= url('counts/index.php?page=' . min($page - 1, $pages)) ?>" class="btn btn-sm btn-light mb-0">Précédent</a><?php endif; ?>
        <span class="small">Page <?= $page ?> sur <?= $pages ?></span>
        <?php if ($page < $pages): ?><a href="<?= url('counts/index.php?page=' . ($page + 1)) ?>" class="btn btn-sm btn-light mb-0">Suivant</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
