# Fase 1: reglas comerciales y operativas propuestas

Estado: especificación propuesta para revisión. No describe reglas implementadas ni sustituye la definición de condiciones de uso. Las decisiones del propietario se registran en [decisiones](decisiones.md).

## Modelo comercial confirmado

La plataforma conecta a compradores con particulares y empresas que anuncian productos físicos en Bolivia. Los precios se expresan en bolivianos (BOB). La negociación, el pago y la entrega se acuerdan entre las partes fuera de la web. El piloto no cobra por publicar ni por contactar.

Las categorías iniciales confirmadas son Tecnología, Ropa y Artículos para el hogar. El lanzamiento tendrá cobertura en toda Bolivia y no se limitará a ciudades específicas. Las subcategorías y los productos excluidos o restringidos siguen pendientes de definición.

No se generarán pedidos, cargos ni liquidaciones por las operaciones de los usuarios. El alcance y las responsabilidades contractuales de la plataforma deberán concretarse antes del lanzamiento.

## Cuentas y perfiles

- RN-01. Consultar el catálogo público no requiere cuenta. Publicar y enviar mensajes requiere una cuenta con correo verificado.
- RN-02. Una cuenta puede consultar y vender. El perfil indica si actúa como particular o empresa; los datos solicitados y los criterios de verificación quedan pendientes.
- RN-03. Identificarse como empresa o verificar un correo no equivale a certificar identidad, solvencia o legitimidad comercial. No mostrar insignias que sugieran comprobaciones inexistentes.
- RN-04. Cada usuario gestiona únicamente sus anuncios y participa únicamente en sus conversaciones. El acceso administrativo se limita por permisos y se registra cuando afecta a usuarios o contenidos.

## Anuncios

- RN-05. Todo anuncio debe tener título, descripción, categoría permitida, precio positivo en BOB, ubicación e imágenes. Los límites de tamaño, cantidad y longitud se definirán antes de implementar formularios.
- RN-06. Se propone un precio fijo como modalidad inicial; negociable, gratuito y precio a consultar quedan pendientes de decisión si el sector los necesita.
- RN-07. Estados propuestos: borrador, en revisión, publicado, rechazado, pausado, vendido y retirado por moderación. Solo los publicados aparecen en búsquedas y admiten nuevas conversaciones.
- RN-08. Se propone revisión previa a la primera publicación. Los cambios de título, descripción, categoría, imágenes, precio o ubicación de un anuncio público lo devuelven a revisión. Las acciones administrativas incluyen motivo y registro.
- RN-09. El propietario puede pausar un anuncio publicado o marcarlo como vendido. Reanudarlo requiere comprobar su elegibilidad; un anuncio vendido no se reactiva sin una nueva revisión.
- RN-10. Marcar vendido declara la disponibilidad según el vendedor; no acredita una transacción procesada por la plataforma. No se reserva stock ni se promete exclusividad al iniciar una conversación.
- RN-11. Las categorías iniciales habilitadas serán Tecnología, Ropa y Artículos para el hogar. Se admitirán ubicaciones de toda Bolivia, sin limitar el lanzamiento a ciudades específicas. Antes de abrir publicaciones se definirán las subcategorías y los productos prohibidos o restringidos; la aprobación de una categoría no implica admitir todos los productos que puedan encajar en ella.

## Mensajería

- RN-12. Una conversación se vincula a un anuncio y a dos cuentas distintas: interesado y vendedor. Se propone reutilizar la conversación existente para la misma combinación y evitar conversaciones con uno mismo.
- RN-13. El servidor verifica participantes y permisos en cada acceso y envío. Conocer un identificador o una URL no concede acceso a mensajes privados.
- RN-14. El MVP admite texto. No admite archivos, llamadas ni conversaciones grupales. No se garantiza respuesta inmediata del vendedor.
- RN-15. Un mensaje se considera enviado cuando se ha guardado correctamente. Los avisos pueden reintentarse sin duplicar el mensaje; un fallo de correo no debe borrar una conversación.
- RN-16. Si cualquiera de los participantes bloquea al otro, se impiden nuevos mensajes entre ambos. Se propone conservar el historial accesible a sus participantes mientras la cuenta y la política de conservación lo permitan; el bloqueo no elimina reportes previos.
- RN-17. Al pausar, vender o retirar un anuncio se impiden nuevas conversaciones. Se propone permitir continuar las existentes salvo suspensión o bloqueo, para facilitar aclaraciones; se mostrará el estado actual del anuncio. Moderación podrá restringir el contacto ante abuso.
- RN-18. Aplicar límites configurables de publicaciones, conversaciones y mensajes para controlar spam. Los umbrales se fijarán según capacidad y datos del piloto.

## Privacidad, reportes y soporte

- RN-19. Los perfiles públicos no exponen correo, teléfono ni dirección exacta por defecto. La precisión de la ubicación pública se definirá en el diseño respetando la cobertura nacional confirmada y la privacidad del usuario.
- RN-20. Los avisos de nuevos mensajes no incluirán el texto privado en correos ni vistas públicas; remitirán al usuario autenticado a su bandeja.
- RN-21. Un usuario puede reportar anuncios, perfiles o mensajes con un motivo. Los reportes tienen estado, responsable y decisión registrados.
- RN-22. La revisión de mensajes reportados deberá limitarse al contenido necesario y a personal autorizado. La visibilidad exacta, conservación de evidencias y comunicación a usuarios requieren una política definida antes del lanzamiento; no se presupone acceso general del administrador a conversaciones.
- RN-23. Una suspensión impide publicar y enviar mensajes. Moderación debe decidir y registrar qué sucede con los anuncios activos de la cuenta afectada.
- RN-24. Las solicitudes de cierre de cuenta, eliminación de datos y conservación de conversaciones o evidencias necesitan un procedimiento y plazos definidos antes de implementar eliminaciones definitivas.

## Pendientes operativos

Definir subcategorías, productos excluidos o restringidos, organización del catálogo de ubicaciones para toda Bolivia, requisitos de vendedores, capacidad y horario de moderación, procedimiento de revisión de decisiones y atención de conflictos entre usuarios. Identificar los requisitos aplicables de privacidad, consumo y condiciones de uso según el modelo y las categorías, y asignar quién los validará antes de publicar la web. Este documento no establece plazos legales ni garantías de compraventa.
