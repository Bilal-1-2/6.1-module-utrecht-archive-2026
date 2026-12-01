<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('hua_cms');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL . '/cms/',
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

function current_user(): ?array
{
    return $_SESSION['gebruiker'] ?? null;
}

/** Elke CMS-pagina roept dit aan: controleert sessie, time-out en (optioneel) rol. */
function require_login(?string $role = null): array
{
    start_secure_session();
    send_security_headers();

    $user = current_user();
    $last = $_SESSION['laatste_activiteit'] ?? 0;
    if ($user && time() - $last > SESSION_TIMEOUT) {
        logout_user();
        start_secure_session();
        flash('Je sessie is verlopen. Log opnieuw in.', 'fout');
        redirect(url('cms/login.php'));
    }
    if (!$user) {
        redirect(url('cms/login.php'));
    }

    // Controleer of het account nog actief is (rol kan intussen gewijzigd zijn).
    $fresh = q('SELECT id, naam, email, rol, actief FROM gebruikers WHERE id = ?', [$user['id']])->fetch();
    if (!$fresh || !$fresh['actief']) {
        logout_user();
        redirect(url('cms/login.php'));
    }
    $_SESSION['gebruiker'] = ['id' => (int) $fresh['id'], 'naam' => $fresh['naam'], 'email' => $fresh['email'], 'rol' => $fresh['rol']];
    $_SESSION['laatste_activiteit'] = time();

    if ($role !== null && $fresh['rol'] !== $role) {
        http_response_code(403);
        exit('Je hebt geen toegang tot deze pagina.');
    }
    return $_SESSION['gebruiker'];
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'onbekend'), 0, 45);
}

function login_blocked(string $email): bool
{
    $count = q(
        'SELECT COUNT(*) FROM login_pogingen
         WHERE geslaagd = 0 AND tijdstip > (NOW() - INTERVAL ' . (int) LOGIN_WINDOW_MIN . ' MINUTE)
           AND (email = ? OR ip = ?)',
        [$email, client_ip()]
    )->fetchColumn();
    return (int) $count >= LOGIN_MAX_ATTEMPTS;
}

function log_login_attempt(string $email, bool $success): void
{
    q('INSERT INTO login_pogingen (email, ip, geslaagd) VALUES (?, ?, ?)', [$email, client_ip(), $success ? 1 : 0]);
}

/** Geeft true bij een geslaagde login. Meldingen verraden niet of een e-mailadres bestaat. */
function attempt_login(string $email, string $password): bool
{
    $user = q('SELECT * FROM gebruikers WHERE email = ? AND actief = 1', [$email])->fetch();
    // Ook bij een onbekend adres een hash controleren, zodat de responstijd gelijk blijft.
    $hash = $user['wachtwoord_hash'] ?? password_hash('geen-gebruiker', PASSWORD_DEFAULT);
    $ok = password_verify($password, $hash) && $user !== false;
    log_login_attempt($email, (bool) $ok);
    if (!$ok) {
        return false;
    }
    if (password_needs_rehash($user['wachtwoord_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE gebruikers SET wachtwoord_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    session_regenerate_id(true);
    $_SESSION['gebruiker'] = ['id' => (int) $user['id'], 'naam' => $user['naam'], 'email' => $user['email'], 'rol' => $user['rol']];
    $_SESSION['laatste_activiteit'] = time();
    unset($_SESSION['csrf']);
    q('UPDATE gebruikers SET laatste_login = NOW() WHERE id = ?', [$user['id']]);
    return true;
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
