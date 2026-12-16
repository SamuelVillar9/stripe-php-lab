# 01 · Checkout y webhook

[Volver al índice](../README.md)

**Vas a comprobar** que una redirección correcta no marca un pedido como pagado por sí sola. El laboratorio lo confirma en SQLite cuando recibe y valida el webhook.

## 1. Configura las dos terminales

Usa la **misma clave de prueba nueva de tu sandbox** en las dos. No teclees el valor en el comando: pégalo solo cuando lo pida PowerShell.

**Terminal 1 · Stripe CLI**

~~~powershell
$env:STRIPE_API_KEY = [System.Net.NetworkCredential]::new('', (Read-Host 'Clave de prueba sk_test_' -AsSecureString)).Password.Trim()
stripe listen --events "checkout.session.completed,checkout.session.async_payment_succeeded" --forward-to "http://127.0.0.1:8000/ejemplos/checkout/webhook.php"
~~~

Las comillas alrededor de los dos eventos son importantes en PowerShell. Deja el listener abierto y copia el `whsec_` que imprime cuando sale `Ready!`.

**Terminal 2 · PHP**, desde la carpeta del repositorio:

~~~powershell
$env:STRIPE_SECRET_KEY = [System.Net.NetworkCredential]::new('', (Read-Host 'La misma clave sk_test_' -AsSecureString)).Password.Trim()
$env:STRIPE_WEBHOOK_SECRET = [System.Net.NetworkCredential]::new('', (Read-Host 'Secreto whsec_ de la terminal 1' -AsSecureString)).Password.Trim()
php -S 127.0.0.1:8000 -t public
~~~

## 2. Crea y confirma un pedido

1. Abre <http://127.0.0.1:8000/ejemplos/checkout/> y pulsa **Abrir Checkout de prueba**.
2. Usa la tarjeta ficticia `4242 4242 4242 4242`, una fecha futura, un CVC de tres dígitos y datos ficticios.
3. En el listener debería aparecer `checkout.session.completed` seguido de `[200] POST …/webhook.php`.
4. Al volver, pulsa **Actualizar estado** si todavía no aparece **Pagado · webhook verificado**.

## Si se queda en pendiente

- **No aparece el evento:** comprueba que el listener estaba abierto y usaba la misma clave de sandbox.
- **El POST devuelve 400:** verifica que PHP arrancó con el `whsec_` del listener actual.
- **Devuelve 200 pero queda pendiente:** confirma que el evento es de ese pedido y revisa estado, importe y moneda. Un 200 acredita que el endpoint respondió, no que la tienda actualizó SQLite.
- Si reinicias el listener, recargar la página no reenvía el evento anterior. Puedes reproducir el diagnóstico sin hacer otro pago en el [ejercicio 04](04-diagnostico.md).

Referencias: [confirmación de pedidos en Checkout](https://docs.stripe.com/checkout/fulfillment) y [Stripe CLI listen](https://docs.stripe.com/cli/listen).
