<?php
/*
 * Tema "picocss" para RAD (EDISA / Libra) — basado en Pico CSS 2 (https://picocss.com, licencia MIT).
 *
 * Contrato con el núcleo de RAD (mainfile.php):
 *   getTheme()  incluye este fichero;
 *   head()      pinta <!DOCTYPE>, <html>, <head>, incluye style.php y llama a themeheader()
 *               (o a themestyle() si la página va sin cabecera: headeroff, ventanas emergentes);
 *   foot()      llama a themefooter() y cierra </body></html>.
 * Además se usan: themesidebox() para los bloques, OpenTable()/CloseTable() y OpenTable2()/CloseTable2().
 *
 * Ficheros opcionales por instalación (mismos nombres que adminlte242):
 *   menuheader<_DEF_dbname>.php, headerleft<_DEF_dbname>.php, header<_DEF_dbname>.php,
 *   menuleft<_DEF_dbname>.php, headernav<_DEF_dbname>.php, style.<_DEF_appname|_DEF_appinstance|dbname>.css
 * Configuración del tema: themes/picocss/config.php (plantilla config.example.php). Ver README.md.
 */
include_once(dirname(__FILE__)."/pico.lib.php");
picoRAD_lapsprint(); // impresión de la ficha sin el V_lap=x del acordeón (ver pico.lib.php)

// Pico necesita modo estándar (HTML5) y <html> con idioma y esquema de color. Se respeta lo que defina config.php.
if (!defined('_DEF_DOCTYPE')) define('_DEF_DOCTYPE', "<!DOCTYPE html>");
if (!defined('_DEF_HTML')) define('_DEF_HTML', picoRAD_htmltag());

if (!function_exists('picoRAD_t')) {
	/* Literal traducido si existe la constante; si no, el texto por defecto (evita errores en PHP 8). */
	function picoRAD_t($const, $default) {
		return (defined($const) && constant($const)!="") ? constant($const) : picoRAD_lit($default);
	}
	/* Incluye un fichero de personalización de la instalación y pinta lo que devuelva (si devuelve texto). */
	function picoRAD_hook($file) {
		if ($file=="" || !file_exists($file)) return;
		$r = include_once($file);
		if (is_string($r)) echo $r;
	}
}

