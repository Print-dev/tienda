# AGENTS.md — Etapa 3: Carrito de compras

## 1. Contexto y arquitectura del proyecto

Este proyecto es un e-commerce desarrollado con una arquitectura separada:

- **Backend:** Laravel REST API.
- **Frontend:** Vue 3 + Vite.
- **Comunicación:** Axios.
- **Estado global:** Pinia.
- **Navegación:** Vue Router.
- **Autenticación:** Laravel Sanctum en modo SPA mediante sesiones y cookies.

El frontend Vue es independiente de Laravel. No se deben mezclar las responsabilidades de ambas aplicaciones.

La interfaz del catálogo, los detalles de productos, la bolsa de compras y el checkout ya tienen implementaciones visuales en Vue. Se deben aprovechar las implementaciones existentes.

`SHOP.md` es la referencia visual principal del proyecto. Debe respetarse y no modificarse. Sus indicaciones corresponden al diseño de la interfaz, no a la arquitectura del backend.

---

## 2. Principios generales de desarrollo

El código debe mantenerse simple, legible y fácil de mantener.

Priorizar la claridad sobre la sofisticación. No buscar soluciones innecesariamente complejas.

Reglas obligatorias:

- Trabajar progresivamente, sin realizar modificaciones masivas.
- Analizar primero y modificar después.
- Respetar la arquitectura y estructura existente.
- Aprovechar los componentes, servicios y stores que ya funcionan.
- No reemplazar implementaciones completas cuando basten cambios puntuales.
- No inventar endpoints, campos, relaciones ni estructuras JSON.
- No utilizar datos simulados para ocultar errores de integración.
- No modificar migraciones o estructuras de base de datos sin una necesidad real.
- No agregar dependencias sin una justificación técnica.
- Si es necesario modificar algo fuera del alcance, explicar primero por qué.
- Verificar cada parte antes de continuar con la siguiente.
- Mantener el código simple, legible y fácil de mantener.

Evitar:

- Abstracciones innecesarias.
- Servicios, composables o componentes que no aporten una responsabilidad real.
- Funciones demasiado extensas.
- Condicionales y ternarios complejos.
- Código duplicado.
- Anidaciones excesivas.
- Múltiples fuentes de verdad para el mismo estado.
- Refactorizaciones ajenas al alcance.
- Dependencias adicionales sin justificación.

El objetivo no es escribir la menor cantidad de código posible, sino implementar una solución fácil de entender, mantener y ampliar.

---

## 3. Estado actual y alcance de esta etapa

### Etapas anteriores

**Etapa 1 — Catálogo de productos**

La integración del módulo de productos y categorías con Laravel API está completada.

**Etapa 2 — Autenticación y perfil**

Se ha trabajado en:

- Registro de usuarios.
- Inicio de sesión.
- Cierre de sesión.
- Consulta del usuario autenticado.
- Actualización del perfil.
- Sanctum en modo SPA.
- Sesiones mediante cookies.
- Protección de endpoints privados.
- Estado de autenticación mediante Pinia.
- Protección de rutas mediante Vue Router.

Antes de comenzar, verificar que la autenticación funcione correctamente, especialmente las sesiones y cookies de Sanctum, ya que el carrito persistente estará asociado al usuario autenticado.

No volver a implementar la autenticación ni reemplazar su funcionamiento.

Si existe algún problema en esta etapa anterior que impida implementar el carrito, identificarlo y explicar por qué debe corregirse antes de continuar.

### Etapa actual — Carrito de compras

El objetivo es implementar el carrito con soporte para invitados y usuarios autenticados.

Se utilizarán dos modalidades:

**Carrito de invitado:**

- Se mantiene temporalmente en el navegador.
- Se utiliza para visitantes que todavía no iniciaron sesión.
- Permite agregar productos, modificar cantidades, eliminarlos y consultar la bolsa.
- Se conserva al actualizar o cerrar el navegador.
- No requiere crear registros en la base de datos de Laravel.

**Carrito de usuario autenticado:**

- Se persiste en Laravel y MySQL.
- Está asociado al usuario autenticado.
- Se recupera mediante la sesión de Sanctum.
- Permite conservar los productos aunque el usuario cierre el navegador o cierre sesión.

Cuando un invitado inicia sesión o se registra, sus productos deben sincronizarse con el carrito persistente de su cuenta.

No se deben implementar todavía las funcionalidades de las siguientes etapas.

---

## 4. Decisiones de arquitectura ya tomadas

Las siguientes decisiones deben respetarse. No volver a proponer alternativas sin que exista una incompatibilidad técnica real en el proyecto.

### 4.1. Nomenclatura

Se utilizarán nombres en español, siguiendo las convenciones del proyecto:

- Tabla: `carritos`.
- Tabla: `carrito_items`.
- Modelo: `Carrito`.
- Modelo: `CarritoItem`.
- Rutas bajo: `/api/v1/carrito`.

Si ya existen tablas o modelos equivalentes en inglés, como `carts` y `cart_items`, informar antes de reutilizarlos o modificarlos.

