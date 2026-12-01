<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Weigert elke POST zonder geldig token. */
function csrf_check(): void
{
    // Groter dan post_max_size: PHP leegt dan $_POST en $_FILES volledig.
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        http_response_code(413);
        exit('Het bestand is te groot voor deze server (maximaal ' . ini_get('post_max_size') . 'B per keer). Ga terug en kies een kleiner bestand.');
    }
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $sent)) {
        http_response_code(400);
        exit('Ongeldig of verlopen formulier. Ga terug, herlaad de pagina en probeer het opnieuw.');
    }
}
