<?php
declare(strict_types=1);
require_once __DIR__ . '/capture.php';

const REFUND_PRICE = 1500;
const REFUND_PARTIAL = 500;
const REFUND_PATH = '/ejemplos/reembolsos/';

function refundCheckoutParams(string $reference): array {
    $return = 'http://127.0.0.1:8000' . REFUND_PATH;
    return [
        'mode' => 'payment', 'payment_method_types' => ['card'],
        'adaptive_pricing' => ['enabled' => 'false'],
        'client_reference_id' => $reference,
        'success_url' => $return, 'cancel_url' => $return,
        'line_items' => [['quantity' => 1, 'price_data' => [
            'currency' => 'eur', 'unit_amount' => REFUND_PRICE,
            'product_data' => ['name' => 'Pedido de demostración para reembolso'],
        ]]],
    ];
}

function refundSessionMatches(array $session, string $id, string $reference): bool {
    return preg_match('/^cs_test_[A-Za-z0-9_]+$/D', $id) === 1
        && ($session['id'] ?? null) === $id && ($session['object'] ?? null) === 'checkout.session'
        && ($session['livemode'] ?? null) === false && ($session['mode'] ?? null) === 'payment'
        && ($session['client_reference_id'] ?? null) === $reference
        && ($session['amount_total'] ?? null) === REFUND_PRICE && ($session['currency'] ?? null) === 'eur';
}

function refundPaymentMatches(array $intent, string $id): bool {
    return preg_match('/^pi_[A-Za-z0-9_]+$/D', $id) === 1
        && ($intent['id'] ?? null) === $id && ($intent['object'] ?? null) === 'payment_intent'
        && ($intent['livemode'] ?? null) === false && ($intent['currency'] ?? null) === 'eur'
        && ($intent['status'] ?? null) === 'succeeded' && ($intent['amount_received'] ?? null) === REFUND_PRICE;
}

function refundAmountFor(string $action): ?int {
    return match ($action) { 'parcial' => REFUND_PARTIAL, 'total' => REFUND_PRICE, default => null };
}

function refundMatches(array $refund, string $pi, int $amount): bool {
    return ($refund['object'] ?? null) === 'refund'
        && (!array_key_exists('livemode', $refund) || $refund['livemode'] === false)
        && is_string($refund['id'] ?? null) && preg_match('/^re_[A-Za-z0-9_]+$/D', $refund['id']) === 1
        && ($refund['payment_intent'] ?? null) === $pi && ($refund['currency'] ?? null) === 'eur'
        && ($refund['amount'] ?? null) === $amount
        && in_array($refund['status'] ?? null, ['pending','requires_action','succeeded','failed','canceled'], true);
}

function refundPayment(string $key, array $checkout): ?string {
    if (($checkout['payment_status'] ?? null) !== 'paid') return null;
    $pi = $checkout['payment_intent'] ?? null;
    if (!is_string($pi) || !preg_match('/^pi_[A-Za-z0-9_]+$/D', $pi)
        || !refundPaymentMatches(captureStripeRequest($key, 'GET', 'payment_intents/' . $pi), $pi)) {
        throw new RuntimeException('Stripe no confirmó el pago de prueba esperado.');
    }
    return $pi;
}

function refundLabel(string $state): string {
    return match ($state) {
        'pending' => 'Reembolso pendiente',
        'requires_action' => 'Reembolso pendiente de acción',
        'succeeded' => 'Reembolso confirmado por Stripe',
        'failed' => 'Reembolso fallido',
        'canceled' => 'Reembolso cancelado',
        default => 'Resultado aún sin confirmar',
    };
}
