# Stripe PHP Lab

Primer ejercicio: **crear una sesión de Stripe Checkout con PHP 8 puro y confirmar un pedido mediante un webhook**. Sin Laravel, Composer ni SDK en esta fase. Solo local y en sandbox; no se despliega en Cloudflare Pages ni procesa pagos reales.

## Arranque en Windows

Necesitas PHP 8.x (por ejemplo, el de Herd), con las extensiones **cURL y PDO SQLite**, y [Stripe CLI](https://docs.stripe.com/stripe-cli/install). Desde PowerShell:

~~~powershell
git clone -b php-checkout-lab https://github.com/SamuelVillar9/stripe-php-lab.git
cd stripe-php-lab
php -v
php -m | Select-String 'curl|pdo_sqlite'
~~~

1. Abre tu sandbox de Stripe y obtén su clave secreta de prueba, que empieza por `sk_test_`. Nunca uses una clave live ni pegues la clave en GitHub o en un chat.
2. En una terminal, ejecuta `stripe login`. Asegúrate de elegir el mismo sandbox que el de tu clave. Después deja este proceso abierto:

~~~powershell
stripe listen --events checkout.session.completed,checkout.session.async_payment_succeeded --forward-to http://127.0.0.1:8000/webhook.php
~~~

3. En otra terminal, dentro del repo, introduce la clave de prueba y el secreto `whsec_` que imprime **ese** proceso de Stripe CLI. Los siguientes comandos los piden de forma enmascarada y solo los conservan en esa terminal y sus procesos hijos:

~~~powershell
$env:STRIPE_SECRET_KEY = [System.Net.NetworkCredential]::new('', (Read-Host 'Clave sk_test_ del sandbox' -AsSecureString)).Password
$env:STRIPE_WEBHOOK_SECRET = [System.Net.NetworkCredential]::new('', (Read-Host 'Secreto whsec_ de Stripe CLI' -AsSecureString)).Password
php -S 127.0.0.1:8000 -t public
~~~

4. Abre <http://127.0.0.1:8000>. Inicia el Checkout de la camiseta ficticia de **12 €**. Usa la tarjeta de prueba `4242 4242 4242 4242`, una fecha futura, cualquier CVC válido de tres dígitos y datos ficticios. Vuelve al laboratorio y actualiza el estado si el webhook aún no ha llegado.

## Qué observar

- **Éxito:** Checkout procesa la tarjeta de prueba. El pedido solo pasa a «Pagado» si llega el evento firmado con la sesión, referencia, importe y moneda esperados. La redirección no marca el pedido como pagado.
- **Incidencia típica:** con el listener parado, puedes completar Checkout (el formulario requiere el secreto configurado, no comprueba el estado del listener). El pedido queda pendiente aunque Stripe muestre el pago correcto. Para restablecer la prueba, vuelve a arrancar el listener, comprueba el secreto que imprime y repite con un pedido nuevo. No se presupone que el CLI recupere el evento anterior.
- **Rechazo y autenticación:** prueba también la tarjeta `4000 0000 0000 0002` (rechazo genérico) y `4000 0025 0000 3155` (3D Secure según el escenario). No uses datos reales. [Tarjetas de prueba](https://docs.stripe.com/testing).
- **Duplicados:** el test local aplica dos veces el mismo evento. La primera cambia el estado; la segunda no. Todavía no hay envíos ni emails.

## Qué hace cada archivo

- `src/lab.php`: llama a `POST /v1/checkout/sessions` por cURL, comprueba la firma del webhook y actualiza el pedido de forma idempotente.
- `public/index.php`: muestra la pantalla de prueba, inicia Checkout y consulta el pedido.
- `public/webhook.php`: recibe el evento firmado. El secreto del webhook no es la clave API.
- `var/orders.sqlite`: datos locales fuera de la raíz pública y excluidos de Git.
- `tests/lab.php`: pruebas con datos ficticios, sin Stripe ni credenciales.

Ejecutar pruebas: `php tests/lab.php`. El laboratorio no guarda datos de tarjetas. El servidor integrado de PHP es solo para local. No lo abras en Internet. 

Referencias: [crear sesión](https://docs.stripe.com/api/checkout/sessions/create), [verificar webhooks](https://docs.stripe.com/webhooks/signature) y [confirmar el cobro en Checkout](https://docs.stripe.com/checkout/fulfillment).

Siguiente práctica: sustituir solo la llamada cURL por `stripe/stripe-php` para comparar el SDK con la API directa sin cambiar el flujo.
