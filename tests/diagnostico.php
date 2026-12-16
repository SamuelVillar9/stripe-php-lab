<?php
declare(strict_types=1);

require __DIR__ . '/../src/diagnostico.php';

function verifyDiagnostic(bool $ok, string $test): void
{
    if (!$ok) throw new RuntimeException("Fallo: $test");
    echo "OK: $test\n";
}

$notDelivered = diagnosticResult('sin-entrega');
verifyDiagnostic($notDelivered['provider'] === 'paid' && $notDelivered['order'] === 'pending', 'el pago no actualiza la tienda por sí solo');
verifyDiagnostic($notDelivered['history'] === [] && $notDelivered['prepared'] === 0, 'sin entrega no hay preparación');

$rejected = diagnosticResult('firma-rechazada');
verifyDiagnostic($rejected['order'] === 'pending' && $rejected['history'][0][0] === 400 && $rejected['prepared'] === 0, 'la firma rechazada no produce cambios');

$duplicate = diagnosticResult('duplicado');
verifyDiagnostic($duplicate['order'] === 'paid' && array_column($duplicate['history'], 0) === [200, 200], 'el acuse de recibo no distingue un duplicado');
verifyDiagnostic($duplicate['prepared'] === 1, 'dos entregas preparan el pedido una sola vez');
