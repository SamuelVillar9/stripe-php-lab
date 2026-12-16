<?php
declare(strict_types=1);

function diagnosticScenarios(): array
{
    return [
        'sin-entrega' => ['Pago correcto, aviso no entregado', 'Comprueba que el listener esté activo y use el mismo sandbox que PHP. Después verifica la ruta y la accesibilidad del destino.'],
        'firma-rechazada' => ['Aviso recibido, firma rechazada', 'Comprueba que PHP use el secreto del listener correcto, el cuerpo HTTP original y una hora del sistema correcta. No desactives la verificación.'],
        'duplicado' => ['El mismo aviso llega dos veces', 'Comprueba que una segunda entrega no vuelva a preparar el pedido. Un HTTP 200 confirma la recepción, no que se repita la operación.'],
    ];
}

function diagnosticResult(string $scenario): array
{
    if (!isset(diagnosticScenarios()[$scenario])) {
        throw new InvalidArgumentException('Escenario desconocido');
    }

    $deliveries = match ($scenario) {
        'sin-entrega' => [],
        'firma-rechazada' => ['rejected'],
        'duplicado' => ['verified', 'verified'],
    };
    $prepared = 0;
    $history = [];
    foreach ($deliveries as $delivery) {
        if ($delivery !== 'verified') {
            $history[] = [400, 'Firma rechazada. El pedido no cambia.'];
        } elseif ($prepared === 0) {
            ++$prepared;
            $history[] = [200, 'Aviso verificado. El pedido pasa a pagado y se prepara.'];
        } else {
            $history[] = [200, 'Duplicado. No se repite la preparación.'];
        }
    }

    return ['provider' => 'paid', 'order' => $prepared === 1 ? 'paid' : 'pending',
        'prepared' => $prepared, 'history' => $history];
}