No crear estructuras duplicadas.

En la interfaz se conserva el término visual **bolsa**. Los nombres internos de las tablas y modelos no obligan a cambiar los textos de la interfaz.

### 4.2. Relación con variantes

Cada artículo del carrito referencia únicamente una variante mediante `variante_id`.

El producto, su información comercial y sus opciones se obtienen a través de las relaciones de la variante.

No guardar un `producto_id` adicional en el artículo del carrito si no existe una necesidad técnica demostrada.

Esta decisión presupone que los productos que pueden comprarse tienen una variante asociada, incluso cuando no poseen opciones visibles como talla o color.

Durante el análisis comprobar que el catálogo actual cumple esta condición.

Si existen productos comprables sin variantes, informar y proponer una solución compatible antes de modificar la estructura.

### 4.3. Un carrito persistente por usuario

La tabla `carritos` tendrá una relación de uno a uno con el usuario:

- `user_id` único.
- Un usuario autenticado tendrá como máximo un carrito persistente.
- Cada combinación `(carrito_id, variante_id)` será única en `carrito_items`.

No se necesita un campo de estado para el carrito en esta etapa.

En una etapa posterior, el carrito se vaciará cuando se cree y confirme un pedido, según la implementación del proceso de compra.

No implementar ahora la creación de pedidos ni el vaciado asociado a pedidos.

### 4.4. Invitados

Los invitados sí pueden tener una bolsa de compras.

No exigir registro ni inicio de sesión para:

- Navegar por el catálogo.
- Consultar productos.
- Agregar productos a la bolsa.
- Cambiar cantidades.
- Eliminar artículos.
- Consultar la bolsa.
- Acceder al checkout.
- Consultar el resumen de compra.

La autenticación se exige únicamente cuando el visitante intenta continuar con la confirmación de la compra.

No utilizar una cookie de sesión de Laravel ni crear registros en MySQL para cada invitado solamente por agregar productos.

El carrito de invitado se conserva temporalmente en el frontend y se sincroniza con Laravel después de la autenticación.

### 4.5. Límite por artículo

Se establece un máximo de 10 unidades por variante en una línea del carrito.

El máximo permitido será el menor valor entre:

- El stock disponible.
- 10 unidades.

Ejemplos:

| Stock disponible | Máximo permitido |
|---:|---:|
| 3 | 3 |
| 10 | 10 |
| 25 | 10 |

Laravel debe validar esta regla. Vue puede limitar los controles de cantidad para mejorar la experiencia, pero nunca sustituye la validación del backend.

### 4.6. Agregar nuevamente una variante existente

Cuando se agrega una variante que ya existe en el carrito:

- No crear otra línea.
- Sumar la nueva cantidad a la cantidad existente.
- Validar el límite de 10 unidades y el stock.
- Rechazar la operación si se supera el máximo permitido.

La restricción única en la base de datos debe respaldar esta regla.

### 4.7. Precio y disponibilidad

El precio siempre corresponde al precio actual de la variante.

No guardar precios enviados por Vue como valores confiables.

Una variante inactiva o sin stock que ya esté en el carrito debe poder mostrarse como no disponible:

`disponible: false`

Su artículo se conserva para que el usuario pueda eliminarlo, pero no se suma al subtotal del carrito.

No permitir agregar una variante inactiva o sin stock.

No permitir aumentar una cantidad por encima del stock disponible.

---

## 5. Funcionalidades fuera del alcance

No implementar en esta etapa:

- Gestión de direcciones de envío.
- Favoritos o lista de deseos.
- Creación de pedidos.
- Historial de pedidos.
- Confirmación definitiva de compras.
- Procesamiento de pagos.
- Integración con pasarelas de pago.
- Integración con empresas de envío.
- Seguimiento de pedidos.
- Generación de boletas o facturas.
- Descuento definitivo del inventario.
- Reserva de stock.
- Administración de órdenes.
- Panel de administración de pedidos.

Los favoritos ya existentes deben conservarse sin modificaciones.

El checkout ya tiene una interfaz. En esta etapa se conectará al carrito para mostrar el resumen, pero no se desarrollará todavía la creación de pedidos ni el procesamiento del pago.

La acción de confirmación debe respetar el siguiente comportamiento:

- Si el visitante no está autenticado, enviarlo al login o registro.
- Si ya está autenticado, no crear un pedido ni procesar un pago en esta etapa.
- Después de autenticar al invitado, devolverlo al checkout y conservar su carrito.

No implementar lógica de etapas posteriores por adelantado.

---

## 6. Análisis obligatorio antes de modificar

Antes de escribir código, revisar el backend y frontend completos en lo relacionado con el carrito.

### Backend Laravel

Inspeccionar:

