<?php

// Stock et mouvements, lus et écrits dans duka-api. Les quantités sont dans l'unité de vente du produit.

require_once __DIR__ . '/product_repository.php';

/** Types de mouvement de l'API */
const STOCK_MOVEMENTS = [
    'purchase' => 'Achat',
    'sale' => 'Vente',
    'sale_return' => 'Retour client',
    'purchase_return' => 'Retour fournisseur',
    'damage' => 'Casse',
    'loss' => 'Perte',
    'adjustment_in' => 'Ajustement +',
    'adjustment_out' => 'Ajustement −',
];

/** Mouvements saisis à la main */
const STOCK_ADJUSTMENTS = [
    'adjustment_in' => 'Entrée (ajustement +)',
    'adjustment_out' => 'Sortie (ajustement −)',
    'damage' => 'Casse',
    'loss' => 'Perte',
];

/** État d'une ligne de stock : [classe du badge, texte] */
function stockState(array $stock): array
{
    return match (true) {
        $stock['quantity'] < 0 => ['badge-opacity-danger', 'Négatif'],
        $stock['quantity'] == 0 => ['badge-opacity-danger', 'Rupture'],
        (bool) $stock['is_low'] => ['badge-opacity-warning', 'Stock bas'],
        default => ['badge-opacity-success', 'Suffisant'],
    };
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function stockError(string $message): string
{
    return strtr($message, [
        'champ quantity' => 'champ Quantité', 'champ reason' => 'champ Motif', 'champ type' => 'champ Mouvement',
        'champ product_id' => 'champ Produit', 'champ category_id' => 'champ Catégorie',
        'champ date_from' => 'champ Du', 'champ date_to' => 'champ Au',
    ]);
}
