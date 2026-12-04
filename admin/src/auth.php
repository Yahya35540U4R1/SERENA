<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function verifierAuthentification(): void
{
    if (!isset($_SESSION['administrateur'])) {
        header('Location: compte.php');
        exit;
    }
}
function verifierRole(string $role): void
{
    if (!isset($_SESSION['administrateur'])
        || $_SESSION['administrateur']['role'] !== $role) {
        http_response_code(403);
        die('Accès interdit : vous n’avez pas les autorisations nécessaires.');
    }
}
function jetonCsrf(): string
{
    if (!isset($_SESSION['jeton_csrf'])) {
        $_SESSION['jeton_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['jeton_csrf'];
}

function verifierJetonCsrf(mixed $jeton): bool
{
    return is_string($jeton)
        && isset($_SESSION['jeton_csrf'])
        && hash_equals($_SESSION['jeton_csrf'], $jeton);
}