/************************************************************/
function themeheader() {
	global $PHP_SELF, $SESSION_blocks_left, $content, $V_index, $dbname, $menuoff, $blocksoff, $headeroff, $subfunc, $subbrowse,
		$menucollapse, $RAD_dropdownuser, $RAD_linklogin, $RAD_adminltebody, $picoRAD_mode;

	if ($dbname=="") $dbname = _DEF_dbname;
	$dir = "themes/".picoRAD_dir()."/";
	picoRAD_lapsall();

	// Petición AJAX: solo el cuerpo del módulo.
	if (isset($_REQUEST["ajax"]) && $_REQUEST["ajax"]!="") {
		ob_end_clean();
		$picoRAD_mode = "ajax";
		return "";
	}

	themestyle();
	echo "</head>\n";

	$body = "rad-pico";
	$TMP_cls = preg_replace('/[^A-Za-z0-9_ -]/', '', picoRAD_cfg('body_class'));
	if ($TMP_cls!="") $body .= " ".$TMP_cls;
	if ($RAD_adminltebody!="") $body .= " ".$RAD_adminltebody;

	// Listados incrustados (subbrowse) o páginas sin cabecera: solo el contenido.
	if ($subfunc=="browse" || $subbrowse!="" || $headeroff!="") {
		$picoRAD_mode = "embedded";
		echo "<body class='".picoRAD_h($body)." rad-embedded'>\n<div class='rad-content'>\n";
		return "";
	}
	$picoRAD_mode = "full";

	// Selector de idioma (solo en portada, como adminlte242).
	$langs = "";
	if ($V_index=="1" && file_exists("blocks/blocklang.php")) {
		$content = "";
		include_once("blocks/blocklang.php");
		$langs = str_replace("<br>", " ", $content);
		$content = "";
	}

	// Menú lateral: personalización de la instalación + árbol de módulos/artículos (si los bloques izquierdos están activos).
	ob_start();
	picoRAD_hook($dir."menuleft"._DEF_dbname.".php");
	if ($SESSION_blocks_left==1) { $m = include($dir."showmenus.php"); if (is_string($m)) echo $m; }
	if (picoRAD_cfg('blocks', '0')!="0" && $SESSION_blocks_left==1 && $blocksoff=="" && function_exists('blocks')) blocks("left");
	$sidebar = trim(ob_get_clean());
	// Portada (index.php sin módulo): tarjetas con los grupos del menú, solo si RAD no va a pintar ahí ningún bloque ni módulo
	// de portada visible para este usuario. 'home' => 0 en config.php las quita siempre.
	$homecards = "";
	if ($V_index=="1" && $SESSION_blocks_left==1 && isset($A_grupopadre) && picoRAD_cfg('home', '1')!="0" && picoRAD_homeblocks()==0)
		$homecards = picoRAD_homecards($A_grupopadre, isset($A_iconogrupopadre) ? $A_iconogrupopadre : array());

	$user = function_exists('getSessionVar') ? base64_decode(getSessionVar("SESSION_name")) : "";
	$linkprofile = $PHP_SELF."?V_dir=coremods&V_idmod=59&V_mod=usercontrol";
	$cont = picoRAD_container();
	ob_start(); picoRAD_hook($dir."menuheader"._DEF_dbname.".php"); $mh = trim(ob_get_clean());
	$tmenu = picoRAD_t('_DEF_NLSMenu', 'Menú');
	/*
	 * Estructura de picocss.com/docs:
	 *   <header><div class="container"> logo + <nav> </div></header>
	 *   <main class="container"> <aside> <nav> <details><summary>…<ul><li><a class="secondary"> </aside> <div role="document"> </main>
	 */
?>
<body class="<?php echo picoRAD_h($body.($sidebar=="" ? " rad-nosidebar" : "")); ?>">
<a class="rad-skip" href="#rad-main"><?php echo picoRAD_h(picoRAD_t('_PICO_SKIP', 'Saltar al contenido')); ?></a>
<header class="rad-topbar">
  <div class="<?php echo $cont; ?>">
    <a href="<?php echo picoRAD_h($PHP_SELF); ?>" class="rad-brand contrast" aria-label="<?php echo picoRAD_h(strip_tags(picoRAD_sitename())); ?>"><?php
	$logo = picoRAD_logohtml("rad-logo");
	echo $logo;
	// Si hay logo, solo el logo (el nombre queda para lectores de pantalla). 'brand_name' => 1 lo muestra.
	$showname = ($logo=="" || picoRAD_cfg('brand_name', '')!="");
	echo $showname ? "<strong>".picoRAD_sitename()."</strong>" : "<span class='rad-sr'>".picoRAD_sitename()."</span>";
?></a>
    <nav>
<?php if ($mh!="" || $langs!="") { ?>
      <ul>
<?php if ($mh!="") echo "        <li>".$mh."</li>\n"; ?>
<?php if ($langs!="") echo "        <li>".$langs."</li>\n"; ?>
      </ul>
<?php } ?>
      <ul>
        <li id="navbartitle"></li>
<?php
	if (function_exists('is_user') && !is_user()) {
		if ($RAD_linklogin!="") echo "        <li>".$RAD_linklogin."</li>\n";
	} else if ($RAD_dropdownuser!="") {
		echo "        <li>".picoRAD_h($user)."</li>\n";
	} else {
?>
        <li>
          <details class="dropdown">
            <summary><span class="rad-username"><?php echo picoRAD_h($user); ?></span><i class="fa fa-user-circle-o rad-usericon" aria-hidden="true"></i></summary>
            <ul dir="rtl">
<?php	// Modo de color en una sola fila: un desplegable compacto (Automático / Claro / Oscuro).
	$sch = picoRAD_scheme();
	$opts = "";
	foreach (array('auto'=>'Automático', 'light'=>'Claro', 'dark'=>'Oscuro') as $k=>$x)
		$opts .= "<option value='".$k."'".($sch==$k ? " selected" : "").">".picoRAD_lit($x)."</option>";
	echo "              <li class='rad-scheme-li'><label><i class='fa fa-adjust' aria-hidden='true'></i><span>".picoRAD_lit("Tema")."</span>"
		."<select class='rad-scheme-select' aria-label='".picoRAD_lit("Modo de color")."'>".$opts."</select></label></li>\n"; ?>
              <li><hr></li>
              <li><a href="<?php echo picoRAD_h($linkprofile); ?>"><?php echo picoRAD_t('_DEF_NLSProfile', 'Perfil'); ?></a></li>
              <li><a href="index.php?V_dir=coremods&amp;V_mod=usercontrol&amp;V_op=logout"><?php echo picoRAD_t('_LOGOUT', 'Salir'); ?></a></li>
            </ul>
          </details>
        </li>
<?php } ?>
<?php if ($sidebar!="") { ?>
        <li class="rad-menu-toggle-li"><a href="#rad-sidebar" class="secondary rad-menu-toggle" aria-controls="rad-sidebar" aria-expanded="false" aria-label="<?php echo picoRAD_h($tmenu); ?>"><i class="fa fa-bars" aria-hidden="true"></i></a></li>
<?php } ?>
      </ul>
    </nav>
  </div>
<?php
	picoRAD_hook($dir."headerleft"._DEF_dbname.".php");
	picoRAD_hook($dir."header"._DEF_dbname.".php");
?>
</header>
<main id="rad-main" class="<?php echo $cont; ?> rad-main">
<?php if ($sidebar!="") { ?>
  <aside id="rad-sidebar">
    <header>
      <h2><?php echo picoRAD_h($tmenu); ?></h2>
      <a href="#" class="secondary rad-menu-close" aria-label="<?php echo picoRAD_h(picoRAD_t('_DEF_NLSClose', 'Cerrar')); ?>"><i class="fa fa-times" aria-hidden="true"></i></a>
    </header>
    <nav class="is-sticky-above-lg" aria-label="<?php echo picoRAD_h($tmenu); ?>">
<?php echo $sidebar; ?>
    </nav>
  </aside>
<?php } ?>
  <div role="document" class="rad-content">
<?php picoRAD_hook($dir."headernav"._DEF_dbname.".php"); ?>
<?php
	echo $homecards;
}