- `routes/api.php` y las rutas relacionadas con productos y autenticación.
- Controladores existentes.
- Modelos de productos.
- Modelo `User`.
- Modelos de variantes de productos.
- Relaciones entre productos, variantes y opciones.
- `ProductResource` y otros API Resources existentes.
- Form Requests.
- Migraciones relacionadas con productos, variantes, usuarios y carrito.
- Estructura de la base de datos.
- Middleware de autenticación.
- Configuración de Sanctum.
- Convenciones existentes para respuestas JSON y códigos HTTP.

Comprobar si ya existen:

- Tablas `carritos` y `carrito_items`.
- Modelos `Carrito` y `CarritoItem`.
- Relaciones entre usuario, carrito y artículos.
- Endpoints relacionados con el carrito.
- Implementaciones parciales que puedan reutilizarse.

No asumir que estos elementos no existen.

### Frontend Vue

Inspeccionar:

- Store actual del carrito o bolsa de compras.
- Composable `useShoppingBag`, si existe.
- Servicios Axios.
- Otros composables existentes.
- Componentes de productos.
- Componentes de selección de variantes.
- Componente o vista del carrito.
- Componentes que agregan productos a la bolsa.
- Selector de cantidades.
- Componente de resumen de compra.
- Vista `CheckoutView`.
- Estado de autenticación en Pinia.
- Integración con el usuario autenticado.
- Manejo existente de `localStorage`.
- Guards y redirecciones de Vue Router.
- Mensajes de error y estados de carga.

Identificar qué funcionalidades ya funcionan y cuáles utilizan datos locales o simulados.

No reemplazar el store existente sin analizar primero su estructura y responsabilidades.

### Entrega del análisis

Antes de comenzar las modificaciones, presentar un resumen indicando:

1. Qué funcionalidades del carrito ya existen.
2. Qué archivos y componentes se pueden reutilizar.
3. Qué tablas y modelos existen actualmente.
4. Qué relaciones de base de datos existen.
5. Cómo funcionan actualmente las variantes.
6. Cómo se implementará el carrito de invitados.
7. Cómo se conservarán sus datos en el navegador.
8. Cómo se sincronizará con el carrito persistente.
9. Qué falta implementar en Laravel.
10. Qué falta conectar en Vue.
11. Si se necesitan nuevas migraciones.
12. Qué cambios serán necesarios y por qué.

Si hay incompatibilidades técnicas con las decisiones ya tomadas, explicarlas y presentar una solución concreta antes de modificar archivos.

---

## 7. Persistencia del carrito

### 7.1. Carrito de invitados

Utilizar el store existente del carrito para administrar los artículos del visitante.

La información mínima que debe persistirse localmente es:

- `variante_id`.
- `cantidad`.

No guardar credenciales, identificadores de sesión, tokens de autenticación ni información sensible en `localStorage`.

No confiar en precios o totales guardados en el navegador.

La información comercial necesaria para mostrar cada artículo debe recuperarse de las fuentes existentes del catálogo o de un mecanismo de consulta validado por Laravel.

No inventar endpoints públicos para obtener los datos de variantes.

Durante el análisis determinar cómo recuperar de forma confiable los datos actuales de los productos y variantes del carrito después de actualizar la página.

Si los endpoints existentes no permiten resolver adecuadamente esta necesidad, proponer en la Parte 2 el contrato de consulta o validación necesario.

La persistencia local debe conservarse mientras el usuario no complete correctamente la sincronización con su cuenta.

### 7.2. Carrito autenticado

La persistencia definitiva se realizará en Laravel.

La estructura conceptual contempla:

- Un carrito asociado al usuario.
- Los artículos pertenecientes al carrito.
- La referencia a una variante.
- La cantidad de cada artículo.

Los nombres de campos y las relaciones deben respetar la estructura acordada y las convenciones reales del proyecto.

No guardar el precio como una fuente de verdad dentro de `carrito_items`.

Obtener el usuario desde la sesión autenticada. Nunca confiar en un `user_id` enviado por Vue.

### 7.3. Creación del carrito

Si el usuario autenticado todavía no tiene un carrito:

- Laravel debe crearlo cuando sea necesario.
- La creación debe realizarse mediante la relación del usuario.
- No crear varios carritos para una misma cuenta.
- La restricción única en `user_id` debe respaldar esta regla.

Considerar solicitudes simultáneas y manejar posibles conflictos de creación.

### 7.4. Datos del artículo para la interfaz

Los artículos deben proporcionar los campos que actualmente muestra `CartView`.

Revisar la vista antes de definir el Resource y conservar los campos existentes, sin añadir ni quitar información sin justificarlo.

Los campos identificados en el análisis de la interfaz son:

- Nombre del producto.
- Slug.
- Imagen.
- Etiqueta de variante, por ejemplo `M / Negro`.
- Precio.
- Precio tachado, si corresponde.
- Cantidad.
- Subtotal de línea.
- Disponibilidad.
- Stock.

La respuesta también debe incluir el total del carrito y la información que actualmente necesite el resumen de compra.

Cargar las relaciones mediante `with()` cuando corresponda para evitar consultas N+1.

---

## 8. Sincronización del carrito de invitados con la cuenta

