<?php
declare(strict_types=1);
require dirname(__DIR__, 3) . '/src/payment-element.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
// Stripe can add its own query parameters after authentication.
// Do not use any of them to identify a local order or prove payment.
if (($_SERVER['QUERY_STRING'] ?? '') !== '') {
    header('Location: /ejemplos/payment-element/', true, 303);
    exit;
}
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true]);
$_SESSION['element_csrf'] ??= bin2hex(random_bytes(32));
$pk = (string)getenv('STRIPE_PUBLISHABLE_KEY');
$ready = elementPublicKey($pk) && captureTestKey((string)getenv('STRIPE_SECRET_KEY'));
function elementEscape(string $value): string {return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');}
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>05 · Payment Element</title><link rel="stylesheet" href="/lab.css"></head>
<body><main id="element-lab">
<a href="/">Todos los ejemplos</a>
<p class="eyebrow">Ejercicio 05 · Solo sandbox</p><h1>Payment Element</h1>
<p>El formulario vive en tu página; Stripe.js recoge y confirma los datos de prueba. PHP crea un PaymentIntent de 12 € y comprueba su estado.</p>
<div class="panel">
<?php if (!$ready): ?>
<p>Para habilitar el formulario, configura <code>STRIPE_SECRET_KEY</code> y <code>STRIPE_PUBLISHABLE_KEY</code> del mismo sandbox antes de arrancar PHP.</p>
<?php else: ?>
<div id="payment-demo" data-key="<?= elementEscape($pk) ?>" data-csrf="<?= elementEscape($_SESSION['element_csrf']) ?>" data-return="<?= ELEMENT_RETURN ?>">
<p id="payment-status" role="status">Comprobando último intento…</p>
<p id="payment-error" role="alert" hidden></p>
<div class="actions">
<button id="prepare-payment" type="button" disabled>Abrir el formulario</button>
<a id="check-payment" href="/ejemplos/payment-element/">Actualizar estado</a>
<button id="new-payment" type="button" hidden>Preparar otro pago de prueba</button>
</div>
<form id="payment-form" hidden>
<div id="payment-element"></div>
<div class="actions"><button id="submit-payment" type="submit" disabled>Pagar 12 € de prueba</button></div>
</form>
<noscript>Activa JavaScript para usar Stripe.js. El estado no se confirma en el navegador.</noscript>
</div>
<?php endif ?>
</div>
<p class="hint">Este ejercicio no entrega productos ni cambia pedidos del primer ejemplo. En producción, confirma la entrega mediante webhooks verificados.</p>
</main>
<?php if ($ready): ?><script src="https://js.stripe.com/v3/" defer></script><script src="payment.js" defer></script><?php endif ?>
</body></html>
