# AGENTS.md — Etapa 4: Direcciones y favoritos

## 1. Contexto y arquitectura

Proyecto e-commerce con arquitectura separada:

- Backend: Laravel REST API.
- Frontend: Vue 3 + Vite.
- Comunicación: Axios.
- Estado global: Pinia.
- Navegación: Vue Router.
- Autenticación: Laravel Sanctum en modo SPA mediante sesiones y cookies.

Las interfaces de cuenta, direcciones y favoritos ya existen en Vue. Deben reutilizarse.

`SHOP.md` es la referencia visual principal. Respetarla y no modificarla.

## 2. Reglas generales de trabajo

El código debe ser simple, legible y fácil de mantener.

Reglas obligatorias:

- Trabajar progresivamente, sin modificaciones masivas.
- Analizar primero y modificar después.
- Respetar la arquitectura y estructura existente.
- Reutilizar componentes, servicios, composables y stores que ya funcionan.
- No reemplazar implementaciones completas cuando basten cambios puntuales.
- No inventar endpoints, campos, relaciones ni estructuras JSON.
- No utilizar datos simulados para ocultar errores de integración.
- No modificar migraciones o estructuras de base de datos sin necesidad real.
- No agregar dependencias sin justificación técnica.
- Explicar y justificar cualquier modificación fuera del alcance.
- Verificar cada parte antes de continuar.
- No realizar refactorizaciones ajenas a esta etapa.

Evitar abstracciones, servicios, composables, componentes y lógica innecesariamente complejos.

El objetivo es mantener código fácil de entender y mantener, no simplemente reducir la cantidad de líneas.

## 3. Estado del proyecto y alcance

### Etapas anteriores

**Etapa 1 — Catálogo:** integración de productos y categorías completada.

**Etapa 2 — Autenticación y perfil:** registro, login, logout, consulta del usuario autenticado, actualización del perfil y Sanctum SPA implementados.

**Etapa 3 — Carrito:** carrito temporal para invitados, carrito persistente en Laravel, sincronización después del login y conexión con checkout implementados.

Estas funcionalidades deben conservarse.

No reimplementar autenticación ni modificar el funcionamiento del carrito. Si alguna modificación compartida es indispensable, explicar primero el motivo y el impacto.

### Etapa actual — Direcciones y favoritos

Implementar:

**Direcciones**

- Consultar direcciones.
- Registrar direcciones.
- Editar direcciones.
- Eliminar direcciones.
- Establecer dirección predeterminada.
- Consultar cuál es la dirección predeterminada.

**Favoritos**

- Consultar favoritos.
- Agregar productos a favoritos.
- Quitar productos de favoritos.
- Mostrar el estado de favorito en tarjetas y detalles.
- Conservar favoritos de invitados temporalmente.
- Sincronizar favoritos de invitados después del login o registro.

Las operaciones persistentes deben utilizar Laravel y MySQL.

## 4. Fuera del alcance

No implementar:

- Creación ni historial de pedidos.
- Confirmación definitiva de compras.
- Procesamiento de pagos.
- Pasarelas de pago.
- Integraciones de envío.
- Seguimiento de pedidos.
- Boletas o facturas.
- Gestión de inventario.
- Selección de dirección dentro del proceso de pedidos.
- Costos de envío.

El checkout y el carrito deben conservarse.

En una etapa posterior, cuando se implementen los pedidos, cada pedido deberá guardar una **copia de los datos de la dirección utilizada en la compra**, para conservar el historial aunque el usuario modifique o elimine posteriormente su dirección.

No implementar todavía esa lógica.

## 5. Análisis obligatorio antes de modificar

Revisar el backend y frontend relacionados con direcciones y favoritos.

### Backend Laravel

Inspeccionar:

- Modelo `User`.
- Modelos de productos y relaciones.
- Rutas API.
- Controladores.
- Form Requests.
- API Resources.
- Migraciones.
- Estructura de la base de datos.
- Middleware `auth:sanctum`.
- Configuración de Sanctum.
- Campos reales de direcciones y productos.

Comprobar si ya existen tablas, modelos, relaciones o endpoints equivalentes a direcciones y favoritos.

### Frontend Vue

Inspeccionar:

