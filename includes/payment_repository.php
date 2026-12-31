<?php

// Paiements (argent reçu et sorti) et ce qu'ils règlent, lus dans duka-api.

require_once __DIR__ . '/sale_repository.php';
require_once __DIR__ . '/purchase_repository.php';

/** Sens d'un paiement : [texte, signe, couleur] */
const PAYMENT_TYPES = [
    'receipt' => ['Reçu', '+', 'text-success'],
    'disbursement' => ['Sorti', '−', 'text-danger'],
];

/** Cherche une ligne par son id dans une liste paginée : l'API n'a pas de lecture directe pour les dettes. */
function findInPages(string $route, int $id): ?array
{
    $page = 1;
    do {
        $data = apiRequest('GET', $route, ['page' => $page, 'limit' => 100])['data'];
        foreach ($data['data'] ?? [] as $row) {
            if ((int) $row['id'] === $id) {
                return $row;
            }
        }
    } while (!empty($data['data']) && $page++ * $data['limit'] < $data['total']);

    return null;
}

/**
 * Ce que règle un paiement, selon les droits de l'utilisateur.
 *
 * @return array title ; reference et url du document, party (client ou fournisseur), currency (devise du document),
 *               ou null ; locked : pourquoi le paiement ne s'annule pas ici, null s'il peut l'être
 */
function paymentDocument(array $payment): array
{
    $allocation = $payment['allocations'][0] ?? ['document_type' => 'other', 'document_id' => 0, 'allocated_amount' => 0];
    $id = (int) $allocation['document_id'];
    $document = ['title' => 'Paiement', 'reference' => null, 'url' => null, 'party' => null, 'currency' => null, 'locked' => 'Ce paiement ne peut pas être annulé.'];

    switch ($allocation['document_type']) {
        case 'sale':
            $isRefund = $payment['transaction_type'] === 'disbursement';
            $document['title'] = $isRefund ? "Remboursement d'un retour client" : "Paiement d'une vente";
            $document['locked'] = $isRefund ? "Un retour client ne s'annule pas, son remboursement non plus." : "Le paiement fait au moment de la vente ne s'annule pas. Pour rendre l'argent, faites un retour client depuis la vente.";
            $sale = hasPermission('sale.read') ? apiRequest('GET', 'sale/readById', ['id' => $id])['data'] : [];
            if (isset($sale['id'])) {
                $document = ['reference' => $sale['reference'], 'url' => "sales/view.php?id=$id", 'party' => $sale['customer_name'], 'currency' => $sale['currency']] + $document;
            }
            break;

        case 'customer_credit':
            $document['title'] = "Dette d'un client";
            $document['locked'] = "Pour annuler ce paiement, il faut aussi avoir le droit de voir les clients et les ventes.";
            $credit = hasPermission('customer.read') ? findInPages('customer/credits', $id) : null;
            if (!$credit) {
                break;
            }
            $document = ['reference' => $credit['sale_reference'], 'party' => $credit['customer_name'], 'currency' => $credit['currency']] + $document;
            $sale = hasPermission('sale.read') ? apiRequest('GET', 'sale/readById', ['id' => $credit['sale_id']])['data'] : [];
            if (isset($sale['id'])) {
                $document['url'] = 'sales/view.php?id=' . (int) $sale['id'];
                // Annuler un argent déjà rendu au client lui laisserait une dette pour des produits qu'il n'a plus
                $refunded = array_sum(array_column($sale['returns'], 'refund_amount'));
                $document['locked'] = $refunded > $sale['paid_amount'] - $allocation['allocated_amount'] + 0.001
                    ? "Cet argent a déjà été rendu au client, en tout ou en partie, lors d'un retour : le paiement ne peut plus être annulé."
                    : null;
            }
            break;

        case 'supplier_account':
            $document['title'] = "Paiement d'un fournisseur";
            $document['locked'] = 'Pour annuler ce paiement, il faut aussi avoir le droit de voir les fournisseurs.';
            $account = hasPermission('supplier.read') ? findInPages('supplier/accounts', $id) : null;
            if ($account) {
                $document = ['reference' => $account['purchase_reference'], 'party' => $account['supplier_name'], 'currency' => $account['currency'], 'locked' => null,
                    'url' => canReadPurchases() ? 'purchases/view.php?id=' . (int) $account['purchase_id'] : null] + $document;
            }
            break;

        case 'expense':
            $document['title'] = "Paiement d'une dépense";
            $document['locked'] = 'Annulez plutôt la dépense : son paiement sera annulé avec elle.';
            $expense = hasPermission('expense.read') ? apiRequest('GET', 'expense/readById', ['id' => $id])['data'] : [];
            if (isset($expense['id'])) {
                $document = ['reference' => $expense['reference'], 'url' => "expenses/view.php?id=$id", 'currency' => $expense['currency']] + $document;
            }
            break;
    }

    return $document;
}

/** Remplace les messages de l'API par ceux de l'écran. */
function paymentError(string $message): string
{
    return strtr($message, [
        'champ payment_method_id' => 'champ Mode', 'champ date_from' => 'champ Du', 'champ date_to' => 'champ Au',
        "Ouvrez d'abord votre caisse dans cette devise" => "Ce paiement est en espèces : ouvrez d'abord votre caisse dans la même devise (menu Caisse)",
    ]);
}
