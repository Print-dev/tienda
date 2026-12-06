## Etapa actual: integración del módulo de productos

Actualmente, el proyecto se encuentra en la primera etapa de integración entre Laravel API y Vue 3.

**El objetivo es completar el listado de productos y sus filtros en la API, dejando preparada su integración con el frontend.**

### Alcance de esta etapa

1. **Laravel API**
   - Revisar y corregir el `ProductResource`.
   - Completar los filtros del listado de productos.
   - Verificar que las relaciones necesarias se carguen correctamente.
   - Evitar consultas N+1 y datos innecesarios.
   - Comprobar que los filtros funcionen individualmente y combinados.
   - Mantener una respuesta JSON clara y consistente.

2. **Vue 3**
   - Revisar cómo está construido actualmente el catálogo.
   - Preparar la integración con el endpoint de productos mediante Axios.
   - Utilizar Pinia cuando sea necesario compartir el estado.
   - Conectar los filtros existentes del frontend con los filtros de la API.
   - Mantener el diseño y las funcionalidades visuales actuales.
   - Gestionar estados de carga, errores y resultados vacíos.

### Reglas de trabajo

- Trabajar exclusivamente en el módulo de productos durante esta etapa.
- No implementar autenticación ni gestión de usuarios todavía.
- No implementar direcciones, favoritos, pedidos ni otras funcionalidades.
- No modificar módulos que no sean necesarios para completar esta etapa.
- Antes de modificar código, revisar cómo está implementado actualmente.
- No inventar endpoints, parámetros ni estructuras JSON.
- No utilizar datos simulados para ocultar errores de integración.
- Evitar refactorizaciones generales y cambios innecesarios.
- Mantener el código simple, claro y fácil de mantener.
- Realizar cambios pequeños y comprobar su funcionamiento antes de continuar.

### Criterio para finalizar esta etapa

La etapa se considerará terminada cuando:

- El endpoint de productos devuelva la información correctamente.
- Los filtros funcionen individualmente y combinados.
- Vue consuma los productos desde Laravel mediante Axios.
- Los filtros del catálogo funcionen con los datos reales de la API.
- Se gestionen correctamente la carga, los errores y los resultados vacíos.
- No se hayan afectado las funcionalidades existentes del frontend.

**No comenzar ninguna otra etapa hasta que esta haya sido completada y verificada.**

### Referencia visual

`SHOP.md` continúa siendo la referencia visual principal del proyecto. No modificar este archivo. Mantener su línea visual cuando se realicen cambios en el frontend.