<?php

// Taux de change : la valeur d'une unité de chaque devise dans celle de la boutique, et son historique.
// Un taux ne se modifie pas : on en ajoute un nouveau, et les opérations passées gardent le leur.
// ?online=<devise> remplit le champ avec le taux du jour sur internet ; il ne s'applique qu'une fois enregistré.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/rate_repository.php';

requireLogin();

/** Taux avec les décimales utiles seulement : 2800.0000000000 → 2 800 ; 0.0003571429 → 0,0003571429 */
function rateText(mixed $rate): string
{
    return rtrim(rtrim(number_format((float) $rate, 10, ',', "\u{A0}"), '0'), ',');
}

$canCreate = hasPermission('exchange_rate.create');
$shop = currentShop();
$shopCurrency = $shop['currency_code'] ?? '';
$currencyList = apiRequest('GET', 'currency/readActive');
$history = apiRequest('GET', 'exchange_rate/readAll');
$loadError = $currencyList['error'] ?? $history['error'] ?? (isset($shop['currency_id']) ? null : 'Le service est indisponible pour le moment. Réessayez dans quelques instants.');

$currencies = array_filter(array_column($currencyList['data']['data'] ?? [], null, 'id'), fn($currency) => (int) $currency['id'] !== (int) ($shop['currency_id'] ?? 0));
$rates = $history['data']['data'] ?? [];
$current = [];
foreach ($rates as $rate) {
    $current[$rate['currency_id']] ??= $rate; // le plus récent d'abord
}

$error = null;
$toConfirm = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePermission('exchange_rate.create');
    $currency = $currencies[postText('currency_id')] ?? null;
    $rate = postNumber('rate');
    $old = $current[postText('currency_id')]['rate'] ?? null;
    $error = match (true) {
        !isCsrfValid() => 'Le formulaire a expiré, veuillez réessayer.',
        $loadError !== null => $loadError,
        !$currency => 'Devise introuvable ou désactivée.',
        postText('rate') === '' => 'Saisissez le nouveau taux.',
        !str_starts_with($rate, '0') && priceError('rate', 'Taux') !== null => priceError('rate', 'Taux'),
        !preg_match('/^\d{1,10}(\.\d{1,10})?$/', $rate) || (float) $rate <= 0 => 'Le taux doit être un nombre supérieur à 0.',
        $old !== null && (float) $rate === (float) $old => 'Ce taux est déjà celui en cours.',
        default => null,
    };
    // Un zéro oublié fausserait toutes les ventes en devise : au-delà de 10 % d'écart, on demande de confirmer
    if ($error === null && $old !== null && abs($rate - $old) > $old * 0.1 && postText('confirmed') !== $rate) {
        $toConfirm = $rate;
    } elseif ($error === null) {
        $response = apiRequest('POST', 'exchange_rate/create', ['currency_id' => $currency['id'], 'rate' => $rate]);
        $error = $response['error'];
        if ($response['status'] === 0 || $response['status'] >= 500) {
            flashSet('warning', "La réponse n'est pas arrivée. Vérifiez ci-dessous si le nouveau taux est enregistré avant de recommencer.");
            redirect('rates/index.php');
        }
        if ($error === null) {
            flashSet('success', "Nouveau taux enregistré : 1 {$currency['code']} = " . rateText($rate) . " $shopCurrency.");
            redirect('rates/index.php');
        }
    }
}

// Taux demandé en ligne : une simple proposition, à enregistrer ou à corriger
$onlineId = is_string($_GET['online'] ?? null) ? $_GET['online'] : '';
$online = null;
if ($canCreate && $loadError === null && $_SERVER['REQUEST_METHOD'] === 'GET' && isset($currencies[$onlineId])) {
    $online = getOnlineRate($currencies[$onlineId]['code'], $shopCurrency);
    $error = $online ? null : 'Le taux en ligne est indisponible pour le moment. Réessayez plus tard, ou saisissez le taux vous-même.';
}

$pages = max(1, (int) ceil(count($rates) / 25));
$page = min($pages, max(1, (int) (is_string($_GET['page'] ?? null) ? $_GET['page'] : 1)));

$pageTitle = 'Taux de change';
$activeNav = 'rates';
$pageScripts = ['js/forms.js'];
require __DIR__ . '/../includes/layout_header.php';
?>

<h2 class="h4 fw-bold mb-1">Taux de change</h2>
<p class="text-muted">Un nouveau taux s'applique tout de suite aux prochaines opérations. Celles déjà enregistrées gardent le leur.</p>

<?php if ($error ?? $loadError): ?><div class="alert alert-danger" role="alert"><?= e($error ?? $loadError) ?></div><?php endif; ?>

