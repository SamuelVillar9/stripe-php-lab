<?php
declare(strict_types=1);
require __DIR__ . '/../src/payment-element.php';
function elementCheck(bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException("Fallo: $test");
    echo "OK: $test\n";
}
$intent = ['object'=>'payment_intent','id'=>'pi_fixture','livemode'=>false,'amount'=>ELEMENT_AMOUNT,'currency'=>'eur','metadata'=>['lab_reference'=>'a'],'status'=>'succeeded','amount_received'=>ELEMENT_AMOUNT];
elementCheck(elementPublicKey('pk_test_fake') && !elementPublicKey('pk_live_fake'), 'solo clave publicable de prueba');
elementCheck(elementIntentMatches($intent, 'pi_fixture', 'a'), 'la sesión corresponde al pago');
elementCheck(!elementIntentMatches($intent, 'pi_fixture', 'b'), 'no se permite un pago ajeno');
elementCheck(!elementIntentMatches(array_replace($intent,['livemode'=>true]), 'pi_fixture','a'), 'no se permite modo real');
elementCheck(elementStatus($intent) === 'succeeded', 'pago recibido');
elementCheck(elementStatus(array_replace($intent,['amount_received'=>0])) === 'unverified', 'no confirma importes recibidos distintos');
elementCheck(elementStatus(array_replace($intent,['status'=>'requires_action'])) === 'requires_action', 'autenticación no es pago');
