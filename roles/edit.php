<?php

// Un rôle et ses droits. En lecture seule pour un rôle fourni, plus fort que le sien, ou qu'on a soi-même.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();
requirePermission('role.read');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'role/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Rôle introuvable');
    redirect('roles/index.php');
}
$role = $response['data'];
$slugs = array_column($role['permissions'], 'slug');
$before = array_map('intval', array_column($role['permissions'], 'id'));

$reason = match (true) {
    !hasPermission('role.manage') => '',
    $role['shop_id'] === null => "Ce rôle est fourni avec l'application : il ne se modifie pas. Créez plutôt un nouveau rôle.",
    !coversPermissions($slugs) => 'Ce rôle a plus de droits que vous : vous ne pouvez pas le modifier.',
    isOwnRole($id) => "C'est votre propre rôle : demandez à un autre administrateur de le modifier.",
    default => null,
};
$readonly = $reason !== null;

// En lecture, les droits du rôle seulement ; sinon ceux qu'on peut donner
$groups = array_filter(array_map(
    fn($permissions) => array_filter($permissions, fn($permission) => $readonly ? in_array($permission['slug'], $slugs, true) : hasPermission($permission['slug'])),
    getPermissionGroups()
));
$input = $role;
$checked = $before;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePermission('role.manage');
    $input = ['name' => postText('name'), 'description' => postText('description')];
    $checked = postIds('permissions');
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $readonly => $reason,
        $input['name'] === '' => 'Saisissez le nom du rôle.',
        !$checked => 'Cochez au moins un droit.',
        default => apiRequest('POST', 'role/update', ['id' => $id] + $input)['error'],
    };
    if ($error === null) {
        $error = applyChanges($before, $checked, 'role/addPermission', 'role/removePermission', fn($permissionId) => ['role_id' => $id, 'permission_id' => $permissionId]);
        if ($error !== null) {
            flashSet('warning', "Une partie seulement des changements est enregistrée ($error). Vérifiez les cases ci-dessous.");
            redirect("roles/edit.php?id=$id");
        }
        flashSet('success', "Rôle « {$input['name']} » enregistré. Ses utilisateurs ont déjà leurs nouveaux droits.");
        redirect('roles/index.php');
    }
    $error = userError($error);
}

$pageTitle = $role['name'];
$activeNav = 'roles';
$pageScripts = ['js/forms.js', 'js/roles.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('roles/index.php') ?>">← Rôles</a></p>
<h2 class="h4 fw-bold mb-3"><?= e($role['name']) ?></h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($reason): ?><div class="alert alert-info text-dark"><?= e($reason) ?></div><?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="post" id="role-form"<?= $readonly ? '' : ' data-once' ?>>
      <?= csrfField() ?>
      <?php require __DIR__ . '/_form.php'; ?>
      <?php if (!$readonly): ?>
        <button type="submit" class="btn btn-primary text-white mb-0">Enregistrer</button>
        <a href="<?= url('roles/index.php') ?>" class="btn btn-light mb-0">Annuler</a>
      <?php endif; ?>
    </form>
    <?php if (!$readonly): ?>
      <form method="post" action="<?= url('roles/delete.php') ?>" class="border-top mt-4 pt-3" data-once data-confirm="Supprimer le rôle « <?= e($role['name']) ?> » ?">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <button type="submit" class="btn btn-sm btn-light text-danger mb-0">Supprimer ce rôle</button>
      </form>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
