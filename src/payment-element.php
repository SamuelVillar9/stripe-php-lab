<?php
declare(strict_types=1);
require_once __DIR__ . '/capture.php';

const ELEMENT_AMOUNT = 1200;
const ELEMENT_RETURN = 'http://127.0.0.1:8000/ejemplos/payment-element/';

function elementPublicKey(string $key): bool {
    return preg_match('/^pk_test_[a-zA-Z0-9_]+$/D', $key) === 1;
}

function elementIntentMatches(array $obj, string $id, string $reference): bool {
    return preg_match('/^pi_[a-zA-Z0-9_]+$/D', $id) === 1
        && ($obj['object'] ?? null) === 'payment_intent'
        && ($obj['id'] ?? null) === $id && ($obj['livemode'] ?? null) === false
        && ($obj['amount'] ?? null) === ELEMENT_AMOUNT && ($obj['currency'] ?? null) === 'eur'
        && ($obj['metadata']['lab_reference'] ?? null) === $reference;
}

function elementStatus(array $obj): string {
    $status = $obj['status'] ?? '';
    if ($status === 'succeeded') return ($obj['amount_received'] ?? null) === ELEMENT_AMOUNT ? 'succeeded' : 'unverified';
    return in_array($status, ['requires_payment_method', 'requires_confirmation', 'requires_action', 'processing', 'canceled'], true)
        ? $status : 'unverified';
}
