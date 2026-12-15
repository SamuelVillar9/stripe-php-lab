<?php
declare(strict_types=1);
require __DIR__ . '/../src/lab.php';

function check(bool $truth, string $reason): void {
    if (!$truth) throw new RuntimeException($reason);
    echo 'OK: ' . $reason . PHP_EOL;
}
$time = 1234567890;
$secret = 'whsec_' . bin2hex(random_bytes(16));
$raw = '{"example":true}';
$signature = 't=' . $time . ',v1=' . hash_hmac('sha256', "$time.$raw", $secret);
check(stripeSignatureValid($raw, $signature, $secret, $time), 'firma válida');
check(!stripeSignatureValid($raw . ' ', $signature, $secret, $time), 'cuerpo modificado');
check(!stripeSignatureValid($raw, $signature, $secret, $time + 301), 'firma caducada');

$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE orders (id TEXT PRIMARY KEY, stripe_session TEXT UNIQUE NOT NULL, paid INTEGER NOT NULL DEFAULT 0)');
$db->exec("INSERT INTO orders (id, stripe_session) VALUES ('order1', 'cs_test_mock')");
$s = ['id'=>'cs_test_mock', 'client_reference_id'=>'order1', 'object'=>'checkout.session', 'livemode'=>false, 'mode'=>'payment', 'currency'=>'eur', 'amount_total'=>1200, 'payment_status'=>'paid'];
$event = static fn(array $session, bool $live = false): array => ['type'=>'checkout.session.completed', 'livemode'=>$live, 'data'=>['object'=>$session]];
check(reconcile($db, $event(array_replace($s, ['payment_status'=>'unpaid']))) === 'ignored', 'sesión completada pero sin cobrar');
check(reconcile($db, $event($s, true)) === 'ignored', 'evento live rechazado');
check(reconcile($db, $event(array_replace($s, ['amount_total'=>10]))) === 'ignored', 'importe distinto');
check(reconcile($db, $event(array_replace($s, ['id'=>'cs_test_other']))) === 'unchanged', 'sesión ajena no actualiza');
check((int)$db->query('SELECT paid FROM orders')->fetchColumn() === 0, 'el pedido sigue pendiente');
check(reconcile($db, $event($s)) === 'paid_once', 'el primer aviso válido confirma');
check(reconcile($db, $event($s)) === 'unchanged', 'el duplicado no repite la operación');
check((int)$db->query('SELECT paid FROM orders')->fetchColumn() === 1, 'estado final pagado');
