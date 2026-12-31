<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();
requirePermission('user.read');

$filters = getFilters(['active']);
$response = apiRequest('GET', 'user/readAll');
$users = $response['data']['data'] ?? [];
if (in_array($filters['active'] ?? '', ['0', '1'], true)) {
    $users = array_filter($users, fn($user) => (string) (int) $user['is_active'] === $filters['active']);
}
usort($users, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));

$total = count($users);
$pages = max(1, (int) ceil($total / 25));
$page = min($pages, max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1)));
$users = array_slice($users, ($page - 1) * 25, 25);
$pageUrl = fn(int $number) => url('users/index.php?' . http_build_query($filters + ['page' => $number]));
$canUpdate = hasPermission('user.update') && hasPermission('role.read');

$pageTitle = 'Utilisateurs';
$activeNav = 'users';
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
  <h2 class="h4 fw-bold mb-0">Utilisateurs</h2>
  <div class="d-flex flex-wrap gap-2">
    <?php if (hasPermission('role.read')): ?>
      <a href="<?= url('roles/index.php') ?>" class="btn btn-light mb-0">Rôles</a>
    <?php endif; ?>
    <?php if (hasPermission('user.create') && hasPermission('role.read')): ?>
      <a href="<?= url('users/create.php') ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouvel utilisateur</a>
    <?php endif; ?>
  </div>
</div>

<div class="card card-rounded">
  <div class="card-body">
    <div class="d-flex flex-wrap gap-2 mb-3">
      <?php foreach (['' => 'Tous', '1' => 'Actifs', '0' => 'Désactivés'] as $value => $label): ?>
        <a href="<?= url('users/index.php' . ($value === '' ? '' : "?active=$value")) ?>" class="btn btn-sm mb-0 <?= (string) $value === ($filters['active'] ?? '') ? 'btn-primary text-white' : 'btn-light' ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($response['error']): ?>
      <div class="alert alert-danger" role="alert"><?= e($response['error']) ?></div>
    <?php elseif ($users): ?>
      <p class="small text-muted mb-1"><?= e(number($total)) ?> utilisateur<?= $total > 1 ? 's' : '' ?></p>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Nom</th><th>Rôle</th><th>Téléphone</th><th>Dernière connexion</th></tr></thead>
          <tbody>
            <?php foreach ($users as $user): ?>
              <?php $roles = array_column(apiRequest('GET', 'user/readById', ['id' => $user['id']])['data']['roles'] ?? [], 'name'); ?>
              <tr>
                <td class="text-wrap">
                  <?php if ($canUpdate): ?><a href="<?= url('users/edit.php?id=' . (int) $user['id']) ?>" class="fw-bold"><?= e($user['name']) ?></a><?php else: ?><strong><?= e($user['name']) ?></strong><?php endif; ?>
                  <?php if ((int) $user['id'] === (int) currentUser()['id']): ?><span class="text-muted">(vous)</span><?php endif; ?>
                  <?php if (!$user['is_active']): ?><span class="badge bg-white text-dark border ms-1">Désactivé</span><?php endif; ?>
                  <small class="d-block text-muted"><?= e($user['username']) ?></small>
                </td>
                <td class="text-wrap"><?= $roles ? e(implode(', ', $roles)) : '<span class="text-danger">Aucun</span>' ?></td>
                <td class="text-nowrap"><?= e($user['phone'] ?? '—') ?></td>
                <td class="text-nowrap"><?= $user['last_login_at'] ? e(date('d/m/Y H:i', strtotime($user['last_login_at']))) : 'Jamais' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p class="text-muted text-center py-5 mb-0">Aucun utilisateur dans cette liste.</p>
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

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
