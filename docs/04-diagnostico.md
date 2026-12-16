# 04 · Diagnosticar un pago pendiente en la tienda

[Volver al índice](../README.md)

Stripe confirma un pago, pero la tienda todavía no prepara el pedido. Esta práctica reproduce tres señales posibles sin tocar tu cuenta, pedir claves ni crear pagos. Los estados y registros son ficticios.

## Prueba paso a paso

1. Desde la raíz arranca `php -S 127.0.0.1:8000 -t public`, si aún no lo tienes abierto.
2. Entra en [el ejercicio local](http://127.0.0.1:8000/ejemplos/diagnostico/).
3. Elige **Pago correcto, aviso no entregado**. Stripe figura como pagado, pero no hay entrega en el servidor. En el caso real, revisa el entorno elegido, si `stripe listen` estaba activo al producirse el evento y el destino al que reenvía.
4. Elige **Aviso recibido, firma rechazada**. La tienda registra un `400` y no prepara el pedido. No todos los `400` significan firma incorrecta; comprueba el motivo exacto en los registros. En este escenario revisa el secreto correspondiente al listener, el cuerpo HTTP original y el reloj del servidor.
5. Elige **El mismo aviso llega dos veces**. Ambos reciben `200`, pero la preparación solo ocurre una vez. Un `200` significa que el endpoint aceptó el aviso; no demuestra que haya realizado una acción sobre ese pedido.
6. Ejecuta `php tests/diagnostico.php` para comprobar los resultados con datos ficticios.

## Si te pasa en una integración real

Primero localiza el pago en Stripe y comprueba su estado y su entorno. Relaciona el ID del pedido con la sesión de Checkout. Revisa después el intento de entrega de `checkout.session.completed` y los registros de la aplicación. Si hay una entrega correcta pero el pedido no cambia, comprueba los datos validados y la escritura en la base de datos. No hagas un segundo cobro para resolver el primero.

El ejercicio [Checkout y webhook](../public/ejemplos/checkout/) contiene la implementación real de verificación y actualización idempotente del pedido de prueba. Este ejercicio 04 es solo un simulador; los valores del selector no son eventos, secretos ni firmas.

Si añades imágenes, sigue la [guía de capturas](capturas/README.md).

[Documentación oficial de webhooks](https://docs.stripe.com/webhooks) · [Confirmación de pedidos en Checkout](https://docs.stripe.com/checkout/fulfillment)
