(function () {
  'use strict';

  var form = document.getElementById('verificar-planilla-form');
  var input = document.getElementById('verificar-planilla-archivo');
  var status = document.getElementById('verificar-planilla-estado');
  var output = document.getElementById('verificar-planilla-resultado');
  var referencePromise;
  var revision = 0;

  function reference() {
    if (!referencePromise) {
      referencePromise = fetch('/_aux/contabilidad-referencia.json?v=1').then(function (response) {
        if (!response.ok) throw new Error('No se pudo cargar el modelo de comparación. Volvé a intentar.');
        return response.json();
      }).catch(function (error) { referencePromise = null; throw error; });
    }
    return referencePromise;
  }

  function number(value) { return String(value).replace('.', ','); }
  function label(item) {
    if (item.status === 'cumple') return 'Cumple · 1 punto';
    if (item.status === 'parcial') return 'Parcial · 0,5 puntos';
    if (item.status === 'no-cumple') return 'Falta · 0 puntos';
    return 'Revisión pendiente · de ' + number(item.min) + ' a ' + number(item.max) + ' punto';
  }
  function element(tag, className, value) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (value !== undefined) node.textContent = value;
    return node;
  }
  function copyText(value, done) {
    function fallback() {
      var box = document.createElement('textarea');
      box.value = value; box.style.position = 'fixed'; box.style.left = '-9999px';
      document.body.appendChild(box); box.select();
      var ok = false;
      try { ok = document.execCommand('copy'); } catch (_) { ok = false; }
      box.remove(); done(ok);
    }
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(value).then(function () { done(true); }, fallback);
    else fallback();
  }

  function render(result, fileName) {
    output.replaceChildren();
    var panel = element('div', 'revision-resultado');
    var finalScore = result.min === result.max;
    var heading = finalScore ? 'Puntaje orientativo: ' + number(result.min) + ' / 15'
      : 'Puntaje provisional: de ' + number(result.min) + ' a ' + number(result.max) + ' / 15';
    panel.appendChild(element('h3', '', heading));
    panel.appendChild(element('p', 'revision-intro', finalScore
      ? 'La revisión automática da este puntaje con los aspectos que puede reconocer. Comprobá las fórmulas en Excel y revisá visualmente que la presentación sea legible antes de entregar.'
      : 'Hay indicadores que necesitan revisión manual. El rango muestra lo confirmado y lo que todavía podría sumarse; no es una nota final.'));
    panel.appendChild(element('p', 'revision-conteo', 'Fórmulas coincidentes: ' + result.matchedFormulas + ' de ' + result.checkedFormulas + ' fórmulas del modelo.'));
    var list = element('ol', 'revision-indicadores');
    var plain = ['Revisión de ' + fileName, heading, ''];
    result.items.forEach(function (item) {
      var li = element('li', 'revision-indicador estado-' + item.status);
      var header = element('div', 'revision-indicador-cabecera');
      header.appendChild(element('strong', '', item.number + '. ' + item.title));
      header.appendChild(element('span', 'revision-estado', label(item)));
      li.appendChild(header);
      var notes = element('ul', 'revision-observaciones');
      item.notes.forEach(function (note) { notes.appendChild(element('li', '', note)); });
      li.appendChild(notes); list.appendChild(li);
      plain.push(item.number + '. ' + item.title + ' — ' + label(item));
      item.notes.forEach(function (note) { plain.push('   ' + note); });
    });
    panel.appendChild(list);
    var copy = element('button', 'btn-s', 'Copiar devolución');
    copy.type = 'button';
    var copied = element('span', 'revision-copiado', '');
    copied.setAttribute('role', 'status');
    copy.addEventListener('click', function () {
      copyText(plain.join('\n'), function (ok) { copied.textContent = ok ? ' Devolución copiada.' : ' No se pudo copiar. Seleccioná el texto y copialo manualmente.'; });
    });
    panel.appendChild(copy); panel.appendChild(copied); output.appendChild(panel);
  }

  if (form && input && status && output) {
    input.addEventListener('change', function () { revision++; status.textContent = ''; output.replaceChildren(); });
    form.addEventListener('submit', async function (event) {
      event.preventDefault();
      var file = input.files && input.files[0], run = ++revision;
      output.replaceChildren();
      if (!file || !/\.xlsx$/i.test(file.name)) { status.textContent = 'Elegí un archivo de Excel con extensión .xlsx.'; return; }
      if (file.size > 10 * 1024 * 1024) { status.textContent = 'El archivo supera el límite de 10 MB.'; return; }
      status.textContent = 'Analizando las hojas y las fórmulas…';
      try {
        var results = await Promise.all([file.arrayBuffer(), reference()]);
        if (run !== revision) return;
        var book = await window.STEAMPlanilla.readWorkbook(results[0], window.JSZip);
        if (run !== revision) return;
        var result = window.STEAMPlanilla.evaluate(book, results[1]);
        render(result, file.name);
        status.textContent = 'Revisión terminada.';
        output.scrollIntoView({ behavior: 'smooth', block: 'start' });
      } catch (error) {
        if (run !== revision) return;
        status.textContent = error && error.message ? error.message : 'No se pudo leer el archivo. Guardalo nuevamente como .xlsx y volvé a intentar.';
      }
    });
  }

  document.addEventListener('click', function (event) {
    var header = event.target.closest('.prompt-cabecera');
    if (header && header.closest('#planilla-verificacion')) {
      var item = header.closest('.prompt-item');
      var open = item.classList.toggle('abierto');
      header.setAttribute('aria-expanded', String(open));
    }
    var button = event.target.closest('.prompt-copiar');
    if (button && button.closest('#planilla-verificacion')) {
      var body = button.closest('.prompt-cuerpo'), message = body.querySelector('.copiar-estado');
      copyText(body.querySelector('.prompt-texto').textContent, function (ok) { message.textContent = ok ? ' Prompt copiado.' : ' No se pudo copiar. Seleccioná el texto y copialo manualmente.'; });
    }
  });
})();
