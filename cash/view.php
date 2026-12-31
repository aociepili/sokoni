<?php

// Une caisse : ce qu'elle doit contenir, ses mouvements, et sa fermeture si elle est ouverte.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/cash_repository.php';

requireLogin();
requirePermission('cash.use');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'cash_session/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Caisse introuvable');
    redirect('cash/index.php');
}
$session = $response['data'];
$currency = $session['currency'];
$isOpen = $session['status'] === 'open';
$isMine = (int) $session['user_id'] === (int) currentUser()['id'];
$canMove = $isOpen && hasPermission('cash.movement');

// Argent dans la caisse après chaque mouvement, puis les plus récents en premier
$balance = $session['opening_amount'];
$totals = ['in' => 0, 'out' => 0];
$transactions = [];
foreach ($session['transactions'] as $transaction) {
    $totals[$transaction['transaction_type']] += $transaction['amount'];
    $balance += $transaction['transaction_type'] === 'in' ? $transaction['amount'] : -$transaction['amount'];
    $transactions[] = $transaction + ['balance' => round($balance, 2)];
}
$transactions = array_reverse($transactions);
$cancelled = array_flip(array_filter(array_column($transactions, 'reverses_id')));

$pageTitle = $session['reference'];
$activeNav = 'cash';
$pageScripts = ['js/forms.js', 'js/cash.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('cash/index.php') ?>">← Caisse</a></p>
<h2 class="h4 fw-bold mb-1"><?= e($session['reference']) ?> <span class="badge <?= $isOpen ? 'badge-opacity-success' : 'bg-white text-dark border' ?> ms-2"><?= $isOpen ? 'Ouverte' : 'Fermée' ?></span></h2>
<p class="mb-3">
  <?= e($session['user_name']) ?> · ouverte le <?= e(shortDate($session['opened_at'])) ?> à <?= e(substr($session['opened_at'], 11, 5)) ?>
  <?php if (!$isOpen): ?>· fermée le <?= e(shortDate($session['closed_at'])) ?> à <?= e(substr($session['closed_at'], 11, 5)) ?><?php endif; ?>
</p>

<div class="row">
  <div class="col-xl-4 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <div class="d-flex justify-content-between py-1"><span>À l'ouverture</span><span><?= e(money($session['opening_amount'], $currency)) ?></span></div>
        <div class="d-flex justify-content-between py-1"><span>Entrées</span><span>+<?= e(money($totals['in'], $currency)) ?></span></div>
        <div class="d-flex justify-content-between py-1"><span>Sorties</span><span>−<?= e(money($totals['out'], $currency)) ?></span></div>
        <div class="d-flex justify-content-between border-top mt-2 pt-2 fw-bold"><span><?= $isOpen ? 'Doit contenir' : 'Devait contenir' ?></span><span><?= e(money($session['expected_amount'], $currency)) ?></span></div>
        <?php if (!$isOpen): ?>
          <?php [$color, $difference] = cashDifference($session['difference'], $currency); ?>
          <div class="d-flex justify-content-between py-1"><span>Argent compté</span><span><?= e(money($session['closing_amount'], $currency)) ?></span></div>
          <p class="h5 fw-bold mt-3 mb-0 <?= $color ?>"><?= e($difference) ?></p>
        <?php else: ?>
          <form method="post" action="<?= url('cash/close.php') ?>" class="border-top mt-3 pt-3" id="close-form" data-expected="<?= e($session['expected_amount']) ?>" data-currency="<?= e($currency) ?>" data-once>
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <label for="closing_amount" class="fw-bold">Fermer la caisse</label>
            <p class="small text-muted mb-2">Comptez l'argent, puis saisissez le total. Une caisse fermée ne se rouvre pas.</p>
            <input type="text" inputmode="decimal" id="closing_amount" name="closing_amount" class="form-control" placeholder="Argent compté (<?= e($currency) ?>)" autocomplete="off" required>
            <p id="difference" class="fw-bold mt-2 mb-0" role="status"></p>
            <button type="submit" class="btn btn-primary text-white w-100 mt-3 mb-0">Fermer la caisse</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-xl-8 grid-margin">
    <?php if ($canMove && $isMine): ?>
      <div class="card card-rounded mb-4">
        <div class="card-body">
          <h3 class="h6 fw-bold">Apport, retrait ou dépôt</h3>
          <form method="post" action="<?= url('cash/movement.php') ?>" class="row g-2 align-items-end" data-once>
            <?= csrfField() ?>
            <input type="hidden" name="session_id" value="<?= $id ?>">
            <input type="hidden" name="currency_id" value="<?= (int) $session['currency_id'] ?>">
            <input type="hidden" name="action" value="create">
            <div class="col-6 col-md-4">
              <label for="category" class="small mb-1">Mouvement</label>
              <select id="category" name="category" class="form-control form-control-sm text-dark bg-white" required>
                <option value="">Choisir…</option>
                <?php foreach (['in' => 'Entrées', 'out' => 'Sorties'] as $type => $group): ?>
                  <optgroup label="<?= $group ?>">
                    <?php foreach (array_filter(CASH_MOVEMENTS, fn($movement) => $movement[0] === $type) as $category => [, $label]): ?>
                      <option value="<?= $category ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                  </optgroup>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-6 col-md-3">
              <label for="amount" class="small mb-1">Montant (<?= e($currency) ?>)</label>
              <input type="text" inputmode="decimal" id="amount" name="amount" class="form-control form-control-sm" autocomplete="off" required>
            </div>
            <div class="col-md-3">
              <label for="description" class="small mb-1">Description</label>
              <input type="text" id="description" name="description" class="form-control form-control-sm" maxlength="255">
            </div>
            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary text-white mb-0">Ajouter</button></div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <div class="card card-rounded">
      <div class="card-body">
        <h3 class="h6 fw-bold">Mouvements</h3>
        <?php if ($transactions): ?>
          <div class="table-responsive">
            <table class="table mb-0">
              <thead><tr><th>Opération</th><th class="text-end">Montant</th><th class="text-end">En caisse</th><th>Heure</th><?php if ($canMove): ?><th></th><?php endif; ?></tr></thead>
              <tbody>
                <?php foreach ($transactions as $transaction): ?>
                  <?php
                  $isIn = $transaction['transaction_type'] === 'in';
                  $isCancelled = isset($cancelled[$transaction['id']]);
                  $detail = array_filter([CASH_MOVEMENTS[$transaction['category'] ?? ''][1] ?? null, $transaction['reference'] ?? $transaction['payment_reference'], $isCancelled ? 'annulé' : null]);
                  ?>
                  <tr>
                    <td class="text-wrap">
                      <span class="<?= $isCancelled ? 'text-decoration-line-through' : '' ?>"><?= e($transaction['description']) ?></span>
                      <small class="d-block text-muted"><?= e(implode(' · ', $detail)) ?><?php if ($transaction['payment_id'] && hasPermission('payment.read')): ?> · <a href="<?= url('payments/view.php?id=' . (int) $transaction['payment_id']) ?>">voir</a><?php endif; ?></small>
                    </td>
                    <td class="text-end text-nowrap fw-bold <?= $isIn ? 'text-success' : 'text-danger' ?>"><?= $isIn ? '+' : '−' ?><?= e(number($transaction['amount'])) ?></td>
                    <td class="text-end text-nowrap"><?= e(number($transaction['balance'])) ?></td>
                    <td class="text-nowrap"><?= e(date('d/m H:i', strtotime($transaction['transaction_date']))) ?></td>
                    <?php if ($canMove): ?>
                      <td class="text-end">
                        <?php if ($transaction['category'] && !$transaction['reverses_id'] && !$isCancelled): ?>
                          <form method="post" action="<?= url('cash/movement.php') ?>" data-confirm="Annuler le mouvement <?= e($transaction['reference']) ?> ?" data-once>
                            <?= csrfField() ?>
                            <input type="hidden" name="session_id" value="<?= $id ?>">
                            <input type="hidden" name="id" value="<?= (int) $transaction['id'] ?>">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit" class="btn btn-sm btn-light text-danger mb-0" aria-label="Annuler <?= e($transaction['reference']) ?>">Annuler</button>
                          </form>
                        <?php endif; ?>
                      </td>
                    <?php endif; ?>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="text-muted text-center py-5 mb-0">Aucun mouvement depuis l'ouverture.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
