# Fase 1: backlog priorizado del MVP

Estado: propuesta de trabajo. Las historias describen comportamiento futuro. P0 es esencial para el piloto; P1 es una mejora posterior al núcleo y no se considerará comprometida sin revisar capacidad.

Decisiones confirmadas que delimitan las historias: categorías Tecnología, Ropa y Artículos para el hogar, cobertura en toda Bolivia, [catálogo de 24 subcategorías](catalogo-categorias.md) y [reglas RP-01 a RP-14](reglas-publicacion.md), aceptados en DC-10 y DC-11. Los criterios de publicación se basan en esas definiciones confirmadas. Las propuestas restantes, incluido el [plan del piloto](piloto.md), conservan sus pendientes expresos.

La operación del piloto tiene una capacidad confirmada de 6 horas semanales, 2 por día de lunes a miércoles (DC-13). El plan de trabajo, versión 2, ajusta volumen y atención a esa capacidad. Esta disponibilidad no fija la velocidad de desarrollo de las historias.

## Historias esenciales

| ID | Prioridad | Historia | Criterios de aceptación | Dependencias |
| --- | --- | --- | --- | --- |
| HU-01 | P0 | Como usuario, quiero registrarme y acceder a mi cuenta. | Puedo verificar correo, recuperar contraseña y cerrar sesión; publicar o escribir exige verificación. | Base Laravel |
| HU-02 | P0 | Como vendedor, quiero identificarme como particular o empresa. | Puedo gestionar mi perfil; el público solo ve campos autorizados; no aparecen verificaciones no realizadas. | HU-01 |
| HU-03 | P0 | Como vendedor, quiero preparar un anuncio. | Puedo guardar un borrador incompleto; el envío a revisión exige los campos, límites, condición, fotos y cupos de RP-01 a RP-08; la subcategoría pertenece a la categoría seleccionada; no puedo editar anuncios ajenos. | HU-02; catálogo confirmado DC-10; ubicaciones de toda Bolivia; reglas confirmadas DC-11 |
| HU-04 | P0 | Como moderador, quiero revisar publicaciones. | Compruebo contenido, clasificación, precio, fotos y exclusiones; apruebo o rechazo con motivo registrado; una edición de la oferta publicada vuelve a revisión y deja de ser pública según RP-09. | HU-03; RP-07 a RP-11 |
| HU-05 | P0 | Como visitante, quiero encontrar productos. | Puedo buscar en las tres categorías y sus subcategorías habilitadas, consultar anuncios de toda Bolivia y filtrar por categoría, subcategoría, ubicación y precio, con paginación; los anuncios no públicos no aparecen; existe un estado sin resultados. | HU-04 |
| HU-06 | P0 | Como visitante, quiero consultar un anuncio. | Veo precio público, indicación de negociable cuando corresponda, condición, subcategoría, imágenes, descripción, ubicación pública y perfil del vendedor; no se exponen datos privados ni contenido retirado a través de su URL pública. | HU-04; RP-03 a RP-06; RP-10 |
| HU-07 | P0 | Como interesado, quiero contactar desde un anuncio. | Con una cuenta verificada inicio o recupero una conversación con el vendedor; no puedo escribirme ni contactar desde un anuncio no publicado. | HU-01; HU-06 |
| HU-08 | P0 | Como participante, quiero intercambiar mensajes privados. | Los mensajes de texto persisten y se muestran en orden estable; un tercero no puede leerlos ni enviar en la conversación; los fallos se comunican sin indicar un envío inexistente. | HU-07 |
| HU-09 | P0 | Como usuario, quiero localizar mis conversaciones. | Mi bandeja muestra únicamente mis conversaciones y permite reconocer mensajes nuevos; los avisos no revelan contenido privado. | HU-08 |
| HU-10 | P0 | Como usuario, quiero bloquear y reportar abuso. | El bloqueo impide nuevos mensajes entre las cuentas; puedo reportar un anuncio, usuario o mensaje; un reporte no permite acceder a conversaciones ajenas. | HU-04; HU-08 |
| HU-11 | P0 | Como vendedor, quiero mantener la disponibilidad de mis anuncios. | Aplico las transiciones de RP-10; pausar o marcar vendido retira el anuncio del catálogo e impide nuevas conversaciones; reanudar un pausado exige revisión; no puedo reactivar un vendido; las conversaciones existentes siguen las reglas de acceso. | HU-03; HU-07; RP-10 |
| HU-12 | P0 | Como moderador, quiero resolver reportes. | Veo la información autorizada y registro motivo y decisión; puedo retirar contenido o suspender una cuenta según permisos; la suspensión retira sus anuncios en revisión, publicados y pausados y su recuperación no los republica automáticamente. | HU-10; RP-11 y RP-12; política de acceso a evidencias |
| HU-13 | P0 | Como usuario, quiero conocer las normas y pedir ayuda. | Puedo consultar condiciones y privacidad, localizar soporte y conocer el procedimiento de revisión; se muestran sesiones de lunes a miércoles, días sin atención y franjas exactas una vez definidas, sin prometer cobertura permanente. | Contenido y canal de soporte; horario confirmado 19:00–21:00 Bolivia; excepciones y titularidad pendientes |
| HU-14 | P0 | Como responsable del piloto, quiero conocer su funcionamiento. | Consulto volúmenes y tiempos sin exponer texto privado; la respuesta de vendedores usa horas transcurridas y la revisión y reportes usan vencimientos por sesiones programadas; muestro también la espera natural total, numerador, denominador y cohortes no maduras; una venta declarada no es verificada. | HU-04; HU-08; HU-12; indicadores PR-03, versión 2; calendario exacto antes de medir |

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

En publicación se comprobarán también límites de longitud y archivos, formato real de imágenes, eliminación de metadatos, precio inválido, categoría y subcategoría incompatibles, cupos ante solicitudes simultáneas, transiciones no autorizadas y pérdida de visibilidad pública al solicitar una edición. La corrección de precios y exclusiones depende de validación y moderación; no se presume un detector automático infalible.

Para los indicadores administrativos se comprobarán eventos recibidos durante una sesión, exactamente al cierre, el jueves y el miércoles antes del periodo sin cobertura. Los casos cuyo plazo no venció al corte no deben presentarse como éxitos ni fallos; una sesión incumplida no desplaza su vencimiento para mejorar la métrica.
