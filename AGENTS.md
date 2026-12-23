# AGENTS.md — Etapa 5: Pedidos y checkout

## 1. Contexto y arquitectura

Proyecto e-commerce con arquitectura separada:

- Backend: Laravel REST API.
- Frontend: Vue 3 + Vite.
- Comunicación: Axios.
- Estado global: Pinia.
- Navegación: Vue Router.
- Autenticación: Laravel Sanctum en modo SPA mediante sesiones y cookies.
- Base de datos: MySQL.

La interfaz del checkout, los formularios de compra y las vistas de pedidos ya tienen implementaciones en Vue. Deben inspeccionarse y reutilizarse.

`SHOP.md` es la referencia visual principal. Respetarla y no modificarla.

## 2. Reglas generales de desarrollo

El código debe ser simple, legible y fácil de mantener.

Priorizar la solución más sencilla que resuelva correctamente el problema.

Reglas obligatorias:

- Trabajar progresivamente, sin modificaciones masivas.
- Analizar primero y modificar después.
- Respetar la arquitectura y estructura existente.
- Reutilizar componentes, servicios, composables, modelos y stores que ya funcionan.
- No reemplazar implementaciones completas cuando basten cambios puntuales.
- No inventar endpoints, campos, relaciones ni estructuras JSON.
- No utilizar datos simulados para ocultar errores de integración.
- No modificar migraciones o estructuras de base de datos sin necesidad real.
- No agregar dependencias sin justificación técnica.
- Explicar y justificar cualquier modificación fuera del alcance.
- Verificar cada parte antes de continuar.
- No realizar refactorizaciones ajenas a esta etapa.

Evitar:

- Abstracciones innecesarias.
- Servicios, repositorios, clases y composables que no aporten valor.
- Funciones excesivamente largas.
- Condicionales y ternarios complejos.
- Código duplicado.
- Anidaciones profundas.
- Múltiples fuentes de verdad.
- Dependencias adicionales sin justificación.

No buscar reducir líneas a costa de la legibilidad. La prioridad es escribir código que otro desarrollador pueda comprender y mantener fácilmente.

## 3. Estado del proyecto y alcance

### Etapas anteriores

**Etapa 1 — Catálogo de productos**

Integración de productos y categorías con Laravel API completada.

**Etapa 2 — Autenticación y perfil**

Registro, login, logout, consulta del usuario autenticado, actualización del perfil y Sanctum SPA implementados.

**Etapa 3 — Carrito de compras**

Implementados:

- Carrito temporal para invitados.
- Carrito persistente para usuarios autenticados.
- Persistencia local.
- Persistencia en Laravel.
- Sincronización del carrito del invitado después del login o registro.
- Integración con Pinia y Axios.
- Integración con la bolsa y checkout.

**Etapa 4 — Direcciones y favoritos**

Implementados:

- Administración de direcciones.
- Dirección predeterminada.
- Favoritos persistentes para usuarios autenticados.
- Favoritos temporales para invitados.
- Sincronización después de iniciar sesión.

Antes de comenzar, comprobar que las etapas anteriores funcionan correctamente.

No reimplementar ni reemplazar esas funcionalidades.

Si se detecta un problema que impide continuar, identificarlo y explicar por qué necesita corregirse.

### Etapa actual — Pedidos y checkout

El objetivo es implementar el proceso mediante el cual un usuario autenticado puede confirmar su compra y generar un pedido persistente en Laravel.

También se debe conectar el historial de pedidos y la consulta de sus detalles con las vistas existentes de Vue.

El checkout debe permitir:

- Revisar los artículos seleccionados.
- Consultar precios y cantidades actualizados.
- Seleccionar una dirección de entrega.
- Seleccionar el método de entrega disponible, si corresponde.
- Completar los datos de comprador y facturación.
- Seleccionar boleta o factura, según el formulario existente.
- Consultar los importes definitivos.
- Confirmar la compra.
- Crear el pedido en Laravel.
- Consultar la confirmación del pedido.
- Consultar el historial de pedidos.
- Consultar el detalle de cada pedido.

En esta etapa los pedidos se crean como pendientes. No se debe simular que un pago fue realizado.

---

## 4. Funcionalidades fuera del alcance

No implementar todavía:

