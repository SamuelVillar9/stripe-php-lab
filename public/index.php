<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Stripe PHP Lab · Ejemplos</title><link rel="stylesheet" href="/lab.css"></head>
<body><main>
<p class="eyebrow">PHP 8 · Sandbox de Stripe</p>
<h1>Laboratorio de pagos</h1>
<p>Seis ejercicios para seguir un pago desde PHP y entender qué confirma Stripe en cada paso. Sin frameworks, SDK ni dinero real.</p>
<div class="grid">
<article class="card"><p class="eyebrow">Ejercicio 01</p><h2>Checkout y webhook</h2>
<p>Crea un pedido, completa el pago en Stripe y comprueba por qué volver a la tienda no basta para marcarlo como pagado.</p>
<a href="/ejemplos/checkout/">Abrir Checkout y webhook</a></article>
<article class="card"><p class="eyebrow">Ejercicio 02</p><h2>Autorización y captura</h2>
<p>Simula una reserva de 20 €. Autoriza la tarjeta en Stripe y vuelve al laboratorio para capturar el importe cuando tú decidas.</p>
<a href="/ejemplos/captura-manual/">Abrir captura manual</a></article>
<article class="card"><p class="eyebrow">Ejercicio 03</p><h2>Reembolsos</h2>
<p>Paga 15 € en el sandbox y prueba una devolución parcial o total. Consulta el estado del reembolso aparte del pago.</p>
<a href="/ejemplos/reembolsos/">Abrir reembolsos</a></article>
<article class="card"><p class="eyebrow">Ejercicio 04</p><h2>Diagnóstico de webhooks</h2>
<p>Stripe muestra un pago y tu tienda sigue esperando. Compara los estados y descubre dónde se interrumpió el flujo.</p>
<a href="/ejemplos/diagnostico/">Abrir diagnóstico</a></article>
<article class="card"><p class="eyebrow">Ejercicio 05</p><h2>Payment Element</h2>
<p>Prueba el formulario de Stripe integrado en tu propia página, sin salir a un Checkout alojado para introducir la tarjeta.</p>
<a href="/ejemplos/payment-element/">Abrir el formulario integrado</a></article>
<article class="card"><p class="eyebrow">Ejercicio 06</p><h2>Suscripciones y renovaciones</h2>
<p>Prueba el alta y sigue lo que pasa con el acceso a un servicio cuando la próxima factura falla o se paga.</p>
<a href="/ejemplos/suscripciones/">Abrir suscripciones</a></article>
</div>
<p class="hint"><a href="https://github.com/SamuelVillar9/stripe-php-lab#stripe-php-lab">Ver las guías paso a paso en GitHub</a></p>
</main></body></html>
