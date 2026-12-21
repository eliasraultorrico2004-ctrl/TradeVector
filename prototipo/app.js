/**
 * Presentación y navegación de la fase 2. Todas las acciones son locales.
 * Las comprobaciones de esta simulación no sustituyen la autorización del servidor.
 */
(() => {
  'use strict';
  const D = globalThis.TradeVectorDominio;
  const inicial = globalThis.TradeVectorDatos;
  let estado = structuredClone(inicial);
  let personaId = 'visitante';
  let filtros = {};
  let pagina = 1;
  let editor = null;
  let erroresEditor = {};
  let seleccionFotosEnCurso = false;
  let accionDialogo = null;
  let regresoAcceso = 'explorar';
  let temporizadorAviso;
  const contenido = document.getElementById('contenido');
  const dialogo = document.getElementById('dialogo');

  /** Escapa contenido antes de insertarlo en plantillas HTML. @returns {string} Texto seguro para el contexto de texto o atributo entre comillas. */
  function escapar(valor) {
    return String(valor ?? '').replace(/[&<>"']/g, (caracter) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[caracter]));
  }
  /** Devuelve la cuenta simulada actual, sin autenticar usuarios reales. @returns {Object|null} Cuenta seleccionada. */
  function usuario() { return estado.personas[personaId] || null; }
  /** Presenta los centavos como bolivianos, sin modificar el importe. @returns {string} Precio visible. */
  function dinero(centavos) { return centavos == null ? 'Sin precio' : `Bs ${new Intl.NumberFormat('es-BO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(centavos / 100)}`; }
  /** Resuelve el nombre público de una cuenta ficticia. @returns {string} Nombre o indisponibilidad. */
  function nombre(id) { return estado.personas[id]?.nombre || 'Cuenta no disponible'; }
  /** Construye opciones de un selector sin introducir valores externos sin escapar. @returns {string} Opciones HTML. */
  function opciones(items, seleccionado, vacio) {
    return `<option value="">${escapar(vacio)}</option>` + items.map(([valor, etiqueta]) => `<option value="${escapar(valor)}" ${valor === seleccionado ? 'selected' : ''}>${escapar(etiqueta)}</option>`).join('');
  }
  /** Genera ilustraciones propias y locales para distinguir productos ficticios. @returns {string} SVG decorativo. */
  function arte(tipo) {
    const dibujos = {
      telefono: '<g transform="rotate(-12 150 120)"><rect x="99" y="23" width="104" height="198" rx="18" fill="#284c43"/><rect x="106" y="31" width="90" height="181" rx="13" fill="#82ad99"/><path d="M106 154Q150 52 196 85V212H106Z" fill="#b8cbb7"/><rect x="133" y="36" width="37" height="8" rx="4" fill="#284c43"/><circle cx="153" cy="197" r="4" fill="#476b5d"/></g>',
      portatil: '<g transform="rotate(-8 150 130)"><rect x="61" y="39" width="181" height="126" rx="9" fill="#324e48"/><rect x="69" y="47" width="165" height="109" fill="#8fa9a5"/><path d="M69 120L128 75L167 121L205 87L234 117V156H69Z" fill="#c5d7c7"/><path d="M61 165H242L274 194Q274 203 259 203H42Q28 201 30 194Z" fill="#bac4bf"/><path d="M71 173H232L242 185H59Z" fill="#6a817b"/><rect x="127" y="189" width="48" height="7" rx="2" fill="#8ea29a"/></g>',
      audio: '<path d="M97 123V95a53 53 0 01106 0v28" fill="none" stroke="#3b5750" stroke-width="19"/><path d="M97 117V96a53 53 0 01106 0v21" fill="none" stroke="#708b7b" stroke-width="11"/><rect x="78" y="110" width="40" height="78" rx="18" fill="#294a41"/><rect x="184" y="110" width="40" height="78" rx="18" fill="#294a41"/><rect x="85" y="120" width="19" height="57" rx="8" fill="#8ca28c"/><rect x="198" y="120" width="19" height="57" rx="8" fill="#8ca28c"/>',
      chaqueta: '<path d="M111 39L132 32H168L189 39L239 90L216 119L196 100L201 211H99L104 100L84 119L61 90Z" fill="#ad6549"/><path d="M132 32L150 65L168 32L181 51L158 88L150 66L140 88L118 51Z" fill="#d79970"/><path d="M150 68V211M113 144H137M163 144H187" stroke="#784b39" stroke-width="3"/><rect x="111" y="150" width="26" height="31" rx="3" fill="#be7a56"/><rect x="163" y="150" width="26" height="31" rx="3" fill="#be7a56"/>',
      vestido: '<path d="M125 30L132 65Q150 80 168 65L175 30L193 47L181 103L222 215H78L119 103L107 47Z" fill="#68828f"/><path d="M119 105H181M133 127L111 210M166 127L190 210M150 124V212" stroke="#a9b8bc" stroke-width="3"/><path d="M132 65Q150 78 168 65" fill="none" stroke="#d2d6cf" stroke-width="4"/>',
      mochila: '<path d="M127 55V39Q150 19 173 39V55" fill="none" stroke="#425e4b" stroke-width="9"/><path d="M95 76Q95 48 150 48T205 76L216 195Q216 214 197 214H103Q84 214 84 195Z" fill="#7d8b62"/><rect x="103" y="128" width="95" height="70" rx="13" fill="#a0a778"/><path d="M107 141H195M99 99H201" stroke="#415744" stroke-width="4"/><path d="M94 83L77 189M207 83L224 189" stroke="#586c4f" stroke-width="10"/>',
      silla: '<path d="M100 128L87 210M192 128L209 210M120 135L119 207M172 135L173 207" stroke="#98704b" stroke-width="10"/><rect x="96" y="38" width="101" height="77" rx="24" fill="#caa67a"/><path d="M101 98L102 142M191 98L191 142" stroke="#a27b52" stroke-width="8"/><path d="M91 127Q145 111 206 128L204 150H94Z" fill="#b68e60"/>',
      lampara: '<ellipse cx="150" cy="210" rx="57" ry="10" fill="#a7a08c"/><path d="M150 106V203" stroke="#8d7653" stroke-width="10"/><path d="M113 35H188L213 118H87Z" fill="#d6bc8e"/><path d="M121 38L109 114M139 38L135 114M157 38L160 114M175 38L189 114" stroke="#c2a67a" stroke-width="2"/><ellipse cx="150" cy="117" rx="63" ry="7" fill="#c2a67a"/>',
      mesa: '<path d="M85 103L70 211M213 103L230 211M116 113L116 204M185 113L185 204" stroke="#9a7149" stroke-width="11"/><path d="M66 87L158 57L238 88L148 126Z" fill="#cca77b"/><path d="M66 87V102L148 139L238 103V88L148 125Z" fill="#b98e5d"/><path d="M94 89L169 68M118 99L194 78" stroke="#bd976d" stroke-width="2"/>'
    };
    return `<svg viewBox="0 0 300 240" aria-hidden="true"><ellipse cx="150" cy="220" rx="90" ry="9" fill="#213d3310"/>${dibujos[tipo] || dibujos.telefono}</svg>`;
  }
  /** Devuelve la etiqueta accesible del estado de un anuncio. @returns {string} Etiqueta con estilo no exclusivo del color. */
  function estadoVisible(valor) {
    const nombres = { borrador: 'Borrador', en_revision: 'En revisión', publicado: 'Publicado', pausado: 'Pausado', vendido: 'Vendido', rechazado: 'Rechazado', retirado: 'Retirado por moderación' };
    const clase = valor === 'en_revision' ? 'revision' : ['rechazado', 'retirado'].includes(valor) ? 'error' : ['pausado', 'vendido', 'borrador'].includes(valor) ? 'cerrado' : '';
    return `<span class="estado ${clase}">${nombres[valor] || escapar(valor)}</span>`;
  }
  /** Muestra un resultado sin interrumpir teclado ni navegación. @returns {void} */
  function avisar(texto) {
    clearTimeout(temporizadorAviso);
    document.getElementById('aviso').textContent = texto;
    temporizadorAviso = setTimeout(() => { document.getElementById('aviso').textContent = ''; }, 5500);
  }
  /** Navega por rutas locales del prototipo, sin llamadas a servicios. @returns {void} */
  function ir(ruta) {
    if (location.hash === `#${ruta}`) renderizar(true);
    else location.hash = ruta;
  }
  /** Presenta un estado vacío reutilizable con una salida clara. @returns {string} Panel HTML. */
  function vacio(titulo, texto, accion = '<a class="boton" href="#explorar">Volver a explorar</a>') {
    return `<section class="vacio"><h2>${escapar(titulo)}</h2><p>${escapar(texto)}</p>${accion}</section>`;
  }
  /** Construye la tarjeta de un anuncio ya filtrado como público. @returns {string} Ficha enlazada. */
  function tarjeta(anuncio) {
    const clase = anuncio.categoria === 'ROP' ? 'ropa' : anuncio.categoria === 'HOG' ? 'hogar' : '';
    return `<a class="producto" href="#detalle/${anuncio.id}"><div class="foto-producto ${clase}">${anuncio.fotos[0]?.url ? `<img class="detalle-foto" src="${escapar(anuncio.fotos[0].url)}" alt="${escapar(anuncio.titulo)}">` : arte(anuncio.ilustracion)}<span class="etiqueta-condicion">${escapar(anuncio.condicion)}</span></div><div class="producto-precio">${dinero(anuncio.precio)}</div><h3>${escapar(anuncio.titulo)}</h3><p class="producto-meta">⌖ ${escapar(anuncio.localidad)} · ${escapar(anuncio.departamento)}</p></a>`;
  }
  /** Renderiza búsqueda, filtros dependientes y paginación del catálogo público. @returns {string} Pantalla de exploración. */
  function explorar() {
    const categoria = estado.categorias.find((item) => item.id === filtros.categoria);
    const encontrados = D.filtrarAnuncios(estado.anuncios, filtros);
    const paginas = Math.max(1, Math.ceil(encontrados.length / 6));
    pagina = Math.min(pagina, paginas);
    const departamentos = estado.ubicaciones.map((item) => [item.departamento, item.departamento]);
    const localidades = estado.ubicaciones.filter((item) => !filtros.departamento || item.departamento === filtros.departamento).map((item) => [item.localidad, item.localidad]);
    return `<section class="hero"><div class="hero-texto"><div class="eyebrow">Un nuevo encuentro, una nueva historia</div><h1>Lo que buscas,<br>puede estar <em>más cerca.</em></h1><p>Tecnología, ropa y hogar. Encuentra algo para ti y conversa con quien lo ofrece.</p></div><div class="hero-arte">${arte('silla')}<span class="hero-sello">↗ Conectamos en toda Bolivia</span></div></section>
      <form id="busqueda" class="buscador" role="search"><label for="buscar" hidden>Buscar productos</label><input id="buscar" name="texto" type="search" placeholder="¿Qué estás buscando?" value="${escapar(filtros.texto || '')}"><button class="boton primario" type="submit">Buscar ↗</button></form>
      <div class="categorias" aria-label="Categorías"><button class="chip" data-accion="categoria" data-id="" aria-pressed="${!filtros.categoria}">Todo</button>${estado.categorias.map((item) => `<button class="chip" data-accion="categoria" data-id="${item.id}" aria-pressed="${filtros.categoria === item.id}">${item.etiqueta}</button>`).join('')}</div>
      <div class="catalogo-layout"><aside class="filtros" aria-label="Filtros de productos"><h2>Encuentra a tu manera</h2><label>Subcategoría<select data-filtro="subcategoria" ${!categoria ? 'disabled' : ''}>${opciones(categoria?.subcategorias || [], filtros.subcategoria, categoria ? 'Todas las subcategorías' : 'Elige una categoría')}</select></label><label>Departamento<select data-filtro="departamento">${opciones(departamentos, filtros.departamento, 'Toda Bolivia')}</select></label><label>Localidad<select data-filtro="localidad">${opciones(localidades, filtros.localidad, 'Todas las localidades')}</select></label><div class="dos-columnas"><label>Desde Bs<input data-precio="minimo" inputmode="decimal" placeholder="Mínimo" value="${filtros.minimo ? filtros.minimo / 100 : ''}"></label><label>Hasta Bs<input data-precio="maximo" inputmode="decimal" placeholder="Máximo" value="${filtros.maximo ? filtros.maximo / 100 : ''}"></label></div><button class="texto-boton" data-accion="limpiar">Limpiar filtros</button></aside>
      <section aria-label="Resultados"><div class="resultados-cabecera"><h2>${encontrados.length} ${encontrados.length === 1 ? 'hallazgo' : 'hallazgos'} para descubrir</h2><label>Ordenar<select data-filtro="orden"><option value="recientes" ${filtros.orden !== 'precio' ? 'selected' : ''}>Más recientes</option><option value="precio" ${filtros.orden === 'precio' ? 'selected' : ''}>Menor precio</option></select></label></div><div class="rejilla">${encontrados.slice((pagina - 1) * 6, pagina * 6).map(tarjeta).join('') || vacio('No encontramos coincidencias', 'Prueba otra ubicación o amplía tus filtros.', '<button class="boton" data-accion="limpiar">Ver todos los anuncios</button>')}</div>${paginas > 1 ? `<nav class="paginacion" aria-label="Páginas de resultados">${Array.from({ length: paginas }, (_, indice) => `<button class="boton" data-accion="pagina" data-id="${indice + 1}" ${pagina === indice + 1 ? 'aria-current="page"' : ''}>${indice + 1}</button>`).join('')}</nav>` : ''}</section></div>`;
  }
  /** Presenta una oferta exclusivamente publicada; las revisiones ocultas no se muestran por URL. @returns {string} Detalle o indisponibilidad. */
  function detalle(id) {
    const anuncio = estado.anuncios.find((item) => item.id === Number(id));
    if (!anuncio || anuncio.estado !== 'publicado') return vacio('Este anuncio no está disponible', 'Puede haberse pausado, vendido o retirado. Explora otras ofertas.');
    const categoria = estado.categorias.find((item) => item.id === anuncio.categoria);
    const vendedor = estado.personas[anuncio.vendedor];
    return `<a class="miga" href="#explorar">← Volver a explorar · ${escapar(categoria.nombre)}</a><section class="detalle"><div class="detalle-arte">${anuncio.fotos[0]?.url ? `<img class="detalle-foto" src="${escapar(anuncio.fotos[0].url)}" alt="${escapar(anuncio.titulo)}">` : arte(anuncio.ilustracion)}</div><div><div class="eyebrow">${escapar(anuncio.localidad)} · ${escapar(anuncio.departamento)}</div><h1>${escapar(anuncio.titulo)}</h1><div class="precio">${dinero(anuncio.precio)}</div><span class="estado">${escapar(anuncio.condicion)}</span> ${anuncio.negociable ? '<span class="estado cerrado">Precio negociable</span>' : ''}<p>${escapar(anuncio.descripcion)}</p><div class="detalle-acciones">${usuario()?.id === anuncio.vendedor ? `<a class="boton primario" href="#anuncios">Gestionar mi anuncio</a>` : `<button class="boton primario" data-accion="contactar" data-id="${anuncio.id}">Contactar al vendedor ↗</button>`}<button class="boton" data-accion="reportar-anuncio" data-id="${anuncio.id}">Reportar</button></div><p class="muted pequeno">La compra, el pago y la entrega se acuerdan entre las partes.</p><div class="perfil-resumen"><span class="avatar">${escapar(vendedor.nombre[0])}</span><div><strong>${escapar(vendedor.nombre)}</strong><p class="pequeno muted">${vendedor.perfil === 'empresa' ? 'Empresa' : 'Particular'} · Identidad comercial no certificada</p></div></div></div></section>`;
  }
  /** Solicita acceso simulado conservando el destino; nunca recoge contraseñas reales. @returns {string} Pantalla de acceso. */
  function acceso() {
    return `<section class="panel acceso"><div class="eyebrow">Un paso para conectar</div><h1 style="font-size:34px">Entra a la conversación.</h1><p>Con una cuenta puedes publicar, contactar y gestionar tus anuncios.</p><div class="nota">Acceso de demostración. No introduzcas credenciales reales: las cuentas siguientes son ficticias y tienen correo verificado.</div><button class="boton primario" data-accion="acceder" data-id="diego">Continuar como Diego · interesado</button><button class="boton" data-accion="acceder" data-id="ana">Continuar como Ana · vendedora</button><a class="boton" href="#explorar">Seguir explorando sin acceder</a></section>`;
  }
  /** Exige una cuenta activa para páginas privadas; redirige sin efectuar la acción pendiente. @returns {boolean} Acceso disponible. */
  function exigirCuenta(destino) {
    if (usuario()?.estado === 'activo' && usuario().verificado) return true;
    regresoAcceso = destino;
    ir('acceso');
    return false;
  }
  /** Prepara una copia de la oferta para no modificar un anuncio público mientras se escribe. @returns {boolean} Editor disponible. */
  function prepararEditor(id) {
    const numero = Number(id || 0);
    if (editor?.id === numero) return true;
    const original = estado.anuncios.find((item) => item.id === numero);
    if (numero && (!original || original.vendedor !== usuario()?.id || !['borrador', 'publicado', 'rechazado'].includes(original.estado))) return false;
    editor = original ? { ...original, tipoPerfil: usuario().perfil || 'particular', fotos: [...original.fotos], precioEntrada: original.precio == null ? '' : (original.precio / 100).toFixed(2) } : {
      id: 0, titulo: '', descripcion: '', categoria: '', subcategoria: '', precio: null, precioEntrada: '', condicion: '',
      departamento: '', localidad: '', fotos: [], negociable: false, estado: 'borrador', ilustracion: 'telefono', vendedor: usuario().id, tipoPerfil: usuario().perfil || 'particular'
    };
    erroresEditor = {};
    return true;
  }
  /** Vincula errores con sus campos para lectura asistida y navegación por teclado. @returns {string} Atributos de validación. */
  function atributosError(campo) { return erroresEditor[campo] ? `aria-invalid="true" aria-describedby="error-${campo}"` : ''; }
  /** Construye el mensaje de error de un campo sin interpolación insegura. @returns {string} Mensaje o cadena vacía. */
  function errorCampo(campo) { return erroresEditor[campo] ? `<span class="error-campo" id="error-${campo}">${escapar(erroresEditor[campo])}</span>` : ''; }
  /** Renderiza publicación y edición con los límites confirmados y fotos locales. @returns {string} Formulario completo. */
  function publicar(id) {
    if (!exigirCuenta(`publicar${id ? `/${id}` : ''}`)) return '';
    if (!prepararEditor(id)) return vacio('No puedes editar este anuncio', 'La cuenta o el estado del anuncio no permite esta acción.');
    const categoria = estado.categorias.find((item) => item.id === editor.categoria);
    const localidades = estado.ubicaciones.filter((item) => item.departamento === editor.departamento).map((item) => [item.localidad, item.localidad]);
    return `<header class="titulo-pagina"><div class="eyebrow">Dale una nueva historia</div><h1>${editor.id ? 'Editar anuncio' : 'Publica algo que vale la pena.'}</h1><p>Publicar es gratuito. Tu anuncio se revisará antes de aparecer en el catálogo.</p></header><div class="editor-layout"><section class="panel"><form id="publicacion" class="formulario" novalidate>${!usuario().perfil ? `<label>Tipo de vendedor<select name="tipoPerfil">${opciones([['particular', 'Particular'], ['empresa', 'Empresa']], editor.tipoPerfil, 'Selecciona')}</select><small>Se creará un perfil de demostración con tu nombre visible.</small></label>` : ''}
      <label>Título<input name="titulo" value="${escapar(editor.titulo)}" maxlength="100" ${atributosError('titulo')} placeholder="Por ejemplo: silla de madera para comedor">${errorCampo('titulo')}<small>Entre 10 y 100 caracteres.</small></label>
      <div class="dos-columnas"><label>Categoría<select name="categoria" ${atributosError('categoria')}>${opciones(estado.categorias.map((item) => [item.id, item.nombre]), editor.categoria, 'Selecciona') }</select>${errorCampo('categoria')}</label><label>Subcategoría<select name="subcategoria" ${atributosError('subcategoria')}>${opciones(categoria?.subcategorias || [], editor.subcategoria, 'Selecciona')}</select>${errorCampo('subcategoria')}</label></div>
      <label>Descripción<textarea name="descripcion" maxlength="5000" ${atributosError('descripcion')} placeholder="Describe características, medidas, accesorios y defectos conocidos.">${escapar(editor.descripcion)}</textarea>${errorCampo('descripcion')}<small>Entre 50 y 5.000 caracteres. No incluyas datos de contacto ni documentos.</small></label>
      <div class="dos-columnas"><label>Precio en Bs<input name="precioEntrada" inputmode="decimal" value="${escapar(editor.precioEntrada)}" ${atributosError('precio')} placeholder="0,00">${errorCampo('precio')}</label><label>Condición<select name="condicion" ${atributosError('condicion')}>${opciones([['nuevo', 'Nuevo'], ['usado', 'Usado'], ['reacondicionado', 'Reacondicionado']], editor.condicion, 'Selecciona')}</select>${errorCampo('condicion')}</label></div><label class="check"><input name="negociable" type="checkbox" ${editor.negociable ? 'checked' : ''}>Precio negociable, manteniendo el importe público</label>
      <div class="dos-columnas"><label>Departamento<select name="departamento">${opciones(estado.ubicaciones.map((item) => [item.departamento, item.departamento]), editor.departamento, 'Selecciona')}</select></label><label>Localidad<select name="localidad" ${atributosError('localidad')}>${opciones(localidades, editor.localidad, 'Selecciona')}</select>${errorCampo('localidad')}</label></div><p class="pequeno muted">Las localidades de esta simulación son ejemplos; la web tendrá cobertura nacional.</p>
      <label>Fotos del producto<input name="fotos" type="file" accept="image/jpeg,image/png,image/webp" multiple ${atributosError('fotos')}>${errorCampo('fotos')}<small>De 1 a 8 fotos. JPEG, PNG o WebP; hasta 5 MiB y 20 megapíxeles cada una. No se envían archivos en este prototipo.</small></label><div class="lista-fotos">${editor.fotos.map((foto, indice) => `<div class="miniatura">${foto.url ? `<img src="${escapar(foto.url)}" alt="Vista previa de ${escapar(foto.nombre)}">` : ''}<p>${indice === 0 ? 'Principal · ' : ''}${escapar(foto.nombre)}</p><button class="texto-boton" type="button" data-accion="quitar-foto" data-id="${indice}">Quitar</button></div>`).join('')}</div>
      ${editor.estado === 'publicado' ? '<div class="nota advertencia">Enviar cambios retirará temporalmente el anuncio público hasta que moderación apruebe la nueva versión.</div>' : ''}
      <div id="resumen-errores" role="alert">${Object.keys(erroresEditor).length ? '<p class="error-campo">Revisa los campos señalados antes de enviar.</p>' : ''}</div><div class="formulario-acciones"><button class="boton primario" type="submit" name="intencion" value="enviar" ${seleccionFotosEnCurso ? 'disabled' : ''}>${seleccionFotosEnCurso ? 'Validando fotos…' : 'Enviar a revisión'}</button>${editor.estado !== 'publicado' ? '<button class="boton" type="submit" name="intencion" value="guardar">Guardar borrador</button>' : ''}<a class="boton" href="#anuncios">Cancelar</a></div></form></section><aside class="consejos"><section class="panel"><div class="eyebrow">Una buena publicación</div><h2>Claridad que conecta.</h2><p>Fotografía el producto real y describe su estado sin ocultar defectos.</p><p>Elige una sola subcategoría y un precio que represente toda la oferta.</p><p>La conversación empieza dentro de TradeVector.</p></section><section class="panel"><h3>Revisión del anuncio</h3><p>Atendemos de lunes a miércoles, en sesiones de 2 horas. Las franjas exactas se definirán antes del piloto.</p><p>No hay atención humana programada de jueves a domingo.</p></section></aside></div>`;
  }
  /** Lee el formulario actual sin alterar la oferta pública hasta su envío. @returns {void} */
  function leerEditor(formulario) {
    if (!editor || !formulario) return;
    const datos = new FormData(formulario);
    for (const campo of ['titulo', 'descripcion', 'categoria', 'subcategoria', 'precioEntrada', 'condicion', 'departamento', 'localidad']) editor[campo] = String(datos.get(campo) || '');
    editor.precio = D.precioEnCentavos(editor.precioEntrada);
    editor.negociable = datos.has('negociable');
    if (datos.has('tipoPerfil')) editor.tipoPerfil = String(datos.get('tipoPerfil'));
  }
  /** Inspecciona formato real y dimensiones de una foto local; no publica ni sanea originales de producción. @returns {Promise<Object>} Metadatos y URL temporal. */
  async function inspeccionarFoto(archivo) {
    if (archivo.size > 5 * 1024 * 1024) throw new Error(`${archivo.name}: supera 5 MiB.`);
    const bytes = new Uint8Array(await archivo.slice(0, 12).arrayBuffer());
    const texto = String.fromCharCode(...bytes);
    const mime = bytes[0] === 255 && bytes[1] === 216 && bytes[2] === 255 ? 'image/jpeg'
      : bytes[0] === 137 && texto.slice(1, 4) === 'PNG' ? 'image/png'
        : texto.slice(0, 4) === 'RIFF' && texto.slice(8, 12) === 'WEBP' ? 'image/webp' : '';
    if (!mime || mime !== archivo.type) throw new Error(`${archivo.name}: formato no válido o incompatible con su contenido.`);
    const url = URL.createObjectURL(archivo);
    try {
      const imagen = new Image();
      imagen.src = url;
      await imagen.decode();
      if (imagen.naturalWidth * imagen.naturalHeight > 20000000) throw new Error(`${archivo.name}: supera 20 megapíxeles.`);
      return { nombre: archivo.name, url, mime, bytes: archivo.size };
    } catch (error) { URL.revokeObjectURL(url); throw error; }
  }
  /** Añade fotos válidas a la edición en curso y comunica errores sin enviar archivos. @returns {Promise<void>} */
  async function anadirFotos(archivos) {
    const editorInicial = editor;
    if (editor.fotos.length + archivos.length > 8) { erroresEditor.fotos = 'El máximo es de 8 fotos por anuncio.'; renderizar(); return; }
    seleccionFotosEnCurso = true;
    renderizar();
    const incorporadas = [];
    try {
      for (const archivo of archivos) incorporadas.push(await inspeccionarFoto(archivo));
      if (editor === editorInicial) { editor.fotos.push(...incorporadas); delete erroresEditor.fotos; }
      else incorporadas.forEach((foto) => URL.revokeObjectURL(foto.url));
    } catch (error) {
      incorporadas.forEach((foto) => URL.revokeObjectURL(foto.url));
      if (editor === editorInicial) erroresEditor.fotos = error.message || 'No pudimos leer la imagen.';
    } finally { seleccionFotosEnCurso = false; renderizar(); }
  }
  /** Guarda un borrador o aplica el envío validado y los cupos de revisión. @returns {void} */
  function guardarPublicacion(formulario, enviar) {
    if (!usuario() || !editor || seleccionFotosEnCurso) return;
    leerEditor(formulario);
    if (enviar) {
      erroresEditor = D.validarPublicacion(editor, estado.categorias, estado.ubicaciones);
      const cupo = D.motivoCupo(estado.anuncios, estado.solicitudes, usuario().id, editor.id, Date.now());
      if (cupo) erroresEditor.titulo = cupo;
      const siguiente = D.siguienteEstado(editor.estado === 'rechazado' ? 'borrador' : editor.estado, editor.estado === 'publicado' ? 'editar' : 'enviar', 'propietario');
      if (!siguiente) erroresEditor.titulo = 'El anuncio ya no admite este envío.';
      if (Object.keys(erroresEditor).length) { renderizar(); contenido.querySelector('[aria-invalid="true"]')?.focus(); return; }
    }
    if (!usuario().perfil) usuario().perfil = editor.tipoPerfil === 'empresa' ? 'empresa' : 'particular';
    const anterior = estado.anuncios.find((item) => item.id === editor.id);
    if (anterior && anterior.vendedor !== usuario().id) { avisar('No puedes modificar este anuncio.'); return; }
    const id = editor.id || Math.max(...estado.anuncios.map((item) => item.id)) + 1;
    const nuevo = { ...editor, id, creado: id, vendedor: usuario().id, estado: enviar ? 'en_revision' : 'borrador', motivo: '', ilustracion: editor.categoria === 'ROP' ? 'chaqueta' : editor.categoria === 'HOG' ? 'silla' : 'telefono' };
    estado.historial.push({ anuncio: id, desde: anterior?.estado || 'nuevo', hasta: nuevo.estado, actor: usuario().id });
    if (anterior) estado.anuncios[estado.anuncios.indexOf(anterior)] = nuevo;
    else estado.anuncios.push(nuevo);
    if (enviar) estado.solicitudes.push({ usuario: usuario().id, fecha: Date.now(), anuncio: id });
    editor = null;
    erroresEditor = {};
    ir('anuncios');
    avisar(enviar ? 'Anuncio enviado a revisión. Aún no aparece públicamente.' : 'Borrador guardado en esta simulación.');
  }
  /** Muestra solo ofertas de la cuenta seleccionada y sus acciones válidas. @returns {string} Gestión privada. */
  function misAnuncios() {
    if (!exigirCuenta('anuncios')) return '';
    const propios = estado.anuncios.filter((item) => item.vendedor === usuario().id).sort((a, b) => b.creado - a.creado);
    return `<header class="titulo-pagina"><div class="eyebrow">Tu espacio</div><h1>Mis anuncios</h1><p>Publica, mantén la disponibilidad al día y revisa el estado de tus ofertas.</p></header><div class="resultados-cabecera"><p class="muted">${propios.length} ${propios.length === 1 ? 'anuncio propio' : 'anuncios propios'} · máximo 20 activos</p><a class="boton primario" href="#publicar">＋ Crear anuncio</a></div><section class="lista">${propios.map((item) => `<article class="fila-anuncio"><div class="fila-ilustracion">${arte(item.ilustracion)}</div><div class="fila-cuerpo">${estadoVisible(item.estado)}<h2>${escapar(item.titulo || 'Sin título')}</h2><p class="pequeno muted">${dinero(item.precio)} · ${escapar(item.localidad || 'Sin ubicación')}</p>${item.motivo ? `<p class="error-campo">${escapar(item.motivo)}</p>` : ''}<div class="acciones">${['borrador', 'publicado', 'rechazado'].includes(item.estado) ? `<a class="boton" href="#publicar/${item.id}">${item.estado === 'rechazado' ? 'Corregir' : 'Editar'}</a>` : ''}${item.estado === 'en_revision' ? `<button class="boton" data-accion="estado" data-tipo="corregir" data-id="${item.id}">Retirar solicitud</button>` : ''}${item.estado === 'publicado' ? `<a class="boton" href="#detalle/${item.id}">Ver anuncio</a><button class="boton" data-accion="estado" data-tipo="pausar" data-id="${item.id}">Pausar</button>` : ''}${item.estado === 'pausado' ? `<button class="boton" data-accion="estado" data-tipo="enviar" data-id="${item.id}">Reenviar a revisión</button>` : ''}${['publicado', 'pausado'].includes(item.estado) ? `<button class="boton" data-accion="estado" data-tipo="vender" data-id="${item.id}">Marcar vendido</button>` : ''}</div></div></article>`).join('') || vacio('Tu primera publicación empieza aquí', 'Crea un anuncio y lo revisaremos antes de mostrarlo.', '<a class="boton primario" href="#publicar">Crear anuncio</a>')}</section>`;
  }
  /** Abre o recupera el contacto; la conversación nueva se persiste al enviar su primer texto. @returns {void} */
  function contactar(id) {
    if (!exigirCuenta(`contactar/${id}`)) return;
    const anuncio = estado.anuncios.find((item) => item.id === Number(id));
    const motivo = D.motivoContacto(anuncio, usuario(), estado.personas, estado.bloqueos);
    if (motivo) { avisar(motivo); return; }
    const existente = estado.conversaciones.find((item) => item.anuncio === anuncio.id && item.interesado === usuario().id);
    ir(`mensajes/${existente ? existente.id : `nuevo-${anuncio.id}`}`);
  }
  /** Resuelve conversaciones existentes autorizadas o un contacto aún sin persistir. @returns {Object|null} Contexto privado. */
  function resolverConversacion(parametro) {
    if (String(parametro).startsWith('nuevo-')) {
      const anuncio = estado.anuncios.find((item) => item.id === Number(parametro.slice(6)));
      if (D.motivoContacto(anuncio, usuario(), estado.personas, estado.bloqueos)) return null;
      return { id: 0, anuncio: anuncio.id, interesado: usuario().id, vendedor: anuncio.vendedor, titulo: anuncio.titulo, mensajes: [] };
    }
    const conversacion = estado.conversaciones.find((item) => item.id === Number(parametro));
    return conversacion && D.puedeLeerConversacion(conversacion, usuario()) ? conversacion : null;
  }
  /** Renderiza únicamente conversaciones de la cuenta y el contexto mínimo de una oferta cerrada. @returns {string} Bandeja y chat. */
  function mensajes(parametro) {
    if (!exigirCuenta(`mensajes${parametro ? `/${parametro}` : ''}`)) return '';
    const propias = estado.conversaciones.filter((item) => D.puedeLeerConversacion(item, usuario()));
    const conversacion = parametro ? resolverConversacion(parametro) : propias[0];
    if (parametro && !conversacion) return vacio('Conversación no disponible', 'La cuenta seleccionada no tiene acceso a este recurso.', '<a class="boton" href="#mensajes">Volver a mi bandeja</a>');
    const anuncio = estado.anuncios.find((item) => item.id === conversacion?.anuncio);
    const motivo = conversacion ? D.motivoEnvio(conversacion, usuario(), estado.personas, estado.bloqueos) : '';
    const otro = conversacion && (conversacion.interesado === usuario().id ? conversacion.vendedor : conversacion.interesado);
    const bloqueoPropio = otro && estado.bloqueos.some((item) => item.de === usuario().id && item.a === otro);
    return `<header class="titulo-pagina"><div class="eyebrow">Conversaciones que conectan</div><h1>Mensajes</h1><p>Solo tú y la otra persona podéis consultar vuestra conversación.</p></header><section class="mensajeria"><aside class="bandeja"><h2>Tu bandeja</h2>${propias.map((item) => `<a class="conversacion-enlace ${item.id === conversacion?.id ? 'activa' : ''}" href="#mensajes/${item.id}"><strong>${escapar(nombre(item.interesado === usuario().id ? item.vendedor : item.interesado))}</strong><p>${escapar(item.titulo)}</p></a>`).join('') || '<p class="pequeno muted">Aún no tienes conversaciones guardadas. Se crean al enviar el primer mensaje.</p>'}</aside><div class="chat">${conversacion ? `<header class="chat-cabecera"><div><h2>${escapar(nombre(otro))}</h2><p class="pequeno muted">${escapar(conversacion.titulo)}</p></div><button class="boton ${bloqueoPropio ? '' : 'peligro'}" data-accion="bloquear" data-id="${conversacion.id}" data-contacto="${escapar(parametro || conversacion.id)}">${bloqueoPropio ? 'Desbloquear' : 'Bloquear'}</button></header>${anuncio?.estado !== 'publicado' ? '<div class="nota advertencia">El anuncio ya no está disponible. Conservas el historial y puedes continuar si no existe bloqueo o suspensión.</div>' : ''}<div class="chat-mensajes">${conversacion.mensajes.map((item) => `<article class="mensaje ${item.autor === usuario().id ? 'propio' : ''}"><p>${escapar(item.texto)}</p><small>${escapar(nombre(item.autor))} · ${escapar(item.hora)} · Enviado</small><button class="texto-boton" data-accion="reportar-mensaje" data-id="${item.id}" data-conversacion="${conversacion.id}">Reportar mensaje</button></article>`).join('') || '<p class="muted">Saluda y pregunta por el producto. El primer mensaje guardará la conversación.</p>'}</div>${motivo ? `<p class="nota advertencia" role="status">${escapar(motivo)}</p>` : ''}<form class="enviar-mensaje" id="mensaje" data-contacto="${escapar(parametro || conversacion.id)}"><label for="texto-mensaje" hidden>Tu mensaje</label><textarea id="texto-mensaje" name="texto" placeholder="Escribe un mensaje…" maxlength="2000" required ${motivo ? 'disabled' : ''}></textarea><button class="boton primario" type="submit" ${motivo ? 'disabled' : ''}>Enviar ↗</button></form>` : vacio('Una buena conversación empieza con un hola', 'Encuentra un producto y contacta a su vendedor.')}</div></section>`;
  }
  /** Persiste un texto una sola vez dentro de la interacción local actual. @returns {void} */
  function enviarMensaje(formulario) {
    const contexto = formulario.dataset.contacto;
    let conversacion = resolverConversacion(contexto);
    if (!conversacion) { avisar('La conversación ya no está disponible.'); return; }
    const motivo = D.motivoEnvio(conversacion, usuario(), estado.personas, estado.bloqueos);
    const texto = String(new FormData(formulario).get('texto') || '').trim();
    if (motivo || !texto || texto.length > 2000) { avisar(motivo || 'Escribe un mensaje de hasta 2.000 caracteres.'); return; }
    if (!conversacion.id) {
      const anuncio = estado.anuncios.find((item) => item.id === conversacion.anuncio);
      const nuevoMotivo = D.motivoContacto(anuncio, usuario(), estado.personas, estado.bloqueos);
      if (nuevoMotivo) { avisar(nuevoMotivo); return; }
      const existente = estado.conversaciones.find((item) => item.anuncio === conversacion.anuncio && item.interesado === usuario().id);
      if (existente) conversacion = existente;
      else { conversacion.id = Math.max(0, ...estado.conversaciones.map((item) => item.id)) + 1; estado.conversaciones.push(conversacion); }
    }
    const id = Math.max(0, ...estado.conversaciones.flatMap((item) => item.mensajes.map((mensaje) => mensaje.id))) + 1;
    conversacion.mensajes.push({ id, autor: usuario().id, texto, hora: new Date().toLocaleTimeString('es', { hour: '2-digit', minute: '2-digit' }) });
    ir(`mensajes/${conversacion.id}`);
    avisar('Mensaje guardado en la simulación.');
  }
  /** Renderiza colas autorizadas y evidencias mínimas, sin acceder a bandejas ajenas. @returns {string} Panel de moderación. */
  function moderacion() {
    if (!usuario()?.moderador || usuario().estado !== 'activo') return vacio('Acceso restringido', 'Esta vista requiere permiso de moderación. Elige el perfil de revisión en la barra del prototipo para explorarla.');
    const pendientes = estado.anuncios.filter((item) => item.estado === 'en_revision');
    return `<header class="titulo-pagina"><div class="eyebrow">Cuidado de la comunidad</div><h1>Moderación</h1><p>Revisa ofertas y atiende reportes con motivos claros. No existe acceso general a conversaciones privadas.</p></header><div class="nota">Atención: lunes a miércoles, sesiones de 2 horas. Objetivo interno: primera actuación en dos sesiones programadas; franjas exactas pendientes.</div><section class="panel"><h2>Solicitudes de publicación · ${pendientes.length}</h2><div class="lista">${pendientes.map((item) => `<article class="fila-anuncio"><div class="fila-ilustracion">${arte(item.ilustracion)}</div><div class="fila-cuerpo"><h3>${escapar(item.titulo)}</h3><p class="pequeno">${escapar(item.descripcion)}</p><p class="pequeno muted">${escapar(item.subcategoria)} · ${dinero(item.precio)} · ${escapar(item.condicion)} · ${escapar(item.localidad)} · ${item.fotos.length} foto(s)</p><details><summary>Revisar imágenes de la oferta</summary><div class="fotos-revision">${item.fotos.map((foto, indice) => foto.url ? `<img src="${escapar(foto.url)}" alt="Imagen ${indice + 1} de ${escapar(item.titulo)}">` : `<div>${arte(item.ilustracion)}<p class="pequeno">Ilustración de demostración</p></div>`).join('')}</div></details><div class="acciones"><button class="boton primario" data-accion="estado" data-tipo="aprobar" data-id="${item.id}">Aprobar</button><button class="boton peligro" data-accion="rechazar" data-id="${item.id}">Rechazar con motivo</button></div></div></article>`).join('') || '<p class="muted">No hay solicitudes pendientes.</p>'}</div></section><section class="panel" style="margin-top:24px"><h2>Reportes · ${estado.reportes.length}</h2><div class="lista">${estado.reportes.map((reporte) => `<article><span class="estado">${escapar(reporte.estado)}</span><h3 style="margin-top:10px">${escapar(reporte.objetivo)}</h3><p>${escapar(reporte.detalles)}</p>${reporte.evidencia ? `<div class="nota"><strong>Único mensaje reportado</strong><p>${escapar(reporte.evidencia)}</p><small>El resto de la conversación no es accesible desde este caso.</small></div>` : ''}${reporte.motivoResolucion ? `<p class="pequeno">Decisión: ${escapar(reporte.motivoResolucion)}</p>` : ''}<div class="acciones" style="margin-top:12px">${reporte.estado === 'nuevo' ? `<button class="boton" data-accion="evaluar" data-id="${reporte.id}">Registrar primera evaluación · prioridad normal</button>` : ''}${reporte.estado !== 'resuelto' ? `<button class="boton" data-accion="resolver" data-id="${reporte.id}">Resolver con motivo</button>` : ''}${reporte.anuncio && estado.anuncios.find((item) => item.id === reporte.anuncio)?.estado === 'publicado' ? `<button class="boton peligro" data-accion="retirar" data-id="${reporte.anuncio}">Retirar anuncio con motivo</button>` : ''}</div></article>`).join('') || '<p class="muted">No hay reportes. No se muestra texto de conversaciones no reportadas.</p>'}</div></section>`;
  }
  /** Explica reglas y cobertura reales de la planificación sin inventar un canal de soporte. @returns {string} Centro de ayuda del prototipo. */
  function ayuda() {
    return `<header class="titulo-pagina"><div class="eyebrow">Para una comunidad más clara</div><h1>Comprar empieza conversando.</h1><p>Estas son las bases del piloto. Los pagos y la entrega se acuerdan directamente entre las partes.</p></header><div class="ayuda"><section class="panel"><h2>Publica con claridad</h2><p>Productos físicos en Tecnología, Ropa y Hogar. Elige una de las 24 subcategorías y describe el estado y los defectos.</p><p>Precio público en BOB, de 1 a 8 fotos y revisión antes de publicar. No se admiten duplicados, ofertas fraudulentas ni productos excluidos.</p><a class="boton" href="#publicar">Preparar anuncio</a></section><section class="panel"><h2>Atención del piloto</h2><p>Lunes, martes y miércoles: sesiones de 2 horas. Las franjas exactas y el canal de soporte se fijarán antes de abrir el piloto.</p><p>De jueves a domingo no hay atención humana programada. Puedes registrar un reporte para las siguientes sesiones.</p></section><section class="panel"><h2>Tu conversación es privada</h2><p>Escribe dentro de la web sin publicar correo, teléfono, dirección exacta o documentos. Puedes bloquear a otra cuenta o reportar un mensaje.</p><p>Moderación consulta la evidencia mínima del reporte, sin acceso general a las conversaciones.</p></section><section class="panel"><h2>Una simulación, sin pagos</h2><p>Los productos y las cuentas de esta versión son ficticios. Nada se envía fuera de esta pestaña. Al recargar, se reinicia la demostración.</p><p>El piloto medirá anuncios y contactos; no presenta conversaciones como ventas verificadas.</p></section></div>`;
  }
  /** Abre un diálogo con propósito único y motivo obligatorio cuando corresponde. @returns {void} */
  function abrirDialogo(tipo, id, extra = {}) {
    accionDialogo = { tipo, id, ...extra };
    const titulos = { reportar: 'Reportar contenido', rechazar: 'Rechazar publicación', retirar: 'Retirar anuncio', resolver: 'Resolver reporte', confirmar: 'Confirmar cambio' };
    document.getElementById('dialogo-contenido').innerHTML = `<h2 id="dialogo-titulo">${titulos[tipo]}</h2><form id="accion-dialogo" class="formulario">${tipo === 'confirmar' ? `<p>${escapar(extra.texto)}</p>` : '<label>Motivo<textarea name="motivo" minlength="10" maxlength="1000" required placeholder="Explica el motivo en al menos 10 caracteres."></textarea></label>'}<div class="acciones"><button class="boton ${tipo === 'confirmar' ? 'primario' : 'peligro'}" type="submit">${tipo === 'confirmar' ? 'Confirmar' : 'Guardar'}</button><button class="boton" type="button" data-accion="cerrar-dialogo">Cancelar</button></div></form>`;
    dialogo.showModal();
  }
  /** Aplica una transición tras revalidar identidad, estado, oferta y cupos. @returns {boolean} Acción realizada. */
  function cambiarEstado(id, accion, motivo = '') {
    const anuncio = estado.anuncios.find((item) => item.id === Number(id));
    const cuenta = usuario();
    if (!anuncio || !cuenta || cuenta.estado !== 'activo') return false;
    const relacion = cuenta.moderador && ['aprobar', 'rechazar', 'retirar', 'revisar'].includes(accion) ? 'moderador' : anuncio.vendedor === cuenta.id ? 'propietario' : 'otro';
    const siguiente = D.siguienteEstado(anuncio.estado, accion, relacion);
    if (!siguiente) { avisar('La cuenta o el estado actual no permiten esa acción.'); return false; }
    if (['enviar', 'aprobar', 'revisar'].includes(accion)) {
      const errores = D.validarPublicacion(anuncio, estado.categorias, estado.ubicaciones);
      if (Object.keys(errores).length) { avisar('La oferta no está completa o contiene campos inválidos.'); return false; }
    }
    if (siguiente === 'en_revision') {
      const cupo = D.motivoCupo(estado.anuncios, estado.solicitudes, anuncio.vendedor, anuncio.id, Date.now());
      if (cupo) { avisar(cupo); return false; }
      estado.solicitudes.push({ usuario: anuncio.vendedor, fecha: Date.now(), anuncio: anuncio.id });
    }
    if (['rechazar', 'retirar'].includes(accion) && motivo.trim().length < 10) return false;
    estado.historial.push({ anuncio: anuncio.id, desde: anuncio.estado, hasta: siguiente, actor: cuenta.id, motivo });
    anuncio.estado = siguiente;
    anuncio.motivo = motivo;
    editor = null;
    renderizar();
    avisar('Estado actualizado en la simulación.');
    return true;
  }
  /** Registra la acción del diálogo sin conceder permisos por la mera presencia del formulario. @returns {void} */
  function ejecutarDialogo(formulario) {
    const accion = accionDialogo;
    if (!accion || !usuario()) return;
    const motivo = String(new FormData(formulario).get('motivo') || '').trim();
    if (accion.tipo !== 'confirmar' && motivo.length < 10) return;
    let realizada = false;
    if (['rechazar', 'retirar'].includes(accion.tipo)) realizada = cambiarEstado(accion.id, accion.tipo, motivo);
    else if (accion.tipo === 'confirmar') realizada = cambiarEstado(accion.id, accion.transicion);
    else if (accion.tipo === 'resolver' && usuario().moderador) {
      const reporte = estado.reportes.find((item) => item.id === accion.id);
      if (reporte) { reporte.estado = 'resuelto'; reporte.motivoResolucion = motivo; realizada = true; }
    } else if (accion.tipo === 'reportar') {
      if (accion.conversacion) {
        const conversacion = resolverConversacion(accion.conversacion);
        if (!conversacion?.mensajes.some((item) => item.id === accion.id)) return;
      } else if (estado.anuncios.find((item) => item.id === accion.id)?.estado !== 'publicado') return;
      estado.reportes.push({ id: estado.reportes.length + 1, objetivo: accion.objetivo, detalles: motivo, evidencia: accion.evidencia || '', anuncio: accion.conversacion ? null : accion.id, estado: 'nuevo' });
      realizada = true;
    }
    if (realizada) { dialogo.close(); accionDialogo = null; renderizar(); avisar('Acción registrada en esta simulación.'); }
  }
  /** Renderiza la ruta actual, actualiza navegación y traslada foco en cambios de página. @returns {void} */
  function renderizar(enfocar = false) {
    const [segmento, parametro] = location.hash.slice(1).split('/');
    const ruta = segmento || 'explorar';
    const vistas = { explorar, detalle: () => detalle(parametro), acceso, publicar: () => publicar(parametro), anuncios: misAnuncios,
      mensajes: () => mensajes(parametro), moderacion, ayuda };
    document.getElementById('perfil-demo').value = personaId;
    document.getElementById('nav-moderacion').hidden = !usuario()?.moderador;
    for (const enlace of document.querySelectorAll('[data-nav]')) {
      if (enlace.dataset.nav === ruta) enlace.setAttribute('aria-current', 'page');
      else enlace.removeAttribute('aria-current');
    }
    if (ruta === 'contactar') { contactar(parametro); return; }
    contenido.innerHTML = vistas[ruta] ? vistas[ruta]() : vacio('No encontramos esa página', 'Vuelve a explorar el catálogo.');
    if (enfocar) { contenido.focus({ preventScroll: true }); window.scrollTo({ top: 0 }); }
  }
  /** Despacha acciones declarativas y comprueba permisos antes de cada mutación. @returns {void} */
  function manejarAccion(evento) {
    const boton = evento.target.closest('[data-accion]');
    if (!boton) return;
    const { accion, id, tipo } = boton.dataset;
    if (accion === 'categoria') { filtros.categoria = id; filtros.subcategoria = ''; pagina = 1; renderizar(); }
    else if (accion === 'limpiar') { filtros = {}; pagina = 1; renderizar(); }
    else if (accion === 'pagina') { pagina = Number(id); renderizar(); }
    else if (accion === 'contactar') contactar(id);
    else if (accion === 'acceder') { personaId = id; ir(regresoAcceso); }
    else if (accion === 'quitar-foto' && editor) { editor.fotos.splice(Number(id), 1); renderizar(); }
    else if (accion === 'cerrar-dialogo') { dialogo.close(); accionDialogo = null; }
    else if (accion === 'estado') {
      if (['pausar', 'vender', 'corregir'].includes(tipo)) abrirDialogo('confirmar', Number(id), { transicion: tipo, texto: tipo === 'vender' ? 'El anuncio dejará de ser público y no podrás reactivarlo como vendido.' : 'El anuncio dejará de estar disponible públicamente o saldrá de la cola de revisión. Las conversaciones existentes se conservan.' });
      else cambiarEstado(id, tipo);
    } else if (['rechazar', 'retirar', 'resolver'].includes(accion) && usuario()?.moderador) abrirDialogo(accion, Number(id));
    else if (accion === 'evaluar' && usuario()?.moderador) {
      const reporte = estado.reportes.find((item) => item.id === Number(id));
      if (reporte?.estado === 'nuevo') { reporte.estado = 'evaluado'; reporte.primeraEvaluacion = Date.now(); reporte.prioridad = 'normal'; renderizar(); avisar('Primera evaluación y prioridad registradas.'); }
    } else if (accion === 'reportar-anuncio') {
      if (exigirCuenta(`detalle/${id}`)) abrirDialogo('reportar', Number(id), { objetivo: 'Reporte de anuncio' });
    } else if (accion === 'reportar-mensaje') {
      const conversacion = resolverConversacion(boton.dataset.conversacion);
      const mensaje = conversacion?.mensajes.find((item) => item.id === Number(id));
      if (mensaje) abrirDialogo('reportar', Number(id), { conversacion: String(conversacion.id), objetivo: 'Reporte de mensaje', evidencia: mensaje.texto });
    } else if (accion === 'bloquear') {
      const conversacion = resolverConversacion(boton.dataset.contacto);
      if (!conversacion || !usuario()) return;
      const otro = conversacion.interesado === usuario().id ? conversacion.vendedor : conversacion.interesado;
      const indice = estado.bloqueos.findIndex((item) => item.de === usuario().id && item.a === otro);
      if (indice >= 0) estado.bloqueos.splice(indice, 1);
      else estado.bloqueos.push({ de: usuario().id, a: otro });
      renderizar(); avisar(indice >= 0 ? 'Tu bloqueo se ha retirado.' : 'Cuenta bloqueada: no se permiten nuevos mensajes entre ambos.');
    }
  }
  /** Libera recursos temporales y restaura los datos ficticios de la sesión. @returns {void} */
  function reiniciar() {
    const urls = new Set([...estado.anuncios.flatMap((item) => item.fotos), ...(editor?.fotos || [])].map((item) => item.url).filter(Boolean));
    for (const url of urls) URL.revokeObjectURL(url);
    estado = structuredClone(inicial); personaId = 'visitante'; filtros = {}; pagina = 1; editor = null; erroresEditor = {};
    dialogo.close(); accionDialogo = null; ir('explorar'); avisar('Datos de demostración restaurados.');
  }

  document.addEventListener('click', manejarAccion);
  document.addEventListener('submit', (evento) => {
    if (!['busqueda', 'publicacion', 'mensaje', 'accion-dialogo'].includes(evento.target.id)) return;
    evento.preventDefault();
    if (evento.target.id === 'busqueda') { filtros.texto = String(new FormData(evento.target).get('texto') || ''); pagina = 1; renderizar(); }
    if (evento.target.id === 'publicacion') guardarPublicacion(evento.target, evento.submitter?.value === 'enviar');
    if (evento.target.id === 'mensaje') enviarMensaje(evento.target);
    if (evento.target.id === 'accion-dialogo') ejecutarDialogo(evento.target);
  });
  document.addEventListener('input', (evento) => {
    if (evento.target.closest('#publicacion') && evento.target.type !== 'file') leerEditor(document.getElementById('publicacion'));
  });
  document.addEventListener('change', (evento) => {
    const campo = evento.target;
    if (campo.dataset.filtro) {
      filtros[campo.dataset.filtro] = campo.value;
      if (campo.dataset.filtro === 'departamento') filtros.localidad = '';
      pagina = 1; renderizar();
    } else if (campo.dataset.precio) {
      const valor = campo.value.trim();
      const precio = D.precioEnCentavos(valor);
      if (valor && precio == null) { avisar('El filtro de precio debe ser positivo y tener hasta dos decimales.'); campo.setAttribute('aria-invalid', 'true'); return; }
      filtros[campo.dataset.precio] = precio;
      if (filtros.minimo && filtros.maximo && filtros.minimo > filtros.maximo) { avisar('El precio mínimo supera al máximo.'); }
      pagina = 1; renderizar();
    } else if (campo.closest('#publicacion')) {
      leerEditor(document.getElementById('publicacion'));
      if (campo.name === 'categoria') { editor.subcategoria = ''; renderizar(); }
      else if (campo.name === 'departamento') { editor.localidad = ''; renderizar(); }
      else if (campo.name === 'fotos') anadirFotos(Array.from(campo.files));
    }
  });
  document.getElementById('perfil-demo').addEventListener('change', (evento) => {
    personaId = evento.target.value; editor = null; erroresEditor = {}; dialogo.close(); accionDialogo = null; renderizar();
  });
  document.getElementById('reiniciar').addEventListener('click', reiniciar);
  // El enlace de salto mueve el foco sin confundirse con una ruta del prototipo.
  document.querySelector('.salto').addEventListener('click', (evento) => { evento.preventDefault(); contenido.focus(); });
  window.addEventListener('hashchange', () => renderizar(true));
  renderizar();
})();
