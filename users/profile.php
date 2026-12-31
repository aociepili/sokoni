<?php

// Modifier ses propres coordonnées. Ouvert à tous les utilisateurs connectés.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();

$user = currentUser();
$input = $user;
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = array_map('postText', ['name' => 'name', 'phone' => 'phone', 'email' => 'email']);
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['name'] === '' => 'Saisissez votre nom.',
        default => apiRequest('POST', 'user/updateProfile', $input)['error'],
    };
    if ($error === null) {
        flashSet('success', 'Vos informations sont enregistrées.');
        redirect('users/profile.php');
    }
    $error = $error === 'Cette valeur existe déjà' ? 'Cet email est déjà utilisé par un autre utilisateur.' : userError($error);
}

$pageTitle = 'Mes informations';
$activeNav = '';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-3">Modifier mes informations</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded" style="max-width: 480px">
  <div class="card-body">
    <form method="post" data-once>
      <?= csrfField() ?>
      <div class="form-group">
        <label for="name">Nom complet *</label>
        <input type="text" id="name" name="name" class="form-control" maxlength="150" required autocomplete="name" value="<?= e($input['name']) ?>">
      </div>
      <div class="form-group">
        <label for="phone">Téléphone</label>
        <input type="tel" id="phone" name="phone" class="form-control" maxlength="30" autocomplete="tel" value="<?= e($input['phone']) ?>">
      </div>
      <div class="form-group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" class="form-control" maxlength="150" autocomplete="email" value="<?= e($input['email']) ?>">
      </div>
      <p class="small text-muted">Vous vous connectez avec le nom d'utilisateur <strong><?= e($user['username']) ?></strong>. Seul un administrateur peut le changer, ainsi que votre rôle.</p>
      <button type="submit" class="btn btn-primary text-white mb-0">Enregistrer</button>
      <a href="<?= url('index.php') ?>" class="btn btn-light mb-0">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
