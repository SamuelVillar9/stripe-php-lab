<?php
declare(strict_types=1);
function page(string $path): array {
    $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 3, 'follow_location' => 0]]);
    $html = @file_get_contents('http://127.0.0.1:8000' . $path, false, $context);
    return [$http_response_header[0] ?? '', $html ?: ''];
}
for ($i=0; $i<30; ++$i) {
    [$status, $home] = page('/');
    if ($status !== '') break;
    usleep(100000);
}
foreach (['/ejemplos/checkout/' => 'De Checkout al webhook', '/ejemplos/captura-manual/' => 'Autorización y captura', '/ejemplos/reembolsos/' => 'Reembolsos', '/ejemplos/diagnostico/' => 'Stripe cobró, pero el pedido sigue pendiente', '/ejemplos/payment-element/' => 'Payment Element', '/ejemplos/suscripciones/' => 'Suscripciones y renovaciones'] as $path=>$title) {
    [$status, $html] = page($path);
    if (!str_contains($home, 'href="'.$path.'"') || !str_contains($status, ' 200 ') ||
        !str_contains($html, $title) || !str_contains($html, 'href="/"')) {
        throw new RuntimeException("Ruta inválida: $path ($status)");
    }
    echo "OK: portada ↔ $path\n";
}
foreach (['/ejemplos/checkout/webhook.php', '/webhook.php', '/ejemplos/payment-element/intent.php'] as $path) {
    [$status] = page($path);
    if (!str_contains($status, ' 405 ')) throw new RuntimeException("Ruta POST no responde como se esperaba: $path");
}

foreach (['sin-entrega' => 'Preparaciones del pedido: 0', 'firma-rechazada' => 'HTTP 400', 'duplicado' => 'Preparaciones del pedido: 1'] as $case=>$expected) {
    [$status,$html] = page('/ejemplos/diagnostico/?caso='.$case);
    if (!str_contains($status,' 200 ') || !str_contains($html,$expected)) throw new RuntimeException("Diagnóstico inválido: $case");
    echo "OK: escenario $case\n";
}
[$status,$html] = page('/ejemplos/suscripciones/sandbox.php');
if (!str_contains($status,' 200 ') || !str_contains($html,'Alta de prueba en Stripe Billing')) {
    throw new RuntimeException('Alta de Stripe Billing fuera de ruta');
}
