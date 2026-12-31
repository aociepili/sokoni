<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();
requirePermission('role.read');

$roles = getRoles();

$pageTitle = 'Rôles';
$activeNav = 'roles';
require __DIR__ . '/../includes/layout_header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-1">
  <h2 class="h4 fw-bold mb-0">Rôles</h2>
  <?php if (hasPermission('role.manage')): ?>
    <a href="<?= url('roles/create.php') ?>" class="btn btn-primary text-white mb-0"><i class="mdi mdi-plus"></i> Nouveau rôle</a>
  <?php endif; ?>
</div>
<p class="text-muted">Un rôle est une liste de droits. Donnez-le ensuite à vos utilisateurs.</p>

<div class="card card-rounded">
  <div class="card-body">
    <?php if ($roles): ?>
      <div class="table-responsive">
        <table class="table mb-0">
          <thead><tr><th>Rôle</th><th class="text-end">Droits</th></tr></thead>
          <tbody>
            <?php foreach ($roles as $roleId => $role): ?>
              <tr>
                <td class="text-wrap">
                  <a href="<?= url('roles/edit.php?id=' . (int) $roleId) ?>" class="fw-bold"><?= e($role['name']) ?></a>
                  <?php if ($role['shop_id'] === null): ?><span class="badge bg-white text-dark border ms-1">Fourni avec l'application</span><?php endif; ?>
                  <?php if ($role['description']): ?><small class="d-block text-muted"><?= e($role['description']) ?></small><?php endif; ?>
                </td>
                <td class="text-end"><?= count($role['permissions']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <div class="alert alert-danger mb-0" role="alert">Le service est indisponible pour le moment. Réessayez dans quelques instants.</div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
