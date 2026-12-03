(function () {
  'use strict';
  var cfg = window.STEAM_EDITOR;
  if (!cfg) return;

  var pantallas = Array.from(document.querySelectorAll('section.pantalla'));
  var estados = new Map();
  var selector = [
    '.enc h2', '.hero-titulo h1', '.hero > .sub', '.hero .objetivo p',
    '.cuerpo > p', '.cuerpo > h3', '.cuerpo > h4', '.cuerpo > ol', '.cuerpo > ul', '.cuerpo > .nota',
    '.cuerpo > .ayuda > .ayuda-tt', '.cuerpo > .ayuda > p', '.cuerpo > .ayuda > ol', '.cuerpo > .ayuda > ul'
  ].join(',');
  var normalizar = function (texto) { return texto.replace(/\s+/g, ' ').trim(); };
  var editorActivo = null;
  var sucio = false;
  var guardando = false;

  function elementosEditables(pantalla) {
    return Array.from(pantalla.querySelectorAll(selector)).filter(function (nodo) {
      if (!normalizar(nodo.textContent)) return false;
      if (nodo.closest('.prompt-item') || nodo.querySelector('button, input, textarea, img, video, iframe, svg, [data-prompt], a[href^="/materiales/"]')) return false;
      var cuerpo = nodo.closest('.cuerpo');
      if (cuerpo && cuerpo.querySelector('a[href^="/materiales/"]') && cuerpo.querySelector('h3') && cuerpo.querySelector('h3').textContent.trim() === 'Archivos para descargar') return false;
      return true;
    });
  }

  function obtenerCoincidencia(estado, indice, origen, etiqueta) {
    var preferido = estado.bloques[indice];
    if (preferido && preferido.origen === origen && preferido.etiqueta === etiqueta) return preferido;
    var coincidencias = estado.bloques.filter(function (bloque) { return bloque.origen === origen && bloque.etiqueta === etiqueta; });
    return coincidencias.length === 1 ? coincidencias[0] : null;
  }

  function destinoAgregado(estado, agregado) {
    if (agregado.ancla !== null && agregado.ancla !== undefined) {
      var ancla = obtenerCoincidencia(estado, agregado.ancla, agregado.origen, agregado.etiqueta);
      if (!ancla || !ancla.nodo.closest('.cuerpo')) return null;
      return ancla;
    }
    return 'final';
  }

  function insertarAgregados(estado, agregados) {
    var ultimos = new Map();
    agregados.forEach(function (guardado) {
      var destino = destinoAgregado(estado, guardado);
      if (!destino) { estado.agregadosPendientes.push(guardado); return; }
      var cuerpo = estado.pantalla.querySelector('.cuerpo');
      if (!cuerpo) { estado.agregadosPendientes.push(guardado); return; }
      var nodo = document.createElement(guardado.tipo);
      nodo.innerHTML = guardado.html || '';
      nodo.classList.add('ed-bloque-agregado');
      var elemento = { nodo: nodo, agregado: true, ancla: guardado.ancla ?? null, origen: guardado.origen ?? null, etiqueta: guardado.etiqueta ?? null };
      estado.agregados.push(elemento);
      var clave = destino === 'final' ? 'final' : destino.indice;
      var anterior = ultimos.get(clave);
      if (anterior) anterior.after(nodo);
      else if (destino === 'final') cuerpo.insertBefore(nodo, cuerpo.querySelector(':scope > .ayuda'));
      else destino.nodo.after(nodo);
      ultimos.set(clave, nodo);
    });
  }

  function aplicarGuardado(estado) {
    estado.agregados.forEach(function (item) { item.nodo.remove(); });
    estado.agregados = [];
    estado.pendientes = [];
    estado.agregadosPendientes = [];
    estado.bloques.forEach(function (bloque) {
      bloque.nodo.innerHTML = bloque.original;
      bloque.eliminado = false;
      bloque.ocupado = false;
      bloque.nodo.hidden = false;
    });
    (estado.guardado.ediciones || []).forEach(function (edicion) {
      var bloque = obtenerCoincidencia(estado, edicion.indice, edicion.origen, edicion.etiqueta);
      if (!bloque) {
        estado.pendientes.push(edicion);
        if (estado.bloques[edicion.indice]) estado.bloques[edicion.indice].ocupado = true;
        return;
      }
      bloque.nodo.innerHTML = edicion.html || '';
      bloque.eliminado = !!edicion.eliminado;
      bloque.nodo.hidden = bloque.eliminado;
    });
    insertarAgregados(estado, estado.guardado.agregados || []);
  }

  pantallas.forEach(function (pantalla) {
    var registro = (cfg.paginas || {})[pantalla.id] || { version: 0, contenido: {} };
    var estado = {
      pantalla: pantalla,
      version: Number(registro.version || 0),
      guardado: registro.contenido || {},
      bloques: [], agregados: [], pendientes: [], agregadosPendientes: []
    };
    estado.bloques = elementosEditables(pantalla).map(function (nodo, indice) {
      return { nodo: nodo, indice: indice, origen: normalizar(nodo.textContent), etiqueta: nodo.tagName, original: nodo.innerHTML, eliminado: false, ocupado: false };
    });
    aplicarGuardado(estado);
    estados.set(pantalla.id, estado);
  });

  function titulo(pantalla) {
    var nodo = pantalla.querySelector('.enc h2, .hero-titulo h1');
    return nodo ? normalizar(nodo.textContent) : pantalla.id;
  }

  var etiquetasOriginales = new WeakMap();
  document.querySelectorAll('#indice a').forEach(function (enlace) {
    var partes = enlace.querySelectorAll('span');
    if (partes.length >= 2) etiquetasOriginales.set(enlace, partes[1].textContent);
  });

  function tituloModificado(pantalla) {
    var nodo = pantalla.querySelector('.enc h2, .hero-titulo h1');
    var estado = estados.get(pantalla.id);
    var bloque = estado && estado.bloques.find(function (item) { return item.nodo === nodo; });
    return bloque && normalizar(nodo.textContent) !== bloque.origen ? normalizar(nodo.textContent) : null;
  }

  function actualizarNavegacion() {
    pantallas.forEach(function (pantalla) {
      Array.from(document.querySelectorAll('#indice a')).filter(function (a) { return a.getAttribute('href') === '#' + pantalla.id; }).forEach(function (a) {
        var partes = a.querySelectorAll('span');
        if (partes.length >= 2 && pantalla.id !== 'inicio') partes[1].textContent = tituloModificado(pantalla) || etiquetasOriginales.get(a);
      });
    });
    var actual = pantallas.findIndex(function (pantalla) { return !pantalla.hidden; });
    if (actual < 0) return;
    var pie = pantallas[actual].querySelector('.navpie');
    if (!pie) return;
    var ant = pie.querySelector('.ant-t'), sig = pie.querySelector('.sig-t');
    if (ant && actual > 0 && tituloModificado(pantallas[actual - 1])) ant.textContent = tituloModificado(pantallas[actual - 1]);
    if (sig && actual + 1 < pantallas.length && tituloModificado(pantallas[actual + 1])) sig.textContent = tituloModificado(pantallas[actual + 1]);
  }
  actualizarNavegacion();
  document.addEventListener('click', function () { setTimeout(actualizarNavegacion, 0); });
  window.addEventListener('hashchange', function () { setTimeout(actualizarNavegacion, 0); });

  if (!cfg.puedeEditar) {
    if (cfg.esDocente) {
      var avisoDocente = document.createElement('aside');
      avisoDocente.id = 'editor-docente';
      avisoDocente.innerHTML = '<button type="button" class="ed-principal ed-abrir" aria-expanded="false">Vista docente</button><div class="ed-panel" hidden></div>';
      var mensajeDocente = avisoDocente.querySelector('.ed-panel');
      mensajeDocente.textContent = cfg.habilitado
        ? 'Pedí a administración que te habilite esta materia en tu usuario para poder editarla.'
        : 'La edición todavía no está instalada. Contactá a administración para habilitarla.';
      avisoDocente.querySelector('button').addEventListener('click', function (evento) {
        mensajeDocente.hidden = !mensajeDocente.hidden;
        evento.currentTarget.setAttribute('aria-expanded', String(!mensajeDocente.hidden));
      });
      document.body.appendChild(avisoDocente);
    }
    return;
  }

  var host = document.createElement('aside');
  host.id = 'editor-docente';
  host.setAttribute('aria-label', 'Edición docente');
  host.innerHTML = '<button type="button" class="ed-principal ed-abrir">Vista docente · Editar página</button>' +
    '<div class="ed-panel" hidden><div class="ed-cabecera"><strong>Editar esta página</strong><span class="ed-titulo-pagina"></span></div>' +
    '<p class="ed-nota">Hacé clic en un bloque marcado y escribí. Los cambios se guardan para esta página.</p>' +
    '<div class="ed-botones"><button type="button" data-accion="negrita" title="Negrita"><strong>N</strong></button><button type="button" data-accion="cursiva" title="Cursiva"><em>K</em></button><button type="button" data-accion="parrafo">Agregar texto</button><button type="button" data-accion="subtitulo">Agregar subtítulo</button><button type="button" data-accion="lista">Agregar lista</button><button type="button" data-accion="quitar">Quitar o recuperar bloque</button></div>' +
    '<p class="ed-nota">Seleccioná un bloque para agregar contenido debajo. Para editar una ayuda, encendé el foquito de la página. Las descargas, imágenes y controles interactivos se conservan.</p>' +
    '<div class="ed-prompts" hidden><button type="button" data-accion="prompts" aria-expanded="false">Editar prompt de IA</button><div class="ed-campos-prompts" hidden></div></div>' +
    '<div class="ed-botones"><button type="button" class="ed-principal" data-accion="guardar">Guardar página</button><button type="button" data-accion="cancelar">Cancelar</button></div>' +
    '<p class="ed-estado" role="status" aria-live="polite"></p></div>';
  document.body.appendChild(host);
  var abrir = host.querySelector('.ed-abrir');
  var panel = host.querySelector('.ed-panel');
  var mensaje = host.querySelector('.ed-estado');
  var tituloPagina = host.querySelector('.ed-titulo-pagina');
  var campos = host.querySelector('.ed-campos-prompts');
  var areaPrompts = host.querySelector('.ed-prompts');
  var botonPrompts = host.querySelector('[data-accion="prompts"]');
  var botonGuardar = host.querySelector('[data-accion="guardar"]');

  function paginaActual() { return pantallas.find(function (pantalla) { return !pantalla.hidden; }); }
  function items(estado) { return estado.bloques.concat(estado.agregados); }
  function aviso(texto) { mensaje.textContent = texto; }

  function seleccionar(item) {
    if (!editorActivo || item.ocupado) return;
    items(editorActivo).forEach(function (otro) { otro.nodo.classList.remove('ed-bloque-seleccionado'); });
    editorActivo.seleccionado = item;
    item.nodo.classList.add('ed-bloque-seleccionado');
  }

  function habilitarItem(item) {
    var nodo = item.nodo;
    nodo.hidden = false;
    nodo.classList.toggle('ed-bloque-eliminado', !!item.eliminado);
    nodo.classList.toggle('ed-bloque-editable', !item.eliminado && !item.ocupado);
    nodo.contentEditable = !item.eliminado && !item.ocupado ? 'true' : 'false';
    if (item.ocupado) return;
    nodo.addEventListener('focus', item.alFoco = function () { seleccionar(item); });
    nodo.addEventListener('click', item.alClick = function () { seleccionar(item); });
    nodo.addEventListener('input', item.alEditar = function () { sucio = true; aviso('Cambios sin guardar.'); });
    nodo.addEventListener('paste', item.alPegar = function (evento) {
      evento.preventDefault();
      var texto = (evento.clipboardData || window.clipboardData).getData('text/plain');
      document.execCommand('insertText', false, texto);
    });
  }

  function deshabilitarItem(item) {
    var nodo = item.nodo;
    nodo.removeEventListener('focus', item.alFoco);
    nodo.removeEventListener('click', item.alClick);
    nodo.removeEventListener('input', item.alEditar);
    nodo.removeEventListener('paste', item.alPegar);
    nodo.removeAttribute('contenteditable');
    nodo.classList.remove('ed-bloque-editable', 'ed-bloque-seleccionado', 'ed-bloque-eliminado');
    nodo.hidden = !!item.eliminado;
  }

  function campoPrompt(contenedor, etiqueta, valor, multilinea, clase) {
    var label = document.createElement('label');
    label.textContent = etiqueta;
    var campo = document.createElement(multilinea ? 'textarea' : 'input');
    if (clase) campo.className = clase;
    campo.value = valor;
    label.appendChild(campo);
    contenedor.appendChild(label);
    campo.addEventListener('input', function () { sucio = true; aviso('Cambios sin guardar.'); });
    return campo;
  }

  function prepararPrompts(estado) {
    campos.replaceChildren();
    campos.hidden = true;
    botonPrompts.setAttribute('aria-expanded', 'false');
    estado.formulariosPrompts = [];
    Array.from(estado.pantalla.querySelectorAll('pre[data-prompt]')).forEach(function (pre) {
      var clave = pre.dataset.prompt;
      var original = (cfg.prompts || {})[clave];
      if (!original) return;
      var seccion = document.createElement('div');
      seccion.className = 'ed-separador';
      var encabezado = document.createElement('strong');
      encabezado.textContent = original.titulo;
      seccion.appendChild(encabezado);
      var form = { clave: clave, original: original };
      form.titulo = campoPrompt(seccion, 'Título', original.titulo, false);
      form.descripcion = campoPrompt(seccion, 'Descripción', original.descripcion, true);
      form.texto = campoPrompt(seccion, 'Texto del prompt', original.texto, true, 'ed-prompt-texto');
      estado.formulariosPrompts.push(form);
      campos.appendChild(seccion);
    });
    areaPrompts.hidden = estado.formulariosPrompts.length === 0;
  }

  function iniciar() {
    var pantalla = paginaActual();
    if (!pantalla) return;
    var estado = estados.get(pantalla.id);
    if (!estado) return;
    editorActivo = estado;
    editorActivo.seleccionado = null;
    sucio = false;
    abrir.hidden = true;
    panel.hidden = false;
    tituloPagina.textContent = titulo(pantalla);
    items(estado).forEach(habilitarItem);
    prepararPrompts(estado);
    if (estado.pendientes.length || estado.agregadosPendientes.length) {
      aviso('Algunos cambios anteriores no coinciden con esta versión de la guía. Se conservan, pero no aparecen; consultá a administración para revisarlos.');
    } else aviso('');
  }

  function terminar(descartar) {
    if (!editorActivo) return;
    var estado = editorActivo;
    items(estado).forEach(deshabilitarItem);
    if (descartar) aplicarGuardado(estado);
    editorActivo = null;
    sucio = false;
    panel.hidden = true;
    abrir.hidden = false;
    actualizarNavegacion();
  }

  function agregar(tipo) {
    if (!editorActivo) return;
    var cuerpo = editorActivo.pantalla.querySelector('.cuerpo');
    if (!cuerpo) { aviso('Esta página no tiene un espacio para agregar texto.'); return; }
    var seleccionado = editorActivo.seleccionado;
    var puedeAnclar = seleccionado && seleccionado.nodo.closest('.cuerpo');
    var base = puedeAnclar ? seleccionado : null;
    var ancla = base && !base.agregado ? base : null;
    var nodo = document.createElement(tipo);
    nodo.innerHTML = tipo === 'ul' ? '<li>Escribí un elemento de la lista</li>' : (tipo === 'h3' ? 'Nuevo subtítulo' : 'Escribí el nuevo texto');
    nodo.classList.add('ed-bloque-agregado');
    var item = {
      nodo: nodo, agregado: true,
      ancla: base && base.agregado ? base.ancla : (ancla ? ancla.indice : null),
      origen: base && base.agregado ? base.origen : (ancla ? ancla.origen : null),
      etiqueta: base && base.agregado ? base.etiqueta : (ancla ? ancla.etiqueta : null)
    };
    editorActivo.agregados.push(item);
    if (base) base.nodo.after(nodo);
    else cuerpo.insertBefore(nodo, cuerpo.querySelector(':scope > .ayuda'));
    habilitarItem(item);
    seleccionar(item);
    nodo.focus();
    sucio = true;
    aviso('Cambios sin guardar.');
  }

  function quitar() {
    if (!editorActivo || !editorActivo.seleccionado) { aviso('Primero seleccioná el bloque que querés quitar.'); return; }
    var item = editorActivo.seleccionado;
    if (!item.agregado && (item.etiqueta === 'H1' || item.etiqueta === 'H2')) {
      aviso('El título de la página se puede editar, pero no quitar.');
      return;
    }
    if (item.agregado) {
      deshabilitarItem(item);
      item.nodo.remove();
      editorActivo.agregados = editorActivo.agregados.filter(function (otro) { return otro !== item; });
      editorActivo.seleccionado = null;
    } else {
      item.eliminado = !item.eliminado;
      item.nodo.classList.toggle('ed-bloque-eliminado', item.eliminado);
      item.nodo.classList.toggle('ed-bloque-editable', !item.eliminado);
      item.nodo.contentEditable = item.eliminado ? 'false' : 'true';
    }
    sucio = true;
    aviso('Cambios sin guardar. Volvé a seleccionar un bloque quitado y usá el mismo botón para recuperarlo.');
  }

  function datosPagina(estado) {
    var ediciones = estado.pendientes.slice();
    estado.bloques.forEach(function (bloque) {
      if (!bloque.ocupado && (bloque.eliminado || bloque.nodo.innerHTML !== bloque.original)) {
        ediciones.push({ indice: bloque.indice, origen: bloque.origen, etiqueta: bloque.etiqueta, html: bloque.nodo.innerHTML, eliminado: !!bloque.eliminado });
      }
    });
    var agregados = estado.agregados.slice().sort(function (a, b) {
      return a.nodo.compareDocumentPosition(b.nodo) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1;
    }).map(function (item) {
      return { tipo: item.nodo.tagName.toLowerCase(), html: item.nodo.innerHTML, ancla: item.ancla, origen: item.origen, etiqueta: item.etiqueta };
    }).concat(estado.agregadosPendientes);
    var prompts = estado.formulariosPrompts.filter(function (form) {
      return form.titulo.value !== form.original.titulo || form.descripcion.value !== form.original.descripcion || form.texto.value !== form.original.texto;
    }).map(function (form) {
      return { clave: form.clave, firma: form.original.firma, titulo: form.titulo.value, descripcion: form.descripcion.value, texto: form.texto.value };
    });
    return { version: estado.version, ediciones: ediciones, agregados: agregados, prompts: prompts };
  }

  async function guardar() {
    if (!editorActivo || guardando) return;
    guardando = true;
    botonGuardar.disabled = true;
    aviso('Guardando la página…');
    try {
      var respuesta = await fetch('/panel/editor-guias/' + encodeURIComponent(cfg.modulo) + '/' + encodeURIComponent(editorActivo.pantalla.id), {
        method: 'PUT', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': cfg.csrf },
        body: JSON.stringify(datosPagina(editorActivo))
      });
      var resultado = await respuesta.json().catch(function () { return {}; });
      if (!respuesta.ok) {
        var detalles = resultado.errors ? Object.values(resultado.errors).flat().join(' ') : '';
        throw new Error(detalles || resultado.message || 'No se pudo guardar la página.');
      }
      sucio = false;
      aviso('Página guardada. Actualizando…');
      window.location.reload();
    } catch (error) {
      aviso(error.message + ' Tus cambios siguen en pantalla.');
      botonGuardar.disabled = false;
      guardando = false;
    }
  }

  abrir.addEventListener('click', iniciar);
  host.addEventListener('mousedown', function (evento) {
    if (evento.target.closest('[data-accion="negrita"], [data-accion="cursiva"]')) evento.preventDefault();
  });
  host.addEventListener('click', function (evento) {
    var boton = evento.target.closest('[data-accion]');
    if (!boton || !editorActivo) return;
    switch (boton.dataset.accion) {
      case 'negrita': case 'cursiva':
        if (editorActivo.seleccionado && !editorActivo.seleccionado.eliminado) {
          document.execCommand(boton.dataset.accion === 'negrita' ? 'bold' : 'italic');
          sucio = true;
          aviso('Cambios sin guardar.');
        }
        break;
      case 'parrafo': agregar('p'); break;
      case 'subtitulo': agregar('h3'); break;
      case 'lista': agregar('ul'); break;
      case 'quitar': quitar(); break;
      case 'prompts':
        campos.hidden = !campos.hidden;
        botonPrompts.setAttribute('aria-expanded', String(!campos.hidden));
        break;
      case 'guardar': guardar(); break;
      case 'cancelar':
        if (!sucio || window.confirm('¿Descartar los cambios que todavía no guardaste?')) terminar(true);
        break;
    }
  });

  document.addEventListener('click', function (evento) {
    if (!editorActivo || host.contains(evento.target)) return;
    var enlace = evento.target.closest('a');
    var navegacion = evento.target.closest('#indice a, .ir-ant, .ir-sig');
    if (enlace && !navegacion && enlace.closest('.pantalla')) {
      evento.preventDefault();
      return;
    }
    if (!navegacion) return;
    if (sucio && !window.confirm('Hay cambios sin guardar. ¿Querés descartarlos y cambiar de página?')) {
      evento.preventDefault();
      evento.stopImmediatePropagation();
      return;
    }
    terminar(true);
  }, true);
  window.addEventListener('beforeunload', function (evento) {
    if (sucio) { evento.preventDefault(); evento.returnValue = ''; }
  });
})();
