# Fase 1: reglas de publicación

Estado: reglas confirmadas por el propietario, versión 1, registradas en DC-11. La aceptación expresa comprende RP-01 a RP-14 y sus parámetros iniciales. La base de cuentas existe; el flujo de publicación todavía no está implementado. Ver [reglas actualmente implementadas](../reglas-de-negocio.md). Los límites numéricos pueden revisarse mediante decisión posterior; no son plazos ni requisitos legales.

## RP-01. Quién puede publicar

Una cuenta activa, con correo verificado y perfil de particular o empresa completo, podrá crear anuncios cuando exista el flujo de publicación. La fase 3 recoge nombre público, tipo declarado y presentación; cualquier identificación adicional se definirá antes de incorporarla. No se atribuyen verificaciones de identidad por haber confirmado un correo.

Publicar, responder y contactar será gratuito durante el piloto. La plataforma no cobra ni gestiona el precio de los productos.

## RP-02. Oferta admitida

Se admiten productos físicos nuevos o usados dentro del [catálogo inicial](catalogo-categorias.md), con ubicación en Bolivia. Se permite estado reacondicionado únicamente en Tecnología y electrodomésticos, explicando la intervención realizada. No se aceptan productos no funcionales o anunciados exclusivamente para despiece durante el piloto.

Cada anuncio representa un producto o modelo concreto, o un lote coherente con precio total. Si hay varias unidades del mismo producto al mismo precio y condición, se puede indicar su disponibilidad en la descripción. No habrá reservas automáticas ni inventario transaccional.

## RP-03. Contenido obligatorio y límites

| Campo | Regla confirmada |
| --- | --- |
| Título | Entre 10 y 100 caracteres, tras quitar espacios en los extremos; debe identificar el producto. |
| Descripción | Entre 50 y 5.000 caracteres, en texto plano; detallar características, contenido de la oferta y defectos conocidos. |
| Categoría y subcategoría | Una combinación habilitada del catálogo; la subcategoría debe pertenecer a la categoría seleccionada. |
| Precio | Importe positivo en BOB, con hasta dos decimales, correspondiente a la oferta anunciada. |
| Condición | Nuevo, usado o reacondicionado dentro de los límites de RP-02. |
| Ubicación | Departamento y localidad dentro de Bolivia; no se exige dirección exacta pública. El catálogo geográfico debe cubrir el país. |
| Imágenes | Entre 1 y 8 fotos del producto, con una imagen principal. |

Los borradores pueden estar incompletos; todos los requisitos se comprueban al solicitar revisión y antes de publicar. La validación del servidor es la referencia, aunque el formulario anticipe errores. Los límites de texto se cuentan como caracteres Unicode con un criterio consistente entre cliente y servidor.

## RP-04. Precio y negociación

Se exige un precio público real. Se permite la opción «Precio negociable», manteniendo siempre el importe publicado como referencia. No se admiten precio cero, «a consultar», cifras simbólicas engañosas, cuotas presentadas como precio total ni subastas.

El precio debe indicar claramente si corresponde a una unidad o a un lote completo. Si existe algún coste adicional de entrega, debe explicarse como una condición por acordar entre las partes, sin presentarlo como un servicio de la plataforma. La negociación se realiza por mensajería; no se crean pedidos ni cobros en la web.

## RP-05. Fotografías

Formatos admitidos: JPEG, PNG y WebP. Máximo por archivo: 5 MiB y 20 megapíxeles una vez decodificado. No se admiten SVG, imágenes animadas ni archivos cuyo contenido real no coincida con un formato permitido.

Se exigirán imágenes propias o utilizadas con autorización que representen fielmente el producto. En artículos usados o reacondicionados, las fotos deben mostrar el artículo ofrecido y sus defectos visibles; una imagen de catálogo no puede sustituirlas. No se permiten imágenes de documentos personales, datos de contacto, códigos QR ni contenido ajeno a la oferta.

Antes de mostrar imágenes se comprobarán tipo y dimensiones, se generarán versiones seguras y se retirarán metadatos de ubicación. Los originales no se expondrán como archivos públicos. Estas son condiciones para la implementación futura, no controles ya existentes.

## RP-06. Información pública y contacto

No publicar teléfonos, correos, direcciones exactas, datos bancarios, documentos de identidad ni enlaces o códigos destinados a desviar el contacto fuera de la mensajería interna. La revisión cubre título, descripción e imágenes. Los números que formen parte de una especificación del producto no se rechazan únicamente por ser numéricos.

No publicar contraseñas, credenciales de cuentas ni identificadores completos de dispositivos que puedan exponerse indebidamente, como números de serie o IMEI. La ficha pública mostrará la ubicación con la precisión acordada en el diseño, sin convertir una dirección privada en un requisito visible.

## RP-07. Productos y contenidos excluidos

Se excluyen del piloto:

- Productos robados, falsificados o cuya venta o publicación infrinja los derechos de otra persona; ofertas fraudulentas o de productos que el vendedor no esté facultado para ofrecer.
- Armas, municiones, explosivos, sustancias peligrosas, medicamentos, alimentos, bebidas, animales y productos ajenos a las tres categorías admitidas.
- Cuentas de usuario, licencias, claves, descargas, servicios, reservas, alquileres y anuncios de búsqueda o intercambio.
- Productos no funcionales, dispositivos con bloqueo de activación sin resolver o cuya oferta dependa de entregar credenciales de terceros.
- Ropa interior, trajes de baño, cosméticos, artículos de higiene personal, colchones y químicos de limpieza en esta primera versión.
- Contenido sexual explícito, amenazas, discriminación, datos personales de terceros, spam y publicidad que no ofrezca un producto concreto.

