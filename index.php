<?php

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/dashboard_repository.php';

requireLogin();

$canRead = hasPermission('dashboard.read');
$period = null;
$dates = [];
$shop = [];
$dashboard = ['error' => null, 'summary' => null];

if ($canRead) {
    $shop = currentShop();

    // Dates choisies à la main, sinon une période toute faite
    foreach (['date_from', 'date_to'] as $field) {
        if (is_string($_GET[$field] ?? null) && $_GET[$field] !== '') {
            $dates[$field] = $_GET[$field];
        }
    }
    if (!$dates) {
        $period = is_string($_GET['period'] ?? null) && isset(DASHBOARD_PERIODS[$_GET['period']]) ? $_GET['period'] : 'month';
        $dates = getPeriodDates($period, $shop['timezone'] ?? 'Africa/Kinshasa');
    }
    $dashboard = getDashboard($dates);
}

$summary = $dashboard['summary'];
if ($summary) {
    $dates = ['date_from' => $summary['date_from'], 'date_to' => $summary['date_to']];
    $currency = $summary['currency'];
    $now = $summary['now'];
    // Sans la permission product.cost, l'API n'envoie ni coûts, ni marge, ni résultat
    $hasCosts = isset($summary['margin']);

    // Marge − dépenses − pertes = résultat. Sans les coûts, pas de calcul : de simples chiffres
    $count = (int) $summary['sale_count'];
    if ($hasCosts) {
        $figures = [
            ['', 'Marge', $summary['margin'], $summary['margin_rate'] !== null ? number($summary['margin_rate']) . ' % des ventes' : ''],
            ["\u{2212}", 'Dépenses payées', $summary['expenses'], ''],
            ["\u{2212}", 'Pertes et casse', $summary['losses'], ''],
            ['=', 'Résultat', $summary['result'], ''],
        ];
    } else {
        $figures = [
            ['', 'Dépenses payées', $summary['expenses'], ''],
            ['', 'Retours clients', $summary['returns'], 'déjà déduits des ventes'],
        ];
    }

    $hasActivity = array_filter($dashboard['evolution'], fn($row) => (float) $row['net_sales'] != 0 || (float) $row['expenses'] != 0);
    $topAmount = max(1, ...array_map(fn($row) => (float) $row['amount'], $dashboard['products'] ?: [['amount' => 0]]));
    $topExpense = max(1, ...array_map(fn($row) => (float) $row['amount'], $dashboard['expenses'] ?: [['amount' => 0]]));
}

// payment_status => [libellé, couleur]
$saleStatuses = ['paid' => ['Payée', 'success'], 'partially_paid' => ['Partielle', 'warning'], 'unpaid' => ['Impayée', 'danger']];
$cashCategories = [
    'contribution' => 'Apport', 'withdrawal' => 'Retrait du propriétaire', 'bank_deposit' => 'Dépôt à la banque',
    'bank_withdrawal' => 'Retrait de la banque', 'other_in' => 'Autre entrée', 'other_out' => 'Autre sortie',
];

$pageTitle = 'Tableau de bord';
$activeNav = 'dashboard';
$pageStyles = ['css/dashboard.css'];
$pageScripts = ['vendors/chart.js/Chart.min.js', 'js/dashboard.js'];
require __DIR__ . '/includes/layout_header.php';
?>