- `AccountLayout`.
- `AccountAddressForm`.
- Vista de direcciones.
- Vista de favoritos.
- Tarjetas de productos.
- Detalles de productos.
- `useShoppingBag`, si existe.
- Stores de Pinia.
- Servicios Axios.
- Composables.
- Store de autenticación.
- Inicialización de sesión.
- Uso actual de `localStorage`.
- Estados de carga, errores y mensajes.

No asumir que una funcionalidad no existe sin revisar su implementación.

### Diagnóstico

Antes de modificar archivos, presentar:

1. Funcionalidades existentes.
2. Archivos que pueden reutilizarse.
3. Tablas, modelos y relaciones existentes.
4. Campos reales de los formularios.
5. Funcionamiento actual de favoritos.
6. Integración con el catálogo.
7. Cambios necesarios en Laravel.
8. Cambios necesarios en Vue.
9. Migraciones necesarias.
10. Riesgos e incompatibilidades.

Cada afirmación importante del diagnóstico debe indicar el archivo y, cuando sea posible, la línea donde se comprobó. No inventar ubicaciones ni referencias.

## 6. Direcciones: reglas de persistencia y negocio

Mantener la nomenclatura española del proyecto.

Si no existe una implementación equivalente, utilizar como referencia:

- Tabla: `direcciones`.
- Modelo: `Direccion`.
- Relación: un usuario tiene muchas direcciones.

Comprobar primero las convenciones existentes antes de crear estructuras.

### 6.1. Campos y validaciones

Inspeccionar `AccountAddressForm` y determinar los campos reales que utiliza.

No inventar campos ni modificar el formulario sin necesidad.

Considerar las validaciones correspondientes a los campos existentes:

- Campos obligatorios.
- Longitudes máximas.
- Formatos de teléfono.
- Departamento, provincia y distrito.
- Dirección y referencia.
- Alias, si existe.

**Teléfono:** si el campo corresponde a un celular peruano, validar 9 dígitos comenzando por 9, siempre que sea compatible con los datos y el formato que actualmente maneja el proyecto. No imponer esta regla a otros tipos de contacto sin justificación.

**Ubigeo:** reutilizar los campos de texto o el catálogo local que ya tenga el proyecto. No crear tablas de ubigeo ni integrar servicios externos sin necesidad y aprobación.

No aceptar `user_id` como dato confiable enviado por Vue.

### 6.2. Propiedad y seguridad

- Cada dirección pertenece a un usuario.
- Obtener el usuario mediante la sesión autenticada.
- Proteger las operaciones con `auth:sanctum`.
- Cada usuario únicamente puede consultar y modificar sus propias direcciones.
- Buscar direcciones a través de la relación del usuario autenticado.
- Una dirección ajena o inexistente debe responder `404`, no `403`.

### 6.3. Dirección predeterminada

Aplicar estas reglas:

1. La primera dirección creada por un usuario se establece automáticamente como predeterminada.
2. Cada usuario puede tener como máximo una dirección predeterminada.
3. Al establecer otra dirección como predeterminada, la anterior deja de serlo.
4. Si se elimina la dirección predeterminada y quedan otras, la más recientemente creada pasa a ser predeterminada.
5. Si no quedan direcciones, no existe una dirección predeterminada.

La actualización debe mantener la consistencia mediante transacciones cuando corresponda.

No afectar las direcciones de otros usuarios.

### 6.4. Límite de direcciones

Se permite un máximo de 10 direcciones por usuario.

Validar el límite en Laravel, no solamente en Vue.

No permitir que solicitudes simultáneas provoquen que se supere el límite sin control.

### 6.5. Eliminación

Utilizar el mecanismo de eliminación que siga las convenciones del proyecto.

No introducir borrado lógico sin una necesidad real. Los futuros pedidos conservarán una copia de los datos de la dirección utilizada.

## 7. Favoritos: persistencia y reglas de negocio

Los favoritos representan productos, no variantes.

Si no existe una implementación equivalente, utilizar como referencia:

- Tabla: `favoritos`.
- Modelo: `Favorito`.
- Relación entre usuario y producto.
- Índice único sobre `(user_id, producto_id)`.

No guardar copias completas de los productos. Obtener sus datos mediante las relaciones existentes del catálogo.

### 7.1. Evitar duplicados e idempotencia

