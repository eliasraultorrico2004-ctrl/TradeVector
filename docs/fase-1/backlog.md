# Fase 1: backlog priorizado del MVP

Estado: propuesta de trabajo. Las historias describen comportamiento futuro. P0 es esencial para el piloto; P1 es una mejora posterior al núcleo y no se considerará comprometida sin revisar capacidad.

Decisiones confirmadas que delimitan las historias: categorías Tecnología, Ropa y Artículos para el hogar y cobertura en toda Bolivia. Las subcategorías y la lista de productos excluidos o restringidos siguen pendientes.

## Historias esenciales

| ID | Prioridad | Historia | Criterios de aceptación | Dependencias |
| --- | --- | --- | --- | --- |
| HU-01 | P0 | Como usuario, quiero registrarme y acceder a mi cuenta. | Puedo verificar correo, recuperar contraseña y cerrar sesión; publicar o escribir exige verificación. | Base Laravel |
| HU-02 | P0 | Como vendedor, quiero identificarme como particular o empresa. | Puedo gestionar mi perfil; el público solo ve campos autorizados; no aparecen verificaciones no realizadas. | HU-01 |
| HU-03 | P0 | Como vendedor, quiero preparar un anuncio. | Puedo guardar y editar un borrador de Tecnología, Ropa o Artículos para el hogar con ubicación dentro de Bolivia, precio en BOB e imágenes válidas; no se restringe la publicación a ciudades piloto; no puedo editar anuncios ajenos. | HU-02; catálogos de categorías y ubicaciones; reglas de productos excluidos |
| HU-04 | P0 | Como moderador, quiero revisar publicaciones. | Puedo aprobar o rechazar con motivo; solo los anuncios publicados son públicos; las decisiones quedan registradas. | HU-03 |
| HU-05 | P0 | Como visitante, quiero encontrar productos. | Puedo buscar en las tres categorías iniciales, consultar anuncios de toda Bolivia y filtrar por categoría, ubicación y precio, con paginación; los anuncios no públicos no aparecen; existe un estado sin resultados. | HU-04 |
| HU-06 | P0 | Como visitante, quiero consultar un anuncio. | Veo precio, imágenes, descripción, ubicación pública y perfil del vendedor; no se exponen datos privados. | HU-04 |
| HU-07 | P0 | Como interesado, quiero contactar desde un anuncio. | Con una cuenta verificada inicio o recupero una conversación con el vendedor; no puedo escribirme ni contactar desde un anuncio no publicado. | HU-01; HU-06 |
| HU-08 | P0 | Como participante, quiero intercambiar mensajes privados. | Los mensajes de texto persisten y se muestran en orden estable; un tercero no puede leerlos ni enviar en la conversación; los fallos se comunican sin indicar un envío inexistente. | HU-07 |
| HU-09 | P0 | Como usuario, quiero localizar mis conversaciones. | Mi bandeja muestra únicamente mis conversaciones y permite reconocer mensajes nuevos; los avisos no revelan contenido privado. | HU-08 |
| HU-10 | P0 | Como usuario, quiero bloquear y reportar abuso. | El bloqueo impide nuevos mensajes entre las cuentas; puedo reportar un anuncio, usuario o mensaje; un reporte no permite acceder a conversaciones ajenas. | HU-04; HU-08 |
| HU-11 | P0 | Como vendedor, quiero mantener la disponibilidad de mis anuncios. | Puedo pausar o marcar vendido; dejan de aparecer en búsquedas y no se crean nuevas conversaciones; las existentes siguen las reglas de acceso. | HU-03; HU-07 |
| HU-12 | P0 | Como moderador, quiero resolver reportes. | Veo la información autorizada, registro una decisión y su motivo, y puedo retirar contenido o suspender una cuenta dentro de mis permisos. | HU-10; política de acceso a evidencias |
| HU-13 | P0 | Como usuario, quiero conocer las normas y pedir ayuda. | Puedo consultar condiciones, privacidad y normas vigentes, localizar soporte y conocer el procedimiento de revisión de una decisión. | Contenido y responsable de soporte definidos |
| HU-14 | P0 | Como responsable del piloto, quiero conocer su funcionamiento. | Puedo consultar anuncios activos, conversaciones iniciadas y reportes pendientes sin que las métricas expongan el texto privado; los anuncios vendidos no se presentan como ventas verificadas. | HU-04; HU-08; HU-12 |

## Mejoras candidatas

| ID | Prioridad | Mejora | Condición para incorporarla |
| --- | --- | --- | --- |
| HU-15 | P1 | Favoritos | Priorizar después de validar búsqueda y contacto. |
| HU-16 | P1 | Mensajería en tiempo real e indicadores de lectura | Definir expectativas de privacidad y justificar el coste operativo con el uso. |
| HU-17 | P1 | Alertas de búsquedas guardadas | Definir consentimiento, frecuencia y baja de avisos. |
| HU-18 | P1 | Herramientas ampliadas para empresas | Validar necesidades con vendedores del piloto. |

## Fuera del compromiso inicial

Los anuncios de pago y planes comerciales requieren definir precios y facturación. Los pagos de productos requieren un alcance nuevo. Las reseñas no se presentan como opiniones de compras verificadas porque la plataforma no registra compraventas.

## Verificación prevista

Cada historia tendrá verificaciones proporcionadas a su comportamiento. Los escenarios de mayor riesgo son el acceso a conversaciones ajenas, la edición de anuncios de otros vendedores, la exposición de datos privados, el envío tras un bloqueo y la aparición pública de contenido retirado. Las pruebas se incorporarán al implementar el código; no se considera ninguna ejecutada en esta fase documental.
