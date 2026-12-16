# 03 · Reembolso parcial o total

[Volver al índice](../README.md)

**Vas a comprobar** que el reembolso es un objeto independiente. El pago original permanece registrado y una devolución tiene su propio estado.

1. Con PHP en marcha y la clave `sk_test_` cargada, abre <http://127.0.0.1:8000/ejemplos/reembolsos/>. No necesitas Stripe CLI.
2. Pulsa **Pagar 15 € de prueba** y usa una tarjeta ficticia en Checkout.
3. De vuelta, elige **Devolver 5 €**. Anota el importe, el estado del reembolso y que el identificador de devolución es distinto al del pago.
4. Si el reembolso sigue en `pending`, pulsa **Actualizar estado**. No solicites otra devolución.
5. Para practicar la variante total, inicia un nuevo pedido de prueba y usa **Devolver 15 €**. Este ejemplo permite una sola solicitud por pedido.

Si el servidor no obtiene una respuesta clara, el reintento disponible en la pantalla reutiliza la misma clave de idempotencia dentro de la ventana del ejercicio. Si esa ventana termina, consulta el panel del sandbox.

Referencia: [API de reembolsos](https://docs.stripe.com/api/refunds/create).
