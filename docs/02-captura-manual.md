# 02 · Autorización y captura manual

[Volver al índice](../README.md)

**Vas a comprobar** que autorizar una tarjeta y capturar el importe son operaciones distintas.

1. Arranca PHP con la clave `sk_test_` indicada en el [README](../README.md). No necesitas el listener.
2. Abre <http://127.0.0.1:8000/ejemplos/captura-manual/> y selecciona **Autorizar 20 € de prueba**.
3. Completa Checkout con la tarjeta de prueba `4242 4242 4242 4242`. Al volver, observa **Autorizado · pendiente de captura** y el estado `requires_capture`.
4. Pulsa **Capturar 20 € de prueba**. Ahora el estado esperado es `succeeded`.
5. Pulsa **Actualizar estado**. Consultar el resultado no ejecuta otra captura. Puedes comprobar ambos estados buscando el PaymentIntent en el panel del sandbox.

La aplicación fija importe y moneda en servidor y verifica que el PaymentIntent pertenece a la reserva. El POST de captura usa una clave de idempotencia para esa reserva. Si falló la comunicación, consulta primero el estado antes de reintentar.

Referencia: [separar la autorización y la captura](https://docs.stripe.com/payments/place-a-hold-on-a-payment-method).
