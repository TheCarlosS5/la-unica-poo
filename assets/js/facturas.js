// Control dinámico de líneas, existencias y total estimado en el formulario de facturas.
(function () {
  'use strict';

  const formulario = document.getElementById('formulario-factura');
  const lineas = document.getElementById('lineas-factura');
  const plantilla = document.getElementById('plantilla-linea-factura');
  const botonAgregar = document.getElementById('agregar-linea-factura');
  const salidaTotal = document.getElementById('total-factura');

  if (!formulario || !lineas || !plantilla || !botonAgregar || !salidaTotal) {
    return;
  }

  let siguienteId = 0;

  function obtenerFilas() {
    return lineas.querySelectorAll('[data-linea-factura]');
  }

  function formatearMoneda(valor) {
    const numero = Number(valor) || 0;
    const texto = new Intl.NumberFormat('es-CO', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2
    }).format(numero);

    return '$' + texto + ' COP';
  }

  function asignarIds(fila) {
    const select = fila.querySelector('[data-producto-select]');
    const cantidad = fila.querySelector('[data-cantidad]');
    const etiquetaProducto = fila.querySelector('.factura-producto-campo label');
    const etiquetaCantidad = fila.querySelector('.factura-cantidad-campo label');
    const sufijo = String(siguienteId);
    siguienteId = siguienteId + 1;

    select.id = 'id_producto_' + sufijo;
    cantidad.id = 'cantidad_' + sufijo;
    etiquetaProducto.htmlFor = select.id;
    etiquetaCantidad.htmlFor = cantidad.id;
    fila.querySelector('[data-error-producto]').id = 'error-producto-' + sufijo;
    fila.querySelector('[data-error-cantidad]').id = 'error-cantidad-' + sufijo;
  }

  function actualizarDetalle(fila) {
    const select = fila.querySelector('[data-producto-select]');
    const cantidad = fila.querySelector('[data-cantidad]');
    const detalle = fila.querySelector('[data-detalle-producto]');
    const opcion = select.options[select.selectedIndex];

    if (!opcion || !opcion.value) {
      cantidad.max = '2147483647';
      detalle.textContent = 'Selecciona un producto para consultar precio y existencias.';
      return;
    }

    const stock = Number(opcion.dataset.stock) || 0;
    const precio = Number(opcion.dataset.precio) || 0;

    cantidad.max = String(stock);
    detalle.textContent = 'Precio unitario: ' + formatearMoneda(precio) + ' · Existencias disponibles: ' + stock;
  }

  function productoUsadoEnOtraFila(filas, filaActual, idProducto) {
    for (let i = 0; i < filas.length; i++) {
      if (filas[i] === filaActual) {
        continue;
      }
      const otroSelect = filas[i].querySelector('[data-producto-select]');
      if (otroSelect.value === idProducto) {
        return true;
      }
    }
    return false;
  }

  function actualizarOpciones() {
    const filas = obtenerFilas();

    for (let i = 0; i < filas.length; i++) {
      const fila = filas[i];
      const select = fila.querySelector('[data-producto-select]');

      for (let j = 0; j < select.options.length; j++) {
        const opcion = select.options[j];
        if (!opcion.value) {
          continue;
        }
        const stock = Number(opcion.dataset.stock) || 0;
        const duplicado = productoUsadoEnOtraFila(filas, fila, opcion.value);
        opcion.disabled = stock < 1 || duplicado;
      }

      actualizarDetalle(fila);
    }
  }

  function actualizarTotal() {
    const filas = obtenerFilas();
    let totalCentavos = 0;

    for (let i = 0; i < filas.length; i++) {
      const select = filas[i].querySelector('[data-producto-select]');
      const cantidadInput = filas[i].querySelector('[data-cantidad]');
      const opcion = select.options[select.selectedIndex];
      const cantidad = Number(cantidadInput.value);

      if (!opcion || !opcion.value) {
        continue;
      }
      if (!Number.isInteger(cantidad) || cantidad < 1) {
        continue;
      }

      const stock = Number(opcion.dataset.stock) || 0;
      if (cantidad > stock) {
        continue;
      }

      const precioCentavos = Math.round((Number(opcion.dataset.precio) || 0) * 100);
      totalCentavos = totalCentavos + (precioCentavos * cantidad);
    }

    salidaTotal.textContent = formatearMoneda(totalCentavos / 100);
  }

  function actualizarControles() {
    const filas = obtenerFilas();
    const seleccionados = [];

    for (let i = 0; i < filas.length; i++) {
      const valor = filas[i].querySelector('[data-producto-select]').value;
      if (valor && seleccionados.indexOf(valor) === -1) {
        seleccionados.push(valor);
      }
    }

    let opcionesDisponibles = 0;
    const primerSelect = filas[0].querySelector('[data-producto-select]');
    for (let j = 0; j < primerSelect.options.length; j++) {
      const opcion = primerSelect.options[j];
      const stock = Number(opcion.dataset.stock) || 0;
      if (opcion.value && stock > 0) {
        opcionesDisponibles = opcionesDisponibles + 1;
      }
    }

    botonAgregar.disabled = seleccionados.length >= opcionesDisponibles;

    for (let i = 0; i < filas.length; i++) {
      const botonQuitar = filas[i].querySelector('[data-quitar-linea]');
      botonQuitar.disabled = filas.length <= 1;
    }
  }

  function refrescar() {
    actualizarOpciones();
    actualizarTotal();
    actualizarControles();
  }

  function actualizarError(campo) {
    const esProducto = campo.hasAttribute('data-producto-select');
    const fila = campo.closest('[data-linea-factura]');
    const selectorError = esProducto ? '[data-error-producto]' : '[data-error-cantidad]';
    const error = fila.querySelector(selectorError);
    let mensaje = '';

    if (campo.validity.rangeOverflow) {
      mensaje = 'Las existencias disponibles son ' + campo.max + '. Reduce la cantidad.';
    } else if (!campo.validity.valid) {
      if (esProducto) {
        mensaje = 'Selecciona un producto.';
      } else {
        mensaje = 'Escribe una cantidad entera mayor que cero.';
      }
    }

    error.textContent = mensaje;
    error.hidden = mensaje === '';

    if (mensaje !== '') {
      campo.setAttribute('aria-invalid', 'true');
      campo.setAttribute('aria-describedby', error.id);
    } else {
      campo.removeAttribute('aria-invalid');
      campo.removeAttribute('aria-describedby');
    }
  }

  const filasIniciales = obtenerFilas();
  for (let i = 0; i < filasIniciales.length; i++) {
    asignarIds(filasIniciales[i]);
  }
  refrescar();

  botonAgregar.addEventListener('click', function () {
    const nuevaFila = plantilla.content.firstElementChild.cloneNode(true);
    asignarIds(nuevaFila);
    lineas.appendChild(nuevaFila);
    refrescar();
    nuevaFila.querySelector('[data-producto-select]').focus();
  });

  lineas.addEventListener('invalid', function (evento) {
    const campo = evento.target;
    if (campo.hasAttribute('data-producto-select') || campo.hasAttribute('data-cantidad')) {
      actualizarError(campo);
    }
  }, true);

  if (document.getElementById('error-lineas')) {
    const filas = obtenerFilas();
    for (let i = 0; i < filas.length; i++) {
      actualizarError(filas[i].querySelector('[data-producto-select]'));
      actualizarError(filas[i].querySelector('[data-cantidad]'));
    }
  }

  lineas.addEventListener('change', function (evento) {
    if (!evento.target.hasAttribute('data-producto-select')) {
      return;
    }
    refrescar();
    if (evento.target.hasAttribute('aria-invalid')) {
      actualizarError(evento.target);
    }
    const fila = evento.target.closest('[data-linea-factura]');
    const cantidad = fila.querySelector('[data-cantidad]');
    if (cantidad.hasAttribute('aria-invalid')) {
      actualizarError(cantidad);
    }
  });

  lineas.addEventListener('input', function (evento) {
    if (!evento.target.hasAttribute('data-cantidad')) {
      return;
    }
    actualizarTotal();
    if (evento.target.hasAttribute('aria-invalid')) {
      actualizarError(evento.target);
    }
  });

  lineas.addEventListener('click', function (evento) {
    const botonQuitar = evento.target.closest('[data-quitar-linea]');
    if (!botonQuitar || obtenerFilas().length <= 1) {
      return;
    }
    botonQuitar.closest('[data-linea-factura]').remove();
    refrescar();
  });
})();