- Integración con Culqi.
- Integración con Mercado Pago.
- Integración con Stripe.
- Integración con Yape.
- Procesamiento de transferencias bancarias.
- Confirmación automática de pagos.
- Webhooks de pasarelas de pago.
- Generación de comprobantes electrónicos mediante SUNAT.
- Envío de XML o CDR.
- Integración con Shalom.
- Integración con empresas de transporte.
- Generación de etiquetas de envío.
- Seguimiento de paquetes.
- Geolocalización o cálculo externo de rutas.
- Panel administrativo de pedidos.
- Gestión operativa de devoluciones.
- Reembolsos.
- Cancelación administrativa de pedidos.

Estas funcionalidades corresponden a etapas posteriores.

No crear registros de pagos ni de envíos como si las integraciones estuvieran funcionando.

### Separación entre pedido y pago

Crear un pedido no significa que se haya pagado.

El comportamiento esperado al confirmar una compra en esta etapa es:

- Crear el pedido.
- Establecer su estado inicial como pendiente.
- Mantener el estado del pago como pendiente.
- Devolver la información real del pedido.
- Mostrar la confirmación de pedido pendiente de pago.

No utilizar estados `paid` ni `processing` sin una operación real que los justifique.

---

## 5. Análisis obligatorio antes de modificar

Antes de escribir código, revisar el backend, frontend y estructura de base de datos relacionados con el proceso de compra.

### 5.1. Backend Laravel

Inspeccionar:

- Modelo `User`.
- Modelos `Carrito` y `CarritoItem`.
- Modelos de productos y variantes.
- Modelo `Direccion`.
- Relaciones entre usuario, carrito, artículos, productos y variantes.
- Rutas API.
- Controladores.
- Form Requests.
- API Resources.
- Migraciones.
- Estructura actual de la base de datos.
- Middleware `auth:sanctum`.
- Configuración de Sanctum.
- Campos reales de precios, stock y disponibilidad.
- Estados existentes de pedidos.
- Campos de facturación.
- Configuración de métodos y zonas de entrega, si existe.

Comprobar si ya existen las tablas o modelos equivalentes a:

- `orders`.
- `order_items`.
- `payments`.
- `shipments`.
- Métodos de envío.
- Zonas de envío.

No asumir que los nombres propuestos o las estructuras anteriores siguen exactamente iguales. Revisar las migraciones actuales.

### 5.2. Frontend Vue

Inspeccionar:

- `CheckoutView`.
- `BuyerForm`.
- `BillingForm`.
- `CheckoutConfirmation`.
- Componentes de resumen de compra.
- Componentes de selección de dirección.
- Selectores de métodos de entrega.
- Store del carrito.
- Store de autenticación.
- Store o componentes de direcciones.
- Servicios Axios.
- Vista de historial de pedidos.
- `AccountOrderCard`.
- Componentes de detalle de pedido.
- Router y guards.
- Manejo de errores y estados de carga.

Identificar qué funcionalidades utilizan datos reales y cuáles todavía están simuladas.

No reemplazar las vistas existentes sin analizar primero sus responsabilidades.

### 5.3. Diagnóstico

Antes de modificar archivos, presentar:

1. Funcionalidades actuales del checkout.
2. Componentes que pueden reutilizarse.
3. Funcionamiento del carrito.
4. Funcionamiento de direcciones.
5. Modelos y relaciones disponibles.
6. Tablas de pedidos existentes.
7. Campos disponibles para los pedidos.
8. Estados y reglas existentes.
9. Campos de facturación.
10. Métodos y zonas de envío disponibles.
11. Cálculos actuales de precios e importes.
12. Endpoints que pueden reutilizarse.
13. Cambios necesarios en Laravel.
14. Cambios necesarios en Vue.
15. Migraciones necesarias.
16. Riesgos o incompatibilidades.

Cada afirmación importante debe indicar el archivo donde se comprobó y, cuando sea posible, la línea correspondiente.

No inventar ubicaciones ni asumir que una funcionalidad existe por el nombre de un archivo.

---

## 6. Diseño de pedidos y relaciones

El pedido debe pertenecer al usuario autenticado.

Respetar los nombres, modelos y convenciones que realmente existan en el proyecto.

El diseño conceptual comprende:

- Un pedido asociado a un usuario.
- Varios artículos pertenecientes al pedido.
- Una copia de los datos comerciales de cada artículo.
- Una copia de los datos de entrega utilizados.
- Una copia de los datos de facturación necesarios.
- Los importes definitivos de la compra.
- Los estados del pedido y del pago.