Agregar un producto que ya es favorito no debe generar duplicados ni errores.

Quitar un producto que no está en favoritos tampoco debe producir un error.

Utilizar operaciones separadas:

- POST para agregar.
- DELETE para quitar.

Ambas operaciones deben ser idempotentes.

No utilizar un único endpoint tipo toggle que alterne el estado según la situación actual.

La restricción única en la base de datos debe respaldar la prevención de duplicados.

### 7.2. Productos inactivos o sin stock

- No eliminar registros de favoritos por cambios de precio o stock.
- Si un producto sigue visible en el catálogo, debe seguir apareciendo en favoritos.
- Si tiene stock cero, mostrar su disponibilidad actual según las reglas de la tienda.
- Si el catálogo oculta un producto inactivo, no mostrarlo en la lista visible, pero conservar su registro de favorito.
- No eliminar favoritos automáticamente por desactivación o falta de stock.

Los favoritos no reservan inventario ni modifican existencias.

### 7.3. Favoritos de invitados

Los invitados pueden gestionar favoritos sin registrarse.

Para invitados:

- Guardar temporalmente los IDs de productos en `localStorage`.
- No crear registros en MySQL.
- No guardar precios ni copias comerciales como fuente de verdad.

Establecer un máximo de 100 favoritos por invitado.

### 7.4. Favoritos autenticados

Para usuarios autenticados:

- Laravel es la fuente de verdad.
- Recuperar los favoritos desde la API.
- Mantener sus IDs en Pinia.
- No guardar favoritos autenticados en `localStorage`.
- No mezclar los favoritos de diferentes cuentas.

Cargar una sola vez la lista de IDs favoritos en Pinia. Las tarjetas y los detalles de productos deben consultar el estado local del store, sin realizar una petición HTTP por cada tarjeta.

### 7.5. Interfaz optimista

En las acciones de agregar y quitar favoritos:

- Actualizar inmediatamente el estado visual.
- Evitar solicitudes simultáneas o doble clic.
- Si la petición falla, revertir el cambio visual.
- Mostrar un error apropiado.
- Mantener sincronizado el estado de Pinia con la respuesta del servidor.

No utilizar datos simulados para ocultar errores.

## 8. Sincronización de favoritos de invitados

Después del login o registro, sincronizar los favoritos locales con los persistentes del usuario.

### Reglas

1. Esperar a que termine la comprobación de sesión.
2. Comprobar si existen favoritos locales.
3. Enviar únicamente los IDs de productos.
4. Validar los IDs en Laravel.
5. Incorporar los productos válidos sin duplicar los existentes.
6. Recuperar la lista definitiva desde Laravel.
7. Actualizar Pinia.
8. Limpiar el almacenamiento temporal solamente después de recibir una respuesta exitosa.

La sincronización debe conservar todos los favoritos persistentes que el usuario ya tenía.

### Payload

- Recibir un array de IDs enteros.
- Exigir IDs únicos.
- Establecer un máximo de 100 elementos.
- Rechazar formatos inválidos.

Para IDs de productos inexistentes, descartar esos IDs, conservar los válidos y devolver explícitamente los IDs descartados junto con la lista final.

No descartar productos existentes solamente porque estén inactivos o sin stock.

### Concurrencia y reintentos

Utilizar el índice único `(user_id, producto_id)` y una operación segura ante concurrencia, como `insertOrIgnore`, `upsert` o una alternativa compatible con la base de datos y el proyecto.

La sincronización debe ser idempotente.

Si falla la petición, conservar los favoritos locales. No limpiar el almacenamiento del invitado ante errores de red o del servidor.

## 9. API REST

Las operaciones privadas deben protegerse mediante `auth:sanctum`.

Revisar las convenciones del proyecto antes de definir rutas, nombres o estructuras JSON.

### Direcciones

Contemplar las operaciones de:

- Consultar direcciones.
- Registrar dirección.
- Consultar dirección propia, si se necesita.
- Actualizar dirección.
- Eliminar dirección.
- Establecer dirección predeterminada.

### Favoritos

Contemplar:

- Consultar favoritos.
- Agregar producto.
- Quitar producto.
- Sincronizar favoritos de invitados.

La propuesta debe documentar:

