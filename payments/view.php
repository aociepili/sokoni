<?php

// Un paiement : ce qu'il règle, la monnaie rendue, et son annulation s'il a été saisi par erreur.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/payment_repository.php';

requireLogin();
requirePermission('payment.read');

$id = (int) (is_string($_GET['id'] ?? null) ? $_GET['id'] : 0);
$response = apiRequest('GET', 'payment/readById', ['id' => $id]);
if ($response['error'] !== null) {
    flashSet('danger', $id > 0 ? $response['error'] : 'Paiement introuvable');
    redirect('payments/index.php');
}
$payment = $response['data'];
$document = paymentDocument($payment);
$isReceipt = $payment['transaction_type'] === 'receipt';
$isCancelled = $payment['status'] === 'cancelled';
[$label, $sign, $color] = PAYMENT_TYPES[$payment['transaction_type']];

$lines = [
    'Date' => shortDate($payment['payment_date']) . ' ' . substr($payment['payment_date'], 11, 5),
    'Mode' => $payment['method_name'],
    'Transaction' => $payment['transaction_reference'],
    'Enregistré par' => $payment['received_by_name'],
    $isReceipt ? 'Client' : 'Bénéficiaire' => $document['party'],
];
foreach ($payment['change'] as $number => $change) {
    $lines['Monnaie rendue' . ($number ? ' (' . ($number + 1) . ')' : '')] = money($change['amount'], $change['currency']);
}
$settled = $payment['allocations'][0]['allocated_amount'] ?? null;
if ($document['currency'] && $settled !== null && ($payment['change'] || $document['currency'] !== $payment['currency'])) {
    $lines['Montant réglé'] = money($settled, $document['currency']);
}

// L'effet de l'annulation, dit avant et dans la confirmation
$effects = [$isReceipt ? 'La dette du client remonte.' : 'Votre dette envers le fournisseur remonte.'];
if ($payment['method_type'] === 'cash') {
    $effects[] = $isReceipt ? "L'argent sort de votre caisse : rendez-le au client." : "L'argent revient dans votre caisse.";
}

$pageTitle = $payment['reference'];
$activeNav = 'payments';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<p class="mb-1"><a href="<?= url('payments/index.php') ?>">← Paiements</a></p>
<h2 class="h4 fw-bold mb-3"><?= e($payment['reference']) ?><?php if ($isCancelled): ?> <span class="badge bg-white text-dark border ms-2">Annulé</span><?php endif; ?></h2>

<div class="card card-rounded" style="max-width: 620px">
  <div class="card-body">
    <p class="h3 fw-bold mb-1 <?= $isCancelled ? 'text-muted text-decoration-line-through' : $color ?>"><?= $sign ?><?= e(money($payment['amount'], $payment['currency'])) ?></p>
    <p class="mb-3"><?= e($document['title']) ?><?php if ($document['url']): ?>, <a href="<?= url($document['url']) ?>"><?= e($document['reference']) ?></a><?php elseif ($document['reference']): ?>, <?= e($document['reference']) ?><?php endif; ?></p>

    <?php foreach (array_filter($lines) as $name => $value): ?>
      <div class="d-flex justify-content-between gap-3 border-top py-2"><span class="text-muted"><?= $name ?></span><span class="text-end" style="overflow-wrap: anywhere"><?= e($value) ?></span></div>
    <?php endforeach; ?>

    <?php if (!$isCancelled && hasPermission('payment.cancel')): ?>
      <div class="border-top pt-3">
        <?php if ($document['locked']): ?>
          <p class="small text-muted mb-0"><?= e($document['locked']) ?></p>
        <?php else: ?>
          <p class="small text-muted">Saisi par erreur ? Vous pouvez l'annuler. <?= e(implode(' ', $effects)) ?></p>
          <form method="post" action="<?= url('payments/cancel.php') ?>" data-once data-confirm="<?= e("Annuler le paiement {$payment['reference']} ? " . implode(' ', $effects)) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <button type="submit" class="btn btn-sm btn-light text-danger mb-0">Annuler le paiement</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