### 6.1. Tablas y modelos

Revisar primero las migraciones actuales.

Si ya existen las estructuras `orders` y `order_items`, reutilizarlas cuando sean adecuadas.

No crear tablas duplicadas ni renombrar estructuras por preferencia personal.

La relación conceptual es:

- Un usuario puede tener muchos pedidos.
- Un pedido tiene muchos artículos.
- Cada artículo conserva una referencia al pedido.
- Cada artículo conserva una referencia a la variante o producto cuando sea apropiado, además de sus datos históricos.

No utilizar el carrito como historial de compras.

### 6.2. Snapshot del pedido

Los pedidos deben conservar los datos que tenía la compra en el momento de confirmarse.

Esto es importante porque posteriormente pueden cambiar los productos, variantes, precios, direcciones o datos del usuario.

Los artículos del pedido deben guardar los datos históricos necesarios, según la estructura real del proyecto. Considerar:

- Nombre del producto.
- Identificador o SKU, si existe.
- Variante seleccionada.
- Etiqueta de opciones, como talla o color.
- Precio unitario.
- Cantidad.
- Subtotal.

No depender exclusivamente de las relaciones actuales del catálogo para mostrar compras anteriores.

Si un producto cambia de nombre, precio, variante o imagen, el pedido debe conservar la información comercial histórica necesaria para representar la compra original.

No guardar información redundante sin utilidad.

### 6.3. Snapshot de dirección

Cuando se confirma un pedido, guardar una copia de los datos de entrega utilizados.

No depender exclusivamente de una relación con `direcciones`.

Si el usuario modifica o elimina posteriormente su dirección, el pedido histórico debe seguir mostrando los datos originales de la compra.

Inspeccionar los campos reales de `Direccion` y del pedido antes de definir las columnas.

No crear campos duplicados innecesarios ni inventar datos.

### 6.4. Datos de facturación

Revisar `BillingForm` y la estructura existente.

El pedido debe conservar los datos de facturación necesarios según el tipo de comprobante seleccionado.

El sistema debe contemplar los tipos existentes:

- Boleta.
- Factura.

Validar los campos obligatorios según el tipo seleccionado y las reglas ya definidas en el proyecto.

No confiar en los datos enviados por Vue sin validarlos.

No generar todavía comprobantes electrónicos oficiales ni integrar SUNAT.

### 6.5. Moneda y estados

Inspeccionar los valores y enums existentes.

El esquema planteado por el proyecto contempla PEN como moneda predeterminada y estados similares a:

**Estado del pedido:**

- `pending`.
- `paid`.
- `processing`.
- `shipped`.
- `delivered`.
- `cancelled`.
- `refunded`.

**Estado del pago:**

- `pending`.
- `paid`.
- `failed`.
- `refunded`.
- `partially_refunded`.

No modificar estos valores sin una necesidad real y justificada.

Al crear el pedido en esta etapa:

- `status`: pendiente.
- `payment_status`: pendiente.

El pedido no debe considerarse pagado solamente por haberse creado.

---

## 7. Reglas de checkout y validaciones

El backend debe ser la fuente de verdad para la confirmación de la compra.

No confiar en totales, precios, stock ni importes enviados por Vue.

### 7.1. Autenticación

Solamente un usuario autenticado puede crear un pedido.

Los invitados pueden:

- Navegar.
- Agregar productos al carrito.
- Consultar su bolsa.
- Acceder al checkout.
- Completar la información disponible en el checkout.

Cuando un invitado intenta confirmar la compra:

1. Redirigirlo al login o registro.
2. Conservar el carrito temporal.
3. Utilizar el parámetro `redirect` existente.
4. Después de autenticarse, esperar a que se complete la sincronización del carrito.
5. Regresarlo al checkout.
6. Permitirle continuar con la confirmación.

No perder artículos ni cantidades durante este proceso.

No crear pedidos para usuarios invitados.

### 7.2. Carrito

Al confirmar la compra, Laravel debe obtener el carrito desde la relación del usuario autenticado.

No aceptar una lista de productos o precios proporcionada por el cliente como fuente de verdad.

Validar:

- Que el carrito tenga artículos.
- Que las variantes existan.
- Que las variantes pertenezcan a los productos correspondientes.
- Que los productos estén disponibles.
- Que las variantes estén activas.
- Que exista stock suficiente.
- Que las cantidades sean válidas.
- Que se respeten los límites comerciales establecidos.

