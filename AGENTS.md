# AGENTS.md

## 1. Arquitectura del proyecto

El proyecto utiliza una arquitectura separada:

- **Backend:** Laravel REST API.
- **Frontend:** Vue 3 + Vite.
- **Comunicación:** Axios.
- **Estado compartido:** Pinia.
- **Navegación:** Vue Router.
- **Autenticación:** Laravel Sanctum mediante cookies de sesión.

El frontend y el backend deben mantenerse independientes. La comunicación entre ambos se realiza mediante endpoints REST.

## 2. Principios generales de desarrollo

Todo el código nuevo o modificado debe seguir estos principios:

- Escribir código simple, legible y fácil de mantener.
- Priorizar la claridad antes que la sofisticación.
- Utilizar nombres descriptivos para variables, funciones, métodos y componentes.
- Evitar sobreingeniería y abstracciones innecesarias.
- No crear servicios, composables, helpers o componentes si no aportan una utilidad real.
- Evitar funciones demasiado extensas y responsabilidades mezcladas.
- Evitar anidaciones profundas y expresiones ternarias complejas.
- No duplicar lógica innecesariamente.
- Reutilizar el código existente cuando tenga sentido.
- No agregar dependencias sin una necesidad justificada.
- Mantener la estructura actual del proyecto.
- Utilizar Composition API y `<script setup>` en Vue.
- Aplicar correctamente `ref`, `reactive` y `computed`.
- Seguir las convenciones de Laravel, Eloquent, Form Requests y API Resources cuando corresponda.

**Importante:** no se busca escribir la menor cantidad de código posible, sino escribir código que sea fácil de entender, modificar y mantener.

## 3. Estado de las etapas

La primera etapa de integración del módulo de productos ya fue completada.

Actualmente, el proyecto se encuentra en la segunda etapa: **autenticación y perfil de usuario**.

No comenzar ninguna otra etapa hasta completar y verificar la actual.

## 4. Etapa actual: autenticación y perfil de usuario

El objetivo es implementar la autenticación y la gestión básica del perfil de usuario, conectando Laravel con las vistas existentes de Vue 3.

Esta implementación servirá como base para futuras funcionalidades que dependerán de un usuario autenticado.

### 4.1. Decisiones de arquitectura (definitivas)

**Mecanismo de autenticación**

- Utilizar exclusivamente Laravel Sanctum en modo SPA con autenticación mediante cookies de sesión.
- No utilizar autenticación mediante Bearer Tokens, JWT, `createToken()`, `plainTextToken` ni almacenar tokens de autenticación en `localStorage` o `sessionStorage`.
- No utilizar Fortify para implementar el flujo de autenticación de este proyecto.
- Implementar controladores propios para registro, inicio de sesión, cierre de sesión y gestión de la sesión.
- Utilizar los mecanismos nativos de autenticación y sesiones de Laravel junto con Sanctum.
- Proteger las rutas privadas utilizando `auth:sanctum`.
- No implementar dos sistemas de autenticación independientes.

**Dependencias existentes: Sanctum y Fortify**

Actualmente:

- Sanctum aparece declarado en `composer.json` y será el mecanismo de autenticación utilizado.
- Fortify aparece en `composer.lock`, pero su presencia no significa necesariamente que esté siendo utilizado activamente.

Antes de modificar las dependencias:

- Comprobar si Sanctum y Fortify están instalados.
- Revisar `composer.json` y `composer.lock`.
- Utilizar `composer show` y `composer why` cuando sea necesario para conocer las dependencias.
- Comprobar si Fortify es una dependencia directa o indirecta y si algún paquete necesita utilizarlo.
- Revisar si existen rutas, controladores o proveedores de Fortify activos.
- No utilizar las rutas ni controladores de Fortify para este flujo de autenticación.
- No desinstalar Fortify automáticamente.
- No modificar `composer.json` ni `composer.lock` para eliminar dependencias sin comprobar primero sus usos y dependencias.

Si se detecta alguna incompatibilidad o dependencia innecesaria, informar antes de realizar modificaciones.

