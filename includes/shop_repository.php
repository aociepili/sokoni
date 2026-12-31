<?php

// Paramètres de la boutique et modes de paiement, écrits dans duka-api.

require_once __DIR__ . '/product_repository.php';

const METHOD_TYPES = ['cash' => 'Espèces', 'mobile_money' => 'Mobile money', 'bank' => 'Banque', 'other' => 'Autre'];

/** Fuseaux d'Afrique, plus celui de la boutique : ['Africa/Kinshasa' => 'Kinshasa (UTC+01:00)'] */
function getTimezones(string $current): array
{
    $zones = [];
    foreach (array_unique([...DateTimeZone::listIdentifiers(DateTimeZone::AFRICA), $current]) as $zone) {
        $city = str_replace(['Africa/', '_'], ['', ' '], $zone);
        $zones[$zone] = "$city (UTC" . (new DateTimeImmutable('now', new DateTimeZone($zone)))->format('P') . ')';
    }
    asort($zones);

    return $zones;
}

/** Valeurs du formulaire des paramètres, prêtes pour l'API. */
function shopInput(): array
{
    return [
        'name' => postText('name'),
        'phone' => postText('phone'),
        'email' => postText('email'),
        'address' => postText('address'),
        'tax_number' => postText('tax_number'),
        'tax_rate' => postNumber('tax_rate'),
        'prices_include_tax' => postText('prices_include_tax') === '1',
        'change_tolerance' => postAmount('change_tolerance'),
        'timezone' => postText('timezone'),
    ];
}

function shopInputError(array $input): ?string
{
    return match (true) {
        $input['name'] === '' => 'Saisissez le nom de la boutique.',
        !preg_match('/^\d{1,2}(\.\d{1,2})?$/', $input['tax_rate']) => 'Taux de TVA : saisissez un nombre entre 0 et 99,99, avec 2 décimales au maximum.',
        default => null,
    };
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function shopError(string $message): string
{
    return strtr($message, [
        'champ name' => 'champ Nom', 'champ change_tolerance' => 'champ Écart accepté sur la monnaie rendue',
        'champ tax_rate' => 'champ Taux de TVA', 'champ type' => 'champ Type',
    ]);
}