- Método HTTP.
- Ruta.
- Propósito.
- Datos recibidos.
- Respuesta exitosa.
- Errores posibles.
- Código HTTP.

Utilizar Form Requests y API Resources cuando aporten claridad y sigan las convenciones existentes.

No devolver modelos Eloquent sin controlar los campos expuestos.

La sincronización debe devolver la lista completa y actualizada, además de los IDs descartados cuando corresponda.

## 10. Integración Vue

### Direcciones

Conectar las vistas y formularios existentes:

- Carga de direcciones.
- Registro.
- Edición.
- Eliminación.
- Cambio de dirección predeterminada.
- Estados de carga.
- Manejo de errores.

Mantener el estado coherente en Pinia si existe o si realmente se necesita.

No duplicar información en varios stores sin una razón funcional.

### Favoritos

Reutilizar el estado y las implementaciones existentes.

Conectar:

- Vista de favoritos.
- Tarjetas de productos.
- Detalles de productos.
- Botones para agregar y quitar.
- Indicadores visuales.

No crear un segundo sistema de favoritos.

Si `useShoppingBag` administra también favoritos:

- Modificar únicamente la parte necesaria.
- No reemplazar el composable completo.
- No alterar el carrito.
- No eliminar ni modificar funcionalidades existentes sin justificación.

### Inicialización y autenticación

Después de comprobar la sesión:

- Si hay usuario autenticado, cargar sus favoritos.
- Sincronizar los favoritos locales si existen.
- Cargar las direcciones cuando se abra la sección correspondiente.
- Evitar llamadas duplicadas.

Al cerrar sesión:

- Limpiar direcciones y favoritos autenticados de la memoria de Pinia.
- No borrar registros persistentes en Laravel.
- No conservar favoritos autenticados en `localStorage`.
- No mostrar datos de la cuenta anterior.
- Mantener únicamente los datos temporales propios del invitado.

Aprovechar la instancia Axios existente y su configuración de Sanctum. No introducir JWT ni Bearer tokens.

## 11. Pruebas y protección de datos

Antes de ejecutar pruebas:

1. Revisar `phpunit.xml` y `.env.testing`.
2. Comprobar qué base de datos utiliza el entorno de pruebas.
3. Confirmar que las pruebas no apuntan accidentalmente a la base de datos de desarrollo.
4. Si no existe una base aislada, informar antes de ejecutar pruebas que puedan modificar datos.

**No ejecutar sin autorización expresa:**

- `migrate:fresh`
- `migrate:rollback`
- `db:wipe`
- Otros comandos que puedan borrar o revertir datos del entorno de desarrollo.

Antes de implementar, ejecutar las pruebas disponibles si se ha confirmado que utilizan un entorno seguro. Registrar los resultados iniciales.

### Direcciones

Probar:

- Consultar, registrar, editar y eliminar.
- Validaciones de campos.
- Límite de 10 direcciones.
- Primera dirección predeterminada.
- Cambio de dirección predeterminada.
- Eliminación de la predeterminada.
- Usuario no autenticado.
- Acceso a direcciones de otro usuario.
- Aislamiento entre cuentas.

### Favoritos

Probar:

- Consultar favoritos.
- Agregar y quitar productos.
- Agregar dos veces el mismo producto.
- Quitar un producto inexistente.
- IDs inválidos.
- Sincronización con favoritos previos.
- IDs inexistentes descartados.
- Payload superior a 100 IDs.
- Reintentos y solicitudes concurrentes.
- Productos sin stock o inactivos.
- Aislamiento entre usuarios.

### Frontend

Probar:

- Favoritos de invitado.
- Persistencia local.
- Carga única de IDs en Pinia.
- Ausencia de peticiones por tarjeta.
- Sincronización después del login.
- Conservación de favoritos ante fallos.
- Comportamiento optimista y reversión de errores.
- Logout y cambio de cuenta.
- Formularios de direcciones.
- Conservación del carrito y favoritos existentes.

No declarar realizadas verificaciones de navegador que no se hayan ejecutado. Si no se dispone de acceso al navegador, entregar pasos concretos para la verificación manual y marcarlos como pendientes.

Ejecutar nuevamente las pruebas después de implementar y registrar los resultados.

## 12. Git y control de cambios

Antes de trabajar:

