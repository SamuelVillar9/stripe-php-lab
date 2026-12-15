<?php
declare(strict_types=1);

const CAPTURE_AMOUNT = 2000;
const CAPTURE_CURRENCY = 'eur';

function captureTestKey(string $key): bool {
    return preg_match('/^sk_test_[A-Za-z0-9_]+$/D', $key) === 1;
}

function captureStripeRequest(string $key, string $method, string $path, array $params = [], ?string $requestKey = null, bool $allowRefundWithoutMode = false): array {
    if (!captureTestKey($key)) throw new RuntimeException('Configura una clave de prueba.');
    $ch = curl_init('https://api.stripe.com/v1/' . $path);
    if ($ch === false) throw new RuntimeException('No se pudo inicializar cURL.');
    $headers = ['Authorization: Bearer ' . $key];
    $post = $method === 'POST';
    if ($post) {
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        if ($requestKey !== null) $headers[] = 'Idempotency-Key: ' . $requestKey;
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params, '', '&', PHP_QUERY_RFC3986));
    }
    curl_setopt_array($ch, [CURLOPT_HTTPHEADER => $headers, CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15]);
    $body = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    if (!is_string($body) || $status < 200 || $status >= 300) {
        throw new RuntimeException($status ? "Stripe respondió HTTP $status. Consulta los registros del sandbox."
            : 'No se pudo confirmar la respuesta de Stripe. Actualiza el estado antes de reintentar.');
    }
    $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    // Refund no siempre incluye livemode; la petición sigue limitada a sk_test_.
    if (!is_array($data) || (($data['livemode'] ?? null) !== false &&
        !($allowRefundWithoutMode && ($data['object'] ?? null) === 'refund' && !array_key_exists('livemode', $data)))) {
        throw new RuntimeException('No es una respuesta válida del sandbox.');
    }
    return $data;
}

function captureCheckoutParams(string $reference): array {
    $return = 'http://127.0.0.1:8000/ejemplos/captura-manual/';
    return ['mode' => 'payment', 'adaptive_pricing' => ['enabled' => 'false'], 'payment_method_types' => ['card'],
        'payment_intent_data' => ['capture_method' => 'manual'],
        'client_reference_id' => $reference, 'success_url' => $return, 'cancel_url' => $return,
        'line_items' => [['quantity' => 1, 'price_data' => ['currency' => CAPTURE_CURRENCY,
            'unit_amount' => CAPTURE_AMOUNT, 'product_data' => ['name' => 'Reserva de demostración']]]]];
}

function captureSessionMatches(array $session, string $sessionId, string $reference): bool {
    return preg_match('/^cs_test_[A-Za-z0-9_]+$/D', $sessionId) === 1
        && ($session['id'] ?? null) === $sessionId && ($session['object'] ?? null) === 'checkout.session'
        && ($session['livemode'] ?? null) === false && ($session['mode'] ?? null) === 'payment'
        && ($session['client_reference_id'] ?? null) === $reference
        && ($session['amount_total'] ?? null) === CAPTURE_AMOUNT && ($session['currency'] ?? null) === CAPTURE_CURRENCY;
}

function captureIntentMatches(array $intent, string $id): bool {
    return preg_match('/^pi_[A-Za-z0-9_]+$/D', $id) === 1
        && ($intent['id'] ?? null) === $id && ($intent['object'] ?? null) === 'payment_intent'
        && ($intent['livemode'] ?? null) === false && ($intent['capture_method'] ?? null) === 'manual'
        && ($intent['amount'] ?? null) === CAPTURE_AMOUNT && ($intent['currency'] ?? null) === CAPTURE_CURRENCY;
}

function captureCanCollect(array $intent, string $id): bool {
    return captureIntentMatches($intent, $id) && ($intent['status'] ?? null) === 'requires_capture'
        && ($intent['amount_capturable'] ?? null) === CAPTURE_AMOUNT && ($intent['amount_received'] ?? null) === 0;
}

function captureState(string $key, array $local): array {
    $id = $local['id'];
    if (!preg_match('/^cs_test_[A-Za-z0-9_]+$/D', $id)) throw new RuntimeException('Sesión de prueba no válida.');
    $session = captureStripeRequest($key, 'GET', 'checkout/sessions/' . $id);
    if (!captureSessionMatches($session, $id, $local['reference'])) throw new RuntimeException('No coincide la reserva.');
    $pi = $session['payment_intent'] ?? null;
    if ($pi === null) return [$session, null];
    if (!is_string($pi) || !preg_match('/^pi_[A-Za-z0-9_]+$/D', $pi)) throw new RuntimeException('Pago de prueba no válido.');
    $intent = captureStripeRequest($key, 'GET', 'payment_intents/' . $pi);
    if (!captureIntentMatches($intent, $pi)) throw new RuntimeException('No coincide el pago de la reserva.');
    return [$session, $intent];
}
