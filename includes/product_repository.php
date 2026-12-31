<?php

// Produits, catégories et unités, lus et écrits dans duka-api.

require_once __DIR__ . '/api.php';

/** Catégories triées, avec leur chemin complet : [id => 'Boissons › Jus'] */
function getCategoryNames(): array
{
    $categories = array_column(apiRequest('GET', 'category/readAll')['data']['data'] ?? [], null, 'id');
    $names = [];
    foreach ($categories as $id => $category) {
        $path = [$category['name']];
        while (isset($categories[$category['parent_id']])) {
            $category = $categories[$category['parent_id']];
            array_unshift($path, $category['name']);
        }
        $names[$id] = implode(' › ', $path);
    }
    asort($names, SORT_NATURAL | SORT_FLAG_CASE);

    return $names;
}

/** Unités actives : [id => 'Carton (ctn)'] */
function getUnitNames(): array
{
    $units = apiRequest('GET', 'unit/readActive')['data']['data'] ?? [];

    return array_column(array_map(fn($unit) => [$unit['id'], "{$unit['name']} ({$unit['abbreviation']})"], $units), 1, 0);
}

/** Champ de formulaire en texte, '' s'il manque. */
function postText(string $field): string
{
    return is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
}

/** Nombre saisi à la française (« 1 500,50 ») → écriture de l'API (« 1500.50 »). Vide : 0 */
function postNumber(string $field): string
{
    $number = str_replace([' ', "\u{A0}", "\u{202F}", ','], ['', '', '', '.'], postText($field));

    return $number === '' ? '0' : $number;
}

/** Montant saisi, 2 décimales au maximum : dans « 50.000 », le point sépare donc forcément les milliers */
function postAmount(string $field): string
{
    $amount = postNumber($field);

    return preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/', $amount) ? str_replace('.', '', $amount) : $amount;
}

/** Nombre de l'API à mettre dans un champ : 3500.0000 → 3500 ; 12.5000 → 12,5 */
function inputNumber(mixed $number): string
{
    $number = (string) $number;
    if (str_contains($number, '.')) {
        $number = rtrim(rtrim($number, '0'), '.');
    }
    // Exactement 3 décimales ressemblerait à un séparateur de milliers (voir priceError)
    if (preg_match('/\.\d{3}$/', $number)) {
        $number .= '0';
    }

    return str_replace('.', ',', $number);
}

/** « 1.500 » peut vouloir dire 1500 ou 1,5 : on demande de préciser plutôt que d'enregistrer un mauvais prix. */
function priceError(string $field, string $label): ?string
{
    if (!preg_match('/^\d{1,3}([.,]\d{3})+$/', postText($field))) {
        return null;
    }

    return "$label : écrivez les milliers sans point ni virgule, par exemple " . str_replace(['.', ','], '', postText($field)) . '.';
}

/** Quantité : la virgule est décimale (« 1,250 » kg), mais « 1.500 » peut vouloir dire 1500 ou 1,5. */
function quantityError(string $field, string $label): ?string
{
    if (!preg_match('/^[1-9]\d{0,2}(\.\d{3})+$/', postText($field))) {
        return null;
    }

    return "$label : écrivez les milliers sans point (" . str_replace('.', '', postText($field)) . ') et les décimales avec une virgule.';
}

/** Lignes d'une vente ou d'un achat qu'on peut encore rendre, avec leur reste (left) : [id => ligne] */
function returnableItems(array $items): array
{
    $returnable = [];
    foreach ($items as $item) {
        $item['left'] = round($item['quantity'] - $item['returned_quantity'], 3);
        if ($item['left'] > 0) {
            $returnable[$item['id']] = $item;
        }
    }

    return $returnable;
}

/**
 * Quantités rendues, saisies dans les champs quantity_<id>. $items vient de returnableItems().
 *
 * @return array [[id => quantité], message d'erreur ou null]
 */
function postReturn(array $items): array
{
    $quantities = [];
    foreach ($items as $id => $item) {
        $quantity = postNumber("quantity_$id");
        if ($quantity === '0') {
            continue;
        }
        $error = quantityError("quantity_$id", $item['product_name']);
        if ($error === null && is_numeric($quantity) && $quantity > $item['left']) {
            $error = "{$item['product_name']} : on peut rendre " . quantity($item['left'], $item['unit']) . ' au maximum.';
        }
        if ($error !== null) {
            return [[], $error];
        }
        $quantities[$id] = $quantity;
    }

    return [$quantities, $quantities ? null : 'Saisissez la quantité rendue pour au moins un produit.'];
}

/** Remplace les noms de champs de l'API par ceux de l'écran. */
function productError(string $message): string
{
    return strtr($message, [
        'champ name' => 'champ Nom', 'champ sku' => 'champ Code interne', 'Ce sku' => 'Ce code interne',
        'champ selling_price' => 'champ Prix de vente', 'champ purchase_price' => "champ Prix d'achat",
        'champ min_stock' => 'champ Stock minimum', 'champ base_unit_id' => 'champ Unité',
        'champ unit_id' => 'champ Unité', 'champ conversion_factor' => 'champ Contenance',
        'champ category_id' => 'champ Catégorie',
    ]);
}

/** Valeurs du formulaire produit, prêtes pour l'API. */
function productInput(): array
{
    $input = [
        'name' => postText('name'),
        'category_id' => postText('category_id'),
        'base_unit_id' => postText('base_unit_id'),
        'selling_price' => postNumber('selling_price'),
        'min_stock' => postNumber('min_stock'),
        'sku' => postText('sku'),
        'barcode' => postText('barcode'),
        'description' => postText('description'),
    ];
    if (hasPermission('product.cost')) {
        $input['purchase_price'] = postNumber('purchase_price');
    }

    return $input;
}

/** Erreurs à montrer avant même d'appeler l'API. */
function productErrors(array $input): array
{
    return array_values(array_filter([
        $input['name'] === '' ? 'Saisissez le nom du produit.' : null,
        $input['base_unit_id'] === '' ? "Choisissez l'unité de vente." : null,
        postText('selling_price') === '' ? 'Saisissez le prix de vente.' : null,
        priceError('selling_price', 'Prix de vente'),
        priceError('purchase_price', "Prix d'achat"),
        quantityError('min_stock', 'Stock minimum'),
    ]));
}

/** Crée la catégorie saisie dans « Nouvelle catégorie » et la choisit pour le produit. Renvoie l'erreur éventuelle. */
function createTypedCategory(array &$input): ?string
{
    if (postText('new_category') === '' || !hasPermission('category.manage')) {
        return null;
    }
    $response = apiRequest('POST', 'category/create', ['name' => postText('new_category')]);
    if ($response['error'] === null) {
        $input['category_id'] = (string) $response['data']['id'];
        // Créée : si la suite échoue, le formulaire ne doit pas la recréer
        $_POST['new_category'] = '';
    }

    return $response['error'];
}

/** Envoie la photo choisie dans le formulaire, s'il y en a une. Renvoie l'erreur éventuelle. */
function uploadProductImage(int $id): ?string
{
    $file = $_FILES['image'] ?? null;
    if (!$file || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return "La photo n'a pas été reçue : elle est peut-être trop lourde (2 Mo au maximum).";
    }

    return apiRequest('POST', 'product/uploadImage', [
        'id' => $id,
        'image' => new CURLFile($file['tmp_name'], 'application/octet-stream', 'photo'),
    ])['error'];
}