Si el carrito contiene artículos no disponibles, impedir la confirmación hasta que el problema se resuelva.

No generar pedidos con líneas inválidas o cantidades superiores al stock.

### 7.3. Precios e importes

Laravel debe calcular los importes definitivos.

Calcular desde los modelos y reglas existentes:

- Precio unitario.
- Subtotal de cada artículo.
- Subtotal general.
- Descuentos válidos, si están implementados.
- Costo de entrega, según el método configurado.
- Impuestos, según las reglas reales del proyecto.
- Total final.

No asumir que los precios incluyen o excluyen impuestos sin inspeccionar cómo los maneja actualmente el catálogo.

No hardcodear cálculos comerciales en Vue.

No confiar en los totales enviados por el frontend.

Si existe un sistema de cupones o descuentos ya implementado, analizarlo y proponer su integración. No desarrollar un módulo nuevo de promociones sin aprobación.

### 7.4. Direcciones

Utilizar las direcciones persistentes del usuario autenticado.

El usuario debe seleccionar una dirección propia cuando el tipo de entrega requiera una dirección.

No aceptar IDs de direcciones de otros usuarios.

Si la interfaz permite registrar una nueva dirección desde checkout, reutilizar la funcionalidad de la Etapa 4 en lugar de crear otra implementación.

Para métodos de recojo o pickup, respetar las reglas existentes. No exigir una dirección cuando el método no la requiera.

### 7.5. Métodos de entrega

Inspeccionar las tablas y configuraciones actuales de métodos y zonas de envío.

Si existen métodos configurados, permitir seleccionar los que correspondan.

Revisar los tipos y reglas existentes, incluyendo delivery y pickup cuando estén implementados.

No inventar nombres de métodos, tarifas ni plazos.

Laravel debe verificar la disponibilidad del método y calcular el importe de acuerdo con la configuración persistida.

Guardar una copia de los datos importantes del método elegido en el pedido, cuando la estructura lo requiera.

Esta etapa puede manejar la selección y cálculo local del método de entrega, pero no debe integrar empresas de transporte ni generar envíos externos.

### 7.6. Inventario

Validar el stock al momento de generar el pedido.

No descontar ni reservar inventario silenciosamente.

Analizar cómo está implementado el inventario actual y presentar una propuesta para el tratamiento del stock durante la creación de pedidos pendientes.

No modificar existencias sin una regla de negocio aprobada.

La estrategia definitiva de descuento, reserva y liberación de stock debe coordinarse con el procesamiento de pagos de la Etapa 6.

Evitar condiciones de carrera durante la validación de stock.

---

## 8. Creación del pedido y consistencia

La creación del pedido debe tratarse como una operación importante y consistente.

Se deben considerar los siguientes pasos:

1. Identificar al usuario autenticado.
2. Obtener su carrito persistente.
3. Comprobar que tenga artículos.
4. Validar variantes y cantidades.
5. Comprobar disponibilidad y stock.
6. Obtener los precios actuales desde Laravel.
7. Validar la dirección seleccionada.
8. Validar el tipo de comprobante y sus datos.
9. Validar el método de entrega, si corresponde.
10. Calcular los importes definitivos.
11. Crear el pedido.
12. Crear las líneas del pedido con snapshots.
13. Vaciar los artículos del carrito.
14. Confirmar la transacción.
15. Devolver la información del pedido creado.

Las escrituras que deben ejecutarse conjuntamente deben utilizar transacciones de base de datos.

Si cualquier operación falla antes de confirmar la transacción:

- No debe quedar un pedido incompleto.
- No deben quedar líneas incompletas.
- No debe perderse el carrito.
- No debe mostrarse una confirmación falsa.

### 8.1. Limpieza del carrito

El carrito solamente debe vaciarse cuando la creación del pedido haya finalizado correctamente.

El vaciado de `carrito_items` debe realizarse dentro de la misma transacción que crea el pedido, cuando sea compatible con la estructura existente.

Si la creación falla, los artículos deben seguir disponibles en el carrito.

No eliminar el registro principal del carrito si el diseño de la Etapa 3 establece que debe conservarse.

### 8.2. Evitar pedidos duplicados

Proteger la operación contra dobles clics y solicitudes repetidas.

Revisar cómo maneja actualmente Axios y Vue las solicitudes y estados de carga.

