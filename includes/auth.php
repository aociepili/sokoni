<?php

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/api.php';

// Durée d'un token de duka-api, en secondes
const TOKEN_LIFETIME = 28800;

/** Options communes du cookie de session. */
function sessionCookie(): array
{
    return ['path' => BASE_URL, 'httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'];
}

function startSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Nom propre à duka : les autres projets de localhost (csc-admin...) ont leur propre session
    session_name('DUKASESSID');
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params(['lifetime' => 0] + sessionCookie());
    session_start();
}

/** Utilisateur connecté, tel que renvoyé par duka-api (name, username, roles, permissions...), ou null. */
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** L'utilisateur connecté a-t-il cette permission ? hasPermission('sale.create') */
function hasPermission(string $permission): bool
{
    return in_array($permission, currentUser()['permissions'] ?? [], true);
}

/** Boutique de l'utilisateur connecté (name, currency_code, timezone...), vide si l'API ne répond pas. */
function currentShop(): array
{
    static $shop = null;

    return $shop ??= apiRequest('GET', 'shop/readById')['data'];
}

/** À appeler après requireLogin() : sans ce droit, affiche un message et s'arrête. */
function requirePermission(string $permission): void
{
    if (!hasPermission($permission)) {
        http_response_code(403);
        $pageTitle = 'Accès refusé';
        require __DIR__ . '/layout_header.php';
        echo '<div class="alert alert-info">Votre compte n\'a pas accès à cette page. Demandez ce droit à votre administrateur.</div>';
        require __DIR__ . '/layout_footer.php';
        exit;
    }
}

/** Message affiché en haut de la page suivante. type : success, warning ou danger */
function flashSet(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flashGet(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

/** Connecte l'utilisateur auprès de duka-api. Renvoie le message d'erreur, ou null si c'est réussi. */
function loginUser(string $username, string $password, bool $remember = false): ?string
{
    $response = apiRequest('POST', 'user/login', ['username' => $username, 'password' => $password]);
    if ($response['error'] !== null) {
        return $response['error'];
    }

    session_regenerate_id(true);
    $_SESSION = ['token' => $response['data']['token'], 'user' => $response['data']['data']];

    // « Rester connecté » : le cookie survit à la fermeture du navigateur, jusqu'à l'expiration du token
    if ($remember) {
        setcookie(session_name(), session_id(), ['expires' => time() + TOKEN_LIFETIME] + sessionCookie());
    }

    return null;
}

/** Ferme la session ici ; le token est annulé dans duka-api. */
function logoutUser(): void
{
    if (!empty($_SESSION['token'])) {
        apiRequest('POST', 'user/logout');
    }
    clearSession();
}

/** Vide la session et change son identifiant. */
function clearSession(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** À appeler en haut de chaque page protégée, avant de lire des données. */
function requireLogin(): void
{
    startSession();
    if (!currentUser()) {
        redirect('login.php');
    }

    // Relit le compte : désactivation, nouveau mot de passe ou nouveaux droits prennent effet tout de suite
    $response = apiRequest('GET', 'user/me');
    if ($response['status'] === 401) {
        clearSession();
        $_SESSION['login_message'] = 'Votre session est terminée, veuillez vous reconnecter.';
        redirect('login.php');
    }
    if ($response['error'] === null) {
        $_SESSION['user'] = $response['data'];
    }
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Champ caché à mettre dans chaque formulaire POST. */
function csrfField(): string
{
    $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

/** Le formulaire reçu vient-il bien de nos pages ? */
function isCsrfValid(): bool
{
    $token = $_POST['csrf_token'] ?? null;

    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function userInitials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));

    return mb_strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1] ?? '', 0, 1));
}