/************************************************************/
/* Hojas de estilo y scripts. head() la llama directamente en páginas sin cabecera (ventanas emergentes). */
function themestyle() {
	picoRAD_printCSS(false);
	picoRAD_printJS();
}

/************************************************************/
function themefooter() {
	global $RAD_footHTML, $picoRAD_mode;
	if ((isset($_REQUEST["ajax"]) && $_REQUEST["ajax"]!="") || $picoRAD_mode=="ajax") {
		die(); // por AJAX solo se pinta el cuerpo del módulo
	}
	echo picoRAD_lapsmap();
	if ($picoRAD_mode=="embedded") {
		echo "\n</div><!-- /.rad-content -->\n";
		return;
	}
	if ($picoRAD_mode!="full") return; // themeheader() no llegó a pintar la estructura
	if ($RAD_footHTML=="" && defined('_DEF_FOOT') && _DEF_FOOT!="_DEF_FOOT") $RAD_footHTML = _DEF_FOOT;
?>

  </div><!-- /.rad-content -->
</main>
<?php if ($RAD_footHTML!="") echo "<footer class='".picoRAD_container()." rad-footer'><small>".$RAD_footHTML."</small></footer>\n"; ?>
<?php
	// RAD pinta los bloques de pie (blocks("footer")) justo después de themefooter() y antes de </body>: este contenedor los
	// recoge con el ancho de la página. Se cierra solo con </body>; vacío no se ve (CSS :not(:has(*))).
	echo "<div class='".picoRAD_container()." rad-blocks-foot'>\n";
}

/************************************************************/
function themesidebox($TMP_title, $TMP_content) {
	echo "<section class='rad-sidebox'>";
	if (trim($TMP_title)!="") echo "<h6>".$TMP_title."</h6>";
	echo str_replace("</a><br>", "</a>", $TMP_content)."</section>\n";
}

/************************************************************/
/* OpenTable($id) solo lo llama themecenterbox() (blocks.php) para los bloques del centro: va como <article> de Pico. */
function OpenTable($id="") {
	global $picoRAD_tables;
	if (!is_array($picoRAD_tables)) $picoRAD_tables = array();
	$picoRAD_tables[] = ((string)$id!=="");
	echo ((string)$id!=="") ? "\n<article class='rad-block' id='rad-block-".picoRAD_h(preg_replace('/[^A-Za-z0-9_-]/', '', $id))."'>\n" : "\n";
}
function CloseTable() {
	global $picoRAD_tables;
	$block = (is_array($picoRAD_tables) && count($picoRAD_tables)) ? array_pop($picoRAD_tables) : false;
	echo $block ? "\n</article>\n" : "\n";
}
function OpenTable2() { echo "\n<div class=\"row\">\n"; }
function CloseTable2() { echo "\n</div>\n"; }
?>
