# Capturas para las guías

[Volver al índice](../../README.md)

Las guías de GitHub pueden mostrar capturas dentro de la página. Este directorio es para imágenes de ejemplo revisadas, no para exportaciones completas del panel.

1. Abre el laboratorio en el sandbox y usa datos ficticios.
2. Recorta la captura al estado que quieres ilustrar. Oculta claves (`sk_test_`, `whsec_` y secretos de sesión), nombres, correos, identificadores de cuenta y cualquier URL o dato que no haga falta. Si vas a tapar algo, guarda una imagen nueva y comprueba el resultado antes de publicarla.
3. Guarda el archivo con un nombre descriptivo, como `01-pedido-confirmado.png` o `06-renovacion-fallida.png`. No subas el original sin recortar.
4. En la guía correspondiente, enlaza el archivo con una ruta relativa. Añade texto alternativo que diga qué se ve:

~~~md
![El pedido cambia a Pagado después del webhook](capturas/01-pedido-confirmado.png)
~~~

Capturas útiles: 01 pedido pagado; 02 antes y después de capturar; 03 reembolso parcial; 04 comparación de estados; 05 formulario integrado sin datos; 06 acceso antes y después de una renovación fallida.
