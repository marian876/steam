(function () {
  'use strict';

  var screens = Array.from(document.querySelectorAll('section.pantalla'));
  var names = screens.map(function (screen, index) {
    var heading = screen.querySelector(index === 0 ? 'h1' : '.enc h2');
    return index === 0 ? 'Inicio' : heading.textContent.trim();
  });
  var index = document.getElementById('indice');
  var menu = document.getElementById('tb-menu');
  var current = 0;
  var checklist = document.querySelector('.criterios-check');
  if (checklist) {
    checklist.addEventListener('change', function () {
      var completed = Array.from(checklist.children).filter(function (item) {
        return !item.querySelector('input:not(:checked)');
      }).length;
      document.getElementById('planilla-autoevaluacion-puntaje').textContent = completed + ' / ' + checklist.children.length;
    });
  }

  index.innerHTML = screens.map(function (screen, number) {
    var label = number === 0 ? '•' : String(number).padStart(2, '0');
    return '<li><a href="#' + screen.id + '" data-index="' + number + '"><span class="pt">' + label + '</span><span>' + names[number] + '</span><span class="pin"></span></a></li>';
  }).join('');
  document.getElementById('pasos-total').textContent = screens.length - 1;

  screens.forEach(function (screen) {
    var footer = document.createElement('footer');
    footer.className = 'navpie';
    footer.innerHTML = '<div class="lado izq"><span class="destino ant-t"></span><button class="btn-s ir-ant" type="button">← Anterior</button></div><div class="lado der"><span class="destino sig-t"></span><button class="btn-p ir-sig" type="button">Siguiente →</button></div>';
    screen.appendChild(footer);
  });

  function go(number) {
    current = Math.max(0, Math.min(number, screens.length - 1));
    screens.forEach(function (screen, index) { screen.hidden = index !== current; });
    var footer = screens[current].querySelector('.navpie');
    footer.querySelector('.ir-ant').disabled = current === 0;
    footer.querySelector('.ant-t').textContent = names[current - 1] || '';
    footer.querySelector('.sig-t').textContent = names[current + 1] || 'Volver a Contabilidad';
    footer.querySelector('.ir-sig').textContent = current === screens.length - 1 ? 'Ir a Contabilidad →' : 'Siguiente →';
    document.querySelectorAll('#indice a').forEach(function (link) {
      var active = Number(link.dataset.index) === current;
      link.classList.toggle('activo', active);
      if (active) link.setAttribute('aria-current', 'step');
      else link.removeAttribute('aria-current');
    });
    document.getElementById('pasos-actual').textContent = current;
    document.getElementById('pasos-barra').style.width = (current / (screens.length - 1) * 100) + '%';
    document.body.classList.remove('menu');
    menu.setAttribute('aria-expanded', 'false');
    history.replaceState(null, '', '#' + screens[current].id);
    window.scrollTo(0, 0);
  }

  document.addEventListener('click', function (event) {
    var link = event.target.closest('#indice a');
    if (link) {
      event.preventDefault();
      go(Number(link.dataset.index));
    }
    if (event.target.closest('.ir-ant')) go(current - 1);
    if (event.target.closest('.ir-sig')) {
      if (current === screens.length - 1) location.href = '/contabilidad#preparar';
      else go(current + 1);
    }
  });
  menu.addEventListener('click', function () {
    var open = document.body.classList.toggle('menu');
    menu.setAttribute('aria-expanded', String(open));
  });
  document.getElementById('velo').addEventListener('click', function () {
    document.body.classList.remove('menu');
    menu.setAttribute('aria-expanded', 'false');
  });
  window.addEventListener('hashchange', function () {
    var target = screens.findIndex(function (screen) { return '#' + screen.id === location.hash; });
    if (target >= 0) go(target);
  });
  var initial = screens.findIndex(function (screen) { return '#' + screen.id === location.hash; });
  go(initial < 0 ? 0 : initial);
})();
