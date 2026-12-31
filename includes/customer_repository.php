<?php

// Clients et leurs dettes (une par vente à crédit), lus et écrits dans duka-api.

require_once __DIR__ . '/sale_repository.php';

/** État d'une dette : [classe du badge, texte] */
function creditState(array $credit): array
{
    return match (true) {
        (bool) $credit['is_overdue'] => ['badge-opacity-danger', 'En retard'],
        $credit['status'] === 'paid' => ['badge-opacity-success', 'Soldée'],
        $credit['status'] === 'cancelled' => ['bg-white text-dark border', 'Annulée par un retour'],
        $credit['status'] === 'partially_paid' => ['badge-opacity-warning', 'Partielle'],
        default => ['badge-opacity-warning', 'À payer'],
    };
}

/** Champs du formulaire client, prêts pour l'API. */
function customerInput(): array
{
    return array_map('postText', array_combine($fields = ['name', 'phone', 'email', 'address', 'notes'], $fields));
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function customerError(string $message): string
{
    return strtr($message, [
        'champ name' => 'champ Nom', 'champ credit_limit' => 'champ Limite de crédit',
        'champ amount' => 'champ Montant reçu', 'champ payment_method_id' => 'champ Mode de paiement',
    ]);
}
