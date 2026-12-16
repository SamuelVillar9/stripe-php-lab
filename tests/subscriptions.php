<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/subscriptions.php';
function subCheck(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "OK: $label\n";
}
$s=subscriptionInitial();
subCheck(!subscriptionHasAccess($s),'no hay acceso sin pago inicial');
subCheck(subscriptionStep($s,'fallo')===$s,'no hay renovación sin alta');
$s=subscriptionStep($s,'alta');
subCheck(subscriptionHasAccess($s) && $s['paidThrough']===30,'alta pagada activa el primer periodo');
$s=subscriptionStep($s,'fallo');
subCheck(subscriptionHasAccess($s) && $s['paidThrough']===30 && $s['sequence']===2,'fallo no amplía ni acorta lo pagado');
subCheck(subscriptionStep($s,'fallo')===$s,'no recrea la factura pendiente');
$s=subscriptionStep($s,'avanzar');
subCheck(!subscriptionHasAccess($s),'la aplicación suspende al vencer el periodo');
$s=subscriptionStep($s,'recuperar');
subCheck(subscriptionHasAccess($s) && $s['paidThrough']===60 && $s['sequence']===2,'recupera la factura y restaura el acceso');
$s=subscriptionStep($s,'renovar');
subCheck($s['paidThrough']===90 && $s['sequence']===3,'renovación directa abre una nueva factura');
subCheck(subscriptionStep($s,'reset')===subscriptionInitial(),'reinicia el caso');
