<?php
declare(strict_types=1);
require dirname(__DIR__, 3) . '/src/refunds.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
session_start(['cookie_httponly'=>true, 'cookie_samesite'=>'Lax', 'use_strict_mode'=>true]);
$_SESSION['refund_csrf'] ??= bin2hex(random_bytes(32));
$key = (string)getenv('STRIPE_SECRET_KEY');
$ready = captureTestKey($key);
$order = $_SESSION['refund_order'] ?? null;
$checkout = $pi = $refund = null;
$error = '';
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost && (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['refund_csrf'], $_POST['csrf']))) {
    http_response_code(403);
    exit('Formulario no válido.');
}
$action = $isPost && is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$attempt = $order['attempt'] ?? null;
$canStart = $ready && $order === null;
$retry = false;
try {
    if ($isPost && !$ready) throw new RuntimeException('Configura primero la clave de prueba.');
    if ($ready && is_array($order)) {
        $id = $order['checkout'];
        if (!preg_match('/^cs_test_[A-Za-z0-9_]+$/D', $id)) throw new RuntimeException('Sesión de prueba no válida.');
        $checkout = captureStripeRequest($key, 'GET', 'checkout/sessions/' . $id);
        if (!refundSessionMatches($checkout, $id, $order['reference'])) throw new RuntimeException('La sesión no coincide con este pedido.');
        $pi = refundPayment($key, $checkout);
        if (isset($attempt['refund'])) {
            $rid = $attempt['refund'];
            if (!preg_match('/^re_[A-Za-z0-9_]+$/D', $rid)) throw new RuntimeException('Referencia de reembolso no válida.');
            $found = captureStripeRequest($key, 'GET', 'refunds/' . $rid, [], null, true);
            if ($pi === null || !refundMatches($found, $pi, $attempt['amount']) || $found['id'] !== $rid) {
                throw new RuntimeException('La respuesta no corresponde al reembolso de este pedido.');
            }
            $refund = $found;
        }
        $retry = $pi !== null && $attempt !== null && !isset($attempt['refund'])
            && time() - $attempt['started'] < 3600;
        $canStart = ($checkout['status'] ?? null) === 'expired' ||
            in_array($refund['status'] ?? null, ['succeeded','failed','canceled'], true);
    }
    if ($action === 'start') {
        if (!$canStart) throw new RuntimeException('Termina el pedido actual antes de iniciar otro.');
        $ref = $_SESSION['refund_next_reference'] ??= bin2hex(random_bytes(16));
        $s = captureStripeRequest($key, 'POST', 'checkout/sessions', refundCheckoutParams($ref), 'lab-refund-payment-' . $ref);
        $url = $s['url'] ?? null;
        if (!is_string($s['id'] ?? null) || !refundSessionMatches($s, $s['id'], $ref) ||
            !is_string($url) || !str_starts_with($url, 'https://checkout.stripe.com/')) {
            throw new RuntimeException('Stripe no devolvió un Checkout de prueba válido.');
        }
        $_SESSION['refund_order'] = ['checkout'=>$s['id'], 'reference'=>$ref, 'url'=>$url];
        unset($_SESSION['refund_next_reference']);
        header('Location: ' . $url, true, 303);
        exit;
    }
    if ($isPost && $action !== 'start') {
        if ($pi === null || !is_string($_POST['reference'] ?? null) ||
            !hash_equals($order['reference'], $_POST['reference'])) {
            throw new RuntimeException('No coincide el pedido de prueba. Actualiza la pantalla.');
        }
        $amount = $action === 'retry' && $retry ? $attempt['amount']
            : ($attempt === null ? refundAmountFor($action) : null);
        if ($amount === null) throw new RuntimeException('Esta operación ya se solicitó o no es válida.');
        $attempt ??= ['amount'=>$amount, 'started'=>time()];
        $_SESSION['refund_order']['attempt'] = $attempt;
        $retry = true;
        $created = captureStripeRequest($key, 'POST', 'refunds', ['payment_intent'=>$pi,'amount'=>$amount],
            'lab-refund-' . $order['reference'], true);
        if (!refundMatches($created, $pi, $amount)) throw new RuntimeException('El resultado del reembolso no se pudo confirmar.');
        $_SESSION['refund_order']['attempt']['refund'] = $created['id'];
        header('Location: ' . REFUND_PATH, true, 303);
        exit;
    }
} catch (RuntimeException $e) {
    $error = $e->getMessage();
} catch (Throwable $e) {
    $error = 'No se pudo confirmar la operación. Actualiza el estado antes de continuar.';
}
function esc(string $value): string {return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}
function euros(int $cents): string {return number_format($cents / 100, 2, ',', '.') . ' €';}
$status = $refund !== null ? refundLabel($refund['status']) : ($attempt !== null ? refundLabel('') :
    ($pi !== null ? 'Pagado · puedes solicitar un reembolso'
        : (($checkout['status'] ?? null) === 'expired' ? 'Sesión caducada'
        : ($order !== null ? 'Pendiente de pago' : 'Sin pedido de prueba'))));
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>03 · Reembolsos</title><link rel="stylesheet" href="/lab.css"></head>
<body><main>
<a href="/">Todos los ejemplos</a>
<p class="eyebrow">Ejercicio 03 · Solo sandbox</p><h1>Reembolsos</h1>
<p>Haz un pago de prueba de 15 €. Luego devuelve 5 € o el total al mismo medio de pago. Cada pedido permite elegir una de las dos variantes.</p>
<div class="panel"><h2><?= esc($status) ?></h2>
<?php if (!$ready): ?><p>Configura tu clave <code>sk_test_</code>. No necesitas Stripe CLI ni webhook para este ejercicio.</p><?php endif ?>
<?php if ($error !== ''): ?><p role="alert"><?= esc($error) ?></p><?php endif ?>
<?php if ($pi !== null): ?>
<dl><dt>Pago de prueba</dt><dd><code><?= esc($pi) ?></code></dd>
<?php if ($attempt !== null): ?><dt>Importe solicitado</dt><dd><?= esc(euros($attempt['amount'])) ?></dd><?php endif ?>
<?php if ($refund !== null): ?><dt>Reembolso</dt><dd><code><?= esc($refund['id']) ?></code></dd>
<dt>Estado en Stripe</dt><dd><code><?= esc($refund['status']) ?></code></dd><?php endif ?>
</dl>
<?php endif ?>
<div class="actions">
<?php if ($canStart && $error === ''): ?>
<form method="post"><input type="hidden" name="csrf" value="<?= esc($_SESSION['refund_csrf']) ?>">
<button name="action" value="start">Pagar 15 € de prueba</button></form>
<?php endif ?>
<?php if ($pi !== null && (($attempt === null && $error === '') || $retry)): ?>
<form method="post" class="actions"><input type="hidden" name="csrf" value="<?= esc($_SESSION['refund_csrf']) ?>">
<input type="hidden" name="reference" value="<?= esc($order['reference']) ?>">
<?php if ($retry): ?><button name="action" value="retry">Reintentar la misma solicitud</button>
<?php else: ?><button name="action" value="parcial">Devolver 5 €</button>
<button name="action" value="total">Devolver 15 €</button><?php endif ?>
</form>
<?php endif ?>
<?php if (($checkout['status'] ?? null) === 'open' && str_starts_with($order['url'], 'https://checkout.stripe.com/')): ?>
<a href="<?= esc($order['url']) ?>">Volver a Checkout</a><?php endif ?>
<?php if ($order !== null || $error !== ''): ?><a href="<?= REFUND_PATH ?>">Actualizar estado</a><?php endif ?>
</div></div>
<p class="hint">Un reembolso es una operación aparte. El pago original permanece registrado; el resultado de la devolución se consulta por separado.</p>
</main></body></html>
