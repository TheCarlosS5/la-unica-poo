// Interacciones de la wiki: menú móvil, pestañas, copiar código, visor e índice.
(function () {
  'use strict';

  const botonMenu = document.getElementById('wiki-abrir-menu');
  const menu = document.getElementById('wiki-menu');
  const fondo = document.getElementById('wiki-fondo-menu');

  function abrirMenu(abrir) {
    menu.classList.toggle('abierto', abrir);
    fondo.hidden = !abrir;
    botonMenu.setAttribute('aria-expanded', String(abrir));

    if (abrir) {
      const activo = menu.querySelector('a.activo') || menu.querySelector('a');
      if (activo) {
        activo.focus();
      }
    } else {
      botonMenu.focus();
    }
  }

  if (botonMenu && menu && fondo) {
    botonMenu.addEventListener('click', function () {
      abrirMenu(!menu.classList.contains('abierto'));
    });
    fondo.addEventListener('click', function () {
      abrirMenu(false);
    });
  }

  const gruposPestanas = document.querySelectorAll('.pestanas');
  for (let g = 0; g < gruposPestanas.length; g++) {
    const grupo = gruposPestanas[g];
    const paneles = grupo.querySelectorAll(':scope > .pestana');
    if (paneles.length === 0) {
      continue;
    }

    const botones = document.createElement('div');
    botones.className = 'pestanas-botones';
    botones.setAttribute('role', 'tablist');

    const mostrarPestana = function (indice) {
      for (let i = 0; i < paneles.length; i++) {
        paneles[i].hidden = i !== indice;
        botones.children[i].setAttribute('aria-selected', String(i === indice));
      }
    };

    for (let i = 0; i < paneles.length; i++) {
      const panel = paneles[i];
      const boton = document.createElement('button');
      boton.type = 'button';
      boton.textContent = panel.dataset.titulo;
      boton.id = 'pestana-' + g + '-' + i;
      boton.setAttribute('role', 'tab');
      panel.setAttribute('role', 'tabpanel');
      panel.setAttribute('aria-labelledby', boton.id);
      boton.addEventListener('click', function () {
        mostrarPestana(i);
      });
      botones.appendChild(boton);
    }

    grupo.prepend(botones);
    grupo.classList.add('lista');
    mostrarPestana(0);
  }

  const bloquesCodigo = document.querySelectorAll('.wiki-contenido pre');
  for (let i = 0; i < bloquesCodigo.length; i++) {
    const bloque = bloquesCodigo[i];
    const boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'boton-copiar';
    boton.textContent = 'Copiar';

    boton.addEventListener('click', function () {
      const etiquetaCode = bloque.querySelector('code');
      const texto = etiquetaCode ? etiquetaCode.innerText : bloque.innerText;

      if (navigator.clipboard) {
        navigator.clipboard.writeText(texto).then(function () {
          boton.textContent = '¡Copiado!';
          setTimeout(function () {
            boton.textContent = 'Copiar';
          }, 1500);
        }).catch(function () {
          boton.textContent = 'Selecciona y copia';
        });
      }
    });

    bloque.appendChild(boton);
  }

  const visor = document.getElementById('wiki-visor');
  if (visor) {
    const imagenVisor = visor.querySelector('img');
    const pieVisor = visor.querySelector('.wiki-visor-pie');
    let origen = null;

    const imagenes = document.querySelectorAll('.captura img');
    for (let i = 0; i < imagenes.length; i++) {
      const imagen = imagenes[i];
      imagen.tabIndex = 0;

      const abrirImagen = function () {
        origen = imagen;
        imagenVisor.src = imagen.src;
        imagenVisor.alt = imagen.alt;
        pieVisor.textContent = imagen.alt;
        visor.hidden = false;
        visor.querySelector('.wiki-visor-cerrar').focus();
      };

      imagen.addEventListener('click', abrirImagen);
      imagen.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          abrirImagen();
        }
      });
    }

    visor.addEventListener('click', function () {
      visor.hidden = true;
      if (origen) {
        origen.focus();
      }
    });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') {
      return;
    }
    if (visor && !visor.hidden) {
      visor.hidden = true;
      return;
    }
    if (menu && menu.classList.contains('abierto')) {
      abrirMenu(false);
    }
  });

  const enlacesIndice = document.querySelectorAll('.wiki-indice a');
  if (enlacesIndice.length > 0 && 'IntersectionObserver' in window) {
    const observador = new IntersectionObserver(function (entradas) {
      for (let i = 0; i < entradas.length; i++) {
        const entrada = entradas[i];
        if (!entrada.isIntersecting) {
          continue;
        }
        for (let j = 0; j < enlacesIndice.length; j++) {
          const enlace = enlacesIndice[j];
          const idEnlace = decodeURIComponent(enlace.hash.slice(1));
          enlace.classList.toggle('activo', idEnlace === entrada.target.id);
        }
      }
    }, { rootMargin: '-80px 0px -70% 0px' });

    const titulos = document.querySelectorAll('.wiki-contenido h2[id], .wiki-contenido h3[id]');
    for (let i = 0; i < titulos.length; i++) {
      observador.observe(titulos[i]);
    }
  }
})();
