<?php
declare(strict_types=1);
require dirname(__DIR__,3) . '/src/capture.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_strict_mode'=>true]);
$_SESSION['subs_billing_csrf'] ??= bin2hex(random_bytes(32));
$key=(string)getenv('STRIPE_SECRET_KEY');
$path='/ejemplos/suscripciones/sandbox.php';
$ready=captureTestKey($key); $message='Sin sesión de Checkout.';
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        $csrf=$_POST['csrf']??null;
        if (!is_string($csrf)||!hash_equals($_SESSION['subs_billing_csrf'],$csrf)) {
            http_response_code(403); exit('Formulario no válido.');
        }
        if (!$ready) throw new RuntimeException('Falta una clave de sandbox válida.');
        if (isset($_SESSION['subs_billing_id'])) throw new RuntimeException('Ya hay una sesión asociada a este navegador.');
        if (!isset($_SESSION['subs_billing_ref'])) {
            $_SESSION['subs_billing_ref']=bin2hex(random_bytes(16));
            $_SESSION['subs_billing_started']=time();
        }
        $ref=$_SESSION['subs_billing_ref'];
        if (time() - $_SESSION['subs_billing_started'] > 3600) {
            throw new RuntimeException('No se confirmó la creación. Comprueba el sandbox antes de intentar otra alta.');
        }
        $url='http://127.0.0.1:8000'.$path;
        $session=captureStripeRequest($key,'POST','checkout/sessions',[
            'mode'=>'subscription','payment_method_types'=>['card'],
            'adaptive_pricing'=>['enabled'=>'false'],
            'success_url'=>$url,'cancel_url'=>$url,'client_reference_id'=>$ref,
            'line_items'=>[['quantity'=>1,'price_data'=>[
                'currency'=>'eur','unit_amount'=>900,'recurring'=>['interval'=>'month'],
                'product_data'=>['name'=>'Membresía mensual de laboratorio'],
            ]]],
        ],'lab-sub-'.$ref);
        $checkout=$session['url']??null; $id=$session['id']??null;
        if (!is_string($checkout)||!str_starts_with($checkout,'https://checkout.stripe.com/')
            || !is_string($id)||!preg_match('/^cs_test_[A-Za-z0-9_]+$/D',$id)) throw new RuntimeException('Respuesta de Checkout no válida.');
        $_SESSION['subs_billing_id']=$id;
        $_SESSION['subs_billing_url']=$checkout;
        header('Location: '.$checkout,true,303); exit;
    }
    if ($ready && isset($_SESSION['subs_billing_id'])) {
        $id=$_SESSION['subs_billing_id'];
        if (!preg_match('/^cs_test_[A-Za-z0-9_]+$/D',$id)) throw new RuntimeException('Sesión de prueba no válida.');
        $session=captureStripeRequest($key,'GET','checkout/sessions/'.$id);
        if (($session['client_reference_id']??null)!==$_SESSION['subs_billing_ref']
            || ($session['id']??null)!==$id || ($session['object']??null)!=='checkout.session'
            || ($session['mode']??null)!=='subscription' || ($session['currency']??null)!=='eur'
            || ($session['amount_total']??null)!==900) {
            throw new RuntimeException('Checkout no coincide con esta práctica.');
        }
        $subscription=$session['subscription']??null;
        $message='Checkout pendiente o sin pago confirmado.';
        if (($session['status']??null)==='complete' && ($session['payment_status']??null)==='paid'
            && is_string($subscription) && preg_match('/^sub_[A-Za-z0-9_]+$/D',$subscription)) {
            $message='Stripe confirma el pago inicial de prueba. Suscripción: '.$subscription;
        }
    }
} catch (RuntimeException $e) { $message=$e->getMessage(); }
catch (Throwable $e) {$message='No se pudo consultar Stripe. Actualiza el estado antes de continuar.';}
function billEscape(string $s): string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
?>
<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>06 · Alta de prueba en Stripe Billing</title><link rel="stylesheet" href="/lab.css"></head>
<body><main>
<a href="/ejemplos/suscripciones/">Volver a la simulación de renovaciones</a>
<p class="eyebrow">Ejercicio 06 · Sandbox de Stripe</p>
<h1>Alta de prueba en Stripe Billing</h1>
<p>Checkout crea una suscripción ficticia de 9 € al mes en el sandbox. Aquí se consulta la sesión de Stripe: no se concede acceso, no se usa el webhook y no se importan estos datos al simulador.</p>
<div class="panel"><p><?= billEscape($message) ?></p>
<?php if (!$ready): ?><p>Configura tu clave de prueba <code>sk_test_</code>.</p>
<?php elseif (!isset($_SESSION['subs_billing_id'])): ?>
<form method="post"><input type="hidden" name="csrf" value="<?= billEscape($_SESSION['subs_billing_csrf']) ?>"><button>Iniciar alta de prueba</button></form>
<?php else: ?>
<a href="<?= $path ?>">Actualizar estado</a>
<?php if (($session['status']??null)==='open'): ?>
<p><a href="<?= billEscape($_SESSION['subs_billing_url']) ?>">Volver a Checkout</a></p>
<?php endif; endif ?>
</div></main></body></html>
