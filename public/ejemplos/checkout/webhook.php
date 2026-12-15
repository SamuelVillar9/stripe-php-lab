<?php
declare(strict_types=1);
require dirname(__DIR__, 3) . '/src/lab.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('{"error":"method"}');
}
$secret = (string)getenv('STRIPE_WEBHOOK_SECRET');
if (strlen($secret) <= 6 || !str_starts_with($secret, 'whsec_')) {
    http_response_code(503);
    exit('{"error":"not_configured"}');
}
$body = file_get_contents('php://input', false, null, 0, 262145);
if (!is_string($body) || strlen($body) > 262144) {
    http_response_code(413);
    exit('{"error":"size"}');
}
if (!stripeSignatureValid($body, $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '', $secret, time())) {
    http_response_code(400);
    exit('{"error":"signature"}');
}
$event = json_decode($body, true);
if (!is_array($event)) {
    http_response_code(400);
    exit('{"error":"event"}');
}
try {
    echo json_encode(['result' => reconcile(labDb(), $event)], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(500);
    echo '{"error":"temporary_failure"}';
}
