<?php

// Nouvelle dépense, payée tout de suite ou à payer plus tard.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/expense_repository.php';

requireLogin();
requirePermission('expense.create');

$shop = currentShop();
$categoryList = apiRequest('GET', 'expense_category/readActive');
$categories = array_column($categoryList['data']['data'] ?? [], 'name', 'id');
$methods = array_column(apiRequest('GET', 'payment_method/readActive')['data']['data'] ?? [], null, 'id');
$isReady = isset($shop['currency_id']) && $categoryList['error'] === null;
$currencies = $isReady ? getSaleCurrencies($shop) : [];
$today = (new DateTimeImmutable('now', new DateTimeZone($shop['timezone'] ?? 'Africa/Kinshasa')))->format('Y-m-d');
// Sans le droit de lire les dépenses, on revient à ce formulaire
$list = hasPermission('expense.read') ? 'expenses/index.php' : 'expenses/create.php';

$error = $isReady ? null : 'Le service est indisponible pour le moment. Réessayez dans quelques instants.';
$input = ['expense_category_id' => '', 'description' => '', 'amount' => '', 'currency_id' => (string) ($shop['currency_id'] ?? ''), 'expense_date' => $today, 'payment_method_id' => '', 'transaction_reference' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isReady) {
    $input = array_map('postText', array_combine(array_keys($input), array_keys($input)));
    $isLater = $input['payment_method_id'] === 'later';
    $method = $methods[$input['payment_method_id']] ?? null;
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $input['expense_category_id'] === '' => 'Choisissez la catégorie.',
        $input['description'] === '' => 'Décrivez la dépense.',
        $input['amount'] === '' => 'Saisissez le montant.',
        $input['expense_date'] === '' => 'Choisissez la date.',
        !$isLater && !$method => 'Dites si la dépense est payée, et comment.',
        default => null,
    };

    if ($error === null) {
        $data = array_intersect_key($input, array_flip(['expense_category_id', 'description', 'currency_id', 'expense_date'])) + ['amount' => postAmount('amount')];
        if (!$isLater) {
            $data['payment'] = ['payment_method_id' => $method['id']];
            if ($method['type'] !== 'cash' && $input['transaction_reference'] !== '') {
                $data['payment']['transaction_reference'] = $input['transaction_reference'];
            }
        }
        $response = apiRequest('POST', 'expense/create', $data);
        if ($response['status'] === 0 || $response['status'] >= 500) {
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez dans la liste si la dépense est enregistrée avant de recommencer.");
            redirect($list);
        }
        if ($response['error'] === null) {
            $code = array_column($currencies, 'code', 'id')[$input['currency_id']] ?? '';
            flashSet('success', "Dépense « {$input['description']} » enregistrée : " . money($data['amount'], $code) . ($isLater ? ', à payer.' : ', payée.'));
            redirect($list);
        }
        $error = expenseError($response['error']);
    }
}

$pageTitle = 'Nouvelle dépense';
$activeNav = 'expenses';
$pageScripts = ['js/forms.js', 'js/expense.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<?php if (hasPermission('expense.read')): ?><p class="mb-1"><a href="<?= url('expenses/index.php') ?>">← Dépenses</a></p><?php endif; ?>
<h2 class="h4 fw-bold mb-3">Nouvelle dépense</h2>

<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>

<?php if ($isReady): ?>
<div class="card card-rounded">
  <div class="card-body">
    <form method="post" data-once>
      <?= csrfField() ?>
      <div class="row">
        <div class="col-md-8 form-group">
          <label for="description">Description *</label>
          <input type="text" id="description" name="description" class="form-control" maxlength="255" placeholder="Exemple : loyer de janvier" required value="<?= e($input['description']) ?>">
        </div>
        <div class="col-md-4 form-group">
          <label for="expense_category_id">Catégorie *</label>
          <select id="expense_category_id" name="expense_category_id" class="form-control text-dark bg-white" required>
            <option value="">Choisir…</option>
            <?php foreach ($categories as $categoryId => $name): ?>
              <option value="<?= (int) $categoryId ?>"<?= (string) $categoryId === $input['expense_category_id'] ? ' selected' : '' ?>><?= e($name) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-8 col-md-4 form-group">
          <label for="amount">Montant *</label>
          <input type="text" inputmode="decimal" id="amount" name="amount" class="form-control" autocomplete="off" required value="<?= e($input['amount']) ?>">
        </div>
        <div class="col-4 col-md-2 form-group">
          <label for="currency_id">Devise</label>
          <select id="currency_id" name="currency_id" class="form-control text-dark bg-white">
            <?php foreach ($currencies as $currency): ?>
              <option value="<?= $currency['id'] ?>"<?= (string) $currency['id'] === $input['currency_id'] ? ' selected' : '' ?>><?= e($currency['code']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3 form-group">
          <label for="expense_date">Date *</label>
          <input type="date" id="expense_date" name="expense_date" class="form-control" max="<?= $today ?>" required value="<?= e($input['expense_date']) ?>">
        </div>
        <div class="col-md-3 form-group">
          <label for="payment_method_id">Paiement *</label>
          <select id="payment_method_id" name="payment_method_id" class="form-control text-dark bg-white" required>
            <option value="">Choisir…</option>
            <?php foreach ($methods as $methodId => $method): ?>
              <option value="<?= (int) $methodId ?>"<?= $method['type'] === 'cash' ? '' : ' data-reference' ?><?= (string) $methodId === $input['payment_method_id'] ? ' selected' : '' ?>>Payée : <?= e($method['name']) ?></option>
            <?php endforeach; ?>
            <option value="later"<?= $input['payment_method_id'] === 'later' ? ' selected' : '' ?>>À payer plus tard</option>
          </select>
          <small class="text-muted">En espèces, l'argent sort de votre caisse.</small>
        </div>
        <div class="col-12 form-group d-none" data-reference-row>
          <label for="transaction_reference">Référence de la transaction (facultatif)</label>
          <input type="text" id="transaction_reference" name="transaction_reference" class="form-control" maxlength="100" value="<?= e($input['transaction_reference']) ?>">
        </div>
      </div>
      <button type="submit" class="btn btn-primary text-white">Enregistrer</button>
      <?php if (hasPermission('expense.read')): ?><a href="<?= url('expenses/index.php') ?>" class="btn btn-light">Annuler</a><?php endif; ?>
    </form>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
