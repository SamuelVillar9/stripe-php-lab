---
name: stripe-php-lab
description: Guía del proyecto para crear, revisar o depurar ejemplos locales de Stripe en PHP puro, incluidos Checkout, webhooks, captura manual y reembolsos.
---

# Stripe PHP Lab

Este repositorio es material de prácticas, no una integración de producción. Trabaja únicamente con fixtures sin credenciales o con el sandbox de Stripe que indique el usuario. No conectes el MCP, inicies sesión, crees recursos en una cuenta ni ejecutes operaciones contra Stripe por leer esta guía. Esas acciones requieren una petición por separado. Nunca utilices claves ni tarjetas reales; no leas, imprimas ni guardes secretos en Git, chat o logs.

## Añadir un ejercicio

- Mantén PHP 8 puro salvo que el ejercicio se plantee explícitamente como una comparación con el SDK.
- Crea `public/ejemplos/<ejercicio>/index.php`, enlázalo desde la portada y añade un enlace de vuelta. Deja la lógica y los datos fuera de `public/` cuando no deban servirse.
- Comprueba importe, moneda, entorno de prueba y correspondencia con el pedido en el servidor. No confíes en la redirección del usuario como confirmación de pago.
- Para un webhook, valida la firma sobre el cuerpo HTTP original. Prueba que procesar el mismo evento más de una vez no repita el efecto. Distingue esa comprobación de la clave de idempotencia de un POST a Stripe.
- Documenta en el README qué necesita el ejercicio. Añade pruebas con datos ficticios al workflow existente y una comprobación de la ruta desde la portada si procede. Distingue pruebas automáticas de una prueba de principio a fin en el sandbox.

## Referencias oficiales

- [Elegir una integración de pagos](https://docs.stripe.com/payments/payment-methods/integration-options)
- [Webhooks](https://docs.stripe.com/webhooks) y [confirmación de pedidos en Checkout](https://docs.stripe.com/checkout/fulfillment)
- [Captura manual](https://docs.stripe.com/payments/place-a-hold-on-a-payment-method) y [reembolsos](https://docs.stripe.com/api/refunds/create)
- [Idempotencia](https://docs.stripe.com/api/idempotent_requests) y [modo de prueba](https://docs.stripe.com/testing)