### 4.2. Análisis previo del proyecto

Antes de modificar código:

- Revisar cómo está implementada actualmente la autenticación en Laravel.
- Identificar los controladores, modelos, rutas, middleware y validaciones existentes.
- Revisar la configuración actual de Sanctum.
- Comprobar si existe `$middleware->statefulApi()` en `bootstrap/app.php`.
- Revisar la configuración de sesiones y cookies.
- Examinar las rutas existentes para evitar duplicaciones.
- Revisar la configuración actual de Axios.
- Examinar los stores de Pinia y el sistema de Vue Router.
- Identificar las vistas y componentes existentes de login, registro y perfil.
- Revisar cómo se gestionan actualmente los errores y las respuestas de la API.
- Identificar el funcionamiento de `useDemoAccount` y las pantallas que todavía utilizan información simulada.

No asumir que la implementación actual está incompleta o incorrecta sin revisarla primero.

### 4.3. Contrato de API

Mantener el siguiente contrato de API:

| Método | Ruta                    | Éxito         | Errores  |
| ------ | ----------------------- | ------------- | -------- |
| GET    | `/sanctum/csrf-cookie`  | 204           | —        |
| POST   | `/api/v1/auth/register` | 201 + usuario | 422      |
| POST   | `/api/v1/auth/login`    | 200 + usuario | 422      |
| POST   | `/api/v1/auth/logout`   | 204           | 401      |
| GET    | `/api/v1/auth/me`       | 200 + usuario | 401      |
| PUT    | `/api/v1/perfil`        | 200 + usuario | 401, 422 |

**Reglas del contrato:**

- El usuario debe devolverse siempre mediante un API Resource, nunca directamente mediante el modelo Eloquent.
- No exponer contraseñas, tokens ni información interna innecesaria.
- No permitir que el cliente modifique `role` ni `is_active`.
- Los errores de autenticación deben utilizar respuestas claras y consistentes.
- Utilizar los códigos HTTP definidos en el contrato.
- Si existe alguna incompatibilidad técnica con las rutas o respuestas actuales, informar antes de modificar el contrato.
- No crear endpoints adicionales sin una necesidad justificada.

### 4.4. Backend: Laravel API

**Registro**

- Permitir registrar nuevos usuarios.
- Validar los datos recibidos mediante Form Requests cuando corresponda.
- Comprobar la unicidad del correo electrónico.
- No permitir asignar roles o estados privilegiados desde el formulario.
- Asignar los valores iniciales del usuario desde el backend.
- Evitar registros con información inválida.
- Mantener el comportamiento del registro coherente con la vista existente.

**Inicio de sesión**

- Permitir iniciar sesión con las credenciales correspondientes.
- Utilizar la autenticación de sesión de Laravel.
- Regenerar la sesión después de autenticar al usuario.
- Devolver los datos del usuario mediante un API Resource.
- Mostrar respuestas genéricas ante credenciales incorrectas, sin revelar si el correo existe.
- Aplicar límites de intentos de inicio de sesión.

**Usuario autenticado**

- Crear o completar el endpoint `/api/v1/auth/me`.
- Obtener los datos del usuario mediante el mecanismo de autenticación de Sanctum.
- Proteger el endpoint con `auth:sanctum`.
- Devolver únicamente los datos necesarios para el frontend.
- Responder con 401 cuando no exista una sesión autenticada.

**Cierre de sesión**

- Permitir cerrar la sesión del usuario autenticado.
- Invalidar correctamente la sesión.
- Regenerar el token CSRF después del cierre de sesión.
- Impedir que las rutas privadas sigan siendo accesibles con la sesión anterior.

**Perfil**

- Obtener la información del perfil del usuario autenticado.
- Permitir actualizar los datos personales contemplados en el modelo y la vista existentes.
- Validar correctamente la información antes de actualizarla.
- Comprobar la unicidad del correo cuando corresponda.
- Evitar que un usuario pueda modificar información perteneciente a otro usuario.
- No permitir actualizar roles, estados administrativos u otros campos protegidos.
- Devolver los datos actualizados mediante un API Resource.