Esta es una funcionalidad central de la etapa.

Cuando un invitado inicia sesión o se registra, los productos que tenía seleccionados deben conservarse e incorporarse al carrito persistente de su usuario.

No se deben perder productos por el simple hecho de autenticarse.

### 8.1. Momento de sincronización

La sincronización debe realizarse después de que Vue haya confirmado que la sesión de Laravel está activa.

No intentar sincronizar antes de completar la comprobación inicial de sesión.

No ejecutar sincronizaciones duplicadas por múltiples inicializaciones del frontend.

Después de una autenticación exitosa:

1. Comprobar el estado autenticado.
2. Verificar si existe un carrito local de invitado con artículos.
3. Enviar las variantes y cantidades a Laravel.
4. Laravel valida los artículos y sincroniza con el carrito persistente del usuario.
5. Laravel devuelve el carrito completo y actualizado.
6. Pinia reemplaza el estado con la respuesta real.
7. Limpiar el carrito local del invitado solamente después de confirmar que la sincronización fue exitosa.

Si el visitante no tiene artículos locales, recuperar directamente el carrito persistente de la cuenta sin realizar una sincronización innecesaria.

### 8.2. Reglas de combinación

Si una variante del carrito invitado ya existe en el carrito de la cuenta:

- Sumar las cantidades.
- Mantener una sola línea para esa variante.
- Validar el stock.
- Aplicar el límite de 10 unidades por línea.

Si una variante no existe en el carrito de la cuenta:

- Incorporarla si está activa y disponible.
- Validar su cantidad y stock.

No duplicar artículos.

### 8.3. Errores durante la sincronización

La sincronización debe evitar pérdidas de información.

No limpiar el carrito local si Laravel responde con errores o la operación no se completa correctamente.

Si existen conflictos por variantes inexistentes, inactivas, sin stock o cantidades superiores a los límites:

- Devolver errores estructurados que permitan identificar los artículos afectados.
- No modificar parcialmente el carrito persistente sin una política explícita y aprobada.
- Preferir una operación transaccional y consistente.
- Conservar los productos del invitado hasta que se resuelva el conflicto.

Definir durante la Parte 2 el comportamiento concreto de conflictos y la estructura JSON de sus errores.

No truncar cantidades silenciosamente ni descartar artículos sin informar.

La sincronización debe ser idempotente o tener protecciones equivalentes para evitar sumar dos veces los mismos artículos cuando una petición se reintenta por un problema de red.

### 8.4. Aislamiento entre cuentas

Cuando un usuario cierre sesión:

- Limpiar el carrito autenticado del estado en memoria.
- No eliminar el carrito persistente de Laravel.
- No mezclar automáticamente los datos de una cuenta con otra.
- Mantener separados los datos temporales del invitado y los datos persistentes de cada usuario.

Al iniciar sesión con otra cuenta, únicamente se recuperará el carrito de esa cuenta y los productos que correspondan al carrito temporal del visitante actual, siguiendo las reglas de sincronización.

---

## 9. Reglas de precios, cantidades y disponibilidad

Laravel debe ser la fuente de verdad para los cálculos y validaciones comerciales.

No confiar en precios, subtotales, totales, stock ni disponibilidad enviados desde Vue.

### Precios

- Obtener el precio actual desde la variante.
- Obtener el precio tachado desde los campos existentes, si corresponde.
- No persistir precios proporcionados por el cliente.
- No aceptar un campo `precio`, `subtotal` o `total` como dato confiable.
- Si el precio cambia, mostrar el precio actual.
- Documentar el comportamiento elegido cuando un producto cambia de precio después de haber sido agregado.

### Cantidades

- Deben ser números enteros positivos.
- No pueden superar el stock disponible.
- No pueden superar 10 unidades por línea.
- Al agregar una variante existente, sumar cantidades y validar el resultado.
- Al actualizar la cantidad, establecer la nueva cantidad absoluta, no incrementarla.

### Disponibilidad

Distinguir las operaciones:

**Consulta del carrito:**

Una variante previamente agregada que ahora está inactiva o sin stock puede mostrarse con `disponible: false`, para que el usuario pueda quitarla.

No debe sumar al total.

**Agregar una variante:**

Rechazar variantes inexistentes, inactivas o sin stock.

**Actualizar cantidad:**

No permitir cantidades inválidas ni superiores al stock o al límite establecido.

**Eliminar una variante:**

Permitir la eliminación aunque la variante esté inactiva o sin stock.

### Totales

Laravel debe calcular:

- Subtotal por línea.
- Total del carrito.
- Los demás importes que requiera la interfaz existente.

Los artículos no disponibles se excluyen del total.

Vue no debe calcular subtotales ni totales, tampoco de forma optimista.

Cada respuesta exitosa del backend debe incluir el carrito completo y actualizado.

---

## 10. API REST del carrito

Las rutas autenticadas del carrito deben estar protegidas mediante `auth:sanctum`.

Las operaciones funcionales que deben cubrirse son:

