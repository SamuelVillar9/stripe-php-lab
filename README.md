# Stripe PHP Lab

Laboratorio en **PHP 8 puro**. Sin Laravel, Composer ni SDK. Solo local y en sandbox; no se despliega en Cloudflare Pages ni procesa pagos reales.

| Ejercicio | Ruta | Qué practica |
| --- | --- | --- |
| 01 · Checkout y webhook | `/ejemplos/checkout/` | Pago de 12 €, notificación firmada y actualización idempotente en SQLite |
| 02 · Autorización y captura | `/ejemplos/captura-manual/` | Reserva de 20 €, consulta del PaymentIntent y captura manual desde PHP |
| 03 · Reembolsos | `/ejemplos/reembolsos/` | Pago de 15 €, devolución parcial de 5 € o total y consulta independiente |

La portada `/` enlaza todos los ejemplos. Cada ejercicio tiene su propio `index.php` dentro de `public/ejemplos/`.

## Arranque en Windows

Necesitas PHP 8.x (por ejemplo, el de Herd), con las extensiones **cURL y PDO SQLite**, y [Stripe CLI](https://docs.stripe.com/stripe-cli/install) para el ejercicio 01 (el 02 y el 03 solo necesitan cURL). Desde PowerShell:

~~~powershell
git clone https://github.com/SamuelVillar9/stripe-php-lab.git
cd stripe-php-lab
php -v
php -m | Select-String 'curl|pdo_sqlite'
~~~

1. Abre tu sandbox de Stripe y obtén su clave secreta de prueba, que empieza por `sk_test_`. Nunca uses una clave live ni pegues la clave en GitHub o en un chat.
2. **Solo para el ejercicio 01**, en una terminal, ejecuta `stripe login`. Asegúrate de elegir el mismo sandbox que el de tu clave. Después deja este proceso abierto:

~~~powershell
stripe listen --events checkout.session.completed,checkout.session.async_payment_succeeded --forward-to http://127.0.0.1:8000/ejemplos/checkout/webhook.php
~~~

3. En otra terminal, dentro del repo, introduce la clave de prueba. Si vas a probar el ejercicio 01, introduce también el secreto `whsec_` que imprime **ese** proceso de Stripe CLI (si solo haces el 02 o el 03, omite esa línea). Los siguientes comandos los piden de forma enmascarada y solo los conservan en esa terminal y sus procesos hijos:

~~~powershell
$env:STRIPE_SECRET_KEY = [System.Net.NetworkCredential]::new('', (Read-Host 'Clave sk_test_ del sandbox' -AsSecureString)).Password
$env:STRIPE_WEBHOOK_SECRET = [System.Net.NetworkCredential]::new('', (Read-Host 'Secreto whsec_ de Stripe CLI' -AsSecureString)).Password
php -S 127.0.0.1:8000 -t public
~~~

4. Abre <http://127.0.0.1:8000> y elige **Checkout y webhook**. Inicia el Checkout de la camiseta ficticia de **12 €**. Usa la tarjeta de prueba `4242 4242 4242 4242`, una fecha futura, cualquier CVC válido de tres dígitos y datos ficticios. Vuelve al laboratorio y actualiza el estado si el webhook aún no ha llegado.

## Stripe Agent y Codex (opcional)

Si `stripe login` sugiere `stripe agent setup`, puedes ignorar ese aviso y continuar con `stripe listen`. El comando instala herramientas del asistente de programación en tu entorno; no instala una dependencia de la aplicación PHP.

Este proyecto ya incluye la [guía local `stripe-php-lab`](.agents/skills/stripe-php-lab/SKILL.md) para trabajar con Codex sin enlazar tu cuenta de Stripe. Abre el proyecto desde la raíz y, si usas Codex CLI, puedes invocar la guía como `$stripe-php-lab`.

Si quieres instalar el plugin oficial de Stripe en tu Codex local, revisa primero lo que detecta la CLI y ejecuta el segundo comando solo si quieres continuar:

~~~powershell
stripe agent setup --client codex --status
stripe agent setup --client codex
~~~

El instalador oficial puede configurar el MCP de Stripe además de las skills. El laboratorio no necesita el MCP ni acceso a datos de tu cuenta. Nunca pegues claves ni subas la configuración de autenticación al repositorio público. [Documentación de Stripe Agent Setup](https://docs.stripe.com/cli/agent/setup).

## Ejercicio 01: qué observar

- **Éxito:** Checkout procesa la tarjeta de prueba. El pedido solo pasa a «Pagado» si llega el evento firmado con la sesión, referencia, importe y moneda esperados. La redirección no marca el pedido como pagado.
- **Incidencia típica:** con el listener parado, puedes completar Checkout (el formulario requiere el secreto configurado, no comprueba el estado del listener). El pedido queda pendiente aunque Stripe muestre el pago correcto. Para restablecer la prueba, vuelve a arrancar el listener, comprueba el secreto que imprime y repite con un pedido nuevo. No se presupone que el CLI recupere el evento anterior.
- **Rechazo y autenticación:** prueba también la tarjeta `4000 0000 0000 0002` (rechazo genérico) y `4000 0025 0000 3155` (3D Secure según el escenario). No uses datos reales. [Tarjetas de prueba](https://docs.stripe.com/testing).
- **Duplicados:** el test local aplica dos veces el mismo evento. La primera cambia el estado; la segunda no. Todavía no hay envíos ni emails.

## Ejercicio 02: qué observar

1. En la portada abre **Autorización y captura**. Arranca la reserva y usa la misma tarjeta de prueba. Al volver, debes ver `requires_capture`: autorizado, pero no cobrado.
2. Pulsa **Capturar 20 € de prueba**. PHP consulta el PaymentIntent asociado a tu reserva, comprueba el importe y solicita la captura. Tras una captura correcta, verás `succeeded`.
3. Recarga: no se solicita otra captura. La pantalla consulta el estado de Stripe, y el POST usa una clave de idempotencia estable para la misma reserva.
4. Si quieres observar el estado sin modificarlo, busca el PaymentIntent en el panel del sandbox. Si sales de Checkout sin autorizar, puedes volver a abrirlo desde el laboratorio.

El ejercicio 02 consulta la API para mostrar estados; no simula un flujo de envíos ni sustituye los webhooks en una aplicación real. Usa una sesión de navegador para seguir una reserva a la vez. [Guía de autorización y captura](https://docs.stripe.com/payments/place-a-hold-on-a-payment-method).

## Ejercicio 03: reembolso parcial o total

1. Abre **Reembolsos**, pulsa **Pagar 15 € de prueba** y usa una tarjeta de prueba en Checkout.
2. Vuelve y elige **Devolver 5 €** o **Devolver 15 €**. El servidor verifica que Stripe recibió el pago de ese pedido y solo admite esos dos importes. La devolución se solicita al medio de pago original.
3. Observa el ID del pago, el ID independiente del reembolso y su estado. Que hayas solicitado la devolución no significa que se haya completado. Puedes actualizar el estado sin solicitarla otra vez.
4. Si falla la comunicación y no se sabe el resultado, **Reintentar la misma solicitud** reutiliza la misma clave de idempotencia durante una hora. Pasado ese tiempo, consulta el panel del sandbox antes de continuar. Para probar la otra variante, crea un pedido nuevo al terminar.

El ejercicio no usa webhooks. En una aplicación real también se conciliarían las actualizaciones asíncronas. [API de reembolsos](https://docs.stripe.com/api/refunds/create).

## Qué hace cada archivo

- `src/lab.php`: llama a `POST /v1/checkout/sessions` por cURL, comprueba la firma del webhook y actualiza el pedido de forma idempotente.
- `public/index.php`: portada y catálogo de ejercicios.
- `public/ejemplos/checkout/index.php`: inicia Checkout y consulta el pedido.
- `public/ejemplos/captura-manual/index.php` y `src/capture.php`: consulta y captura de la reserva de prueba.
- `public/ejemplos/checkout/webhook.php`: recibe el evento firmado. El destino antiguo `/webhook.php` sigue funcionando. El secreto del webhook no es la clave API.
- `public/ejemplos/reembolsos/index.php` y `src/refunds.php`: pago de prueba, reembolso y consulta de estado.
- `var/orders.sqlite`: datos locales fuera de la raíz pública y excluidos de Git.
- `tests/lab.php`: pruebas con datos ficticios, sin Stripe ni credenciales.

Ejecutar pruebas: `php tests/lab.php`, `php tests/capture.php` y `php tests/refunds.php`. El laboratorio no guarda datos de tarjetas. El servidor integrado de PHP es solo para local. No lo abras en Internet.

Referencias: [crear sesión](https://docs.stripe.com/api/checkout/sessions/create), [verificar webhooks](https://docs.stripe.com/webhooks/signature) y [confirmar el cobro en Checkout](https://docs.stripe.com/checkout/fulfillment).

Siguiente práctica: sustituir solo la llamada cURL por `stripe/stripe-php` para comparar el SDK con la API directa sin cambiar el flujo.
