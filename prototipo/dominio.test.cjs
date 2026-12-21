/**
 * Escenarios de negocio del prototipo, ejecutables con node --test.
 * Verifican contratos e invariantes; no acreditan seguridad del futuro backend.
 */
const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const contexto = vm.createContext({});
vm.runInContext(fs.readFileSync(path.join(__dirname, 'datos.js'), 'utf8'), contexto);
vm.runInContext(fs.readFileSync(path.join(__dirname, 'dominio.js'), 'utf8'), contexto);
const D = contexto.TradeVectorDominio;
const datos = contexto.TradeVectorDatos;

test('el catálogo conserva las 24 subcategorías aceptadas en la documentación', () => {
  const documento = fs.readFileSync(path.join(__dirname, '../docs/fase-1/catalogo-categorias.md'), 'utf8');
  const filas = [...documento.matchAll(/^\| ((?:TEC|ROP|HOG)-\d{2}) \| ([^|]+) \|/gm)];
  const esperadas = filas.map((fila) => [fila[1], fila[2].trim()]);
  const actuales = JSON.parse(JSON.stringify(datos.categorias.flatMap((categoria) => categoria.subcategorias)));
  assert.equal(actuales.length, 24);
  assert.deepEqual(actuales, esperadas);
});

test('la búsqueda nunca incluye borradores, rechazos o solicitudes de revisión', () => {
  const visibles = D.filtrarAnuncios(datos.anuncios, {});
  assert.equal(visibles.length, 9);
  assert.ok(visibles.every((anuncio) => anuncio.estado === 'publicado'));
  assert.equal(D.filtrarAnuncios(datos.anuncios, { texto: 'estanteria' }).length, 0);
});

test('la combinación de texto, subcategoría, departamento y precio delimita resultados', () => {
  const resultados = D.filtrarAnuncios(datos.anuncios, { texto: 'galaxy', categoria: 'TEC', subcategoria: 'TEC-01', departamento: 'La Paz', minimo: 100000, maximo: 150000 });
  assert.equal(resultados.length, 1);
  assert.equal(resultados[0].id, 1);
  assert.equal(D.filtrarAnuncios(datos.anuncios, { categoria: 'ROP', subcategoria: 'TEC-01' }).length, 0);
});

test('el precio conserva centavos y rechaza redondeos, cero, exponentes o desbordamiento', () => {
  assert.equal(D.precioEnCentavos('10,01'), 1001);
  assert.equal(D.precioEnCentavos('1450.50'), 145050);
  for (const invalido of ['0', '-1', '0.001', '12.345', '1e3', 'abc', '999999999999999999999']) assert.equal(D.precioEnCentavos(invalido), null);
});

test('enviar exige oferta completa, subcategoría compatible y fotografías', () => {
  const original = datos.anuncios[0];
  assert.equal(Object.keys(D.validarPublicacion(original, datos.categorias, datos.ubicaciones)).length, 0);
  const errores = D.validarPublicacion({ ...original, titulo: 'Corto', descripcion: '', subcategoria: 'ROP-01', precio: null, fotos: [] }, datos.categorias, datos.ubicaciones);
  for (const campo of ['titulo', 'descripcion', 'subcategoria', 'precio', 'fotos']) assert.ok(errores[campo]);
});

test('reacondicionado no se admite en ropa ni muebles', () => {
  for (const indice of [3, 6]) assert.ok(D.validarPublicacion({ ...datos.anuncios[indice], condicion: 'reacondicionado' }, datos.categorias, datos.ubicaciones).condicion);
  assert.equal(D.validarPublicacion({ ...datos.anuncios[0], condicion: 'reacondicionado' }, datos.categorias, datos.ubicaciones).condicion, undefined);
});

test('un propietario no aprueba sus ofertas y un vendido no se reactiva', () => {
  assert.equal(D.siguienteEstado('en_revision', 'aprobar', 'propietario'), null);
  assert.equal(D.siguienteEstado('en_revision', 'aprobar', 'moderador'), 'publicado');
  assert.equal(D.siguienteEstado('publicado', 'editar', 'propietario'), 'en_revision');
  assert.equal(D.siguienteEstado('vendido', 'enviar', 'propietario'), null);
  assert.equal(D.siguienteEstado('publicado', 'pausar', 'otro'), null);
});