El frontend debe impedir confirmaciones repetidas mientras una solicitud está en curso.

El backend también debe contemplar reintentos, solicitudes concurrentes y la posibilidad de que una respuesta se pierda después de que el pedido haya sido creado.

Proponer una solución idempotente adecuada a la arquitectura existente antes de implementarla.

No crear tablas o mecanismos complejos sin necesidad real.

---

## 9. API REST de pedidos y checkout

Las operaciones privadas deben protegerse con `auth:sanctum`.

No inventar nombres de rutas, campos ni estructuras JSON antes de revisar las convenciones del proyecto.

Durante la Parte 2, proponer el contrato definitivo.

Como mínimo, contemplar operaciones para:

- Consultar el resumen actualizado del checkout.
- Crear un pedido a partir del carrito autenticado.
- Consultar el historial de pedidos.
- Consultar el detalle de un pedido propio.

La propuesta deberá documentar:

- Método HTTP.
- Ruta.
- Propósito.
- Datos recibidos.
- Respuesta exitosa.
- Errores posibles.
- Código HTTP.
- Validaciones.
- Protección de propiedad.

### Seguridad

- El usuario siempre debe obtenerse desde la sesión autenticada.
- Nunca confiar en `user_id` enviado por el cliente.
- Nunca confiar en precios, totales, descuentos o stock enviados por Vue.
- Nunca permitir que un usuario consulte pedidos de otra cuenta.
- Acceder a pedidos mediante la relación del usuario autenticado.
- Un pedido ajeno o inexistente debe responder `404`, no `403`.

No utilizar consultas directas por ID sin comprobar la propiedad del pedido.

### Respuestas

Utilizar API Resources siguiendo las convenciones existentes.

No devolver modelos Eloquent sin controlar los campos expuestos.

La respuesta de creación debe incluir la información necesaria para mostrar la confirmación del pedido.

La consulta de historial debe devolver datos resumidos, evitando cargar información innecesaria.

La consulta de detalle debe mostrar los snapshots históricos del pedido, no solamente los datos actuales del catálogo.

---

## 10. Integración del frontend Vue

Conectar las vistas existentes con Laravel utilizando Axios.

No reemplazar el checkout completo ni sus componentes sin una justificación técnica.

### 10.1. CheckoutView

Conectar los componentes existentes:

- `BuyerForm`.
- `BillingForm`.
- Resumen del carrito.
- Selección de dirección.
- Selección de entrega.
- Confirmación de compra.

Mantener el diseño visual existente.

El checkout debe mostrar datos reales provenientes del backend.

No calcular totales definitivos en Vue.

### 10.2. Estado de checkout

Utilizar el store o composable existente cuando sea adecuado.

Mantener coherente:

- Carrito.
- Dirección seleccionada.
- Información de comprador.
- Datos de facturación.
- Método de entrega.
- Resumen de importes.
- Estado de confirmación.
- Errores y validaciones.

No crear múltiples fuentes de verdad para la misma información.

### 10.3. Confirmación

Al confirmar:

- Verificar que el usuario esté autenticado.
- Verificar que el carrito esté sincronizado.
- Evitar doble envío.
- Enviar únicamente los datos necesarios.
- Esperar la respuesta real de Laravel.
- Redirigir a la confirmación después de crear correctamente el pedido.

No mostrar una pantalla de compra exitosa si la API falló.

Si el pedido se creó correctamente pero la navegación falla, permitir recuperar su información mediante su identificador y la consulta autenticada del pedido.

### 10.4. Historial de pedidos

Conectar la vista de pedidos existente.

Permitir:

- Consultar pedidos del usuario.
- Mostrar número o identificador.
- Mostrar fecha.
- Mostrar total.
- Mostrar estado.
- Acceder al detalle.

No mostrar pedidos pertenecientes a otros usuarios.

No inventar estados ni datos simulados.

### 10.5. Detalle del pedido

Mostrar los datos históricos disponibles:

- Productos.
- Variantes.
- Cantidades.
- Precios unitarios.
- Subtotales.
- Dirección de entrega.
- Datos de facturación.
- Método de entrega.
- Importes.
- Estado del pedido.
- Estado del pago.

No utilizar información actual del catálogo para reemplazar snapshots históricos.

No implementar seguimiento de paquetes ni información de pagos que todavía no exista.

### 10.6. Axios y autenticación

Reutilizar la instancia Axios existente.

