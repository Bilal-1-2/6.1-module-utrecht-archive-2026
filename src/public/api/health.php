<?php
/** Eenvoudige statuscontrole: GET /api/health.php */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    q('SELECT 1')->fetchColumn();
    echo json_encode(['status' => 'ok']);
} catch (Throwable $ex) {
    error_log('[api/health] ' . $ex->getMessage());
    http_response_code(503);
    echo json_encode(['status' => 'database niet bereikbaar']);
}
