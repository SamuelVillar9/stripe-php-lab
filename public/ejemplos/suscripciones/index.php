<?php
declare(strict_types=1);
require dirname(__DIR__,3) . '/src/subscriptions.php';
header('Cache-Control: no-store');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true]);
$_SESSION['subs_csrf'] ??= bin2hex(random_bytes(32));
$_SESSION['subs_demo'] ??= subscriptionInitial();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf=$_POST['csrf']??null;
    if (!is_string($csrf) || !hash_equals($_SESSION['subs_csrf'],$csrf)) {
        http_response_code(403); exit('Formulario no válido.');
    }
    $action=$_POST['action']??'';
    $version=$_POST['version']??null;
    if (is_string($action) && is_string($version) && hash_equals($version,hash('sha256',serialize($_SESSION['subs_demo'])))) {
        $_SESSION['subs_demo']=subscriptionStep($_SESSION['subs_demo'],$action);
    }
    header('Location: /ejemplos/suscripciones/',true,303);
    exit;
}
$s=$_SESSION['subs_demo'];
function subsEscape(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$buttons=['alta'=>'Simular alta pagada','fallo'=>'Simular renovación fallida',
    'recuperar'=>'Simular pago tras actualizar la tarjeta','renovar'=>'Simular renovación pagada',
    'avanzar'=>'Avanzar fuera del periodo pagado'];
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>06 · Suscripciones y renovaciones</title><link rel="stylesheet" href="/lab.css"></head>
<body><main>
<a href="/">Todos los ejemplos</a>
<p class="eyebrow">Ejercicio 06 · Simulación local sin Stripe</p>
<h1>Suscripciones y renovaciones</h1>
<p>Practica qué hacer cuando falla el cobro de una factura. Los botones no hacen peticiones a Stripe ni envían correos. El reloj avanza por días simulados.</p>
<p><a href="/ejemplos/suscripciones/sandbox.php">Ir al alta real de prueba en Stripe Billing</a></p>
<div class="panel">
<h2><?= subscriptionHasAccess($s) ? 'Acceso activo' : 'Sin acceso' ?></h2>
<dl>
<dt>Día simulado</dt><dd><?= $s['day'] ?></dd>
<dt>Última factura</dt><dd><?= $s['sequence'] ? '#'.$s['sequence'].' · '.subsEscape($s['invoice']) : 'Sin factura' ?></dd>
<dt>Acceso pagado hasta</dt><dd><?= $s['paidThrough'] ? 'día '.$s['paidThrough'].' incluido' : 'Sin periodo pagado' ?></dd>
</dl>
<form method="post" class="actions">
<input type="hidden" name="csrf" value="<?= subsEscape($_SESSION['subs_csrf']) ?>">
<input type="hidden" name="version" value="<?= hash('sha256',serialize($s)) ?>">
<?php foreach ($buttons as $action=>$label): ?>
<button name="action" value="<?= subsEscape($action) ?>" <?= subscriptionAllowed($s,$action)?'':'disabled' ?>><?= subsEscape($label) ?></button>
<?php endforeach ?>
<button name="action" value="reset">Reiniciar simulación</button>
</form>
</div>
<h2>Historial simulado</h2>
<?php if (!$s['log']): ?><p>Aún no hay eventos.</p><?php else: ?>
<ol><?php foreach ($s['log'] as $entry): ?>
<li>Día <?= $entry['day'] ?> · Factura #<?= $entry['invoice'] ?> · <?= subsEscape($entry['event']) ?></li>
<?php endforeach ?></ol>
<?php endif ?>
<p class="hint">Política de esta tienda ficticia: un fallo no revoca lo ya pagado; el acceso se suspende al pasar el último día pagado. La recuperación suma un periodo de facturación a partir del límite anterior, no de la fecha de reintento.</p>
</main></body></html>
