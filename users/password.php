<?php

// Changer son propre mot de passe. Ouvert à tous les utilisateurs connectés.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/user_repository.php';

requireLogin();

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = postPassword();
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        postPassword('old_password') === '' => 'Saisissez votre mot de passe actuel.',
        passwordError($password) !== null => passwordError($password),
        $password !== postPassword('confirmation') => 'Les deux nouveaux mots de passe sont différents.',
        default => apiRequest('POST', 'user/updatePassword', ['old_password' => postPassword('old_password'), 'password' => $password])['error'],
    };
    if ($error === null) {
        // L'API a fermé toutes les sessions de ce compte : on rouvre celle-ci
        if (loginUser(currentUser()['username'], $password) !== null) {
            clearSession();
            $_SESSION['login_message'] = 'Mot de passe changé. Connectez-vous avec le nouveau.';
            redirect('login.php');
        }
        flashSet('success', 'Mot de passe changé. Vos autres appareils sont déconnectés.');
        redirect('index.php');
    }
    $error = $error === "L'ancien mot de passe est incorrect" ? 'Le mot de passe actuel est incorrect.' : userError($error);
}

$pageTitle = 'Mon mot de passe';
$activeNav = '';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-3">Changer mon mot de passe</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<div class="card card-rounded" style="max-width: 480px">
  <div class="card-body">
    <form method="post" data-once>
      <?= csrfField() ?>
      <input type="text" name="username" autocomplete="username" value="<?= e(currentUser()['username']) ?>" hidden>
      <div class="form-group">
        <label for="old_password">Mot de passe actuel</label>
        <input type="password" id="old_password" name="old_password" class="form-control" required autocomplete="current-password">
      </div>
      <div class="form-group">
        <label for="password">Nouveau mot de passe</label>
        <input type="password" id="password" name="password" class="form-control" minlength="<?= PASSWORD_LENGTH ?>" maxlength="72" required autocomplete="new-password">
        <small class="text-muted"><?= PASSWORD_LENGTH ?> caractères au moins.</small>
      </div>
      <div class="form-group">
        <label for="confirmation">Le nouveau, encore une fois</label>
        <input type="password" id="confirmation" name="confirmation" class="form-control" maxlength="72" required autocomplete="new-password">
      </div>
      <button type="submit" class="btn btn-primary text-white mb-0">Changer</button>
      <a href="<?= url('index.php') ?>" class="btn btn-light mb-0">Annuler</a>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
