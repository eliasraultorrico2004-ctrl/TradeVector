# Arquitectura de TradeVector

## Base implementada

Monolito Laravel 13 con Blade y Livewire 4. Fortify proporciona los flujos de autenticación; las acciones, vistas y reglas de acceso son propias. Vite y Tailwind compilan los recursos. SQLite permite comenzar localmente; PostgreSQL está preparado como integración pendiente de ejecutar. La [decisión arquitectónica](decisiones/0001-base-laravel-y-autenticacion.md) explica alternativas y consecuencias.

| Ubicación | Responsabilidad implementada |
| --- | --- |
| `app/Actions/Fortify` | Crear cuentas sin privilegios y recuperar contraseñas revocando sesiones persistidas. |
| `app/Enums` | Estados de cuenta, tipos de vendedor, roles y permisos. |
| `app/Models` | Usuarios, perfiles propios, roles y eventos de auditoría. |
| `app/Policies` | Propiedad y autorización del perfil de vendedor. |
| `app/Http` | Creación de perfiles, validación, normalización de correo, estado de cuenta, segundo factor y respuestas de acceso. |
| `app/Livewire` | Edición del perfil con nueva autorización y validación en cada guardado. |
| `app/Providers` | Fortify y gates explícitos, sin bypass global de administración. |
| `app/Console/Commands` | Asignación y revocación de roles con transacción y auditoría. |
| `resources/views`, `lang` | Interfaz y mensajes en español, formularios y estados de seguridad. |
| `database` | Seis migraciones, factories ficticias y seeder de definiciones de roles. |
| `tests/Feature` | Autenticación, autorización e infraestructura bajo entorno de pruebas. |

## Modelo persistido actual

`users` conserva nombre, correo único, contraseña mediante hash, verificación, estado y datos cifrados del segundo factor. `seller_profiles` tiene una relación uno a uno con usuario, tipo declarado, nombre público y presentación. La unicidad de `user_id` impide perfiles duplicados; el propietario se obtiene de la sesión.

`roles` y `user_roles` representan únicamente moderación y administración. Los permisos se resuelven mediante un mapa central de enumeraciones; no se acepta asignación pública de roles. `audit_events` registra cambios efectivos de asignación con recurso, acción, actor cuando existe y momento. El comando no atribuye una identidad humana que no conoce.

Sesiones, caché y trabajos tienen tablas para infraestructura persistida sin Redis. Las claves foráneas de perfiles y roles restringen borrados implícitos; no hay un procedimiento de eliminación o anonimización de cuentas. El [modelo completo de fase 2](fase-2/modelo-datos.md) es diseño futuro: anuncios, revisiones, imágenes, conversaciones y reportes todavía no tienen tablas.

## Flujos principales

El registro normaliza el correo y valida contraseña y confirmación. Crea una cuenta activa sin roles. La verificación usa URL firmada de Fortify. El usuario necesita correo verificado y estado activo para gestionar su perfil. Una lectura o edición ajena responde como recurso no encontrado; los administradores tampoco reciben acceso general a perfiles privados.

El acceso comprueba estado activo y contraseña, con límites por correo/IP y por IP. El middleware vuelve a comprobar el estado en peticiones posteriores. La recuperación válida actualiza contraseña, cambia el token de recordar sesión y elimina sesiones del usuario si se utiliza el driver de base de datos.

El área interna exige correo verificado, rol, segundo factor confirmado y evidencia de un desafío completado en la sesión actual. Configurar el segundo factor requiere confirmación reciente de contraseña. Cambiar el secreto invalida la evidencia anterior; una cuenta suspendida durante el desafío no puede completar el acceso. Los códigos de recuperación utilizan el consumo estándar de Fortify.

La creación de perfil usa la relación del usuario autenticado y es idempotente. El editor Livewire bloquea el identificador del componente y vuelve a resolver y autorizar el recurso antes de guardar. Los controles del navegador no conceden permisos.

## Infraestructura y límites

Sesiones cifradas, caché y colas usan base de datos por defecto. El almacenamiento predeterminado es privado. El correo local se escribe en log, sin entrega SMTP; no hay archivos de anuncios, notificaciones comerciales ni integraciones de pagos. Se añaden cabeceras contra interpretación de contenido y embebido, y respuestas privadas sin caché en los flujos de cuenta.

La interfaz pública presenta el producto y sus tres categorías, sin simular anuncios persistidos. El panel interno muestra permisos disponibles, sin acciones comerciales todavía. El prototipo permanece independiente de sesiones y datos de Laravel.

Los dominios posteriores serán Catálogo, Anuncios, Conversaciones y Moderación, conforme a [permisos previstos](fase-2/permisos.md), [experiencia](fase-2/experiencia-usuario.md) y [reglas confirmadas](fase-1/reglas-publicacion.md). Su implementación deberá autorizar cada recurso y resolver los pendientes de privacidad antes de introducir evidencias o borrado. Ver [reglas implementadas](reglas-de-negocio.md), [desarrollo](desarrollo.md) y [operación](operacion.md) para los contratos actuales.
