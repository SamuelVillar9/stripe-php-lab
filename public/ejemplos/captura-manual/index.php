<?php
declare(strict_types=1);
require dirname(__DIR__, 3) . '/src/capture.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
$_SESSION['capture_csrf'] ??= bin2hex(random_bytes(32));
$key = (string)getenv('STRIPE_SECRET_KEY');
$ready = captureTestKey($key);
$error = '';
$local = $_SESSION['capture_reservation'] ?? null;
$checkout = $intent = null;
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost && (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['capture_csrf'], $_POST['csrf']))) {
    http_response_code(403);
    exit('Formulario no válido.');
}
try {
    if ($isPost && !$ready) throw new RuntimeException('Configura la clave de prueba según el README.');
    $action = $isPost ? ($_POST['action'] ?? '') : '';
    if ($ready && is_array($local)) [$checkout, $intent] = captureState($key, $local);
    $canCapture = is_array($intent) && captureCanCollect($intent, $intent['id']);
    $canStart = $local === null || (!$canCapture && (
        in_array($intent['status'] ?? null, ['succeeded', 'canceled'], true)
        || ($checkout['status'] ?? null) === 'expired'));
    if ($action === 'start') {
        if (!$canStart) throw new RuntimeException('Termina la reserva de prueba actual antes de crear otra.');
        $ref = $_SESSION['capture_next_reference'] ??= bin2hex(random_bytes(16));
        $s = captureStripeRequest($key, 'POST', 'checkout/sessions', captureCheckoutParams($ref), 'lab-auth-' . $ref);
        $url = $s['url'] ?? null;
        if (!is_string($s['id'] ?? null) || !captureSessionMatches($s, $s['id'], $ref) ||
            !is_string($url) || !str_starts_with($url, 'https://checkout.stripe.com/')) {
            throw new RuntimeException('Stripe no devolvió un enlace de Checkout de prueba válido.');
        }
        $_SESSION['capture_reservation'] = ['id' => $s['id'], 'reference' => $ref, 'url' => $url];
        unset($_SESSION['capture_next_reference']);
        header('Location: ' . $url, true, 303);
        exit;
    }
    if ($action === 'capture') {
        if (!is_array($local) || !is_string($_POST['reservation'] ?? null) ||
            !hash_equals($local['reference'], $_POST['reservation'])) {
            throw new RuntimeException('Esta pantalla no corresponde a la reserva actual. Actualiza el estado.');
        }
        if (!$canCapture) throw new RuntimeException('Esta reserva no está pendiente de captura.');
        $captured = captureStripeRequest($key, 'POST', 'payment_intents/' . $intent['id'] . '/capture',
            ['amount_to_capture' => CAPTURE_AMOUNT], 'lab-capture-' . $local['reference']);
        if (!captureIntentMatches($captured, $intent['id'])) throw new RuntimeException('No se pudo confirmar la captura.');
        header('Location: /ejemplos/captura-manual/', true, 303);
        exit;
    }
} catch (RuntimeException $e) {
    $error = $e->getMessage();
} catch (Throwable $e) {
    $error = 'No se pudo consultar la prueba. Comprueba PHP y actualiza el estado.';
}
function esc(string $s): string {return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}
$state = match ($intent['status'] ?? null) {
    'requires_capture' => 'Autorizado · pendiente de captura',
    'succeeded' => ($intent['amount_received'] ?? null) === CAPTURE_AMOUNT ? 'Capturado · cobro de prueba completado' : 'Capturado · importe distinto al previsto',
    'canceled' => 'Autorización cancelada',
    'processing' => 'Procesando en Stripe',
    default => ($checkout['status'] ?? null) === 'expired' ? 'Sesión caducada'
        : ($error !== '' ? 'Estado sin confirmar' : ($local === null ? 'Sin reserva' : 'Pendiente de autorización')),
};
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>02 · Autorización y captura</title><link rel="stylesheet" href="/lab.css"></head>
<body><main>
<a href="/">Todos los ejemplos</a>
<p class="eyebrow">Ejercicio 02 · Solo sandbox</p><h1>Autorización y captura</h1>
<p>Una reserva de 20 € en un hotel ficticio. Checkout autoriza la tarjeta; el importe no se captura hasta que lo solicitas desde PHP.</p>
<div class="panel"><h2><?= esc($state) ?></h2>
<?php if (!$ready): ?><p>Configura tu clave <code>sk_test_</code> en la terminal. Este ejercicio no necesita Stripe CLI ni webhook.</p><?php endif ?>
<?php if ($error !== ''): ?><p role="alert"><?= esc($error) ?></p><?php endif ?>
<?php if (is_array($intent)): ?><dl><dt>PaymentIntent</dt><dd><code><?= esc($intent['id']) ?></code></dd>
<dt>Estado en Stripe</dt><dd><code><?= esc((string)($intent['status'] ?? 'desconocido')) ?></code></dd></dl><?php endif ?>
<div class="actions">
<?php if ($ready && ($canStart ?? false) && $error === ''): ?>
<form method="post"><input type="hidden" name="csrf" value="<?= esc($_SESSION['capture_csrf']) ?>">
<button name="action" value="start">Autorizar 20 € de prueba</button></form>
<?php endif ?>
<?php if (($canCapture ?? false) && $error === ''): ?>
<form method="post"><input type="hidden" name="csrf" value="<?= esc($_SESSION['capture_csrf']) ?>">
<input type="hidden" name="reservation" value="<?= esc($local['reference']) ?>">
<button name="action" value="capture">Capturar 20 € de prueba</button></form>
<?php endif ?>
<?php if (($checkout['status'] ?? null) === 'open' && str_starts_with($local['url'], 'https://checkout.stripe.com/')): ?>
<a href="<?= esc($local['url']) ?>">Volver a Checkout</a>
<?php endif ?>
<?php if ($local !== null || $error !== ''): ?><a href="/ejemplos/captura-manual/">Actualizar estado</a><?php endif ?>
</div></div>
<p class="hint">El estado se consulta a Stripe desde PHP. La vuelta del navegador no autoriza ni captura la reserva por sí sola.</p>
</main></body></html>
