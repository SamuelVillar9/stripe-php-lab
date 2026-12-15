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
<p>Tres ejercicios para seguir un pago desde PHP y entender qué confirma Stripe en cada paso. Sin frameworks, SDK ni dinero real.</p>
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
</div>
</main></body></html>
