<?php
declare(strict_types=1);

function subscriptionInitial(): array {
    return ['day'=>0, 'paidThrough'=>0, 'invoice'=>'Sin factura', 'sequence'=>0, 'log'=>[]];
}

function subscriptionStep(array $s, string $action): array {
    if ($action === 'reset') return subscriptionInitial();
    $actions = ['alta','fallo','recuperar','renovar','avanzar'];
    if (!in_array($action,$actions,true) || !subscriptionAllowed($s,$action)) return $s;
    if ($action === 'alta') {
        $s['invoice']='Pagada'; $s['paidThrough']=30; $s['sequence']=1; $event='invoice.paid · alta';
    } elseif ($action === 'fallo') {
        $s['sequence']++; $s['day']=max($s['day'], $s['paidThrough']); $s['invoice']='Pendiente de pago';
        $event='invoice.payment_failed · renovar sin ampliar acceso';
    } elseif ($action === 'avanzar') {
        $s['day']=max($s['day']+1,$s['paidThrough']+1); $event='Reloj local · fin del acceso pagado';
    } elseif ($action === 'recuperar') {
        $s['paidThrough']+=30; $s['invoice']='Pagada'; $event='invoice.paid · recuperada la misma factura';
    } else {
        $s['sequence']++; $s['day']=max($s['day'], $s['paidThrough']); $s['paidThrough']+=30;
        $event='invoice.paid · renovación al primer intento';
    }
    $s['log'][]=['day'=>$s['day'],'invoice'=>$s['sequence'],'event'=>$event];
    $s['log']=array_slice($s['log'],-12);
    return $s;
}

function subscriptionAllowed(array $s,string $action): bool {
    return match ($action) {
        'alta' => $s['sequence']===0,
        'fallo','renovar' => $s['invoice']==='Pagada',
        'recuperar' => $s['invoice']==='Pendiente de pago',
        'avanzar' => $s['invoice']==='Pendiente de pago' && subscriptionHasAccess($s),
        default => false,
    };
}

function subscriptionHasAccess(array $s): bool {
    return $s['sequence']>0 && $s['day']<=$s['paidThrough'];
}
