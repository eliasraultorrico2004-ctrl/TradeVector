# Fase 1: reglas comerciales y operativas

Estado: especificación con decisiones confirmadas y pendientes expresos. El catálogo y las reglas RP-01 a RP-14 están confirmados por el propietario. La fase 5 autorizada aplica mensajería mediante decisiones técnicas de [ADR 0003](../decisiones/0003-mensajeria-privada-y-reportes.md), sin atribuirles confirmación comercial adicional. Las [reglas implementadas](../reglas-de-negocio.md) son el inventario actual; este documento no sustituye condiciones de uso. Las confirmaciones se registran en [decisiones](decisiones.md).

## Modelo comercial confirmado

La plataforma conecta a compradores con particulares y empresas que anuncian productos físicos en Bolivia. Los precios se expresan en bolivianos (BOB). La negociación, el pago y la entrega se acuerdan entre las partes fuera de la web. El piloto no cobra por publicar ni por contactar.

Las categorías iniciales confirmadas son Tecnología, Ropa y Artículos para el hogar. El lanzamiento tendrá cobertura en toda Bolivia y no se limitará a ciudades específicas. El [catálogo de 24 subcategorías](catalogo-categorias.md) y las [reglas de publicación](reglas-publicacion.md) están confirmados y constituyen la referencia para implementar publicación y moderación de anuncios.

No se generarán pedidos, cargos ni liquidaciones por las operaciones de los usuarios. El alcance y las responsabilidades contractuales de la plataforma deberán concretarse antes del lanzamiento.

## Cuentas y perfiles

- RN-01. Consultar el catálogo público no requiere cuenta. Publicar y enviar mensajes requiere una cuenta con correo verificado.
- RN-02. Una cuenta puede consultar y vender. El perfil indica si actúa como particular o empresa; los datos solicitados y los criterios de verificación quedan pendientes.
- RN-03. Identificarse como empresa o verificar un correo no equivale a certificar identidad, solvencia o legitimidad comercial. No mostrar insignias que sugieran comprobaciones inexistentes.
- RN-04. Cada usuario gestiona únicamente sus anuncios y participa únicamente en sus conversaciones. El acceso administrativo se limita por permisos y se registra cuando afecta a usuarios o contenidos.

## Anuncios

- RN-05. Todo anuncio enviado a revisión debe tener título, descripción, categoría y subcategoría habilitadas, precio positivo en BOB, condición, ubicación e imágenes. Los campos y límites se especifican en RP-01 a RP-05 de las reglas de publicación; un borrador puede estar incompleto.
- RN-06. Se exige un precio público real y se permite indicar «Precio negociable» sin ocultarlo. No se admiten precio cero, «a consultar», precios simbólicos engañosos ni subastas. El tratamiento de lotes y costes de entrega se define en RP-04.
- RN-07. Estados confirmados: borrador, en revisión, publicado, rechazado, pausado, vendido y retirado por moderación. Solo los publicados aparecen en búsquedas y admiten nuevas conversaciones.
- RN-08. Se exige revisión previa a toda publicación. Las ediciones de un anuncio público que afecten a su oferta lo devuelven a revisión y dejan de mostrarlo públicamente. Los campos afectados, cupos, criterios y registro de decisiones se detallan en RP-08 a RP-11.
- RN-09. El propietario puede pausar un anuncio publicado o marcarlo como vendido. Un anuncio pausado requiere revisión para volver a publicarse; un anuncio vendido no se reactiva durante el piloto. RP-10 recoge las transiciones permitidas.
- RN-10. Marcar vendido declara la disponibilidad según el vendedor; no acredita una transacción procesada por la plataforma. No se reserva stock ni se promete exclusividad al iniciar una conversación.
- RN-11. Las categorías iniciales habilitadas serán Tecnología, Ropa y Artículos para el hogar, con ubicaciones en toda Bolivia. Las subcategorías y su clasificación se definen en el catálogo confirmado; RP-02 y RP-07 delimitan condiciones y exclusiones. Una categoría no autoriza cualquier producto que pueda encajar en ella.

## Mensajería

