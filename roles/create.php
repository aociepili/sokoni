<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();
requirePermission('role.read');
requirePermission('role.manage');

// On ne peut donner que les droits qu'on a soi-même
$groups = array_filter(array_map(fn($permissions) => array_filter($permissions, fn($permission) => hasPermission($permission['slug'])), getPermissionGroups()));
$ids = array_column(array_merge(...array_values($groups)), 'id', 'slug');

$model = ROLE_MODELS[getFilters(['model'])['model'] ?? ''] ?? ['', '', []];
$input = ['name' => $model[0], 'description' => $model[1]];
$checked = array_map('intval', array_values(array_intersect_key($ids, array_flip($model[2]))));
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = ['name' => postText('name'), 'description' => postText('description')];
    $checked = array_values(array_intersect(postIds('permissions'), array_map('intval', $ids)));
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['name'] === '' => 'Saisissez le nom du rôle.',
        !$checked => 'Cochez au moins un droit.',
        default => null,
    };
    if ($error === null) {
        $response = apiRequest('POST', 'role/create', $input);
        if ($response['status'] === 0 || $response['status'] >= 500) {
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez dans la liste si le rôle est créé avant de recommencer.");
            redirect('roles/index.php');
        }
        $error = $response['error'] === null ? null : userError($response['error']);
    }
    if ($error === null) {
        $id = (int) $response['data']['id'];
        $error = applyChanges([], $checked, 'role/addPermission', 'role/removePermission', fn($permissionId) => ['role_id' => $id, 'permission_id' => $permissionId]);
        if ($error !== null) {
            flashSet('warning', "Le rôle est créé, mais il lui manque des droits ($error). Vérifiez les cases ci-dessous puis enregistrez.");
            redirect("roles/edit.php?id=$id");
        }
        flashSet('success', "Rôle « {$input['name']} » créé.");
        redirect('roles/index.php');
    }
}

$readonly = false;
$pageTitle = 'Nouveau rôle';
$activeNav = 'roles';
$pageScripts = ['js/forms.js', 'js/roles.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('roles/index.php') ?>">← Rôles</a></p>
<h2 class="h4 fw-bold mb-3">Nouveau rôle</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-4">
      <span>Partir d'un modèle :</span>
      <?php foreach (ROLE_MODELS as $key => [$name]): ?>
        <a href="<?= url("roles/create.php?model=$key") ?>" class="btn btn-sm mb-0 <?= $name === $model[0] ? 'btn-primary text-white' : 'btn-light' ?>"><?= e($name) ?></a>
      <?php endforeach; ?>
    </div>
    <form method="post" data-once>
      <?= csrfField() ?>
      <?php require __DIR__ . '/_form.php'; ?>
      <button type="submit" class="btn btn-primary text-white mb-0">Créer le rôle</button>
      <a href="<?= url('roles/index.php') ?>" class="btn btn-light mb-0">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