Respetar:

- `withCredentials`.
- `withXSRFToken`, según la configuración existente.
- Cookies de Sanctum.
- Cabeceras.
- Prefijo de API.
- Manejo de errores.

No introducir JWT ni Bearer tokens.

---

## 11. Protección de las etapas anteriores

Es obligatorio conservar:

### Catálogo

No modificar la integración de productos ni sus Resources salvo necesidad demostrada.

### Autenticación

No reemplazar Sanctum, sus sesiones ni la inicialización de sesión.

### Carrito

No alterar:

- Tablas del carrito.
- Modelos `Carrito` y `CarritoItem`.
- Persistencia de invitados.
- Sincronización de invitados.
- Validaciones de cantidades.
- Store y composables.
- Funcionamiento de la bolsa.

La única modificación funcional esperada del carrito en esta etapa es su vaciado después de crear correctamente un pedido.

### Direcciones

Reutilizar la gestión de direcciones existente.

No crear otra implementación de direcciones dentro del checkout.

### Favoritos

No modificar favoritos.

Si es indispensable cambiar un archivo compartido, explicar qué parte se modificará y por qué antes de hacerlo.

---

## 12. Pruebas y protección de datos

Antes de ejecutar pruebas:

1. Revisar `phpunit.xml` y `.env.testing`.
2. Comprobar qué base de datos utiliza el entorno de pruebas.
3. Confirmar que las pruebas no apuntan a MySQL de desarrollo.
4. Si no existe una base aislada, informar antes de ejecutar pruebas que puedan modificar datos.

No modificar archivos de entorno para resolver errores de pruebas sin justificación.

Si falta `APP_KEY` en el entorno de pruebas, proponer una clave temporal para esa ejecución sin cambiar la clave del entorno de desarrollo.

**No ejecutar sin autorización expresa:**

- `migrate:fresh`.
- `migrate:rollback`.
- `db:wipe`.
- Otros comandos que puedan borrar o revertir datos existentes.

### 12.1. Backend

Probar:

1. Un usuario autenticado puede crear un pedido con un carrito válido.
2. Un invitado no puede crear pedidos.
3. No se pueden crear pedidos con el carrito vacío.
4. Se rechazan variantes inexistentes.
5. Se rechazan productos o variantes no disponibles.
6. Se rechazan cantidades superiores al stock.
7. Se rechazan direcciones pertenecientes a otros usuarios.
8. Se rechazan métodos de entrega inválidos.
9. Se validan correctamente los datos de comprador.
10. Se validan correctamente los datos de facturación.
11. Se rechazan datos manipulados de precio y total.
12. Los cálculos se realizan en Laravel.
13. Los artículos del pedido conservan snapshots.
14. La dirección de entrega queda copiada en el pedido.
15. El pedido inicia en estado pendiente.
16. El pago inicia en estado pendiente.
17. El carrito se vacía solamente después de crear correctamente el pedido.
18. Si la creación falla, el carrito permanece intacto.
19. No se generan pedidos duplicados por reintentos.
20. Un usuario no puede consultar pedidos de otro usuario.

### 12.2. Frontend

Probar:

1. Invitado accede al checkout.
2. Invitado intenta confirmar y es redirigido al login.
3. Después del login vuelve al checkout.
4. El carrito se conserva y sincroniza.
5. Se pueden seleccionar direcciones propias.
6. Se validan los formularios.
7. Se actualiza el resumen.
8. No se muestran totales inventados.
9. Se evita doble confirmación.
10. Una respuesta exitosa dirige a la confirmación.
11. Una respuesta fallida no muestra éxito.
12. El historial muestra pedidos reales.
13. El detalle muestra información histórica.
14. El carrito queda vacío después de crear el pedido.
15. El carrito sigue intacto si la creación del pedido falla.

### 12.3. Navegador

No declarar realizadas verificaciones que no se hayan ejecutado.

Verificar manualmente:

- Cookies de Sanctum.
- Persistencia de sesión.
- Flujo de invitado a login.
- Recuperación del checkout.
- Selección de direcciones.
- Confirmación del pedido.
- Conservación del carrito ante errores.
- Historial.
- Detalle.
- Aislamiento entre cuentas.

Si no se dispone de acceso al navegador, entregar pasos concretos para verificar y marcar esas tareas como pendientes.

Ejecutar nuevamente las pruebas después de implementar y registrar los resultados.