- Consultar el carrito persistente.
- Agregar una variante.
- Actualizar la cantidad de un artículo.
- Eliminar un artículo.
- Vaciar el carrito.
- Sincronizar el carrito temporal de invitado con el carrito persistente.

### 10.1. Contrato propuesto para el carrito autenticado

Este es el contrato funcional acordado. Se puede objetar únicamente ante una incompatibilidad real del proyecto, explicando el motivo antes de cambiarlo.

| Método | Ruta | Recibe | Éxito | Errores |
|---|---|---|---|---|
| GET | `/api/v1/carrito` | — | 200 + carrito | 401 |
| POST | `/api/v1/carrito/items` | `variante_id`, `cantidad` | 201 si crea línea; 200 si suma a línea existente | 401, 422 |
| PATCH | `/api/v1/carrito/items/{id}` | `cantidad` | 200 + carrito | 401, 404, 422 |
| DELETE | `/api/v1/carrito/items/{id}` | — | 200 + carrito | 401, 404 |
| DELETE | `/api/v1/carrito` | — | 200 + carrito vacío | 401 |

### 10.2. Sincronización de invitado

Se necesita una operación autenticada para incorporar el carrito temporal al carrito persistente de la cuenta.

Proponer en la Parte 2 el endpoint y el contrato definitivo, respetando las convenciones españolas acordadas.

El contenido enviado debe incluir solamente la información necesaria de cada línea:

- `variante_id`.
- `cantidad`.

No aceptar como fuente confiable:

- `user_id`.
- `precio`.
- `subtotal`.
- `total`.
- `stock`.
- `disponible`.
- Otros valores comerciales calculados por el navegador.

Laravel debe validar y obtener toda la información comercial desde sus propios modelos y relaciones.

La operación debe devolver el carrito completo y actualizado.

Debe definirse la respuesta ante conflictos de sincronización y cómo se evita la duplicación por reintentos.

### 10.3. Consulta y validación del carrito invitado

El carrito invitado no se persiste en MySQL.

Sin embargo, el frontend necesita obtener información comercial actualizada de sus variantes para mostrar correctamente la bolsa y el checkout.

Durante la Parte 1 y Parte 2 verificar si los endpoints existentes del catálogo permiten cubrir esta necesidad.

Si no es posible hacerlo correctamente, proponer un mecanismo de consulta o validación de carrito invitado.

No inventar rutas ni estructuras JSON sin revisar primero los endpoints y Resources existentes.

Si se necesita un endpoint público de consulta, no debe modificar el carrito ni aceptar precios como fuente de verdad.

### 10.4. Seguridad y propiedad de los artículos

Los artículos siempre deben buscarse desde el carrito del usuario autenticado.

Por ejemplo, la lógica debe partir de una relación equivalente a:

`$request->user()->carrito->items()`

No utilizar:

`CarritoItem::find($id)`

para acceder directamente a un artículo sin comprobar su pertenencia al carrito del usuario.

Una referencia a un artículo de otra cuenta debe responder `404`, no `403`.

Manejar correctamente el caso en que el usuario todavía no tenga un carrito creado.

Utilizar relaciones Eloquent y cargas de relaciones cuando corresponda.

---

## 11. Integración del frontend Vue

Conectar el carrito existente con Laravel y mantener el soporte temporal de invitados.

No crear un segundo carrito independiente si ya existe un store funcional.

### 11.1. Store y composables

Inspeccionar el store existente y `useShoppingBag`, si existe.

El objetivo es conservar la implementación y modificar únicamente lo necesario para soportar:

- Carrito temporal de invitado.
- Carrito persistente de usuario.
- Carga desde Laravel.
- Sincronización después de la autenticación.
- Gestión de errores.
- Limpieza del estado al cerrar sesión.

Si `useShoppingBag` también administra favoritos:

- Modificar únicamente la parte relacionada con el carrito.
- Conservar favoritos exactamente como funcionan.
- No convertir los favoritos en parte del alcance de esta etapa.
- No introducir fuentes de verdad duplicadas.

### 11.2. Carrito de invitados

Para los invitados:

- Guardar `variante_id` y `cantidad` en la persistencia local.
- Mantener el estado reactivo en Pinia.
- Recuperar los artículos después de actualizar la página.
- Permitir agregar, actualizar y eliminar productos.
- No exigir autenticación para las operaciones de la bolsa.

No guardar credenciales, tokens ni datos de sesión en `localStorage`.

No utilizar precios guardados en `localStorage` como valores definitivos.

Recuperar la información comercial actualizada desde las fuentes existentes del catálogo o el mecanismo de consulta que se apruebe en la Parte 2.

### 11.3. Carrito autenticado

Para los usuarios autenticados:

- Laravel es la fuente de verdad.
- Obtener el carrito mediante Axios.
- Reemplazar el estado de Pinia con las respuestas completas de Laravel.
- No calcular subtotales ni totales en Vue.
- No guardar una copia persistente independiente del carrito autenticado en `localStorage`.

