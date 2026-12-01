<?php
/**
 * Configuratie. Dit bestand staat buiten de webroot (src/public).
 * Volgorde: config.local.php (niet in Git) → omgevingsvariabelen → veilige standaardwaarden.
 */
declare(strict_types=1);

$GLOBALS['__local_config'] = is_file(__DIR__ . '/config.local.php') ? (array) require __DIR__ . '/config.local.php' : [];

function env(string $key, string $default): string
{
    $local = $GLOBALS['__local_config'][$key] ?? null;
    if (is_string($local) && $local !== '') {
        return $local;
    }
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
}

define('DB_HOST', env('DB_HOST', '127.0.0.1'));
define('DB_PORT', env('DB_PORT', '3306'));
define('DB_NAME', env('DB_NAME', 'oudegracht'));
define('DB_USER', env('DB_USER', 'oudegracht_app'));
define('DB_PASS', env('DB_PASS', 'wijzig-dit-wachtwoord'));

/**
 * URL-pad van src/public, zonder slash aan het eind.
 * '' als src/public de document root is; anders automatisch bepaald
 * (bijv. '/6.1-module-utrecht-archive-2026/src/public' in de Docker-omgeving).
 */
function detect_base_url(): string
{
    $configured = env('APP_BASE_URL', '-');
    if ($configured !== '-') {
        return rtrim($configured, '/');
    }
    $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $public  = realpath(dirname(__DIR__) . '/public');
    if ($docRoot && $public && str_starts_with($public, $docRoot)) {
        $path = str_replace(DIRECTORY_SEPARATOR, '/', substr($public, strlen($docRoot)));
        return rtrim(implode('/', array_map('rawurlencode', explode('/', $path))), '/');
    }
    return '';
}
define('BASE_URL', detect_base_url());

// Map waarin uploads worden opgeslagen en de publieke URL ervan.
define('UPLOAD_DIR', dirname(__DIR__) . '/public/uploads');
define('UPLOAD_URL', BASE_URL . '/uploads');

// Sessie verloopt na 30 minuten inactiviteit.
define('SESSION_TIMEOUT', 30 * 60);

// Inlogbeperking: maximaal 5 mislukte pogingen binnen 15 minuten.
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_WINDOW_MIN', 15);

// Minimale wachtwoordlengte.
define('PASSWORD_MIN_LENGTH', 10);

// Toegestane uploads: extensie => [mediatype, toegestane MIME-typen, max bytes].
define('UPLOAD_RULES', [
    'mp4'  => ['video',      ['video/mp4'],                                600 * 1024 * 1024],
    'jpg'  => ['afbeelding', ['image/jpeg'],                               10 * 1024 * 1024],
    'jpeg' => ['afbeelding', ['image/jpeg'],                               10 * 1024 * 1024],
    'png'  => ['afbeelding', ['image/png'],                                10 * 1024 * 1024],
    'webp' => ['afbeelding', ['image/webp'],                               10 * 1024 * 1024],
    'mp3'  => ['audio',      ['audio/mpeg', 'audio/mp3'],                  20 * 1024 * 1024],
    'ogg'  => ['audio',      ['audio/ogg', 'application/ogg'],             20 * 1024 * 1024],
    'wav'  => ['audio',      ['audio/wav', 'audio/x-wav', 'audio/wave'],   20 * 1024 * 1024],
    'vtt'  => ['ondertitel', ['text/vtt', 'text/plain'],                   1 * 1024 * 1024],
]);