test('un tercero o moderador no obtiene acceso general a conversaciones', () => {
  const conversacion = datos.conversaciones[0];
  assert.equal(D.puedeLeerConversacion(conversacion, datos.personas.diego), true);
  assert.equal(D.puedeLeerConversacion(conversacion, datos.personas.ana), true);
  assert.equal(D.puedeLeerConversacion(conversacion, datos.personas.luz), false);
  assert.equal(D.puedeLeerConversacion(conversacion, datos.personas.bruno), false);
  assert.equal(D.puedeLeerConversacion(conversacion, null), false);
});

test('un bloqueo en cualquiera de las direcciones impide enviar y contactar', () => {
  const conversacion = datos.conversaciones[0];
  for (const bloqueo of [{ de: 'diego', a: 'ana' }, { de: 'ana', a: 'diego' }]) {
    assert.notEqual(D.motivoEnvio(conversacion, datos.personas.diego, datos.personas, [bloqueo]), '');
    assert.notEqual(D.motivoContacto(datos.anuncios[0], datos.personas.diego, datos.personas, [bloqueo]), '');
  }
});

test('un anuncio cerrado no permite nuevos contactos, pero no borra el historial', () => {
  const cerrado = { ...datos.anuncios[0], estado: 'pausado' };
  assert.notEqual(D.motivoContacto(cerrado, datos.personas.diego, datos.personas, []), '');
  assert.equal(D.puedeLeerConversacion(datos.conversaciones[0], datos.personas.diego), true);
  assert.equal(D.motivoEnvio(datos.conversaciones[0], datos.personas.diego, datos.personas, []), '');
  assert.notEqual(D.motivoContacto(datos.anuncios[0], datos.personas.ana, datos.personas, []), '');
});

test('suspender a un participante impide nuevos mensajes', () => {
  const personas = { ...datos.personas, ana: { ...datos.personas.ana, estado: 'suspendido' } };
  assert.notEqual(D.motivoEnvio(datos.conversaciones[0], datos.personas.diego, personas, []), '');
});

test('el cupo activo no cuenta dos veces un anuncio ya activo y cuenta los pausados', () => {
  const anuncios = Array.from({ length: 20 }, (_, indice) => ({ id: indice + 1, vendedor: 'ana', estado: indice % 2 ? 'pausado' : 'publicado' }));
  assert.equal(D.motivoCupo(anuncios, [], 'ana', 1, 100000000), '');
  assert.notEqual(D.motivoCupo(anuncios, [], 'ana', 0, 100000000), '');
});

test('la ventana móvil cuenta reenvíos y deja vencer solicitudes de más de 24 horas', () => {
  const ahora = 100000000;
  const recientes = Array.from({ length: 10 }, (_, indice) => ({ usuario: 'ana', fecha: ahora - indice * 1000 }));
  assert.notEqual(D.motivoCupo([], recientes, 'ana', 0, ahora), '');
  assert.equal(D.motivoCupo([], [{ usuario: 'ana', fecha: ahora - 86400001 }], 'ana', 0, ahora), '');
});

test('la atención del jueves vence al final del martes y el miércoles durante sesión vence el lunes', () => {
  const sesiones = [
    { inicio: Date.parse('2027-01-04T14:00:00Z'), fin: Date.parse('2027-01-04T16:00:00Z') },
    { inicio: Date.parse('2027-01-05T14:00:00Z'), fin: Date.parse('2027-01-05T16:00:00Z') }
  ];
  assert.equal(D.vencimientoAtencion(Date.parse('2026-12-31T15:00:00Z'), sesiones), sesiones[1].fin);
  const miercoles = { inicio: Date.parse('2026-12-30T14:00:00Z'), fin: Date.parse('2026-12-30T16:00:00Z') };
  assert.equal(D.vencimientoAtencion(Date.parse('2026-12-30T15:00:00Z'), [miercoles, ...sesiones]), sesiones[0].fin);
  assert.equal(D.vencimientoAtencion(miercoles.fin, [miercoles, ...sesiones]), sesiones[1].fin);
  assert.equal(D.vencimientoAtencion(miercoles.fin, [sesiones[0]]), null);
});
