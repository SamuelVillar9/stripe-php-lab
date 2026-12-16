# Stripe PHP Lab

Seis prácticas de pagos con Stripe y **PHP 8 puro**, de un cobro básico a un fallo de renovación. Cada ejercicio tiene su página y su tutorial. El laboratorio corre en tu PC, no se despliega públicamente y no mueve dinero real.

| Ejercicio | Qué vas a comprobar | Guía |
| --- | --- | --- |
| 01 · Checkout y webhook | Un pago se confirma en la tienda cuando llega el aviso firmado. | [Paso a paso](docs/01-checkout-webhook.md) |
| 02 · Autorización y captura | Autorizar 20 € no equivale a capturarlos. | [Paso a paso](docs/02-captura-manual.md) |
| 03 · Reembolsos | Un pago de 15 € admite devolución parcial o total. | [Paso a paso](docs/03-reembolsos.md) |
| 04 · Diagnóstico de webhooks | Stripe muestra «pagado» y la tienda «pendiente». Encuentra dónde se interrumpió el flujo. | [Paso a paso](docs/04-diagnostico.md) |
| 05 · Payment Element | El cliente paga desde un formulario integrado en la web. | [Paso a paso](docs/05-payment-element.md) |
| 06 · Suscripciones y renovaciones | Distingue la primera factura, una renovación fallida y la recuperación. | [Paso a paso](docs/06-suscripciones.md) |

## Arranque en Windows

Necesitas PHP 8.3 o 8.5 con cURL y PDO SQLite (por ejemplo, con Herd). Para el primer ejercicio, instala también [Stripe CLI](https://docs.stripe.com/stripe-cli/install). Usa siempre un [sandbox de Stripe](https://docs.stripe.com/sandboxes).

~~~powershell
git clone https://github.com/SamuelVillar9/stripe-php-lab.git
cd stripe-php-lab
php -v
php -m | Select-String 'curl|pdo_sqlite'
~~~

Si ya tienes el repositorio, abre esa carpeta en vez de clonarlo otra vez. Desde PowerShell, carga la clave secreta **de tu sandbox**:

~~~powershell
$env:STRIPE_SECRET_KEY = [System.Net.NetworkCredential]::new('', (Read-Host 'Clave de prueba sk_test_' -AsSecureString)).Password.Trim()
~~~

- **Ejercicio 01:** antes de arrancar PHP, sigue [la configuración de las dos terminales](docs/01-checkout-webhook.md) para copiar el secreto de firma del listener a esta terminal.
- **Ejercicio 05:** antes de arrancar PHP, añade la clave publicable `pk_test_` del mismo sandbox según [su guía](docs/05-payment-element.md).
- **Ejercicio 04:** funciona sin iniciar sesión en Stripe y sin ninguna clave.

~~~powershell
php -S 127.0.0.1:8000 -t public
~~~

Abre <http://127.0.0.1:8000> y elige una práctica. Si cambias una variable, detén PHP con Ctrl+C y arráncalo en la misma terminal. Ni PHP ni Stripe CLI necesitan que pegues claves en un archivo. No uses tarjetas reales ni publiques el servidor integrado de PHP.

## Cómo contribuir al tutorial

Si quieres ilustrar un paso, consulta la [guía de capturas](docs/capturas/README.md). GitHub puede mostrar las imágenes directamente en el tutorial. Incluye solo datos ficticios y revisa la imagen antes de subirla: no deben verse credenciales, correos reales ni datos de cuenta.

## Pruebas y estructura

Cada ejemplo tiene su propio `index.php` en `public/ejemplos/`. `src/` guarda la lógica de servidor y `var/` queda fuera de la raíz pública y de Git. Las pruebas de GitHub Actions usan PHP 8.3 y 8.5 sin credenciales de Stripe; los pasos en el sandbox se hacen por separado.

## Stripe Agent y Codex (opcional)

Puedes ignorar el aviso `stripe agent setup` y continuar con `stripe listen`. El comando instala herramientas del asistente, no una dependencia PHP. El repositorio incluye la [guía local de Codex](.agents/skills/stripe-php-lab/SKILL.md) y no requiere MCP ni acceso a datos de tu cuenta. Para el plugin oficial, consulta la [documentación de Stripe Agent Setup](https://docs.stripe.com/cli/agent/setup).
