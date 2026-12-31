<?php

// Fiche d'un utilisateur : ses coordonnées, ses rôles, son mot de passe et l'accès à son compte.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();
foreach (['user.read', 'user.update', 'role.read'] as $permission) {
    requirePermission($permission);
}

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'user/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Utilisateur introuvable');
    redirect('users/index.php');
}
$user = $response['data'];
$isSelf = $id === (int) currentUser()['id'];
if (!coversPermissions($user['permissions'])) {
    flashSet('danger', "{$user['name']} a plus de droits que vous : vous ne pouvez pas modifier son compte.");
    redirect('users/index.php');
}

$input = $user;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = userInput();
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['name'] === '' => 'Saisissez le nom.',
        $input['username'] === '' => "Saisissez le nom d'utilisateur.",
        default => apiRequest('POST', 'user/update', ['id' => $id] + $input)['error'],
    };
    if ($error === null) {
        flashSet('success', 'Utilisateur enregistré.');
        redirect("users/edit.php?id=$id");
    }
    $error = userError($error);
}
$roles = $isSelf ? [] : getAssignableRoles();
$userRoles = array_map('intval', array_column($user['roles'], 'id'));

$pageTitle = $user['name'];
$activeNav = 'users';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('users/index.php') ?>">← Utilisateurs</a></p>
<h2 class="h4 fw-bold mb-3"><?= e($user['name']) ?><?php if (!$user['is_active']): ?> <span class="badge bg-white text-dark border ms-2">Désactivé</span><?php endif; ?></h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="row">
  <div class="col-lg-7 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <form method="post">
          <?= csrfField() ?>
          <?php require __DIR__ . '/_form.php'; ?>
          <button type="submit" class="btn btn-primary text-white mb-0">Enregistrer</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <?php if ($isSelf): ?>
      <div class="card card-rounded mb-4">
        <div class="card-body">
          <h3 class="h6 fw-bold">Votre compte</h3>
          <p class="mb-2">Rôle : <?= e(implode(', ', array_column($user['roles'], 'name'))) ?></p>
          <p class="small text-muted">Vous ne pouvez pas changer votre propre rôle, ni désactiver votre compte.</p>
          <a href="<?= url('users/password.php') ?>" class="btn btn-sm btn-light mb-0">Changer mon mot de passe</a>
        </div>
      </div>
    <?php else: ?>
      <div class="card card-rounded mb-4">
        <div class="card-body">
          <h3 class="h6 fw-bold">Rôles</h3>
          <p class="small text-muted">Avec plusieurs rôles, ses droits s'additionnent.</p>
          <form method="post" action="<?= url('users/action.php') ?>" data-once>
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="roles">
            <?php foreach ($roles as $roleId => $role): ?>
              <label class="d-flex gap-2 border-top py-2 mb-0">
                <input type="checkbox" name="roles[]" value="<?= (int) $roleId ?>"<?= in_array((int) $roleId, $userRoles, true) ? ' checked' : '' ?>>
                <span><?= e($role['name']) ?><?php if ($role['description']): ?><small class="d-block text-muted"><?= e($role['description']) ?></small><?php endif; ?></span>
              </label>
            <?php endforeach; ?>
            <button type="submit" class="btn btn-sm btn-primary text-white mt-2 mb-0">Enregistrer les rôles</button>
          </form>
        </div>
      </div>

      <div class="card card-rounded mb-4">
        <div class="card-body">
          <h3 class="h6 fw-bold">Mot de passe oublié</h3>
          <form method="post" action="<?= url('users/action.php') ?>" data-once>
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="action" value="password">
            <label for="password" class="small">Nouveau mot de passe provisoire</label>
            <input type="text" id="password" name="password" class="form-control mb-2" minlength="<?= PASSWORD_LENGTH ?>" maxlength="72" required autocomplete="off" autocapitalize="none" spellcheck="false">
            <p class="small text-muted mb-2">Il sera déconnecté partout, puis se connectera avec ce mot de passe.</p>
            <button type="submit" class="btn btn-sm btn-light mb-0">Remplacer le mot de passe</button>
          </form>
        </div>
      </div>

      <div class="card card-rounded mb-4">
        <div class="card-body">
          <h3 class="h6 fw-bold">Accès</h3>
          <p class="small text-muted">Un compte désactivé ne peut plus se connecter. Son travail passé est conservé.</p>
          <div class="d-flex gap-2">
            <form method="post" action="<?= url('users/action.php') ?>" data-once<?php if ($user['is_active']): ?> data-confirm="Désactiver <?= e($user['name']) ?> ? Il sera déconnecté tout de suite."<?php endif; ?>>
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="action" value="<?= $user['is_active'] ? 'desactive' : 'active' ?>">
              <button type="submit" class="btn btn-sm btn-light mb-0"><?= $user['is_active'] ? 'Désactiver' : 'Activer' ?></button>
            </form>
            <?php if (hasPermission('user.delete')): ?>
              <form method="post" action="<?= url('users/action.php') ?>" data-once data-confirm="Supprimer l'utilisateur <?= e($user['name']) ?> ?">
                <?= csrfField() ?>
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-sm btn-light text-danger mb-0">Supprimer</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
