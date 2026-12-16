# 05 · Pago integrado con Stripe Payment Element

[Volver al índice](../README.md)

**Objetivo:** comparar el Checkout alojado del ejercicio 01 con un formulario dentro de la propia web. Este ejemplo usa PaymentIntents directamente para observar su ciclo de vida; no pretende sustituir una integración de Checkout Sessions ni el uso de webhooks al entregar un pedido real.

## Preparación

Desde PowerShell, en la raíz del proyecto, para PHP con Ctrl+C si ya está abierto y configura las dos claves de **un mismo sandbox**. Busca la clave publicable de prueba en el panel de Stripe. No uses ninguna clave real. Este ejemplo no necesita Stripe CLI ni el secreto del webhook:

~~~powershell
$env:STRIPE_SECRET_KEY = [System.Net.NetworkCredential]::new('', (Read-Host 'Clave sk_test_ del sandbox' -AsSecureString)).Password.Trim()
$env:STRIPE_PUBLISHABLE_KEY = (Read-Host 'Clave pk_test_ del mismo sandbox').Trim()
php -S 127.0.0.1:8000 -t public
~~~

## Prueba paso a paso

1. Abre <http://127.0.0.1:8000/ejemplos/payment-element/> exactamente con ese host y puerto. Pulsa **Abrir el formulario**. Debes ver los campos de tarjeta en la página, sin ir al Checkout alojado.
2. Usa la tarjeta de prueba `4242 4242 4242 4242`, caducidad futura, CVC válido y datos inventados. Pulsa **Pagar 12 € de prueba**.
3. Comprueba **Pagado · confirmado por PHP al consultar Stripe**. Haz clic en **Actualizar estado**: consultar el mismo PaymentIntent no repite el pago.
4. Si quieres practicar un rechazo, pulsa **Preparar otro pago de prueba**, abre el formulario y usa `4000 0000 0000 0002`. Comprueba que la página no afirma que el pago se completó. Vuelve a probar con la 4242 en el mismo intento. Consulta las [tarjetas oficiales de prueba](https://docs.stripe.com/testing).
5. Opcional: con un intento nuevo, usa la tarjeta de [autenticación 3DS](https://docs.stripe.com/testing#regulatory-cards) `4000 0025 0000 3155` y sigue el diálogo de Stripe. El servidor vuelve a consultar el estado; no toma los parámetros de vuelta como prueba de cobro.

## Dónde mirar

- `public/ejemplos/payment-element/index.php`: página y configuración pública. Stripe.js se carga desde Stripe.
- `payment.js`: monta el elemento y solicita confirmación. Los campos de tarjeta se envían a Stripe, no a PHP.
- `intent.php`: crea o consulta un PaymentIntent con importe fijo y verifica que pertenece al intento de la sesión PHP.
- `src/payment-element.php`: validación del modo de prueba, moneda, importe y resultado. El servidor no acepta un ID de pago ni un importe enviados por el navegador.

Si Stripe.js no carga, revisa la conexión y extensiones de bloqueo. Si el PHP devuelve un error, confirma que ambas claves son del mismo sandbox y que las cargaste antes de arrancar PHP. Las capturas para GitHub deben ocultar claves, datos personales y cualquier URL o consola con `client_secret`. Stripe puede incluir parámetros sensibles de prueba al regresar de una autenticación; no publiques registros del servidor de desarrollo. [Referencia de Payment Element](https://docs.stripe.com/payments/payment-element) · [PaymentIntents](https://docs.stripe.com/payments/payment-intents).
