<?php
declare(strict_types=1);

const LAB_AMOUNT = 1200;
const LAB_CURRENCY = 'eur';

function labDb(): PDO {
    $dir = dirname(__DIR__) . '/var';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('No se pudo crear el almacén local.');
    }
    $db = new PDO('sqlite:' . $dir . '/orders.sqlite');
    $db->exec('PRAGMA busy_timeout = 5000');
    $db->exec('CREATE TABLE IF NOT EXISTS orders (id TEXT PRIMARY KEY, stripe_session TEXT UNIQUE NOT NULL, paid INTEGER NOT NULL DEFAULT 0)');
    return $db;
}

function checkout(string $key, string $order): array {
    if (!preg_match('/^sk_test_[A-Za-z0-9_]+$/D', $key)) {
        throw new RuntimeException('Configura una clave secreta de prueba (sk_test_).');
    }
    $return = 'http://127.0.0.1:8000/ejemplos/checkout/';
    $params = [
        'mode' => 'payment',
        'client_reference_id' => $order,
        'payment_method_types' => ['card'],
        'success_url' => $return . '?retorno=ok',
        'cancel_url' => $return . '?retorno=cancelado',
        'line_items' => [[
            'quantity' => 1,
            'price_data' => [
                'currency' => LAB_CURRENCY,
                'unit_amount' => LAB_AMOUNT,
                'product_data' => ['name' => 'Camiseta de demostración'],
            ],
        ]],
    ];
    $ch = curl_init('https://api.stripe.com/v1/checkout/sessions');
    if ($ch === false) throw new RuntimeException('No se pudo inicializar cURL.');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($params, '', '&', PHP_QUERY_RFC3986),
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $key,
            'Content-Type: application/x-www-form-urlencoded',
            'Idempotency-Key: lab-checkout-' . $order,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if (!is_string($raw) || $status < 200 || $status >= 300) {
        throw new RuntimeException('Stripe no creó la sesión. HTTP ' . $status . '. Consulta los registros de API en el sandbox.');
    }
    $session = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    $url = $session['url'] ?? '';
    if (!is_string($url) || !str_starts_with($url, 'https://checkout.stripe.com/') ||
        ($session['livemode'] ?? null) !== false ||
        !is_string($session['id'] ?? null) || !str_starts_with($session['id'], 'cs_test_')) {
        throw new RuntimeException('Respuesta inesperada de Checkout.');
    }
    return $session;
}

function stripeSignatureValid(string $body, string $header, string $secret, int $now): bool {
    if (!str_starts_with($secret, 'whsec_') || strlen($secret) <= 6) return false;
    $timestamps = [];
    $signatures = [];
    foreach (explode(',', $header) as $part) {
        [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');
        if ($name === 't') $timestamps[] = $value;
        if ($name === 'v1') $signatures[] = $value;
    }
    if (count($timestamps) !== 1 || !preg_match('/^[0-9]{1,12}$/D', $timestamps[0])) return false;
    if (abs($now - (int)$timestamps[0]) > 300) return false;
    $expected = hash_hmac('sha256', $timestamps[0] . '.' . $body, $secret);
    foreach ($signatures as $signature) {
        if (hash_equals($expected, $signature)) return true;
    }
    return false;
}

function reconcile(PDO $db, array $event): string {
    if (($event['livemode'] ?? null) !== false ||
        !in_array($event['type'] ?? null, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
        return 'ignored';
    }
    $s = $event['data']['object'] ?? [];
    if (!is_array($s) || ($s['object'] ?? null) !== 'checkout.session' ||
        ($s['livemode'] ?? null) !== false || ($s['mode'] ?? null) !== 'payment' ||
        ($s['payment_status'] ?? null) !== 'paid' ||
        ($s['amount_total'] ?? null) !== LAB_AMOUNT || ($s['currency'] ?? null) !== LAB_CURRENCY ||
        !is_string($s['client_reference_id'] ?? null) || !is_string($s['id'] ?? null)) {
        return 'ignored';
    }
    $query = $db->prepare('UPDATE orders SET paid = 1 WHERE id = ? AND stripe_session = ? AND paid = 0');
    $query->execute([$s['client_reference_id'], $s['id']]);
    return $query->rowCount() === 1 ? 'paid_once' : 'unchanged';
}