No mantener dos carritos autenticados simultáneos en fuentes diferentes.

### 11.4. Cada operación devuelve el carrito completo

Las operaciones del backend devuelven el carrito completo y actualizado.

Después de cada respuesta exitosa:

- Reemplazar el estado correspondiente en Pinia.
- No limitarse a modificar una propiedad local sin actualizar el resto de la información comercial.
- No duplicar cálculos en el frontend.
- Evitar estados desincronizados entre la bolsa, header y checkout.

### 11.5. Estados de carga y errores

Gestionar claramente:

- Cargando carrito.
- Agregando artículo.
- Actualizando cantidad.
- Eliminando artículo.
- Sincronizando carrito.
- Error de validación.
- Error de disponibilidad.
- Error de conectividad.
- Sesión no autenticada.

No utilizar datos simulados para aparentar que la integración funciona.

No limpiar el carrito de invitado ante un error de red.

No limpiar todo el estado del usuario ante cualquier respuesta HTTP 401 indiscriminadamente.

---

## 12. Flujo de autenticación y checkout

La experiencia de compra debe permitir que los visitantes preparen su bolsa sin registrarse.

### 12.1. Navegación como invitado

Un invitado puede:

- Navegar por el catálogo.
- Entrar a los detalles.
- Seleccionar variantes.
- Agregar productos.
- Consultar la bolsa.
- Modificar cantidades.
- Eliminar productos.
- Acceder al checkout.
- Consultar el resumen de su compra.

No redirigir al login al presionar «Agregar a la bolsa».

No proteger la vista del carrito ni el acceso al checkout exclusivamente por autenticación.

### 12.2. Solicitar autenticación al confirmar

Al intentar confirmar la compra:

- Comprobar si existe una sesión autenticada.
- Si es invitado, redirigir al login o registro.
- Utilizar el mecanismo de `redirect` existente para regresar al checkout.
- No perder los artículos ni las cantidades seleccionadas.
- No borrar el carrito local durante la redirección.

No exigir autenticación antes de que el usuario llegue al checkout.

### 12.3. Después del login o registro

Una vez autenticado:

1. Esperar a que termine la comprobación de sesión.
2. Detectar el carrito temporal del invitado.
3. Sincronizarlo con el carrito persistente mediante Laravel.
4. Recuperar la respuesta completa del carrito.
5. Actualizar Pinia.
6. Eliminar el carrito temporal únicamente tras una sincronización exitosa.
7. Volver a la ruta indicada por `redirect`.

No ejecutar dos veces la sincronización.

Si la sincronización falla, conservar los datos del invitado y mostrar el problema.

### 12.4. Inicio de la aplicación

Durante la comprobación inicial de sesión:

- No consultar el carrito autenticado hasta saber si existe una sesión.
- Si el usuario está autenticado, recuperar su carrito y sincronizar el carrito de invitado si existe.
- Si no está autenticado, cargar el carrito temporal.
- Evitar llamadas duplicadas al iniciar la aplicación.

Respetar el flujo de inicialización existente del store de autenticación y los guards de Vue Router.

### 12.5. Logout

Al cerrar sesión:

- Limpiar el carrito autenticado de la memoria de Pinia.
- No eliminar el carrito persistente de Laravel.
- No eliminar datos persistidos en la base de datos.
- No mostrar los productos de una cuenta anterior al siguiente usuario.
- Mantener separados los datos del carrito de invitado y los datos de cada cuenta.

Si una sesión expira o se confirma que el usuario ya no está autenticado, aplicar el mismo aislamiento de estado.

---

## 13. Reglas de servicios Axios

Aprovechar el servicio HTTP existente.

No crear nuevas instancias de Axios si el proyecto ya tiene una instancia configurada.

Respetar:

- `withCredentials`.
- `withXSRFToken`, según la configuración existente.
- Cookies de sesión.
- Cabeceras configuradas.
- Manejo de errores existente.
- Prefijo de API actual.

No introducir Bearer tokens ni JWT.

No guardar tokens de autenticación o identificadores de sesión en `localStorage` o `sessionStorage`.

Las solicitudes autenticadas deben utilizar el mecanismo de sesión de Sanctum.

Las operaciones públicas necesarias para consultar información comercial del carrito invitado deben mantenerse separadas de las operaciones que modifican el carrito persistente.

---

## 14. Manejo de errores y seguridad

La integración debe contemplar, como mínimo:

- Usuario no autenticado al utilizar una operación privada: HTTP 401.
- Producto o variante inexistente.
- Variante inactiva.
- Variante sin stock.
- Cantidad inválida.
- Cantidad superior al stock.
- Cantidad superior a 10 por línea.
- Artículo inexistente en el carrito.
- Artículo perteneciente a otra cuenta.
- Errores de validación: HTTP 422.
- Errores inesperados: HTTP 500.
- Conflictos de sincronización del carrito.
- Fallos de red durante la sincronización.

Verificar especialmente:

