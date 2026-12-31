<?php

// Dépenses de la boutique, lues et écrites dans duka-api. Seules les dépenses payées comptent dans le résultat.

require_once __DIR__ . '/sale_repository.php';

/** État d'une dépense : [classe du badge, texte] */
const EXPENSE_STATES = [
    'pending' => ['badge-opacity-warning', 'À payer'],
    'validated' => ['badge-opacity-success', 'Payée'],
    'cancelled' => ['bg-white text-dark border', 'Annulée'],
];

/** Montant à payer dans une autre devise, arrondi au centime supérieur comme l'attend l'API. */
function convertAmount(mixed $amount, float $fromRate, float $toRate): string
{
    return number_format(ceil($amount * $fromRate / $toRate * 100 - 1e-6) / 100, 2, '.', '');
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function expenseError(string $message): string
{
    return strtr($message, [
        'champ amount' => 'champ Montant', 'champ description' => 'champ Description', 'champ name' => 'champ Nom',
        'champ expense_category_id' => 'champ Catégorie', 'champ expense_date' => 'champ Date',
        'champ payment_method_id' => 'champ Mode de paiement', 'champ date_from' => 'champ Du', 'champ date_to' => 'champ Au',
        "Ouvrez d'abord votre caisse dans cette devise" => "Ouvrez d'abord votre caisse dans cette devise (menu Caisse)",
    ]);
}
