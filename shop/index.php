<?php

// Paramètres de la boutique : coordonnées du reçu, TVA, monnaie, heure, et modes de paiement (envoyés à method.php).

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/shop_repository.php';

requireLogin();
$canUpdate = hasPermission('shop.update');
$canManageMethods = hasPermission('payment_method.manage');
if (!$canManageMethods) {
    requirePermission('shop.update');
}

$shop = currentShop();
$currency = $shop['currency_code'] ?? '';
$loadError = isset($shop['id']) ? null : 'Le service est indisponible pour le moment. Réessayez dans quelques instants.';
$input = array_intersect_key($shop, array_flip(['name', 'phone', 'email', 'address', 'tax_number', 'timezone', 'prices_include_tax']));
$input['tax_rate'] = inputNumber($shop['tax_rate'] ?? 0);
$input['change_tolerance'] = inputNumber($shop['change_tolerance'] ?? 0);

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$loadError) {
    requirePermission('shop.update');
    $data = shopInput();
    $error = isCsrfValid() ? shopInputError($data) : 'Le formulaire a expiré, veuillez réessayer.';
    if ($error === null) {
        $response = apiRequest('POST', 'shop/update', $data);
        if ($response['status'] === 0 || $response['status'] >= 500) {
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez ci-dessous si les réglages sont enregistrés avant de recommencer.");
            redirect('shop/index.php');
        }
        if ($response['error'] === null) {
            flashSet('success', 'Paramètres enregistrés.');
            redirect('shop/index.php');
        }
        $error = shopError($response['error']);
    }
    // On garde la saisie telle quelle pour la corriger
    $input = ['tax_rate' => postText('tax_rate'), 'change_tolerance' => postText('change_tolerance')] + $data;
}

$methods = $canManageMethods ? apiRequest('GET', 'payment_method/readAll') : null;

$pageTitle = 'Paramètres de la boutique';
$activeNav = 'shop';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-3">Paramètres de la boutique</h2>
<?php if ($error ?? $loadError): ?><div class="alert alert-danger" role="alert"><?= e($error ?? $loadError) ?></div><?php endif; ?>