- Un usuario no puede consultar el carrito de otro.
- Un usuario no puede modificar artículos de otro carrito.
- No se puede alterar el precio desde Vue.
- No se puede alterar el propietario del carrito desde Vue.
- No se pueden agregar variantes inexistentes.
- No se pueden agregar variantes inactivas o sin stock.
- No se aceptan cantidades iguales o inferiores a cero.
- No se superan las restricciones de stock y el límite de 10 unidades.
- No se generan artículos duplicados accidentalmente.
- Las operaciones de sincronización mantienen la consistencia de la base de datos.
- Un error de sincronización no provoca la pérdida del carrito de invitado.
- No se mezclan datos entre cuentas diferentes.

Utilizar transacciones cuando una operación afecte varias escrituras.

Si se producen solicitudes simultáneas que puedan superar los límites de stock o crear líneas duplicadas, evaluar el uso de bloqueos y restricciones de base de datos.

No implementar soluciones complejas sin una necesidad real.

---

## 15. Pruebas y verificaciones

Antes de modificar código, ejecutar las pruebas existentes:

`php artisan test`

Registrar el resultado inicial y distinguir errores preexistentes de los errores introducidos durante esta etapa.

### 15.1. Backend

Probar:

1. Un usuario autenticado puede consultar su carrito.
2. Un usuario sin sesión no puede consultar el carrito persistente.
3. Se puede agregar una variante válida.
4. Se puede incrementar una variante existente sin duplicar la línea.
5. Enviar `precio` o `user_id` en el cuerpo no altera los valores del servidor.
6. Se rechazan variantes inexistentes.
7. Se rechazan variantes inactivas o sin stock al agregar.
8. Se rechazan cantidades inválidas.
9. Se rechazan cantidades mayores al stock.
10. Se rechazan cantidades mayores al límite de 10.
11. Se actualizan las cantidades correctamente.
12. Se elimina un artículo correctamente.
13. Se puede eliminar una variante no disponible.
14. Se puede vaciar el carrito.
15. Los precios y totales se calculan en Laravel.
16. Los artículos no disponibles no suman al total.
17. Un usuario no puede modificar el carrito de otro.
18. Un artículo de otro usuario devuelve 404 en PATCH y DELETE.
19. La consulta de un usuario sin carrito crea o recupera correctamente su carrito.
20. Las restricciones únicas impiden duplicados.

### 15.2. Sincronización

Probar:

1. La sincronización incorpora correctamente variantes del invitado.
2. Las variantes repetidas suman cantidades.
3. Se mantiene una sola línea por variante.
4. Se respetan stock y límite de 10 unidades.
5. Se rechazan variantes inválidas o no disponibles.
6. Si existe un conflicto, se conserva el carrito de invitado.
7. Un fallo no deja el carrito persistente en un estado parcialmente modificado.
8. Un reintento no suma dos veces los mismos artículos.
9. Se devuelve el carrito completo después de una sincronización exitosa.

### 15.3. Frontend

Probar:

1. Un invitado puede agregar productos sin iniciar sesión.
2. El carrito de invitado se conserva al actualizar la página.
3. El carrito de invitado se conserva al cerrar y volver a abrir el navegador.
4. Se pueden cambiar cantidades.
5. Se pueden eliminar artículos.
6. Se puede vaciar la bolsa.
7. El checkout muestra los artículos seleccionados.
8. Los precios y totales corresponden a información actualizada del backend.
9. Un invitado que intenta confirmar es redirigido al login.
10. El parámetro `redirect` permite regresar al checkout.
11. Después del login se carga el carrito de la cuenta y se sincronizan los artículos del invitado.
12. La sincronización se ejecuta una sola vez.
13. El almacenamiento local se limpia únicamente después de una sincronización exitosa.
14. Si la sincronización falla, los artículos del invitado se conservan.
15. El indicador de la bolsa refleja el estado correcto.
16. Al cerrar sesión no se muestran datos de la cuenta anterior.
17. Al iniciar sesión con otra cuenta se carga el carrito correspondiente.
18. Los favoritos siguen funcionando exactamente como antes.

### 15.4. Verificación de navegador

No considerar suficiente que las pruebas automatizadas pasen.

Verificar también:

- Cookies de Sanctum.
- Persistencia de sesión.
- Peticiones Axios.
- Respuestas reales de la API.
- Comportamiento del carrito al actualizar la página.
- Comportamiento de invitados.
- Redirección al login desde checkout.
- Conservación del carrito después del login.
- Sincronización con una cuenta que ya tiene artículos.
- Logout y cambio de cuenta.
- Ausencia de datos pertenecientes a otro usuario.

Después de implementar, ejecutar nuevamente:

`php artisan test`

Ejecutar también las verificaciones de compilación y pruebas del frontend que existan en el proyecto.

Si el frontend no dispone de un ejecutor de pruebas, informarlo y realizar verificaciones manuales. Instalar un ejecutor nuevo requiere una justificación técnica previa.

