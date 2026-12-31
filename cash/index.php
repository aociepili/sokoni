<?php

// Mes caisses ouvertes, et toutes celles de la boutique avec le droit cash.manage.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cash_repository.php';

requireLogin();
requirePermission('cash.use');

$shop = currentShop();
$current = apiRequest('GET', 'cash_session/current');
$mine = $current['data']['data'] ?? [];
$closedCash = isset($shop['currency_id']) && $current['error'] === null
    ? array_filter(getSaleCurrencies($shop), fn($currency) => !in_array($currency['id'], array_map('intval', array_column($mine, 'currency_id')), true))
    : [];
$openBack = '';

$canManage = hasPermission('cash.manage');
if ($canManage) {
    $filters = getFilters(['status']);
    $page = max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1));
    $response = apiRequest('GET', 'cash_session/readAll', $filters + ['page' => $page, 'limit' => 25]);
    $sessions = $response['data']['data'] ?? [];
    $total = $response['data']['total'] ?? 0;
    $pages = max(1, (int) ceil($total / 25));
    $pageUrl = fn(int $number) => url('cash/index.php?' . http_build_query($filters + ['page' => $number]));
}

$pageTitle = 'Caisse';
$activeNav = 'cash';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-3">Ma caisse</h2>

<?php if ($current['error']): ?>
  <div class="alert alert-danger" role="alert"><?= e($current['error']) ?></div>
<?php endif; ?>

<?php if ($mine): ?>
  <div class="row">
    <?php foreach ($mine as $session): ?>
      <div class="col-md-6 col-xl-4 grid-margin">
        <div class="card card-rounded">
          <div class="card-body">
            <p class="mb-1">La caisse doit contenir</p>
            <p class="h3 fw-bold"><?= e(money($session['expected_amount'], $session['currency'])) ?></p>
            <p class="text-muted small mb-3">Ouverte le <?= e(shortDate($session['opened_at'])) ?> à <?= e(substr($session['opened_at'], 11, 5)) ?> avec <?= e(money($session['opening_amount'], $session['currency'])) ?></p>
            <a href="<?= url('cash/view.php?id=' . (int) $session['id']) ?>" class="btn btn-primary text-white mb-0">Mouvements et fermeture</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php if ($closedCash): ?>
  <div class="card card-rounded grid-margin">
    <div class="card-body">
      <h3 class="h6 fw-bold"><?= $mine ? 'Ouvrir une caisse dans une autre devise' : 'Vous n\'avez pas de caisse ouverte' ?></h3>
      <?php require __DIR__ . '/_open_form.php'; ?>
    </div>
  </div>
<?php endif; ?>

<?php if ($canManage): ?>
  <h2 class="h4 fw-bold mb-3 mt-2">Toutes les caisses</h2>
  <div class="card card-rounded">
    <div class="card-body">
      <form method="get" action="<?= url('cash/index.php') ?>" class="row g-2 align-items-end mb-3">
        <div class="col-6 col-md-3">
          <label for="status" class="small mb-1">État</label>
          <select id="status" name="status" class="form-control form-control-sm text-dark bg-white">
            <option value="">Toutes</option>
            <option value="open"<?= ($filters['status'] ?? '') === 'open' ? ' selected' : '' ?>>Ouvertes</option>
            <option value="closed"<?= ($filters['status'] ?? '') === 'closed' ? ' selected' : '' ?>>Fermées</option>
          </select>
        </div>
        <div class="col-6 col-md-3"><button type="submit" class="btn btn-sm btn-primary text-white mb-0">Filtrer</button></div>
      </form>

      <?php if ($response['error']): ?>
        <div class="alert alert-danger" role="alert"><?= e($response['error']) ?></div>
      <?php elseif ($sessions): ?>
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>Caisse</th>
                <th>Écart</th>
                <th class="text-end">Attendu</th>
                <th class="text-end">Compté</th>
                <th>Ouverture</th>
                <th>Fermeture</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($sessions as $session): ?>
                <?php $isOpen = $session['status'] === 'open'; ?>
                <?php [$color, $difference] = $isOpen ? ['', ''] : cashDifference($session['difference'], $session['currency']); ?>
                <tr>
                  <td class="text-nowrap">
                    <a href="<?= url('cash/view.php?id=' . (int) $session['id']) ?>" class="d-block fw-bold"><?= e($session['reference']) ?></a>
                    <small class="text-muted"><?= e($session['user_name']) ?></small>
                  </td>
                  <td class="text-nowrap"><?php if ($isOpen): ?><span class="badge badge-opacity-success">Ouverte</span><?php else: ?><span class="<?= $color ?>"><?= e($difference) ?></span><?php endif; ?></td>
                  <td class="text-end text-nowrap"><?= e(money($session['expected_amount'], $session['currency'])) ?></td>
                  <td class="text-end text-nowrap"><?= $isOpen ? '—' : e(money($session['closing_amount'], $session['currency'])) ?></td>
                  <td class="text-nowrap"><?= e(shortDate($session['opened_at'])) ?> <?= e(substr($session['opened_at'], 11, 5)) ?></td>
                  <td class="text-nowrap"><?= $isOpen ? '—' : e(shortDate($session['closed_at']) . ' ' . substr($session['closed_at'], 11, 5)) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-muted text-center py-5 mb-0"><?= $filters || $page > 1 ? 'Aucune caisse ne correspond.' : 'Aucune caisse pour le moment.' ?></p>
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
<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
