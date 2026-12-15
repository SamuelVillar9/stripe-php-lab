<?php
declare(strict_types=1);
require __DIR__ . '/../src/capture.php';
function checkCapture(bool $condition, string $test): void {
    if (!$condition) throw new RuntimeException("Fallo: $test");
    echo "OK: $test\n";
}
$params = captureCheckoutParams('test-ref');
checkCapture($params['payment_intent_data']['capture_method'] === 'manual', 'Checkout solo autoriza');
checkCapture($params['line_items'][0]['price_data']['unit_amount'] === 2000, 'importe fijo de 20 EUR');
checkCapture(captureTestKey('sk_test_example') && !captureTestKey('sk_live_example'), 'rechaza claves live');
$session = ['id' => 'cs_test_example', 'object'=>'checkout.session', 'livemode'=>false, 'mode'=>'payment',
    'client_reference_id'=>'test-ref', 'amount_total'=>2000, 'currency'=>'eur'];
checkCapture(captureSessionMatches($session, 'cs_test_example', 'test-ref'), 'sesión de la reserva');
checkCapture(!captureSessionMatches($session, 'cs_test_other', 'test-ref'), 'otra sesión no coincide');
checkCapture(!captureSessionMatches($session, 'cs_test_example', 'other-ref'), 'otra reserva no coincide');
$intent = ['id'=>'pi_example', 'object'=>'payment_intent', 'livemode'=>false, 'capture_method'=>'manual',
    'amount'=>2000, 'currency'=>'eur', 'status'=>'requires_capture', 'amount_capturable'=>2000, 'amount_received'=>0];
checkCapture(captureCanCollect($intent, 'pi_example'), 'admite autorización pendiente');
foreach (['live'=>['livemode'=>true], 'already captured'=>['status'=>'succeeded'],
    'partial'=>['amount_capturable'=>1000], 'another currency'=>['currency'=>'usd'],
    'automatic'=>['capture_method'=>'automatic']] as $case=>$change) {
    checkCapture(!captureCanCollect(array_replace($intent, $change), 'pi_example'), "no captura: $case");
}