### 4.5. Configuración de Sanctum, sesiones y cookies

Comprobar y configurar correctamente:

**Middleware**

- Verificar que `$middleware->statefulApi()` esté configurado en `bootstrap/app.php`.
- Comprobar que las solicitudes del frontend sean reconocidas como solicitudes stateful.

**Dominios**

- Configurar `SANCTUM_STATEFUL_DOMAINS` incluyendo el puerto del frontend de desarrollo, por ejemplo `localhost:5173`.
- Utilizar siempre `localhost` en desarrollo.
- No mezclar solicitudes entre `localhost` y `127.0.0.1`.
- En producción, configurar correctamente los subdominios que compartirán la sesión.

**Sesiones**

- Comprobar que `SESSION_DRIVER` esté configurado correctamente.
- Si se utiliza el controlador de base de datos, comprobar que exista la tabla `sessions` y que sus migraciones estén ejecutadas.
- Mantener `SameSite=Lax` cuando sea compatible con la arquitectura.
- Utilizar cookies `Secure` en producción mediante HTTPS.
- Configurar correctamente el dominio de las cookies para compartir la sesión entre los subdominios correspondientes.
- Mantener `HttpOnly` en la cookie de sesión.

**Cookies CSRF**

- La cookie de sesión debe ser HttpOnly.
- La cookie `XSRF-TOKEN` debe ser accesible por JavaScript para que Axios pueda leerla y enviar el encabezado CSRF correspondiente.
- No configurar ambas cookies con HttpOnly indiscriminadamente.

### 4.6. Proxy de Vite y Axios

Para el entorno de desarrollo, utilizar el proxy de Vite.

- Configurar el proxy para reenviar las solicitudes de `/api` y `/sanctum` hacia Laravel.
- Mantener el frontend y el backend independientes.
- Utilizar las rutas correspondientes sin duplicar prefijos.
- Evitar depender de CORS directo en desarrollo cuando el proxy permita resolver la comunicación.
- No hardcodear direcciones del backend en diferentes componentes.

Configuración de Axios:

- Utilizar `withCredentials: true`.
- Utilizar `withXSRFToken: true` cuando corresponda.
- Enviar el encabezado `Accept: application/json`.
- Solicitar la cookie CSRF mediante `/sanctum/csrf-cookie` antes de iniciar las operaciones que necesiten protección CSRF, como login y registro.
- Permitir que el navegador gestione automáticamente las cookies.
- No leer ni almacenar manualmente identificadores de sesión.

En producción, configurar la comunicación entre los subdominios correspondientes, incluyendo CORS con orígenes explícitos y `supports_credentials=true` cuando sea necesario.

Nunca utilizar `Access-Control-Allow-Origin: *` junto con credenciales.

### 4.7. Manejo de errores 401 y 419

**Error 401**

- Un 401 recibido en `GET /api/v1/auth/me` durante la comprobación inicial significa que no existe una sesión activa.
- No mostrarlo como un error al usuario.
- No provocar redirecciones innecesarias durante la inicialización.
- Un 401 en una solicitud que requiere autenticación debe limpiar el estado de autenticación y redirigir al login.
- No cerrar la sesión local por un 401 recibido en una solicitud pública.
- No aplicar esta lógica a las solicitudes de login, registro o comprobación inicial de `/auth/me`.

**Error 419**

- Ante un 419, solicitar nuevamente `/sanctum/csrf-cookie`.
- Después, reintentar la solicitud original una sola vez.
- Utilizar una marca para identificar las solicitudes que ya fueron reintentadas.
- Evitar ciclos infinitos de reintentos.
- Si vuelve a producirse un 419, tratarlo como un problema de sesión o CSRF y gestionarlo adecuadamente.

**Redirecciones**

- El parámetro `redirect` solo debe aceptar rutas internas de la aplicación.
- No permitir redirecciones hacia dominios externos.
- Si no existe una ruta de retorno válida, utilizar la página correspondiente por defecto.

### 4.8. Frontend: Vue 3

Conectar las vistas existentes con Laravel mediante Axios.

**Registro**