<?php if (!$loadError): ?>
<div class="row">
  <div class="col-lg-5">
    <?php foreach ($currencies as $currencyId => $currency): ?>
      <?php
      $now = $current[$currencyId] ?? null;
      $isPosted = postText('currency_id') === (string) $currencyId;
      $confirmThis = $isPosted ? $toConfirm : null;
      $proposal = $onlineId === (string) $currencyId ? $online : null;
      ?>
      <div class="card card-rounded mb-4">
        <div class="card-body">
          <p class="mb-1"><?= e($currency['name']) ?></p>
          <?php if ($now): ?>
            <p class="h3 fw-bold mb-1">1 <?= e($currency['code']) ?> = <?= e(rateText($now['rate'])) ?> <?= e($shopCurrency) ?></p>
            <p class="small text-muted mb-0">Depuis le <?= e(date('d/m/Y à H:i', strtotime($now['created_at']))) ?></p>
          <?php else: ?>
            <p class="h3 fw-bold mb-1">Pas encore de taux</p>
            <p class="small text-muted mb-0">Sans taux, cette devise ne peut pas être utilisée.</p>
          <?php endif; ?>

          <?php if ($canCreate): ?>
            <form method="post" action="<?= url('rates/index.php') ?>" class="mt-4" data-once>
              <?= csrfField() ?>
              <input type="hidden" name="currency_id" value="<?= (int) $currencyId ?>">
              <?php if ($confirmThis !== null): ?>
                <div class="alert alert-warning text-dark" role="alert">Le taux passerait de <?= e(rateText($now['rate'])) ?> à <strong><?= e(rateText($confirmThis)) ?></strong>, plus de 10 % d'écart. Si c'est bien le bon taux, confirmez.</div>
                <input type="hidden" name="confirmed" value="<?= e($confirmThis) ?>">
              <?php endif; ?>
              <?php if ($proposal): ?>
                <?php $gap = $now ? ($proposal['rate'] - $now['rate']) / $now['rate'] * 100 : null; ?>
                <div class="alert alert-info text-dark" role="status">
                  <strong>En ligne : 1 <?= e($currency['code']) ?> = <?= e(rateText($proposal['rate'])) ?> <?= e($shopCurrency) ?></strong><?php if ($gap !== null && abs($gap) >= 0.1): ?>, <?= e(number_format(abs($gap), 1, ',', '')) ?> % de <?= $gap > 0 ? 'plus' : 'moins' ?> que votre taux<?php endif; ?>.
                  <span class="d-block mt-1">Il n'est pas encore appliqué. Corrigez-le si besoin, puis enregistrez.</span>
                  <small class="d-block mt-1">Taux indicatif du <?= e(date('d/m/Y', $proposal['date'])) ?>, il peut différer de celui du marché. Source : <a href="https://www.exchangerate-api.com" target="_blank" rel="noopener">Rates By Exchange Rate API</a></small>
                </div>
              <?php endif; ?>
              <label for="rate-<?= (int) $currencyId ?>" class="mb-2">Nouveau taux de 1 <?= e($currency['code']) ?>, en <?= e($shopCurrency) ?></label>
              <div class="d-flex gap-2" style="max-width: 420px">
                <input type="text" inputmode="decimal" id="rate-<?= (int) $currencyId ?>" name="rate" class="form-control" style="min-width: 0" autocomplete="off" required value="<?= $isPosted ? e(postText('rate')) : ($proposal ? e(inputNumber($proposal['rate'])) : '') ?>">
                <button type="submit" class="btn btn-primary text-white flex-shrink-0 mb-0"><?= $confirmThis !== null ? 'Confirmer' : 'Enregistrer' ?></button>
              </div>
              <?php if (!$proposal): ?>
                <a href="<?= url('rates/index.php?online=' . (int) $currencyId) ?>" class="btn btn-light mt-3 mb-0"><i class="mdi mdi-cloud-download"></i> Prendre le taux en ligne</a>
              <?php endif; ?>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$currencies): ?>
      <div class="card card-rounded mb-4"><div class="card-body text-muted">Aucune autre devise n'est active que celle de la boutique (<?= e($shopCurrency) ?>).</div></div>
    <?php endif; ?>
  </div>

  <div class="col-lg-7 grid-margin">
    <div class="card card-rounded">
      <div class="card-body">
        <h3 class="h6 fw-bold">Historique</h3>
        <?php if ($rates): ?>
          <div class="table-responsive">
            <table class="table mb-0">
              <thead><tr><th>Enregistré le</th><th class="text-end">Taux</th></tr></thead>
              <tbody>
                <?php foreach (array_slice($rates, ($page - 1) * 25, 25) as $rate): ?>
                  <tr>
                    <td class="text-nowrap"><?= e(date('d/m/Y H:i', strtotime($rate['created_at']))) ?></td>
                    <td class="text-end text-nowrap">1 <?= e($rate['code']) ?> = <?= e(rateText($rate['rate'])) ?> <?= e($shopCurrency) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="text-muted text-center py-5 mb-0">Aucun taux enregistré pour le moment.</p>
        <?php endif; ?>
        <?php if ($pages > 1): ?>
          <nav class="d-flex justify-content-center align-items-center gap-3 mt-4" aria-label="Pages">
            <?php if ($page > 1): ?><a href="<?= url('rates/index.php?page=' . ($page - 1)) ?>" class="btn btn-sm btn-light mb-0">Précédent</a><?php endif; ?>
            <span class="small">Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= url('rates/index.php?page=' . ($page + 1)) ?>" class="btn btn-sm btn-light mb-0">Suivant</a><?php endif; ?>
          </nav>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/layout_footer.php'; ?>
