# 06 · Suscripciones y renovaciones

[Volver al índice](../README.md)

La **simulación local** separa el estado de una factura del acceso al servicio. No hace peticiones a Stripe ni envía avisos. También puedes probar el alta mensual por separado en un sandbox de Stripe.

## Prueba local en Windows

Desde la raíz del repositorio, si el servidor no está ya activo, ejecuta:

```powershell
php -S 127.0.0.1:8000 -t public
```

Abre <http://127.0.0.1:8000/ejemplos/suscripciones/>. No necesitas claves ni Stripe CLI.

1. Pulsa **Simular alta pagada**. La factura #1 queda pagada y gana acceso hasta el día 30 incluido.
2. Pulsa **Simular renovación fallida**. La factura #2 queda pendiente. El día se sitúa en el límite del periodo pagado y el acceso sigue activo ese día.
3. Pulsa **Avanzar fuera del periodo pagado**. Una vez vencido el acceso pagado, esta aplicación ficticia suspende el acceso.
4. Pulsa **Simular pago tras actualizar la tarjeta**. Se paga la **misma factura #2**, se restablece el acceso y se amplía hasta el día 60. No se crea una segunda factura.
5. Pulsa **Simular renovación pagada**. Comprueba que la factura #3 amplía el periodo. Puedes reiniciar para repetir el ejercicio.

## Alta de prueba con Stripe Checkout (opcional)

Con `STRIPE_SECRET_KEY` configurada en la terminal PHP igual que en los ejercicios anteriores, abre **Ir al alta real de prueba en Stripe Billing**. Requiere el sandbox, pero no Stripe CLI. Inicia el Checkout mensual de 9 €, paga con una tarjeta de prueba y regresa al mismo navegador. Debes ver el pago inicial confirmado por Stripe y un identificador de suscripción. Es una consulta deliberada de solo lectura tras volver, no una sincronización de acceso por webhook. Si cierras Checkout antes de pagar, puedes reutilizar el enlace que se muestra. Hay una sesión por navegador de prueba; para repetir usa una sesión privada nueva. Para limpiar la suscripción ficticia, puedes cancelarla en el Dashboard del sandbox.

## Llevar el escenario al sandbox de Stripe (opcional)

Puedes reproducir el ciclo de facturación real aparte con los [test clocks de Stripe Billing](https://docs.stripe.com/billing/testing/test-clocks). En un sandbox, emplea un cliente ficticio, una tarifa recurrente de prueba y una suscripción asociada al reloj. Configura primero un medio de prueba que funcione, avanza el reloj para observar una renovación y usa los escenarios de [tarjetas de prueba](https://docs.stripe.com/testing) para probar un fallo y la recuperación conforme a la guía de Billing. No uses datos ni tarjetas reales.

Consulta los eventos **invoice.paid** e **invoice.payment_failed** en el Dashboard o en un listener de prueba. Un pago fallido no equivale por sí solo a cancelación: los reintentos y el estado de la suscripción dependen de la configuración de Billing. En producción, verifica las firmas, concilia los periodos con Stripe y evita aplicar dos veces la misma factura. La pantalla local no importa esos eventos. [Webhooks de suscripciones](https://docs.stripe.com/billing/subscriptions/webhooks).

## Capturas para el tutorial

Sigue la [guía de capturas](capturas/README.md). Dos estados útiles: fallo con acceso aún activo y recuperación de la misma factura.