- Conectar el formulario existente con el endpoint de registro.
- Mostrar errores de validación.
- Gestionar correctamente el registro exitoso.
- Mantener el diseño y los componentes actuales.

**Inicio de sesión**

- Conectar el formulario de login con el endpoint correspondiente.
- Obtener previamente la cookie CSRF.
- Enviar las credenciales mediante Axios.
- No guardar tokens de autenticación en el navegador.
- Actualizar el estado de autenticación de Pinia después del inicio de sesión.
- Gestionar credenciales incorrectas y errores de conexión.

**Store de autenticación**

- Utilizar un store de Pinia para gestionar el usuario autenticado.
- Mantener en él únicamente el estado y la información necesarios.
- Obtener los datos reales del usuario desde Laravel.
- Utilizar el store como única fuente de verdad para la autenticación.
- No persistir tokens ni identificadores de sesión en `localStorage` o `sessionStorage`.
- No utilizar plugins de persistencia para almacenar credenciales o estado de autenticación.
- Mantener los datos del usuario en memoria mediante Pinia.

**Comprobación de sesión**

- Al iniciar la aplicación, comprobar la sesión consultando `/api/v1/auth/me`.
- Realizar esta comprobación una sola vez durante el arranque.
- Evitar solicitudes repetidas e innecesarias.
- Si el usuario no está autenticado, mantener el estado como no autenticado sin mostrar errores.
- Permitir que la sesión siga funcionando después de recargar una página.

**Cierre de sesión**

- Conectar la acción de cerrar sesión con Laravel.
- Limpiar el estado de autenticación en Pinia.
- Redirigir al usuario según el comportamiento actual del proyecto.

**Perfil**

- Conectar la vista existente con los datos reales del usuario.
- Permitir visualizar y actualizar los datos personales.
- Mostrar errores de validación.
- Mostrar confirmaciones después de una actualización exitosa.
- Mantener el diseño y los componentes existentes.

### 4.9. useDemoAccount y pantallas fuera de alcance

Actualmente existen funcionalidades que todavía utilizan datos simulados mediante `useDemoAccount`.

Durante esta etapa:

- Crear o adaptar el store real de autenticación conectado a Laravel.
- El store de Pinia será la única fuente de verdad para el usuario real y su estado de autenticación.
- Conservar `useDemoAccount` únicamente para los datos simulados de las pantallas que todavía están fuera del alcance de esta etapa.
- No utilizar `useDemoAccount` para determinar si un usuario está autenticado.
- No permitir que `useDemoAccount` controle las rutas privadas.
- No mantener dos fuentes diferentes para el estado de autenticación.
- No implementar todavía las funcionalidades simuladas que pertenecen a etapas futuras.

### 4.10. Vue Router

Revisar y completar la protección de rutas:

- Las páginas privadas deben requerir autenticación.
- Las páginas públicas deben seguir siendo accesibles sin iniciar sesión.
- El guard del router debe esperar la comprobación inicial de sesión antes de decidir si permite el acceso a una ruta privada.
- La comprobación debe realizarse una sola vez y reutilizar su resultado.
- Evitar redirecciones innecesarias o ciclos de navegación.
- Conservar la ruta de destino mediante `?redirect` cuando corresponda.
- Si una sesión expira, gestionar correctamente el estado y redirigir al login.
- La protección del frontend no reemplaza la protección de las rutas del backend.

### 4.11. Seguridad adicional

- Aplicar límites de intentos en login y registro.
- Utilizar mensajes genéricos para credenciales incorrectas.
- No aceptar `role` ni estado "activo" desde el cliente.
- No exponer datos sensibles en los API Resources.
- Validar todos los datos recibidos en el backend.
- Evitar asignaciones masivas de campos protegidos.
- Proteger todas las operaciones que necesiten un usuario autenticado.
- No confiar únicamente en las validaciones del frontend.

## 5. Límites de esta etapa

Trabajar exclusivamente en autenticación y perfil de usuario.

No implementar todavía:

- Recuperación de contraseña.
- Verificación de correo electrónico.
- Cambio de contraseña.
- Gestión de direcciones.
- Lista de favoritos.
- Historial de pedidos.
- Seguimiento de compras.
- Otras funcionalidades que dependan del usuario autenticado.

No modificar el módulo de productos que ya fue integrado, salvo que exista una dependencia técnica indispensable.

No modificar funcionalidades ajenas a esta etapa.

## 6. Forma de trabajo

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

Si existe alguna decisión técnica que no pueda resolverse revisando el código actual, explicar el problema antes de asumir una solución.

## 7. Verificación y pruebas

Antes de realizar modificaciones:

- Ejecutar `php artisan test`.
- Registrar los resultados como línea base.
- Identificar los errores preexistentes.
- No atribuir automáticamente al nuevo desarrollo los errores que ya existían.

Durante y después de la implementación:

- Comprobar el registro.
- Comprobar el inicio de sesión.
- Comprobar la obtención del usuario autenticado.
- Comprobar el cierre de sesión.
- Comprobar la actualización del perfil.
- Comprobar los accesos a rutas privadas y públicas.
- Comprobar las respuestas 401 y 419.
- Comprobar la persistencia de sesión después de recargar la página.
- Ejecutar `php artisan test` nuevamente.
- Ejecutar las verificaciones pertinentes del frontend.

**Pruebas de autenticación**

En los tests de feature que necesiten comprobar el comportamiento stateful, utilizar el encabezado:

`Origin: http://localhost:5173`

No asumir que las pruebas automatizadas demuestran por sí solas que CORS, cookies y CSRF funcionan correctamente en el navegador.

**Verificación en navegador**

Comprobar:

- Que la cookie de sesión esté configurada con HttpOnly.
- Que `XSRF-TOKEN` sea accesible para Axios.
- Que la sesión se mantenga al recargar una página privada.
- Que el cierre de sesión invalide la sesión.
- Que un usuario no autenticado no pueda acceder a endpoints privados.
- Que no se almacenen tokens de autenticación en `localStorage` ni `sessionStorage`.

## 8. Referencia visual

`SHOP.md` continúa siendo la referencia visual principal del frontend.

- Respetar sus estilos, colores, tipografía, espaciados y componentes.
- Mantener la coherencia visual de las vistas existentes.
- Conservar el diseño actual de login, registro y perfil.
- No modificar `SHOP.md`.
- No aplicar las reglas visuales a la arquitectura o lógica del backend.

## 9. Criterios para finalizar esta etapa

La etapa se considerará terminada cuando:

- El registro funcione correctamente desde Vue y Laravel.
- El inicio de sesión funcione mediante cookies de sesión de Sanctum.
- No se utilicen tokens de autenticación en localStorage ni sessionStorage.
- Se pueda obtener la información del usuario autenticado.
- El cierre de sesión invalide correctamente la sesión.
- El perfil muestre información real del usuario.
- Se puedan actualizar los datos personales permitidos.
- Las rutas privadas estén protegidas correctamente.
- La comprobación inicial de sesión funcione correctamente.
- Los errores de validación y autenticación se gestionen adecuadamente.
- CSRF, cookies y sesiones funcionen correctamente.
- Las funcionalidades existentes del catálogo y productos sigan funcionando.
- Las pruebas y verificaciones pertinentes hayan sido ejecutadas.

Al finalizar, presentar un resumen que indique:

1. Archivos revisados.
2. Archivos modificados.
3. Rutas y endpoints implementados.
4. Dependencias de autenticación encontradas y decisiones tomadas sobre ellas.
5. Problemas encontrados y soluciones implementadas.
6. Pruebas ejecutadas y sus resultados.
7. Tareas pendientes, si las hubiera.

No declarar la etapa terminada si existen funcionalidades importantes sin verificar.

## 10. Principio de desarrollo

El objetivo no es crear la implementación más compleja ni utilizar patrones innecesarios.

El objetivo es construir una aplicación bien organizada, con código claro, sencillo, legible y fácil de mantener.

**No comenzar ninguna otra etapa hasta que la autenticación y el perfil hayan sido completados y verificados.**