##

---

## 14. Forma de trabajo y puntos de aprobación

### Parte 1 — Análisis

Inspeccionar backend, frontend, base de datos, checkout, carrito, direcciones y formularios.

Presentar el diagnóstico con referencias a archivos y líneas.

No modificar archivos.

### Parte 2 — Diseño

Presentar:

- Tablas y columnas necesarias.
- Modelos y relaciones.
- Snapshots de productos.
- Snapshot de dirección.
- Datos de facturación.
- Estados iniciales.
- Contrato API.
- Validaciones.
- Cálculo de importes.
- Método de entrega.
- Tratamiento del stock.
- Estrategia para evitar pedidos duplicados.
- Limpieza del carrito.
- Integración con Vue.
- Plan de pruebas.
- Archivos que se crearán o modificarán.

Explicar incompatibilidades y decisiones pendientes.

**Al terminar las Partes 1 y 2, DETENERSE Y ESPERAR MI APROBACIÓN EXPLÍCITA.**

No comenzar la implementación sin esa aprobación.

### Parte 3 — Backend

Después de recibir aprobación:

1. Migraciones necesarias.
2. Modelos y relaciones.
3. Form Requests.
4. Validaciones.
5. Controladores.
6. Rutas.
7. API Resources.
8. Creación transaccional de pedidos.
9. Snapshots.
10. Limpieza del carrito.
11. Consulta de historial y detalle.
12. Pruebas.

**Al terminar el backend, ejecutar las pruebas disponibles y detenerse para presentar los resultados y esperar mi aprobación antes de comenzar Vue.**

### Parte 4 — Frontend

Después de recibir aprobación:

1. Servicios Axios.
2. Integración del checkout.
3. Conexión de formularios.
4. Resumen real.
5. Confirmación de compra.
6. Vista de confirmación.
7. Historial de pedidos.
8. Detalle del pedido.
9. Manejo de errores y estados de carga.

Verificar cada funcionalidad progresivamente.

### Parte 5 — Pruebas integrales

Probar Laravel y Vue conjuntamente.

Verificar sesiones, carrito, direcciones, snapshots, cálculos, transacciones y pedidos.

### Parte 6 — Revisión final

Comprobar que:

- Catálogo funciona.
- Autenticación funciona.
- Perfil funciona.
- Carrito funciona.
- Direcciones funcionan.
- Favoritos funcionan.
- Checkout funciona con datos reales.
- Los pedidos se crean correctamente.
- El carrito se vacía únicamente después de una confirmación exitosa.
- El historial y detalle funcionan.
- No se procesan pagos.
- No se integran empresas de transporte.
- No se han introducido regresiones.

---

## 15. Criterios de finalización e informe

La etapa solamente se considera completada cuando:

- Un usuario autenticado puede confirmar una compra.
- Los invitados deben autenticarse antes de crear pedidos.
- El checkout recupera correctamente el carrito después del login.
- Laravel valida los productos y cantidades.
- Los importes se calculan en el backend.
- Los pedidos se crean correctamente.
- Los artículos conservan sus snapshots históricos.
- La dirección queda copiada en el pedido.
- Los datos de facturación quedan correctamente almacenados.
- El pedido y el pago comienzan en estado pendiente.
- Las transacciones evitan pedidos incompletos.
- No se generan pedidos duplicados accidentalmente.
- El carrito se vacía solo cuando el pedido se crea correctamente.
- El historial y detalle de pedidos funcionan.
- No se han implementado pagos ni integraciones de envío.
- Las pruebas relevantes están ejecutadas.
- Las verificaciones no realizadas están identificadas como pendientes.

Al terminar, entregar un informe con:

1. Archivos revisados.
2. Archivos creados y modificados.
3. Tablas y relaciones implementadas o reutilizadas.
4. Endpoints implementados.
5. Flujo del checkout.
6. Creación de pedidos.
7. Snapshots históricos.
8. Cálculo de importes.
9. Tratamiento de direcciones y facturación.
10. Limpieza del carrito.
11. Validaciones y seguridad.
12. Pruebas y resultados.
13. Verificaciones manuales pendientes.
14. Problemas encontrados y soluciones.
15. Funcionalidades pendientes.
16. Confirmación del estado real de finalización.

**Prioridad: implementar pedidos y checkout con una solución sencilla, segura, transaccional y mantenible, preservando todas las etapas anteriores.**
