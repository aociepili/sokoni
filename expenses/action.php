<?php

// Paie ou annule une dépense, puis revient à sa fiche.

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/expense_repository.php';

requireLogin();
requirePermission('expense.read');

$action = postText('action');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !in_array($action, ['pay', 'cancel'], true)) {
    redirect('expenses/index.php');
}
requirePermission($action === 'pay' ? 'expense.create' : 'expense.cancel');

$id = (int) postText('id');
$error = isCsrfValid() ? null : 'Le formulaire a expiré, veuillez réessayer.';
$data = ['id' => $id];

if ($error === null && $action === 'pay') {
    $data['payment'] = ['payment_method_id' => postText('payment_method_id')];
    if (postText('transaction_reference') !== '') {
        $data['payment']['transaction_reference'] = postText('transaction_reference');
    }

    // Dans une autre devise, le montant est recalculé ici, au taux du jour
    $expense = apiRequest('GET', 'expense/readById', ['id' => $id]);
    $error = $expense['error'];
    $currencyId = postText('currency_id');
    if ($error === null && $currencyId !== '' && $currencyId !== (string) $expense['data']['currency_id']) {
        $rates = array_column(getSaleCurrencies(currentShop()), 'rate', 'id');
        $from = $rates[$expense['data']['currency_id']] ?? null;
        $to = $rates[$currencyId] ?? null;
        if ($from === null || $to === null) {
            $error = "Cette devise n'a pas de taux de change.";
        } else {
            $data['payment'] += ['currency_id' => $currencyId, 'amount' => convertAmount($expense['data']['amount'], $from, $to)];
        }
    }
}

$error ??= apiRequest('POST', "expense/$action", $data)['error'];
flashSet($error ? 'danger' : 'success', $error ? expenseError($error) : ($action === 'pay' ? 'Dépense payée.' : 'Dépense annulée.'));
redirect("expenses/view.php?id=$id");