No declarar terminada la etapa si hay errores importantes sin identificar.

---

## 16. Forma de trabajo obligatoria

Dividir la implementación en partes pequeñas.

Seguir este orden:

### Parte 1: análisis

Revisar el backend, frontend, base de datos, catálogo, variantes, store y checkout.

Presentar hallazgos y propuesta de implementación.

No modificar código todavía.

### Parte 2: diseño de persistencia y contrato API

Definir, basándose en el proyecto existente:

- Tablas.
- Columnas.
- Modelos.
- Relaciones.
- Restricciones únicas.
- Contrato de endpoints.
- Estructura JSON.
- Validaciones.
- Estrategia de persistencia del invitado.
- Estrategia de consulta de precios y datos comerciales del invitado.
- Estrategia de sincronización.
- Manejo de conflictos.
- Integración con autenticación y checkout.

Explicar las modificaciones de base de datos necesarias antes de ejecutarlas.

**Al terminar la Parte 1 y la Parte 2, DETENERSE y esperar mi aprobación explícita.**

No comenzar a implementar migraciones, modelos, controladores ni stores sin esa aprobación.

### Parte 3: backend

Después de la aprobación:

1. Crear las migraciones necesarias.
2. Implementar modelos y relaciones.
3. Implementar validaciones.
4. Implementar controladores.
5. Implementar rutas.
6. Implementar API Resources.
7. Implementar sincronización.
8. Implementar pruebas.

Verificar cada operación antes de continuar.

### Parte 4: frontend

Implementar progresivamente:

1. Adaptar el store existente.
2. Persistir el carrito temporal del invitado.
3. Recuperar información comercial actualizada.
4. Conectar operaciones autenticadas mediante Axios.
5. Implementar sincronización.
6. Conectar la vista existente de la bolsa.
7. Conectar el resumen del checkout.
8. Implementar la redirección al login o registro al confirmar.
9. Recuperar el checkout después de la autenticación.
10. Verificar logout y cambio de cuenta.

No reemplazar implementaciones completas cuando basten cambios puntuales.

### Parte 5: pruebas integrales

Probar el funcionamiento entre Laravel y Vue, incluyendo:

- Invitados.
- Usuarios autenticados.
- Persistencia local.
- Persistencia en MySQL.
- Sincronización.
- Sesiones de Sanctum.
- Redirecciones.
- Seguridad entre cuentas.

Corregir los problemas encontrados sin realizar refactorizaciones ajenas al alcance.

### Parte 6: revisión final

Comprobar que:

- El catálogo sigue funcionando.
- Los detalles de productos siguen funcionando.
- El login y logout siguen funcionando.
- El perfil sigue funcionando.
- Los invitados pueden utilizar la bolsa.
- El carrito de invitado persiste.
- El checkout conserva los productos.
- La autenticación se exige al confirmar.
- La sincronización funciona correctamente.
- Los usuarios autenticados recuperan su carrito persistente.
- Los favoritos no se han alterado.
- No se han implementado pedidos ni pagos.
- No se han introducido regresiones.

---

## 17. Criterios para considerar terminada la etapa

La Etapa 3 estará completada únicamente cuando:

- Los invitados puedan agregar y gestionar productos.
- El carrito de invitado se conserve en el navegador.
- Los usuarios autenticados tengan un carrito persistente en Laravel.
- Cada usuario tenga acceso exclusivamente a su propio carrito.
- Las operaciones principales estén implementadas.
- Las variantes se validen correctamente.
- Los precios e importes provengan de información confiable del backend.
- Vue esté conectado mediante Axios.
- Pinia mantenga un estado coherente.
- La interfaz existente funcione con datos reales.
- El checkout permita revisar el carrito como invitado.
- Se solicite autenticación al intentar confirmar la compra.
- El carrito del invitado se sincronice después de iniciar sesión o registrarse.
- Los errores de sincronización no provoquen pérdida de productos.
- El logout no elimine el carrito persistente.
- Los cambios de cuenta no mezclen datos.
- Las pruebas relevantes estén ejecutadas.
- No existan errores importantes pendientes.

No declarar la etapa como completada si alguna de estas condiciones todavía no se cumple.

---

## 18. Informe final obligatorio

Al terminar, entregar un informe que indique:

1. Archivos revisados.
2. Archivos creados.
3. Archivos modificados.
4. Tablas y relaciones implementadas o reutilizadas.
5. Endpoints implementados.
6. Funcionamiento del carrito de invitados.
7. Funcionamiento del carrito autenticado.
8. Estrategia de sincronización.
9. Integración realizada en Vue.
10. Validaciones y medidas de seguridad.
11. Pruebas realizadas y resultados.
12. Problemas encontrados y soluciones.
13. Funcionalidades pendientes.
14. Confirmación de si la etapa está completamente verificada.

No implementar funcionalidades de etapas posteriores.

**La prioridad es completar correctamente el carrito de invitados y el carrito persistente con una implementación sencilla, segura, mantenible y coherente con la arquitectura existente.**