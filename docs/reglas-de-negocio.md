# Reglas de negocio implementadas

Estado: reglas comprobadas de la fase 3. Para catálogo y publicación, las [reglas RP-01 a RP-14](fase-1/reglas-publicacion.md) siguen confirmadas como especificación, pero no están implementadas todavía en el backend.

## Cuentas

- El registro acepta nombre, email y contraseña; ignora roles, verificación, propietario o estado aportados por el cliente.
- El correo se normaliza a minúsculas y sin espacios externos en los flujos de autenticación; debe ser único.
- Una contraseña nueva o restablecida exige al menos 12 caracteres y confirmación. Laravel aplica su hash; no se conserva texto plano.
- Las áreas de cuenta requieren correo verificado. Los enlaces de verificación son firmados y pertenecen a la cuenta autenticada.
- Una cuenta suspendida o con cierre solicitado no opera. Una sesión existente se invalida cuando vuelve a realizar una petición web.
- La recuperación utiliza el broker de Laravel, rota `remember_token` y elimina sesiones persistidas del usuario cuando se utiliza el controlador `database` configurado por el proyecto.
- El acceso tiene límites por combinación de email e IP y por IP; el segundo factor tiene un límite por desafío e IP. La recuperación y verificación conservan además sus límites estándar.

## Perfil de vendedor

- Una cuenta activa y verificada puede crear un único perfil. Sigue pudiendo actuar como interesada en productos.
- Tipo permitido: particular o empresa. Se guardan nombre visible y presentación; no se recogen documentos ni domicilios en esta fase.
- El propietario se obtiene de la sesión, nunca del formulario. Un segundo envío de alta devuelve el perfil existente sin reemplazarlo.
- La lectura de edición y el guardado exigen ser propietario. El rol de administrador no concede acceso a editar perfiles ajenos.
- La cuenta o el tipo declarado no se presentan como certificación de identidad comercial.

## Funciones internas y segundo factor

- Moderación dispone de `listings.review` y `reports.review`. Administración reúne los seis permisos de la matriz, pero no adquiere acceso general a mensajes ni perfiles privados.
- Los gates están implementados; las herramientas comerciales asociadas a varios permisos se construirán en fases posteriores. Mostrarlos en el área interna no significa que dichas herramientas ya existan.
- Asignar un rol requiere una operación de consola explícita sobre una cuenta existente. El seeder solo crea las definiciones de roles, sin asignarlas.
- Cada cambio efectivo de rol deja auditoría mínima; repetir una asignación sin cambios no duplica el evento.
- El área interna exige cuenta activa, correo verificado, rol interno, factor confirmado y desafío superado en esa sesión. Configurar 2FA durante una sesión anterior no sustituye un nuevo acceso con el factor.
- Activar, confirmar, desactivar o regenerar los datos de segundo factor exige confirmación reciente de contraseña. Los códigos de recuperación los gestiona Fortify y el utilizado se sustituye.

## Límites actuales

No hay pagos, pedidos, inventario transaccional, anuncios persistidos, conversaciones de producción ni revisión de evidencias de mensajes. Las reglas de conservación y eliminación siguen pendientes; no se ha creado una acción de borrado definitivo de cuentas.