- Revisar la rama actual.
- Revisar `git status`.
- Identificar cambios sin confirmar.
- No sobrescribir ni descartar cambios existentes.

Utilizar una rama específica para esta etapa, por ejemplo:

`feature/etapa-4-direcciones-favoritos`

Si hay cambios sin confirmar o conflictos que puedan verse afectados al cambiar de rama, detenerse e informar. No ejecutar `reset`, `stash`, `checkout` ni otros comandos que puedan alterar el trabajo existente sin aprobación.

Después de completar cada parte aprobada y verificada, preparar un commit local que permita identificar y revertir los cambios de esa parte.

No hacer push ni publicar cambios sin autorización.

## 13. Forma de trabajo y puntos de aprobación

### Parte 1 — Análisis

Inspeccionar backend, frontend, formularios, base de datos y componentes existentes.

Presentar hallazgos con referencias a archivos y líneas.

No modificar archivos.

### Parte 2 — Diseño

Presentar:

- Tablas y columnas.
- Modelos y relaciones.
- Índices y restricciones.
- Reglas de dirección predeterminada.
- Límite de direcciones.
- Contrato API.
- Validaciones.
- Persistencia de favoritos de invitados.
- Sincronización.
- Integración con Vue.
- Plan de pruebas.
- Archivos que se crearán o modificarán.

Explicar cualquier incompatibilidad con las decisiones establecidas.

**Al terminar las Partes 1 y 2, DETENERSE Y ESPERAR MI APROBACIÓN EXPLÍCITA.**

### Parte 3 — Backend

Después de recibir aprobación:

1. Migraciones.
2. Modelos y relaciones.
3. Form Requests y validaciones.
4. Controladores.
5. Rutas.
6. API Resources.
7. Sincronización de favoritos.
8. Pruebas.

Verificar todo el backend.

**Al terminar la Parte 3, ejecutar las pruebas disponibles y detenerse nuevamente para presentar los resultados y esperar mi aprobación antes de comenzar Vue.**

### Parte 4 — Frontend

Después de recibir aprobación:

1. Servicios Axios.
2. Estado de favoritos.
3. Integración con tarjetas y detalles.
4. Vista de favoritos.
5. Direcciones.
6. Formularios.
7. Sincronización.
8. Integración con autenticación.
9. Limpieza segura del estado al cerrar sesión.

Verificar cada funcionalidad progresivamente.

### Parte 5 — Pruebas integrales

Probar la comunicación entre Laravel y Vue, la persistencia, la seguridad y la sincronización.

### Parte 6 — Revisión final

Comprobar que:

- Catálogo funciona.
- Autenticación funciona.
- Perfil funciona.
- Carrito funciona sin regresiones.
- Direcciones funcionan con datos reales.
- Favoritos funcionan con datos reales.
- Invitados conservan sus favoritos.
- La sincronización funciona.
- No se mezclan datos entre cuentas.
- No se implementaron funcionalidades fuera del alcance.

## 14. Criterios de finalización e informe

La etapa solamente se considera completada cuando:

- Las direcciones se persisten correctamente.
- Cada usuario administra únicamente sus direcciones.
- Se respeta la regla de dirección predeterminada.
- Se aplica el límite de 10 direcciones.
- Los favoritos se persisten correctamente.
- Los invitados conservan favoritos temporalmente.
- La sincronización evita duplicados y no pierde datos.
- Pinia mantiene un estado coherente.
- El logout no mezcla información entre cuentas.
- El carrito y el catálogo siguen funcionando.
- Las pruebas relevantes están ejecutadas.
- Las verificaciones no realizadas están identificadas como pendientes.

Al terminar, entregar un informe con:

1. Archivos revisados.
2. Archivos creados y modificados.
3. Tablas y relaciones implementadas.
4. Endpoints implementados.
5. Funcionamiento de direcciones.
6. Funcionamiento de favoritos.
7. Persistencia y sincronización.
8. Validaciones y seguridad.
9. Pruebas y resultados.
10. Verificaciones manuales pendientes.
11. Problemas encontrados y soluciones.
12. Confirmación del estado real de finalización.

**Prioridad: implementar direcciones y favoritos de forma sencilla, segura y mantenible, preservando todas las funcionalidades completadas en las etapas anteriores.**