<?php if (!$loadError): ?>
<div class="row">
  <?php if ($canUpdate): ?>
  <div class="col-lg-7 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <form method="post" id="shop-form" data-once>
          <?= csrfField() ?>
          <h3 class="h6 fw-bold">Coordonnées</h3>
          <p class="small text-muted">Le nom, l'adresse, le téléphone et le numéro fiscal sont imprimés sur les reçus.</p>
          <div class="form-group">
            <label for="name">Nom de la boutique *</label>
            <input type="text" id="name" name="name" class="form-control" maxlength="150" required value="<?= e($input['name']) ?>">
          </div>
          <div class="row">
            <div class="col-md-6 form-group">
              <label for="phone">Téléphone</label>
              <input type="tel" id="phone" name="phone" class="form-control" maxlength="30" value="<?= e($input['phone']) ?>">
            </div>
            <div class="col-md-6 form-group">
              <label for="email">Email</label>
              <input type="email" id="email" name="email" class="form-control" maxlength="150" value="<?= e($input['email']) ?>">
            </div>
          </div>
          <div class="form-group">
            <label for="address">Adresse</label>
            <textarea id="address" name="address" class="form-control" rows="2" maxlength="500" style="height: auto"><?= e($input['address']) ?></textarea>
          </div>
          <div class="form-group">
            <label for="tax_number">Numéro fiscal</label>
            <input type="text" id="tax_number" name="tax_number" class="form-control" maxlength="100" value="<?= e($input['tax_number']) ?>">
          </div>

          <h3 class="h6 fw-bold border-top pt-4">TVA</h3>
          <div class="form-group">
            <label for="tax_rate">Taux de TVA</label>
            <div class="d-flex align-items-center gap-2">
              <input type="text" inputmode="decimal" id="tax_rate" name="tax_rate" class="form-control" style="width: 100px" autocomplete="off" value="<?= e($input['tax_rate']) ?>"> %
            </div>
            <small class="text-muted">Le vendeur choisit la TVA à chaque vente. Avec 0, elle n'est plus proposée. Les ventes passées gardent leur taux.</small>
          </div>
          <div class="form-group">
            <label class="d-block mb-1"><input type="radio" name="prices_include_tax" value="0" class="me-1"<?= $input['prices_include_tax'] ? '' : ' checked' ?>> La TVA s'ajoute aux prix du catalogue</label>
            <label class="d-block mb-0"><input type="radio" name="prices_include_tax" value="1" class="me-1"<?= $input['prices_include_tax'] ? ' checked' : '' ?>> Les prix du catalogue comprennent déjà la TVA</label>
          </div>

          <h3 class="h6 fw-bold border-top pt-4">Monnaie et heure</h3>
          <div class="form-group">
            <label for="change_tolerance">Écart accepté sur la monnaie rendue</label>
            <div class="d-flex align-items-center gap-2">
              <input type="text" inputmode="decimal" id="change_tolerance" name="change_tolerance" class="form-control" style="width: 130px" autocomplete="off" value="<?= e($input['change_tolerance']) ?>"> <?= e($currency) ?>
            </div>
            <small class="text-muted">Permet d'arrondir la monnaie quand les petites coupures manquent.</small>
          </div>
          <div class="form-group">
            <label for="timezone">Fuseau horaire</label>
            <select id="timezone" name="timezone" class="form-control text-dark bg-white">
              <?php foreach (getTimezones((string) $shop['timezone']) as $zone => $label): ?>
                <option value="<?= e($zone) ?>"<?= $zone === $input['timezone'] ? ' selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <small class="text-muted">Donne la date et l'heure des prochaines opérations.</small>
          </div>
          <p class="small text-muted">Devise de la boutique : <strong><?= e($currency) ?></strong>. Elle ne se change pas ici, car tous les montants sont enregistrés dans cette devise.</p>
          <button type="submit" class="btn btn-primary text-white mb-0">Enregistrer</button>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($canManageMethods): ?>
  <div class="col-lg-5 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <h3 class="h6 fw-bold">Modes de paiement</h3>
        <?php if ($methods['error']): ?>
          <div class="alert alert-danger mb-0" role="alert"><?= e($methods['error']) ?></div>
        <?php else: ?>
          <?php foreach ($methods['data']['data'] ?? [] as $method): ?>
            <form method="post" action="<?= url('shop/method.php') ?>" class="border-bottom py-3">
              <?= csrfField() ?>
              <input type="hidden" name="id" value="<?= (int) $method['id'] ?>">
              <div class="d-flex flex-wrap align-items-center gap-2">
                <input type="text" name="name" class="form-control form-control-sm" style="flex: 1 1 100%" maxlength="100" required value="<?= e($method['name']) ?>" aria-label="Nom du mode de paiement">
                <button type="submit" name="action" value="update" class="btn btn-sm btn-light mb-0">Renommer</button>
                <button type="submit" name="action" value="<?= $method['is_active'] ? 'desactive' : 'active' ?>" class="btn btn-sm btn-light mb-0" style="min-width: 105px"><?= $method['is_active'] ? 'Désactiver' : 'Activer' ?></button>
              </div>
              <small class="text-muted"><?= e(METHOD_TYPES[$method['type']] ?? $method['type']) ?><?= $method['is_active'] ? '' : ' · <strong>désactivé</strong>' ?></small>
            </form>
          <?php endforeach; ?>

          <form method="post" action="<?= url('shop/method.php') ?>" class="pt-4" id="method-form" data-once>
            <?= csrfField() ?>
            <input type="hidden" name="action" value="create">
            <div class="form-group mb-3">
              <label for="method-name">Nouveau mode de paiement</label>
              <input type="text" id="method-name" name="name" class="form-control" maxlength="100" required placeholder="Airtel Money, M-Pesa…">
            </div>
            <div class="form-group mb-3">
              <label for="method-type">Type</label>
              <select id="method-type" name="type" class="form-control text-dark bg-white">
                <?php foreach (METHOD_TYPES as $type => $label): ?>
                  <option value="<?= e($type) ?>"<?= $type === 'mobile_money' ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
              <small class="text-muted">Le type ne se change plus ensuite : seules les espèces passent par la caisse.</small>
            </div>
            <button type="submit" class="btn btn-primary text-white mb-0">Ajouter</button>
          </form>
          <p class="small text-muted mt-3 mb-0">Un mode désactivé n'est plus proposé. Les paiements passés le gardent.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