La exclusión es una decisión confirmada de alcance y moderación. La inclusión de un producto en el catálogo no constituye una declaración sobre su legalidad ni sobre el cumplimiento del vendedor; los requisitos aplicables se revisarán antes del lanzamiento.

## RP-08. Duplicados y cupos

Se establece un máximo de 20 anuncios simultáneos por cuenta, sumando los estados en revisión, publicado y pausado. Los borradores, rechazados, vendidos y retirados no consumen este cupo. El mismo límite inicial se aplica a particulares y empresas.

Se permitirán como máximo 10 solicitudes de revisión por cuenta en una ventana móvil de 24 horas, incluidas correcciones y ediciones reenviadas. Guardar un borrador no cuenta como solicitud. El servidor comprobará ambos límites también ante peticiones simultáneas y mostrará el motivo y cuándo podrá reintentarse.

No se admiten anuncios duplicados del mismo producto entre categorías, ubicaciones o cuentas para eludir cupos. Las ofertas distintas de un mismo vendedor deben diferenciarse de manera verificable en su contenido.

## RP-09. Revisión previa y edición

Todo anuncio debe aprobarse antes de aparecer en el catálogo. Si un anuncio publicado cambia título, descripción, precio, condición, categoría, subcategoría, ubicación o imágenes, pasa a revisión y deja de ser público mientras se evalúa. La versión modificada no se muestra como si ya estuviera aprobada.

La revisión comprueba integridad, clasificación, coherencia del precio, fotos, restricciones, datos privados y duplicados. No certifica la autenticidad, propiedad o calidad del producto ni la identidad del vendedor. Durante el piloto no se promete un plazo de aprobación hasta asignar responsables y capacidad.

## RP-10. Estados y transiciones permitidas

| Estado de origen | Acción y actor autorizado | Resultado |
| --- | --- | --- |
| Borrador | Propietario envía una oferta completa, válida y dentro de cupos | En revisión |
| En revisión | Propietario retira la solicitud para corregirla | Borrador |
| En revisión | Moderador aprueba o rechaza, registrando la decisión | Publicado o rechazado |
| Publicado | Propietario solicita una edición válida, dentro del límite de revisiones | En revisión |
| Publicado | Propietario pausa o declara la venta | Pausado o vendido |
| Pausado | Propietario reenvía el anuncio, con o sin cambios, dentro de límites | En revisión |
| Pausado | Propietario declara la venta | Vendido |
| Rechazado | Propietario corrige la oferta y la guarda | Borrador; requiere nuevo envío para volver a revisión |
| En revisión, publicado o pausado | Moderador retira por infracción o suspensión de la cuenta | Retirado por moderación |
| Retirado por moderación | Moderador admite una revisión de la medida, con cuenta habilitada y comprobación de cupos | En revisión |

Un anuncio vendido no se reactiva en el piloto. Se puede crear una oferta nueva para otro producto disponible, sujeta a revisión y a las reglas de duplicados. Solo se permite eliminar directamente borradores; el tratamiento definitivo de anuncios con historial, mensajes o reportes depende de la política de conservación aún pendiente.

Al dejar de estar publicado, el anuncio sale de búsquedas y no permite nuevas conversaciones. Su URL pública deja de mostrar el contenido y comunica su indisponibilidad; el propietario, los participantes en conversaciones existentes y el personal autorizado acceden solo a la información necesaria dentro de sus vistas privadas. Las conversaciones existentes siguen las reglas de bloqueo, suspensión y conservación de las [reglas comerciales](reglas-comerciales.md).

## RP-11. Rechazo, corrección y revisión de decisiones

Toda decisión de moderación registra anuncio, responsable, fecha y motivo. Motivos establecidos: información incompleta, clasificación incorrecta, precio engañoso, imágenes inválidas, datos privados, duplicado, producto excluido o contenido abusivo. El rechazo debe indicar qué corregir cuando sea posible.

Una impugnación se tramita por el canal de soporte, sin prometer todavía un plazo de resolución. Confirmar o revocar la medida requiere registrar el motivo; no se borra el historial de la decisión inicial. Los reportes no se publican ni se revela la identidad del denunciante al vendedor.

## RP-12. Suspensión y recuperación

La suspensión de una cuenta impide nuevos envíos a revisión y nuevos mensajes. Sus anuncios en revisión, publicados o pausados pasan a retirados por moderación, con la causa registrada. Levantar la suspensión no republica anuncios automáticamente: cada recuperación debe seguir RP-10 y respetar los cupos.

## RP-13. Responsabilidades de las partes

El vendedor mantiene actualizados precio, descripción y disponibilidad, y marca vendido o pausa cuando corresponde. El interesado y el vendedor acuerdan negociación, pago y entrega; la web no registra una compraventa verificada ni garantiza el estado del producto por haber aprobado un anuncio.

Las condiciones contractuales, el tratamiento de conflictos y los requisitos aplicables se completarán antes del lanzamiento. Estas reglas no fijan derechos, garantías ni plazos legales.

## RP-14. Revisión de estos parámetros

Antes de implementar formularios, trasladar los límites a una configuración centralizada y documentar su validación. Antes del piloto, revisar estos parámetros con la capacidad real de moderación. Cualquier cambio de catálogo, cupos o reglas debe actualizar también el backlog y el registro de decisiones, sin presentar propuestas del equipo como confirmaciones del propietario.
