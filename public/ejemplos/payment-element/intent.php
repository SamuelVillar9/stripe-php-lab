<?php
declare(strict_types=1);
require dirname(__DIR__, 3) . '/src/payment-element.php';
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
function respond(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_THROW_ON_ERROR);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['error'=>'Método no permitido']);
}
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true]);
if (!is_string($_SESSION['element_csrf'] ?? null) ||
    !hash_equals($_SESSION['element_csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    respond(403, ['error'=>'Recarga la página para renovar la sesión.']);
}
$key = (string)getenv('STRIPE_SECRET_KEY');
if (!captureTestKey($key) || !elementPublicKey((string)getenv('STRIPE_PUBLISHABLE_KEY'))) {
    respond(503, ['error'=>'Configura las claves del mismo sandbox en la terminal PHP.']);
}
$action = $_POST['action'] ?? '';
if (!in_array($action, ['start','status','new'], true)) respond(400, ['error'=>'Acción no permitida']);
$local = $_SESSION['element_order'] ?? null;
try {
    if ($action === 'status' && $local === null) respond(200, ['status'=>'none']);
    if ($action === 'new') {
        if ($local === null) respond(409, ['error'=>'No hay un pago anterior.']);
        $old = captureStripeRequest($key,'GET','payment_intents/' . $local['id']);
        if (!elementIntentMatches($old,$local['id'],$local['ref']) || !in_array(elementStatus($old), ['succeeded','canceled'], true)) {
            respond(409, ['error'=>'El pago anterior no ha finalizado; consulta el estado antes de reintentar.']);
        }
        unset($_SESSION['element_order'], $_SESSION['element_reference']);
        respond(200, ['status'=>'none']);
    }
    if ($local === null) {
        if (!is_string($_SESSION['element_reference'] ?? null)) {
            $_SESSION['element_reference'] = bin2hex(random_bytes(16));
            $_SESSION['element_started'] = time();
        }
        $ref = $_SESSION['element_reference'];
        if (time() - $_SESSION['element_started'] > 3600) respond(409, ['error'=>'La creación anterior no pudo confirmarse. Consulta el sandbox antes de empezar otra prueba.']);
        $intent = captureStripeRequest($key,'POST','payment_intents',[
            'amount'=>ELEMENT_AMOUNT,'currency'=>'eur','payment_method_types'=>['card'],
            'metadata'=>['lab_reference'=>$ref],
        ], 'lab-elements-' . $ref);
        $id = $intent['id'] ?? null;
        if (!is_string($id) || !elementIntentMatches($intent, $id, $ref)) throw new RuntimeException('Objeto inesperado');
        $local = $_SESSION['element_order'] = ['id'=>$id,'ref'=>$ref];
    } else {
        $intent = captureStripeRequest($key,'GET','payment_intents/' . $local['id']);
    }
    if (!elementIntentMatches($intent,$local['id'],$local['ref'])) throw new RuntimeException('Objeto inesperado');
    $state = elementStatus($intent);
    $out = ['status'=>$state,'id'=>$local['id']];
    if ($action === 'start' && in_array($state,['requires_payment_method','requires_confirmation','requires_action'],true)) {
        $secret = $intent['client_secret'] ?? null;
        if (!is_string($secret) || !str_starts_with($secret, $local['id'] . '_secret_')) throw new RuntimeException('Respuesta Stripe incompleta');
        $out['clientSecret'] = $secret;
    }
    respond(200, $out);
} catch (Throwable $e) {
    respond(502, ['error'=>'No se pudo verificar el pago en Stripe. Consulta los registros de tu sandbox y actualiza antes de volver a pagar.']);
}
