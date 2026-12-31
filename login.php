<?php

require_once __DIR__ . '/includes/auth.php';

startSession();

if (currentUser()) {
    redirect('index.php');
}

$message = $_SESSION['login_message'] ?? null;
unset($_SESSION['login_message']);

$error = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!isCsrfValid()) {
        $error = 'Le formulaire a expiré, veuillez réessayer.';
    } elseif ($username === '' || $password === '') {
        $error = "Saisissez votre nom d'utilisateur et votre mot de passe.";
    } else {
        $error = loginUser($username, $password, isset($_POST['remember']));
        if ($error === null) {
            redirect('index.php');
        }
    }
}

$pageTitle = 'Connexion';
$pageLang = 'fr';
require __DIR__ . '/includes/guest_header.php';
?>

<div class="content-wrapper d-flex align-items-center auth px-0">
  <div class="row w-100 mx-0">
    <div class="col-lg-4 mx-auto">
      <div class="auth-form-light text-left py-5 px-4 px-sm-5">
        <div class="brand-logo">
          <span class="h3 fw-bold text-primary"><?= e(APP_NAME) ?></span>
        </div>
        <h4>Bienvenue</h4>
        <h6 class="fw-light">Connectez-vous pour continuer.</h6>

        <?php if ($message): ?>
          <div class="alert alert-info mt-3" role="status"><?= e($message) ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
          <div class="alert alert-danger mt-3" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="pt-3" method="post" action="<?= url('login.php') ?>">
          <?= csrfField() ?>
          <div class="form-group">
            <label for="username">Nom d'utilisateur</label>
            <input type="text" class="form-control form-control-lg" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" required<?= $username === '' ? ' autofocus' : '' ?>>
          </div>
          <div class="form-group">
            <label for="password">Mot de passe</label>
            <input type="password" class="form-control form-control-lg" id="password" name="password" autocomplete="current-password" required<?= $username !== '' ? ' autofocus' : '' ?>>
          </div>
          <div class="form-check">
            <label class="form-check-label text-muted">
              <input type="checkbox" class="form-check-input" name="remember">
              Rester connecté
            </label>
          </div>
          <div class="mt-3">
            <button type="submit" class="btn btn-block btn-primary btn-lg font-weight-medium auth-form-btn text-white">Se connecter</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/guest_footer.php'; ?>