Las propuestas siguientes se implementaron técnicamente en fase 5: conversación única, texto de hasta 2.000 caracteres, continuación del historial, bloqueos y avisos opcionales. Cuotas y sondeo se detallan en ADR 0003; son parámetros iniciales revisables, no nuevas cifras comerciales confirmadas. Conservación definitiva y soporte siguen pendientes.

- RN-12. Una conversación se vincula a un anuncio y a dos cuentas distintas: interesado y vendedor. Se propone reutilizar la conversación existente para la misma combinación y evitar conversaciones con uno mismo.
- RN-13. El servidor verifica participantes y permisos en cada acceso y envío. Conocer un identificador o una URL no concede acceso a mensajes privados.
- RN-14. El MVP admite texto. No admite archivos, llamadas ni conversaciones grupales. No se garantiza respuesta inmediata del vendedor.
- RN-15. Un mensaje se considera enviado cuando se ha guardado correctamente. Los avisos pueden reintentarse sin duplicar el mensaje; un fallo de correo no debe borrar una conversación.
- RN-16. Si cualquiera de los participantes bloquea al otro, se impiden nuevos mensajes entre ambos. Se propone conservar el historial accesible a sus participantes mientras la cuenta y la política de conservación lo permitan; el bloqueo no elimina reportes previos.
- RN-17. Al pausar, vender o retirar un anuncio se impiden nuevas conversaciones. Se propone permitir continuar las existentes salvo suspensión o bloqueo, para facilitar aclaraciones; se mostrará el estado actual del anuncio. Moderación podrá restringir el contacto ante abuso.
- RN-18. Aplicar límites configurables de publicaciones, conversaciones y mensajes para controlar spam. RP-08 establece los cupos confirmados de anuncios y solicitudes de revisión; los umbrales de conversaciones y mensajes siguen pendientes según capacidad y datos del piloto.

## Privacidad, reportes y soporte

La fase 5 permite reportar mensajes ajenos del historial propio y anuncios públicos ajenos; el reporte de perfiles sigue previsto. La revisión exige caso asignado, ausencia de conflicto, permiso y 2FA; solo expone el mensaje o revisión denunciados y audita cada acceso. No concede exploración de chats. El detalle de entrada, restricciones temporales y cierre está en [el contrato](../mensajeria.md).

- RN-19. Los perfiles públicos no exponen correo, teléfono ni dirección exacta por defecto. La precisión de la ubicación pública se definirá en el diseño respetando la cobertura nacional confirmada y la privacidad del usuario.
- RN-20. Los avisos de nuevos mensajes no incluirán el texto privado en correos ni vistas públicas; remitirán al usuario autenticado a su bandeja.
- RN-21. Un usuario puede reportar anuncios, perfiles o mensajes con un motivo. Los reportes tienen estado, responsable y decisión registrados.
- RN-22. La revisión de mensajes reportados deberá limitarse al contenido necesario y a personal autorizado. La visibilidad exacta, conservación de evidencias y comunicación a usuarios requieren una política definida antes del lanzamiento; no se presupone acceso general del administrador a conversaciones.
- RN-23. Una suspensión impide publicar y enviar mensajes. Se retiran por moderación los anuncios en revisión, publicados o pausados de la cuenta afectada, registrando el motivo, sin republicarlos automáticamente al rehabilitarla; el proceso se especifica en RP-12.
- RN-24. Las solicitudes de cierre de cuenta, eliminación de datos y conservación de conversaciones o evidencias necesitan un procedimiento y plazos definidos antes de implementar eliminaciones definitivas.

## Pendientes operativos

El catálogo nacional está cargado y la fase 6 implementa soporte, pausas, medidas e informes. Horario confirmado: lunes a miércoles, 19:00–21:00 Bolivia. Completar verificación humana de titularidad, excepciones, ausencias y condiciones definitivas de atención de conflictos. El [plan del piloto](piloto.md), versión 2, registra al propietario como operador único con 2 horas diarias de lunes a miércoles y ajusta metas y seguimiento a 6 horas semanales. Los objetivos administrativos usan sesiones programadas; no hay atención humana prevista de jueves a domingo. Identificar los requisitos aplicables de privacidad, consumo y condiciones de uso según el modelo y las categorías, y asignar quién los validará antes de publicar la web. Este documento no establece plazos legales ni garantías de compraventa.
