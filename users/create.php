<?php

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();
foreach (['user.read', 'user.create', 'role.read'] as $permission) {
    requirePermission($permission);
}

$roles = getAssignableRoles();
$error = null;
$input = ['name' => '', 'username' => '', 'phone' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = userInput();
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['name'] === '' => 'Saisissez le nom.',
        $input['username'] === '' => "Saisissez le nom d'utilisateur.",
        !isset($roles[postText('role_id')]) => 'Choisissez le rôle.',
        default => passwordError(postPassword()),
    };
    if ($error === null) {
        $response = apiRequest('POST', 'user/create', $input + ['role_id' => postText('role_id'), 'password' => postPassword()]);
        if ($response['status'] === 0 || $response['status'] >= 500) {
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez dans la liste si l'utilisateur est créé avant de recommencer.");
            redirect('users/index.php');
        }
        if ($response['error'] === null) {
            flashSet('success', "Utilisateur « {$input['name']} » créé. Donnez-lui son nom d'utilisateur ({$input['username']}) et son mot de passe.");
            redirect('users/index.php');
        }
        $error = userError($response['error']);
    }
}

$pageTitle = 'Nouvel utilisateur';
$activeNav = 'users';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('users/index.php') ?>">← Utilisateurs</a></p>
<h2 class="h4 fw-bold mb-3">Nouvel utilisateur</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded">
  <div class="card-body">
    <form method="post" data-once>
      <?= csrfField() ?>
      <?php require __DIR__ . '/_form.php'; ?>
      <div class="row">
        <div class="col-md-6 form-group">
          <label for="role_id">Rôle *</label>
          <select id="role_id" name="role_id" class="form-control text-dark bg-white" required>
            <option value="">Choisir</option>
            <?php foreach ($roles as $roleId => $role): ?>
              <option value="<?= (int) $roleId ?>"<?= (string) $roleId === postText('role_id') ? ' selected' : '' ?>><?= e($role['name'] . ($role['description'] ? " : {$role['description']}" : '')) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="text-muted">Le rôle décide de ce qu'il peut voir et faire.<?php if (hasPermission('role.manage')): ?> <a href="<?= url('roles/create.php') ?>">Créer un rôle</a><?php endif; ?></small>
        </div>
        <div class="col-md-6 form-group">
          <label for="password">Mot de passe provisoire *</label>
          <input type="text" id="password" name="password" class="form-control" minlength="<?= PASSWORD_LENGTH ?>" maxlength="72" required autocomplete="off" autocapitalize="none" spellcheck="false">
          <small class="text-muted"><?= PASSWORD_LENGTH ?> caractères au moins. Il pourra le changer depuis son menu, en haut à droite.</small>
        </div>
      </div>
      <button type="submit" class="btn btn-primary text-white">Créer l'utilisateur</button>
      <a href="<?= url('users/index.php') ?>" class="btn btn-light">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
