<?php
/*
 * Tema picocss — configuración de la instalación.
 *
 * Copiar este fichero como themes/picocss/config.php y ajustar. Es la ÚNICA configuración del tema: no se usan
 * constantes ni variables del config.php de RAD. Si no existe config.php, todo toma el valor por defecto
 * (sin logo → se muestra el nombre del sitio).
 * El despliegue del tema no debe sobrescribir config.php ni colors.css (son de cada instalación).
 *
 * Escribir en UTF-8. Las claves que falten o queden vacías ('') usan el valor por defecto.
 */
return array(

	/* ---------- Identidad ---------- */

	// Nombre del sitio (cabecera, login, título de la PWA). Por defecto: _DEF_SITENAME de RAD.
	'site_name'       => '',

	// Logos: ruta relativa a la raíz de RAD (p. ej. 'files/MIBD/logo.png') o URL absoluta.
	// Sin logo (o si el fichero no existe) se muestra el nombre del sitio.
	'logo'            => '',   // esquema claro (o ambos si no hay logo_dark)
	'logo_dark'       => '',   // esquema oscuro (opcional)
	'logo_login'      => '',   // pantalla de acceso (opcional; si no, 'logo')
	'logo_login_dark' => '',   // pantalla de acceso, oscuro (opcional; si no, 'logo_login')
	'brand_name'      => 0,    // 1: muestra también el nombre junto al logo
	'logo_invert'     => 0,    // 1: invierte el logo en esquema claro (para logos blancos sin variante oscura)

	/* ---------- Aspecto ---------- */

	// Paleta de Pico: '' (azure) o amber, blue, cyan, fuchsia, green, grey, indigo, jade, lime, orange,
	// pink, pumpkin, purple, red, sand, slate, violet, yellow, zinc. Colores finos: colors.css.
	'color'           => '',
	'scheme'          => 'auto',      // auto (sigue al sistema), light o dark; cada usuario puede cambiarlo en su menú
	'fluid'           => 0,           // 1: ancho completo (.container-fluid)
	'menu_icons'      => 0,           // 1: iconos de RAD en el menú
	'tabs'            => 'accordion', // accordion (grupos plegables) o tabs (solapas originales de RAD)
	'home'            => 1,           // 0: sin tarjetas de módulos en la portada
	'blocks'          => 0,           // 1: pinta también los bloques izquierdos de RAD bajo el menú lateral
	'jquery'          => 1,           // 0: no carga el jQuery del tema (si la instalación ya lo carga)
	'body_class'      => '',          // clases extra para <body>

	/* ---------- PWA (manifest.json se genera solo en files/<bd>/pwa/) ---------- */

	'pwa'             => 1,    // 0: sin manifiesto ni metas de PWA
	'pwa_name'        => '',   // por defecto: site_name / _DEF_SITENAME
	'pwa_short_name'  => '',   // por defecto: primeras palabras del nombre (máx. 12 caracteres)
	'pwa_description' => '',   // por defecto: _DEF_DESCRIPTION
	'pwa_color'       => '',   // color de barra y fondo (#rrggbb); por defecto #ffffff
	'pwa_accent'      => '',   // color de las iniciales del icono generado; por defecto #0172ad
	// Iconos: si hay icon-192.png / icon-512.png / icon-maskable-512.png / apple-touch-icon.png / favicon-32.png
	// en files/<bd>/pwa/ se usan; si no, se genera icon.svg con el logo (o las iniciales del nombre).
	// Accesos directos (menú del icono instalado): url relativa a la raíz de RAD.
	'pwa_shortcuts'   => array(
		// array('name' => 'Calendario', 'url' => 'index.php?V_dir=CALENDARIO&V_idmod=129'),
	),
);
