<?php
declare(strict_types=1);

/** HTML-escape voor alle uitvoer (XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function send_security_headers(): void
{
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self'; "
        . "style-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'; "
        . "form-action 'self'; frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: SAMEORIGIN');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** Eenmalige melding voor de volgende pagina (na een POST/redirect). */
function flash(string $message, string $type = 'succes'): void
{
    $_SESSION['flash'][] = ['tekst' => $message, 'type' => $type];
}

function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function post_str(string $key, int $maxLength = 65535): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $value = trim(str_replace("\r\n", "\n", $value));
    return mb_substr($value, 0, $maxLength);
}

function post_int(string $key): ?int
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value) || $value === '' || filter_var($value, FILTER_VALIDATE_INT) === false) {
        return null;
    }
    return (int) $value;
}

function get_int(string $key): ?int
{
    $value = $_GET[$key] ?? '';
    if (!is_string($value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
        return null;
    }
    return (int) $value;
}

/** "2:35" of "155" of "155.5" → seconden; null bij ongeldige invoer. */
function parse_time(string $value): ?float
{
    $value = trim(str_replace(',', '.', $value));
    if (preg_match('/^(\d{1,3}):([0-5]?\d(?:\.\d+)?)$/', $value, $m)) {
        return (int) $m[1] * 60 + (float) $m[2];
    }
    if (preg_match('/^\d+(?:\.\d+)?$/', $value)) {
        return (float) $value;
    }
    return null;
}

function format_time(float $seconds): string
{
    $seconds = max(0, $seconds);
    $min = (int) floor($seconds / 60);
    $sec = $seconds - $min * 60;
    $secText = fmod($sec, 1.0) === 0.0 ? sprintf('%02d', (int) $sec) : sprintf('%04.1f', $sec);
    return $min . ':' . $secText;
}

function format_bytes(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
    }
    return number_format($bytes / 1024, 0, ',', '.') . ' kB';
}

function media_url(?string $fileName): ?string
{
    return $fileName ? UPLOAD_URL . '/' . rawurlencode($fileName) : null;
}

/** Pad binnen src/public → volledige URL-pad, rekening houdend met een submap (BASE_URL). */
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

/** Maximale uploadgrootte die PHP op deze server toestaat (upload_max_filesize / post_max_size). */
function php_upload_limit(): int
{
    $toBytes = static function (string $v): int {
        $v = trim($v);
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    };
    $limits = array_filter([$toBytes((string) ini_get('upload_max_filesize')), $toBytes((string) ini_get('post_max_size'))]);
    return $limits ? min($limits) : 0;
}
