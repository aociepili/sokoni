<?php

// Caisses et mouvements d'espèces, lus et écrits dans duka-api. Une caisse = un utilisateur et une devise.

require_once __DIR__ . '/sale_repository.php';

/** Mouvements hors vente, achat et dépense : [sens, texte] */
const CASH_MOVEMENTS = [
    'contribution' => ['in', 'Apport'],
    'bank_withdrawal' => ['in', 'Retrait de la banque'],
    'other_in' => ['in', 'Autre entrée'],
    'bank_deposit' => ['out', 'Dépôt à la banque'],
    'withdrawal' => ['out', 'Retrait du propriétaire'],
    'other_out' => ['out', 'Autre sortie'],
];

/** Écart constaté à la fermeture : [couleur du texte, texte] */
function cashDifference(mixed $difference, string $currency): array
{
    return match (true) {
        $difference < 0 => ['text-danger', 'Il manque ' . money(-$difference, $currency)],
        $difference > 0 => ['text-warning', money($difference, $currency) . ' en trop'],
        default => ['text-success', 'Aucun écart'],
    };
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function cashError(string $message): string
{
    return strtr($message, [
        'champ opening_amount' => 'champ Argent dans la caisse', 'champ closing_amount' => 'champ Argent compté',
        'champ amount' => 'champ Montant', 'champ description' => 'champ Description', 'champ category' => 'champ Mouvement',
        'champ currency_id' => 'champ Devise',
    ]);
}
