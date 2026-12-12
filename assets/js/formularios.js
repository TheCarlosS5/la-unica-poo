// Evita envíos duplicados en formularios y enfoca el primer campo con error.
(function () {
  'use strict';

  const formularios = document.querySelectorAll('form[method="post"], form[data-carga]');

  for (let i = 0; i < formularios.length; i++) {
    const form = formularios[i];
    if (form.id === 'formulario-factura') {
      continue;
    }

    form.addEventListener('submit', function (event) {
      if (form.dataset.enviando === '1') {
        event.preventDefault();
        return;
      }

      form.dataset.enviando = '1';
      form.setAttribute('aria-busy', 'true');

      const boton = event.submitter || form.querySelector('button[type="submit"]');
      if (!boton) {
        return;
      }

      boton.setAttribute('aria-disabled', 'true');
      const etiqueta = boton.querySelector('span') || boton;
      const textoOriginal = etiqueta.textContent;
      etiqueta.textContent = form.hasAttribute('data-carga') ? 'Cargando…' : 'Procesando…';

      window.addEventListener('pageshow', function () {
        delete form.dataset.enviando;
        form.removeAttribute('aria-busy');
        boton.removeAttribute('aria-disabled');
        etiqueta.textContent = textoOriginal;
      }, { once: true });
    });
  }

  const campoInvalido = document.querySelector('[aria-invalid="true"]');
  if (campoInvalido) {
    campoInvalido.focus();
  }
})();
