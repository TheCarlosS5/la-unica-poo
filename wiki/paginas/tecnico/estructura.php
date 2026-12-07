<?php if (!defined('LA_UNICA_WIKI')) { exit; } ?>
<p>La estructura corresponde a la arquitectura orientada a objetos de <code>la-unica-poo</code>. Desde la raíz del repositorio puedes ejecutar <code>php tests/seguridad.php</code> sin SQL. Los resultados históricos de pruebas se conservan en <code>referencias/QA/</code>.</p><h2 id="árbol">Estructura de carpetas</h2>
<pre class="highlight"><code class="language-text">index.php → main.php
terminos.php y procesar_terminos.php
README.md, CONTRIBUTING.md, CHANGELOG.md
src/
  autoload.php (PSR-4 nativo para LaUnica\)
  Core/ ConfiguracionBD, ConexionBD, Paginador, ControladorBase
  Entidades/ Cliente, Producto, Factura, DetalleFactura, RegistroAccion
  Repositorios/ RepositorioInterface, RepositorioBase y repositorios por módulo
  Servicios/ ReporteServicio, ExportadorCsv y servicios de negocio
assets/
  css/estilos.css
  fonts/ y LICENCIAS.txt
  img/logo.webp
  js/facturas.js y js/formularios.js
  video/1.mp4
php/
  config/ arranque, conexion.local.example.php y utilidades compartidas
  includes/ menu.php y pie.php
  inicio/ clientes/ productos/ facturas/ reportes/ historial/ sobre_nosotros/
docs/ COMMITS.md y diagrama-clases-uml.md
wiki/ index.php, includes/, paginas/, css/, js/, img/, herramientas/
referencias/ db.sql, dos scripts de datos ficticios, cuatro documentos Word/PDF y QA/
tests/seguridad.php
logs/ diagnóstico local (ignorado en Git)</code></pre>

<h2 id="privados">Archivos privados</h2>
<p><code>conexion.local.php</code>, credenciales y archivos <code>.log</code> no se publican. Las carpetas ignoradas que existan en un equipo no forman parte de la distribución. Las rutas de instalación son ejemplos y no obligan a usar la misma base de otro proyecto.</p>

<h2 id="portal-inicial">Portal inicial</h2>
<p><code>index.php</code>, <code>main.php</code> y las rutas operativas comprueban la aceptación antes de consultar SQL. <code>terminos.php</code> presenta cinco pasos y <code>procesar_terminos.php</code> valida <code>POST</code> y CSRF para aceptar, rechazar o revocar. La aceptación queda en la sesión o en una cookie de 30 días con la ruta de la instalación. El operador entra sin cuenta.</p>
