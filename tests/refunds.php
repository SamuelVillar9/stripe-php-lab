<?php
declare(strict_types=1);
require __DIR__ . '/../src/refunds.php';
function refundCheck(bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException("Fallo: $test");
    echo "OK: $test\n";
}
$params = refundCheckoutParams('example');
refundCheck($params['line_items'][0]['price_data']['unit_amount'] === 1500, 'precio fijo');
refundCheck(refundAmountFor('parcial') === 500 && refundAmountFor('total') === 1500, 'importes admitidos');
refundCheck(refundAmountFor('600') === null, 'no acepta importes del cliente');
$pi = ['id'=>'pi_example','object'=>'payment_intent','livemode'=>false,'currency'=>'eur','status'=>'succeeded','amount_received'=>1500];
refundCheck(refundPaymentMatches($pi, 'pi_example'), 'pago de prueba confirmado');
refundCheck(!refundPaymentMatches(array_replace($pi,['status'=>'requires_capture']), 'pi_example'), 'no devuelve una autorización sin capturar');
refundCheck(!refundPaymentMatches(array_replace($pi,['livemode'=>true]), 'pi_example'), 'no devuelve pagos live');
$r = ['id'=>'re_example','object'=>'refund','amount'=>500,'currency'=>'eur','payment_intent'=>'pi_example','status'=>'pending'];
refundCheck(refundMatches($r,'pi_example',500), 'Refund sin livemode válido tras consulta de prueba');
refundCheck(refundLabel('pending') !== refundLabel('succeeded'), 'pendiente no se presenta como confirmado');
refundCheck(!refundMatches($r,'pi_other',500), 'rechaza reembolso ajeno');
refundCheck(!refundMatches($r,'pi_example',1500), 'rechaza importe distinto');
refundCheck(!refundMatches(array_replace($r,['livemode'=>true]),'pi_example',500), 'rechaza modo real explícito');
