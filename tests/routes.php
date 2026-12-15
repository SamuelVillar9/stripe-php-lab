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
foreach (['/ejemplos/checkout/' => 'De Checkout al webhook', '/ejemplos/captura-manual/' => 'Autorización y captura', '/ejemplos/reembolsos/' => 'Reembolsos'] as $path=>$title) {
    [$status, $html] = page($path);
    if (!str_contains($home, 'href="'.$path.'"') || !str_contains($status, ' 200 ') ||
        !str_contains($html, $title) || !str_contains($html, 'href="/"')) {
        throw new RuntimeException("Ruta inválida: $path ($status)");
    }
    echo "OK: portada ↔ $path\n";
}
foreach (['/ejemplos/checkout/webhook.php', '/webhook.php'] as $path) {
    [$status] = page($path);
    if (!str_contains($status, ' 405 ')) throw new RuntimeException("Webhook fuera de ruta: $path");
}
