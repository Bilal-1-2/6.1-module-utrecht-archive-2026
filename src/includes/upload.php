<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Verwerkt één geüpload bestand uit $_FILES[$field].
 * Controleert extensie, echte MIME-type (finfo) en grootte, en bewaart onder een willekeurige naam.
 * Geeft ['id' => media-id] of ['fout' => melding] terug; null als er geen bestand gekozen is.
 */
function handle_upload(string $field, ?string $expectedType = null, string $omschrijving = ''): ?array
{
    $file = $_FILES[$field] ?? null;
    if (!$file || !is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return ['fout' => 'Het bestand is te groot.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return ['fout' => 'Het uploaden is mislukt. Probeer het opnieuw.'];
    }

    $original = basename((string) $file['name']);
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $rules = UPLOAD_RULES[$ext] ?? null;
    if ($rules === null) {
        return ['fout' => 'Dit bestandstype is niet toegestaan. Toegestaan: ' . implode(', ', array_keys(UPLOAD_RULES)) . '.'];
    }
    [$type, $mimes, $maxBytes] = $rules;
    if ($expectedType !== null && $type !== $expectedType) {
        return ['fout' => 'Kies hier een bestand van het type ' . $expectedType . '.'];
    }
    if ($file['size'] > $maxBytes) {
        return ['fout' => 'Het bestand is te groot (maximaal ' . format_bytes($maxBytes) . ').'];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '';
    if (!in_array($mime, $mimes, true)) {
        return ['fout' => 'De inhoud van het bestand past niet bij de extensie .' . $ext . '.'];
    }
    if ($type === 'ondertitel') {
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 16);
        if (!str_starts_with(ltrim($head, "\xEF\xBB\xBF"), 'WEBVTT')) {
            return ['fout' => 'Een ondertitelbestand moet een geldig WebVTT-bestand zijn (begint met WEBVTT).'];
        }
        $mime = 'text/vtt';
    }

    if (!is_dir(UPLOAD_DIR) && !mkdir(UPLOAD_DIR, 0755, true)) {
        return ['fout' => 'De uploadmap is niet beschikbaar.'];
    }
    $stored = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $stored)) {
        return ['fout' => 'Het bestand kon niet worden opgeslagen.'];
    }

    q(
        'INSERT INTO media (type, bestandsnaam, originele_naam, mime, grootte, omschrijving) VALUES (?, ?, ?, ?, ?, ?)',
        [$type, $stored, mb_substr($original, 0, 255), $mime, (int) $file['size'], mb_substr($omschrijving, 0, 255)]
    );
    return ['id' => (int) db()->lastInsertId()];
}

function delete_media_file(string $fileName): void
{
    $path = UPLOAD_DIR . '/' . basename($fileName);
    if (is_file($path)) {
        unlink($path);
    }
}
