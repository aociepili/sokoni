<?php

require_once __DIR__ . '/../config/api.php';

/**
 * Appelle duka-api avec le token de l'utilisateur connecté.
 *
 *   apiRequest('GET', 'product/readAll', ['search' => 'sucre'])
 *   apiRequest('POST', 'customer/create', ['name' => 'Jean'])
 *
 * Pour envoyer un fichier, mettre un CURLFile dans $params : la requête part alors en multipart/form-data.
 *
 * @return array{status: int, data: array, error: ?string} status vaut 0 si l'API ne répond pas ;
 *         error est un message à montrer, null si tout va bien
 */
function apiRequest(string $method, string $route, array $params = []): array
{
    $url = API_URL . '/' . $route;
    $headers = ['Accept: application/json'];
    if (!empty($_SESSION['token'])) {
        $headers[] = 'Authorization: Bearer ' . $_SESSION['token'];
    }

    $options = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 15,
    ];
    if ($method === 'GET') {
        $url .= $params ? '?' . http_build_query($params) : '';
    } elseif (array_filter($params, fn($value) => $value instanceof CURLFile)) {
        $options[CURLOPT_POSTFIELDS] = $params;
    } else {
        $headers[] = 'Content-Type: application/json';
        $options[CURLOPT_POSTFIELDS] = json_encode((object) $params, JSON_INVALID_UTF8_SUBSTITUTE);
    }

    $curl = curl_init($url);
    curl_setopt_array($curl, $options + [CURLOPT_HTTPHEADER => $headers]);
    $body = curl_exec($curl);
    $status = $body === false ? 0 : (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    if ($body === false) {
        error_log("duka-api, $route : " . curl_error($curl));
    }
    curl_close($curl);

    $data = $body === false ? null : json_decode($body, true);
    $error = null;
    if (!is_array($data) || $status >= 500) {
        $error = 'Le service est indisponible pour le moment. Réessayez dans quelques instants.';
    } elseif ($status >= 400) {
        $error = $data['message'] ?? $data['error'] ?? 'La demande a été refusée.';
    }

    return ['status' => $status, 'data' => is_array($data) ? $data : [], 'error' => $error];
}

/** Adresse d'une photo de duka-api (« public/img/... »), ou null sans photo. */
function apiImage(?string $path): ?string
{
    return $path ? preg_replace('#/api$#', '', API_URL) . '/' . $path : null;
}