<div class="dash" lang="fr">
  <div class="dash-head">
    <div>
      <h2>Tableau de bord</h2>
      <?php if ($summary): ?><p class="dash-note">Du <?= shortDate($dates['date_from']) ?> au <?= shortDate($dates['date_to']) ?></p><?php endif; ?>
    </div>
    <?php if ($canRead): ?>
      <div class="dash-filters">
        <nav class="dash-periods" aria-label="Période">
          <?php foreach (DASHBOARD_PERIODS as $key => $label): ?>
            <a href="<?= url('index.php?period=' . $key) ?>"<?= $key === $period ? ' aria-current="true"' : '' ?>><?= e($label) ?></a>
          <?php endforeach; ?>
        </nav>
        <form method="get" action="<?= url('index.php') ?>" class="dash-dates">
          <label>Du <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($dates['date_from'] ?? '') ?>" required></label>
          <label>au <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($dates['date_to'] ?? '') ?>" required></label>
          <button type="submit" class="btn btn-sm <?= $period === null ? 'btn-primary text-white' : 'btn-light bg-white border' ?>">Afficher</button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <?php if (!$canRead): ?>
    <div class="alert alert-info">Votre compte n'a pas accès aux chiffres de la boutique. Demandez ce droit à votre administrateur.</div>
  <?php else: ?>

  <?php if ($dashboard['error']): ?>
    <div class="alert alert-danger" role="alert"><?= e($dashboard['error']) ?></div>
  <?php endif; ?>

  <?php if ($summary): ?>

  <!-- Chiffres de la période -->
  <div class="dash-totals">
    <section class="dash-sales">
      <p>Ventes nettes</p>
      <div class="dash-amount"><?= e(number($summary['net_sales'])) ?> <small><?= e($currency) ?></small></div>
      <p><?= e(number($count)) ?> vente<?= $count > 1 ? 's' : '' ?>, hors TVA</p>
      <p class="dash-tax">TVA encaissée : <?= e(money($summary['tax'], $currency)) ?></p>
    </section>
    <section class="dash-sum">
      <dl>
        <?php foreach ($figures as [$sign, $label, $amount, $detail]): ?>
          <div<?= $sign !== '' ? ' data-sign="' . $sign . '"' : '' ?><?= $sign === '=' ? ' class="dash-result"' : '' ?>>
            <dt><?= e($label) ?></dt>
            <dd>
              <span class="dash-amount<?= $amount < 0 ? ' text-danger' : '' ?>"><?= e(number($amount)) ?> <small><?= e($currency) ?></small></span>
              <?php if ($detail): ?><span class="dash-note"><?= e($detail) ?></span><?php endif; ?>
            </dd>
          </div>
        <?php endforeach; ?>
      </dl>
    </section>
  </div>

  <div class="row">
    <div class="col-xl-8 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h3>Ventes et dépenses <span class="dash-note fw-normal">en <?= e($currency) ?></span></h3>
            <?php if ($hasActivity && count($dashboard['evolution']) > 1): ?>
              <div class="dash-legend" aria-hidden="true">
                <span><i style="background: #2F4FD8"></i>Ventes nettes</span>
                <span><i style="background: #E8590C"></i>Dépenses payées</span>
              </div>
            <?php endif; ?>
          </div>
          <?php if ($hasActivity && count($dashboard['evolution']) === 1): ?>
            <p class="dash-empty">Choisissez une période plus longue pour voir la courbe.</p>
          <?php elseif ($hasActivity): ?>
            <div class="dash-chart">
              <canvas id="evolutionChart" role="img" aria-label="Courbe des ventes nettes et des dépenses. Les valeurs sont dans le tableau ci-dessous."></canvas>
            </div>
            <details class="mt-3">
              <summary class="small">Voir les valeurs</summary>
              <div class="table-responsive" style="max-height: 300px">
                <table class="table table-sm mb-0">
                  <thead><tr><th><?= $dashboard['group'] === 'day' ? 'Jour' : 'Mois' ?></th><th class="text-end">Ventes nettes</th><th class="text-end">Dépenses payées</th></tr></thead>
                  <tbody>
                    <?php foreach ($dashboard['evolution'] as $row): ?>
                      <tr><td><?= e(periodLabel($row['period'], $dashboard['group'])) ?></td><td class="text-end"><?= e(number($row['net_sales'])) ?></td><td class="text-end"><?= e(number($row['expenses'])) ?></td></tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </details>
          <?php else: ?>
            <p class="dash-empty">Aucune vente ni dépense sur cette période.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Situation actuelle : ne dépend pas de la période -->
    <div class="col-xl-4 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <h3>En ce moment</h3>
          <p class="dash-note">Quelle que soit la période choisie</p>
          <?php
          // icône, libellé, valeurs, détail, à signaler, lien
          $overdue = fn($debts) => $debts['overdue'] > 0 ? 'dont ' . money($debts['overdue'], $currency) . ' en retard' : '';
          $situation = [
              ['cash-register', 'Caisses ouvertes', array_map(fn($cash) => money($cash['amount'], $cash['currency']), $now['open_cash']) ?: ['Aucune'], '', false, hasPermission('cash.use') ? 'cash/index.php' : null],
              ['account-multiple', 'Dettes des clients', [money($now['customer_debts']['total'], $currency)], $overdue($now['customer_debts']), $now['customer_debts']['overdue'] > 0, hasPermission('customer.read') ? 'customers/credits.php' : null],
              ['factory', 'Dettes aux fournisseurs', [money($now['supplier_debts']['total'], $currency)], $overdue($now['supplier_debts']), $now['supplier_debts']['overdue'] > 0, hasPermission('supplier.read') ? 'suppliers/accounts.php' : null],
              ['wallet', 'Dépenses à payer', [money($now['pending_expenses']['total'], $currency)], '', false, hasPermission('expense.read') ? 'expenses/index.php?status=pending' : null],
              ['alert-circle-outline', 'Stock bas', [number($now['low_stock_count']) . ' produit' . ($now['low_stock_count'] > 1 ? 's' : '')], $now['out_of_stock_count'] > 0 ? 'dont ' . number($now['out_of_stock_count']) . ' en rupture' : '', $now['out_of_stock_count'] > 0, hasPermission('stock.read') ? 'stock/index.php?state=low' : null],
          ];
          if (isset($now['stock_value'])) {
              $situation[] = ['warehouse', 'Valeur du stock', [money($now['stock_value'], $currency)], '', false, null];
          }
          if ($now['sync_conflicts'] > 0) {
              $situation[] = ['sync-alert', 'Ventes hors connexion à vérifier', [number($now['sync_conflicts'])], '', true, null];
          }
          ?>
          <ul class="dash-now">
            <?php foreach ($situation as [$icon, $label, $values, $detail, $isAlert, $link]): ?>
              <li<?= $isAlert ? ' class="is-alert"' : '' ?>>
                <<?= $link ? 'a href="' . url($link) . '"' : 'div' ?>>
                  <i class="mdi mdi-<?= $icon ?>" aria-hidden="true"></i>
                  <span class="dash-label"><?= e($label) ?></span>
                  <span class="dash-value"><?php foreach ($values as $index => $value): ?><?= $index ? '<br>' : '' ?><span><?= e($value) ?></span><?php endforeach; ?><?php if ($detail): ?><small><?= e($detail) ?></small><?php endif; ?></span>
                </<?= $link ? 'a' : 'div' ?>>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-xl-8 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <h3>Produits les plus vendus</h3>
          <p class="dash-note">Hors TVA, retours déduits</p>
          <?php if ($dashboard['products']): ?>
            <div class="table-responsive mt-2">
              <table class="table mb-0">
                <thead><tr><th>Produit</th><th class="text-end">Quantité</th><th class="text-end">Ventes (<?= e($currency) ?>)</th><?php if ($hasCosts): ?><th class="text-end">Marge (<?= e($currency) ?>)</th><?php endif; ?></tr></thead>
                <tbody>
                  <?php foreach ($dashboard['products'] as $product): ?>
                    <tr>
                      <td class="w-50">
                        <div class="text-wrap"><?= e($product['name']) ?></div>
                        <div class="dash-bar" aria-hidden="true"><div style="width: <?= round(max(0, $product['amount']) * 100 / $topAmount) ?>%"></div></div>
                      </td>
                      <td class="text-end"><?= e(number($product['quantity']) . ' ' . $product['unit']) ?></td>
                      <td class="text-end fw-bold"><?= e(number($product['amount'])) ?></td>
                      <?php if ($hasCosts): ?><td class="text-end<?= $product['margin'] < 0 ? ' text-danger' : '' ?>"><?= e(number($product['margin'])) ?></td><?php endif; ?>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <p class="dash-empty">Aucun produit vendu sur cette période.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <div class="col-xl-4 grid-margin stretch-card">
      <div class="card">
        <div class="card-body">
          <h3 class="mb-2">Dépenses par catégorie</h3>
          <?php foreach ($dashboard['expenses'] as $expense): ?>
            <div class="py-2">
              <div class="dash-row"><span><?= e($expense['name']) ?></span><strong class="text-nowrap"><?= e(money($expense['amount'], $currency)) ?></strong></div>
              <div class="dash-bar" aria-hidden="true"><div style="width: <?= round(max(0, $expense['amount']) * 100 / $topExpense) ?>%"></div></div>
            </div>
          <?php endforeach; ?>
          <?php if (!$dashboard['expenses']): ?>
            <p class="dash-empty">Aucune dépense payée sur cette période.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <?php if ($dashboard['sales'] !== null): ?>
    <div class="card grid-margin">
      <div class="card-body">
        <div class="dash-row align-items-center mb-2"><h3>Dernières ventes de la période</h3><a href="<?= url('sales/index.php') ?>">Toutes les ventes</a></div>
        <?php if ($dashboard['sales']): ?>
          <div class="table-responsive">
            <table class="table mb-0">
              <thead><tr><th>Référence</th><th>Date</th><th>Client</th><th>Vendeur</th><th class="text-end">Total TTC</th><th>Paiement</th></tr></thead>
              <tbody>
                <?php foreach ($dashboard['sales'] as $sale): ?>
                  <?php [$statusLabel, $statusColor] = $saleStatuses[$sale['payment_status']] ?? [$sale['payment_status'], 'secondary']; ?>
                  <tr>
                    <td class="text-nowrap"><a href="<?= url('sales/view.php?id=' . (int) $sale['id']) ?>" class="fw-bold"><?= e($sale['reference']) ?></a></td>
                    <td class="text-nowrap"><?= shortDate($sale['sale_date']) ?> <?= e(substr($sale['sale_date'], 11, 5)) ?></td>
                    <td><?= e($sale['customer_name'] ?? 'Client de passage') ?></td>
                    <td><?= e($sale['created_by_name']) ?></td>
                    <td class="text-end fw-bold"><?= e(money($sale['total_amount'], $sale['currency'])) ?></td>
                    <td><span class="badge badge-opacity-<?= $statusColor ?>"><?= e($statusLabel) ?></span></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else: ?>
          <p class="dash-empty">Aucune vente sur cette période.</p>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($summary['payments']): ?>
    <div class="card grid-margin">
      <div class="card-body">
        <h3>Argent reçu et sorti</h3>
        <p class="dash-note">Par mode de paiement et par devise<?php if (hasPermission('payment.read')): ?>. <a href="<?= url('payments/index.php') ?>">Voir les paiements</a><?php endif; ?></p>
        <div class="table-responsive mt-2">
          <table class="table mb-0">
            <thead><tr><th>Mode</th><th>Devise</th><th class="text-end">Reçu</th><th class="text-end">Sorti</th><th class="text-end">Monnaie rendue</th><th class="text-end">Net</th></tr></thead>
            <tbody>
              <?php foreach ($summary['payments'] as $payment): ?>
                <tr>
                  <td><?= e($payment['method_name']) ?></td>
                  <td><?= e($payment['currency']) ?></td>
                  <td class="text-end"><?= e(number($payment['received'])) ?></td>
                  <td class="text-end"><?= e(number($payment['disbursed'])) ?></td>
                  <td class="text-end"><?= e(number($payment['change_net'])) ?></td>
                  <td class="text-end fw-bold<?= $payment['net'] < 0 ? ' text-danger' : '' ?>"><?= e(number($payment['net'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <?php if ($summary['cash_movements']): ?>
    <div class="card grid-margin">
      <div class="card-body">
        <h3>Apports, retraits et dépôts</h3>
        <p class="dash-note">Mouvements de caisse hors ventes et dépenses</p>
        <?php foreach ($summary['cash_movements'] as $movement): ?>
          <div class="dash-row border-top py-2 mt-2">
            <span><?= e($cashCategories[$movement['category']] ?? $movement['category']) ?></span>
            <span class="fw-bold"><?= e(($movement['transaction_type'] === 'out' ? "\u{2212}" : '+') . money($movement['amount'], $movement['currency'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Données du graphique, lues par assets/js/dashboard.js -->
  <script>window.dashboardData = <?= json(getEvolutionChart($dashboard['evolution'], $dashboard['group'], $currency)) ?>;</script>

  <?php endif; ?>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
