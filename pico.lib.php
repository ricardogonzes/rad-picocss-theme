<?php
/*
 * Tema "picocss" para RAD (EDISA / Libra) — funciones auxiliares.
 *
 * Todo lleva el prefijo picoRAD_ y está protegido con function_exists() para poder incluirse
 * desde theme.php, style.php y las páginas de login sin redeclarar nada.
 * Sintaxis compatible con PHP 5.3 … 8.x (sin [], sin ??, sin tipos).
 */

if (!function_exists('picoRAD_dir')) {

/* Carpeta del tema (permite renombrar la carpeta sin tocar código). */
function picoRAD_dir() {
	return basename(dirname(__FILE__));
}

/* Ruta web relativa a la raíz de RAD (index.php siempre está en la raíz). */
function picoRAD_url($file) {
	global $dir_root;
	return $dir_root."themes/".picoRAD_dir()."/".$file;
}

/* URL de un fichero del tema con ?v=<fecha de modificación>: cada cambio invalida la caché (navegador y Cloudflare). */
function picoRAD_vurl($file) {
	global $RAD_nocacheCSS;
	$t = @filemtime(dirname(__FILE__)."/".$file);
	if ($RAD_nocacheCSS!="") $t = time();
	return picoRAD_url($file).($t ? "?v=".$t : "");
}

/* Escapa para HTML sin romper textos latin1 ni utf8 (solo toca & < > " '). */
function picoRAD_h($s) {
	return htmlspecialchars((string)$s, ENT_QUOTES, 'ISO-8859-1', false); // false: no recodifica entidades ya escritas (Men&uacute;)
}

/*
 * Configuración del tema: TODA sale de themes/picocss/config.php (un fichero PHP que devuelve un array; plantilla
 * documentada en config.example.php). No se leen constantes ni variables del config.php de RAD. Sin fichero → valores por defecto.
 */
function picoRAD_cfg($key, $default="") {
	global $picoRAD_cfgcache;
	if (!is_array($picoRAD_cfgcache)) {
		$picoRAD_cfgcache = array();
		$dir = dirname(__FILE__)."/";
		if (file_exists($dir."config.php")) {
			$r = include($dir."config.php");
			if (is_array($r)) $picoRAD_cfgcache = $r;
		}
	}
	if (!isset($picoRAD_cfgcache[$key]) || $picoRAD_cfgcache[$key]==="" || $picoRAD_cfgcache[$key]===null) return $default;
	$v = $picoRAD_cfgcache[$key];
	if (is_bool($v)) return $v ? "1" : "0";   // true/false/1/0 → "1"/"0" (mismo resultado en PHP 7 y 8)
	return is_scalar($v) ? (string)$v : $v;
}
/* Texto a UTF-8 (para JSON): decodifica entidades HTML y convierte desde ISO-8859-1 si no es UTF-8 válido. */
function picoRAD_utf8($s) {
	$s = (string)$s;
	if (!preg_match('//u', $s)) $s = function_exists('mb_convert_encoding') ? mb_convert_encoding($s, "UTF-8", "ISO-8859-1") : utf8_encode($s);
	return trim(html_entity_decode($s, ENT_QUOTES, "UTF-8"));
}
/* Ruta web de la instalación (la de _DEF_URL; si no, la del script), con / al final. */
function picoRAD_basepath() {
	$p = "";
	if (defined('_DEF_URL') && _DEF_URL!="_DEF_URL") $p = (string)parse_url(_DEF_URL, PHP_URL_PATH);
	if ($p=="" && isset($_SERVER['SCRIPT_NAME'])) $p = dirname($_SERVER['SCRIPT_NAME']);
	$p = "/".trim(str_replace("\\", "/", $p), "/")."/";
	return ($p=="//") ? "/" : $p;
}

/* Variante de color de Pico: 'color' de config.php (amber, blue, jade, red, slate, zinc…). */
function picoRAD_cssfile() {
	$color = picoRAD_cfg('color', '');
	$color = strtolower(preg_replace('/[^a-zA-Z]/', '', (string)$color));
	if ($color!="" && $color!="azure" && file_exists(dirname(__FILE__)."/css/pico/pico.".$color.".min.css")) {
		return "css/pico/pico.".$color.".min.css";
	}
	return "css/pico/pico.min.css";
}

/* Esquema de color: light (por defecto), dark o auto (sigue al sistema). */
function picoRAD_scheme() {
	// Preferencia del usuario (menú de usuario → Modo claro/oscuro/automático, cookie picoRAD_scheme) o la opción de la instalación.
	$c = isset($_COOKIE['picoRAD_scheme']) ? strtolower($_COOKIE['picoRAD_scheme']) : "";
	if ($c=="light" || $c=="dark" || $c=="auto") return $c;
	$s = strtolower(picoRAD_cfg('scheme', 'auto'));
	if ($s!="dark" && $s!="light") $s = "auto";
	return $s;
}

/*
 * PWA. El manifiesto se genera solo con los datos de la instalación y se guarda en files/<bd>/pwa/manifest.json
 * (se reescribe cuando cambia algo):
 *   name        'pwa_name' > nombre del sitio (_DEF_SITENAME)     short_name  'pwa_short_name' > primeras palabras (máx. 12)
 *   description 'pwa_description' > _DEF_DESCRIPTION > _DEF_SLOGAN   lang     idioma por defecto (_DEF_LANGUAGE)
 *   start_url / scope / id: ruta de _DEF_URL                         colores  'pwa_color' (barra y fondo), claro/oscuro de Pico
 *   iconos: icon-192.png, icon-512.png, icon-maskable-512.png de esa carpeta si existen; si no, icon.svg generado con el logo
 *           (o las iniciales del nombre). apple-touch-icon.png y favicon-32.png se enlazan si existen.
 *   shortcuts: 'pwa_shortcuts' => array(array('name'=>..., 'url'=>...), ...)
 * 'pwa' => false lo desactiva. Ver README.md.
 */
function picoRAD_pwadir() {
	global $dbname;
	$db = ($dbname!="") ? $dbname : (defined('_DEF_dbname') ? _DEF_dbname : "");
	$db = preg_replace('/[^A-Za-z0-9_.-]/', '', $db);
	return ($db=="") ? "" : "files/".$db."/pwa/";
}
/* Escribe un fichero solo si su contenido cambia. Devuelve false si no se puede. */
function picoRAD_writeif($f, $data) {
	if (file_exists($f) && @file_get_contents($f)===$data) return true;
	$d = dirname($f);
	if (!is_dir($d) && !@mkdir($d, 0755, true)) return false;
	return (@file_put_contents($f, $data, LOCK_EX)!==false);
}
/* Icono SVG cuadrado: el logo centrado (incrustado) o, sin logo, las iniciales del nombre. */
function picoRAD_pwasvg($name, $bg, $fg) {
	$l = picoRAD_logos("logo");
	$img = "";
	if ($l['light']!="" && !preg_match('#^(https?:)?//#i', $l['light']) && @filesize($l['light'])<600000) {
		$ext = strtolower(pathinfo($l['light'], PATHINFO_EXTENSION));
		$mime = array('png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','gif'=>'image/gif','webp'=>'image/webp','svg'=>'image/svg+xml');
		if (isset($mime[$ext])) $img = "data:".$mime[$ext].";base64,".base64_encode(file_get_contents($l['light']));
	}
	$svg = "<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 512 512'><rect width='512' height='512' fill='".$bg."'/>";
	if ($img!="") {
		$svg .= "<image href='".$img."' x='96' y='96' width='320' height='320' preserveAspectRatio='xMidYMid meet'/>";
	} else {
		$ini = "";
		foreach (preg_split('/\s+/u', $name) as $w) { if ($w!="" && mb_strlen($ini, "UTF-8")<2) $ini .= mb_strtoupper(mb_substr($w, 0, 1, "UTF-8"), "UTF-8"); }
		$svg .= "<text x='256' y='256' dy='.35em' text-anchor='middle' font-family='system-ui,-apple-system,Segoe UI,Roboto,sans-serif' font-size='220' font-weight='700' fill='".$fg."'>"
			.htmlspecialchars($ini, ENT_QUOTES, "UTF-8")."</text>";
	}
	return $svg."</svg>\n";
}
function picoRAD_manifest() {
	$d = picoRAD_pwadir();
	$base = picoRAD_basepath();
	$name = picoRAD_utf8(picoRAD_cfg('pwa_name', picoRAD_cfg('site_name', (defined('_DEF_SITENAME') && _DEF_SITENAME!="_DEF_SITENAME") ? _DEF_SITENAME : "RAD")));
	$short = picoRAD_utf8(picoRAD_cfg('pwa_short_name'));
	if ($short=="") {
		foreach (preg_split('/\s+/u', $name) as $w) {
			if ($short!="" && mb_strlen($short." ".$w, "UTF-8")>12) break;
			$short = trim($short." ".$w);
		}
		if (mb_strlen($short, "UTF-8")>12) $short = mb_substr($short, 0, 12, "UTF-8");
	}
	$desc = picoRAD_cfg('pwa_description');
	if ($desc=="" && defined('_DEF_DESCRIPTION') && _DEF_DESCRIPTION!="_DEF_DESCRIPTION") $desc = _DEF_DESCRIPTION;
	if ($desc=="" && defined('_DEF_SLOGAN') && _DEF_SLOGAN!="_DEF_SLOGAN") $desc = _DEF_SLOGAN;
	$color = preg_match('/^#[0-9a-fA-F]{3,8}$/', picoRAD_cfg('pwa_color')) ? picoRAD_cfg('pwa_color') : "#ffffff";
	$accent = preg_match('/^#[0-9a-fA-F]{3,8}$/', picoRAD_cfg('pwa_accent')) ? picoRAD_cfg('pwa_accent') : "#0172ad";
	$lang = defined('_DEF_LANGUAGE') ? _DEF_LANGUAGE : "";
	$langs = array('spanish'=>'es','english'=>'en','galician'=>'gl','catalan'=>'ca','french'=>'fr','portuguese'=>'pt','german'=>'de','italian'=>'it','basque'=>'eu');
	$m = array(
		'name' => $name, 'short_name' => $short,
		'id' => $base, 'start_url' => $base."index.php", 'scope' => $base,
		'display' => 'standalone', 'lang' => isset($langs[$lang]) ? $langs[$lang] : 'es', 'dir' => 'ltr',
		'background_color' => $color, 'theme_color' => $color,
		'categories' => array('business', 'productivity'),
		'icons' => array(),
	);
	if ($desc!="") $m['description'] = picoRAD_utf8($desc);
	$png = array('icon-192.png'=>array('192x192','any'), 'icon-512.png'=>array('512x512','any'), 'icon-maskable-512.png'=>array('512x512','maskable'));
	foreach ($png as $f=>$x) if (file_exists($d.$f)) $m['icons'][] = array('src'=>$f, 'sizes'=>$x[0], 'type'=>'image/png', 'purpose'=>$x[1]);
	if (count($m['icons'])==0 || !file_exists($d."icon-192.png")) {
		$svg = picoRAD_pwasvg($name, $color, $accent);
		if (picoRAD_writeif($d."icon.svg", $svg)) $m['icons'][] = array('src'=>'icon.svg', 'sizes'=>'any', 'type'=>'image/svg+xml', 'purpose'=>'any');
	}
	$sc = picoRAD_cfg('pwa_shortcuts', array());
	if (is_array($sc) && count($sc)) {
		$m['shortcuts'] = array();
		foreach ($sc as $x) {
			if (!is_array($x) || !isset($x['name']) || !isset($x['url'])) continue;
			$u = (string)$x['url'];
			if (!preg_match('#^(https?:)?/#i', $u)) $u = $base.ltrim($u, "/");
			$it = array('name'=>picoRAD_utf8($x['name']), 'url'=>$u);
			if (file_exists($d."icon-192.png")) $it['icons'] = array(array('src'=>'icon-192.png', 'sizes'=>'192x192'));
			$m['shortcuts'][] = $it;
		}
	}
	$flags = (defined('JSON_UNESCAPED_SLASHES') ? JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT : 0);
	return json_encode($m, $flags)."\n";
}
function picoRAD_pwa() {
	global $dir_root;
	if (picoRAD_cfg('pwa', '1')=="0") return "";
	$d = picoRAD_pwadir();
	$json = ($d=="") ? "" : picoRAD_manifest();
	if ($d=="" || !picoRAD_writeif($d."manifest.json", $json)) {
		return file_exists($d."manifest.json") ? "" : "<!-- picocss: no se pudo escribir ".$d."manifest.json (permisos) -->\n";
	}
	$v = function ($f) use ($d, $dir_root) { return $dir_root.$d.$f."?v=".@filemtime($d.$f); };
	$color = preg_match('/^#[0-9a-fA-F]{3,8}$/', picoRAD_cfg('pwa_color')) ? picoRAD_cfg('pwa_color') : "#ffffff";
	$o = "<link rel='manifest' href='".$v("manifest.json")."'>\n";
	$s = picoRAD_scheme();
	if ($s!="dark") $o .= "<meta name='theme-color' content='".$color."'".($s=="auto" ? " media='(prefers-color-scheme: light)'" : "").">\n";
	if ($s!="light") $o .= "<meta name='theme-color' content='#13171f'".($s=="auto" ? " media='(prefers-color-scheme: dark)'" : "").">\n";
	if (file_exists($d."apple-touch-icon.png")) $o .= "<link rel='apple-touch-icon' href='".$v("apple-touch-icon.png")."'>\n";
	if (file_exists($d."favicon-32.png")) $o .= "<link rel='icon' type='image/png' sizes='32x32' href='".$v("favicon-32.png")."'>\n";
	else if (file_exists($d."icon.svg")) $o .= "<link rel='icon' type='image/svg+xml' href='".$v("icon.svg")."'>\n";
	$o .= "<meta name='mobile-web-app-capable' content='yes'>\n<meta name='apple-mobile-web-app-capable' content='yes'>\n";
	$m = json_decode($json, true);
	$o .= "<meta name='apple-mobile-web-app-title' content='".picoRAD_h(picoRAD_lit(isset($m['short_name']) ? $m['short_name'] : ""))."'>\n";
	$o .= "<meta name='apple-mobile-web-app-status-bar-style' content='default'>\n";
	return $o;
}

/*
 * Portada: una tarjeta por grupo del menú lateral con el número de módulos y sus enlaces.
 * Usa lo que calcula showmenus.php ($picoA_*, grupos raíz e iconos), así que respeta permisos, dispositivo e idioma.
 */
/* Literal del tema (escrito en UTF-8) como HTML válido con cualquier juego de caracteres: los no ASCII van como entidades
 * (RAD declara ISO-8859-1 en <meta> pero el servidor puede mandar la cabecera en UTF-8). */
function picoRAD_lit($s) {
	if (!preg_match('/[\x80-\xff]/', $s)) return $s;
	return htmlentities($s, ENT_NOQUOTES, "UTF-8", false);
}

function picoRAD_homeleaves($grupo, $nivel) {
	global $picoA_orden, $picoA_item, $picoA_link;
	$r = array();
	if (!isset($picoA_orden[$grupo]) || $nivel>20) return $r;
	$o = $picoA_orden[$grupo]; asort($o);
	foreach ($o as $k=>$x) {
		$item = $picoA_item[$k];
		if ($picoA_link[$k]!="") $r[] = array($item, $picoA_link[$k]);
		if ($item!=$grupo && isset($picoA_orden[$item]) && count($picoA_orden[$item])>0) $r = array_merge($r, picoRAD_homeleaves($item, $nivel+1));
	}
	return $r;
}
/*
 * ¿Pintará RAD algo propio en la portada para este usuario? Reproduce los filtros de blocks() (blocks.php) para los bloques
 * que se ven en la portada (cabecera, centro y pie siempre; izquierda/derecha solo si se pintan) y los de index.php para los
 * módulos de portada (modulos.home=1). Basta uno visible para no pintar las tarjetas de módulos. No pinta nada: solo cuenta.
 */
function picoRAD_homeblocks() {
	global $RAD_dbi, $RAD_device, $RAD_blocksonly, $SESSION_blocks_left, $SESSION_blocks_right, $SESSION_blocks_header, $SESSION_blocks_footer, $_BLOCKS;
	if (!function_exists('sql_query') || !function_exists('verifyProfile')) return 0;
	$c = function ($k, $d) { return defined($k) ? constant($k) : $d; };
	if ($SESSION_blocks_left=="2" || $SESSION_blocks_right=="2") return 0; // blocks() sale sin pintar nada en ese caso
	$dev = ($RAD_device!="") ? $RAD_device : (function_exists('getSessionVar') ? getSessionVar("SESSION_device") : "");
	$devok = function ($d) use ($dev) { return ($d=="" || $dev=="" || strpos(",".$d.",", ",".$dev.",")!==false); };
	$sides = array();
	if ($SESSION_blocks_header!="2" && $SESSION_blocks_header!=="0") $sides[] = "h";
	$sides[] = "c";
	if ($SESSION_blocks_footer!="2" && $SESSION_blocks_footer!=="0") $sides[] = "f";
	if (picoRAD_cfg('blocks', '0')!="0" || $c('_DEF_mainfile_print_blocks_left', '')=="1") $sides[] = "l";
	if ($c('_DEF_mainfile_print_blocks_right', '')=="1") $sides[] = "r";
	$n = 0;
	$cfg = function_exists('getSessionVar') ? getSessionVar("SESSION_cfg") : "";
	foreach ($sides as $side) {
		if (file_exists("blocksWEB/blocks".$cfg.".".$side.".php")) $n++;
		if ($side=="c" && $c('_DEF_BLOCKS_IN_CONFIG', '')=='1') {
			if (isset($_BLOCKS['c']) && is_array($_BLOCKS['c'])) foreach ($_BLOCKS['c'] as $bl) if (verifyProfile("", isset($bl[$c('_DBF_B_PUBLIC', 'publico')]) ? $bl[$c('_DBF_B_PUBLIC', 'publico')] : "")) $n++;
			continue;
		}
		$r = sql_query("select * from ".$c('_DBT_BLOCKS', 'bloques')." where ".$c('_DBF_B_POSITION', 'posicion')."='".$side."' AND ".$c('_DBF_B_ACTIVE', 'activo')."='1'", $RAD_dbi);
		while ($r && ($row = sql_fetch_array($r, $RAD_dbi))) {
			$home = isset($row['home']) ? (string)$row['home'] : "";
			$idm = isset($row['idmodulos']) ? (string)$row['idmodulos'] : "";
			$ida = isset($row['idarticulos']) ? (string)$row['idarticulos'] : "";
			// En portada ($V_idmod vacío, sin artículo): mismas condiciones que blocks().
			if ($ida!="" && $idm=="") continue;
			if ($ida=="" && $idm!="" && $home!="0" && $home!="1") continue;
			if ($ida!="" && $idm!="" && $home!="0" && $home!="1") continue;
			if ($home!="0" && $home!="1" && ($idm!="" || $ida!="")) continue;
			if ($home=="2") continue;
			if (!$devok(isset($row['device']) ? (string)$row['device'] : "")) continue;
			$file = (string)$row[$c('_DBF_B_BLOCKFILE', 'fichero')];
			if ($RAD_blocksonly!="" && $file!="" && strpos(",".$RAD_blocksonly.",", ",".$file.",")===false) continue;
			$prof = (string)$row[$c('_DBF_B_PROFILE', 'perfiles')];
			if ($c('_DBT_BLOCKSGROUP', '_DBT_BLOCKSGROUP')!="_DBT_BLOCKSGROUP") {
				$r2 = sql_query("select * from "._DBT_BLOCKSGROUP." where "._DBF_BG_IDBLOCK."='".$row[$c('_DBF_B_IDBLOCK', 'idbloque')]."'", $RAD_dbi);
				while ($r2 && ($row2 = sql_fetch_array($r2, $RAD_dbi))) if ($row2[_DBF_BG_PROFILES]!="") $prof .= ($prof!="" ? "," : "").$row2[_DBF_BG_PROFILES];
			}
			if (verifyProfile($prof, (string)$row[$c('_DBF_B_PUBLIC', 'publico')])) $n++;
		}
	}
	// Módulos de portada (index.php): home=1, permitidos y del dispositivo.
	$r = sql_query("select * from ".$c('_DBT_MODULES', 'modulos')." WHERE ".$c('_DBF_M_HOME', 'home')."='1'", $RAD_dbi);
	while ($r && ($row = sql_fetch_array($r, $RAD_dbi))) {
		if (!$devok(isset($row['device']) ? (string)$row['device'] : "")) continue;
		if (function_exists('is_modulepermitted') && is_modulepermitted($row[$c('_DBF_M_IDMODULE', 'idmodulo')], $row[$c('_DBF_M_DIR', 'directorio')], $row[$c('_DBF_M_FILE', 'fichero')])) $n++;
	}
	return $n;
}
function picoRAD_homecards($grupos, $iconos) {
	if (!is_array($grupos) || count($grupos)==0) return "";
	asort($grupos);
	$cards = "";
	$conicono = (picoRAD_cfg('menu_icons', '')!="" && picoRAD_cfg('menu_icons', '')!="0");
	foreach ($grupos as $g=>$orden) {
		$leaves = picoRAD_homeleaves($g, 0);
		$n = count($leaves);
		if ($n==0) continue;
		// Icono del grupo solo si 'menu_icons' está activo y el grupo tiene uno (como en el menú lateral): sin icono, sin hueco.
		$ico = ($conicono && isset($iconos[$g]) && trim($iconos[$g])!="") ? "<span class='rad-home-icon'>".$iconos[$g]."</span>" : "";
		$lis = "";
		foreach ($leaves as $l) $lis .= "      <li><a href='".$l[1]."'>".$l[0]."</a></li>\n";
		$cards .= "  <article class='rad-home-card'>\n"
			."    <header>".$ico."<h3>".($n==1 ? "<a href='".$leaves[0][1]."'>".$g."</a>" : $g)."</h3>"
			."<span class='rad-home-count' title='".$n." ".picoRAD_lit($n==1 ? "módulo" : "módulos")."'>".$n."</span></header>\n"
			."    <ul>\n".$lis."    </ul>\n  </article>\n";
	}
	if ($cards=="") return "";
	return "<section class='rad-home'>\n<h2>".picoRAD_t('_PICO_HOME', 'Inicio')."</h2>\n<div class='rad-home-grid'>\n".$cards."</div>\n</section>\n";
}

/* Código ISO del idioma de la sesión, para <html lang>. */
function picoRAD_lang() {
	$l = function_exists('getSessionVar') ? getSessionVar("SESSION_locale") : "";
	if ($l!="") return substr(preg_replace('/[^a-zA-Z_-]/', '', $l), 0, 5);
	$lang = function_exists('getSessionVar') ? getSessionVar("SESSION_lang") : "";
	if ($lang=="" && defined('_DEF_LANGUAGE')) $lang = _DEF_LANGUAGE;
	$map = array('spanish'=>'es','english'=>'en','galician'=>'gl','catalan'=>'ca','french'=>'fr',
		'portuguese'=>'pt','brazilian'=>'pt-BR','german'=>'de','italian'=>'it','basque'=>'eu');
	return isset($map[$lang]) ? $map[$lang] : 'es';
}

/* <html …> con idioma y esquema, para _DEF_HTML. */
function picoRAD_htmltag() {
	$s = picoRAD_scheme();
	return "<html lang='".picoRAD_lang()."'".($s!="auto" ? " data-theme='".$s."'" : "").">\n";
}

/*
 * Hojas de estilo del tema. Se pintan una sola vez por página.
 * $inline=true → dentro de un <style> (modo impresión/envío de RAD): se usan @import.
 */
function picoRAD_printCSS($inline=false) {
	global $picoRAD_cssdone, $RAD_nocacheCSS;
	if ($picoRAD_cssdone) return;
	$picoRAD_cssdone = true;
	$files = array(picoRAD_cssfile(), "css/font-awesome.min.css", "css/rad-pico.css");
	if (file_exists(dirname(__FILE__)."/colors.css")) $files[] = "colors.css"; // variables de color de Pico (ver colors.css)
	if ($inline) {
		foreach ($files as $f) echo "@import url('".picoRAD_vurl($f)."');\n";
		return;
	}
	echo "<meta name='viewport' content='width=device-width, initial-scale=1'>\n";
	echo "<meta name='color-scheme' content='".(picoRAD_scheme()=="auto" ? "light dark" : picoRAD_scheme())."'>\n";
	echo picoRAD_pwa();
	foreach ($files as $f) echo "<link rel='stylesheet' type='text/css' href='".picoRAD_vurl($f)."'>\n";
}

/* Scripts del tema (jQuery para módulos que lo esperan + JS del tema). Una sola vez por página. */
function picoRAD_printJS() {
	global $picoRAD_jsdone;
	if ($picoRAD_jsdone) return;
	$picoRAD_jsdone = true;
	if (picoRAD_cfg('jquery', '1')!="0") echo "<script src='".picoRAD_vurl("js/jquery.min.js")."'></script>\n";
	if (file_exists("images/js/jquery.magnific-popup.js")) {
		echo "<link rel='stylesheet' href='images/js/magnific-popup.css'>\n";
		echo "<script src='images/js/jquery.magnific-popup.js'></script>\n";
	}
	echo "<script src='".picoRAD_vurl("js/rad-pico.js")."'></script>\n";
}

/*
 * Logos: se configuran en config.php del tema (no se buscan ficheros):
 *   'logo'       => logo para el esquema claro (o para ambos)        p. ej. 'files/MIBD/logo_black.png'
 *   'logo_dark'  => logo para el esquema oscuro (opcional)          p. ej. 'files/MIBD/logo_white.png'
 *   'logo_login', 'logo_login_dark' => variantes para la pantalla de acceso (opcional; si no, las anteriores)
 * Rutas relativas a la raíz de RAD o URL absolutas. Si no hay logo (o el fichero no existe) se muestra el nombre del sitio.
 * Devuelve array('light'=>ruta, 'dark'=>ruta, 'single'=>ruta si solo hay uno).
 */
function picoRAD_logofile($f) {
	$f = trim((string)$f);
	if ($f=="") return "";
	if (preg_match('#^(https?:)?//#i', $f)) return $f;
	$f = ltrim($f, "/");
	return (strpos($f, "..")===false && file_exists($f)) ? $f : "";
}
function picoRAD_logos($prefix="logo") {
	$k = ($prefix=="logo.login") ? "logo_login" : "logo";
	$light = picoRAD_logofile(picoRAD_cfg($k));
	$dark  = picoRAD_logofile(picoRAD_cfg($k."_dark"));
	if ($light=="" && $dark=="" && $k!="logo") return picoRAD_logos("logo");
	if ($light=="") $light = $dark;
	$single = ($dark=="" || $dark==$light) ? $light : "";
	if ($dark=="") $dark = $light;
	return array('light'=>$light, 'dark'=>$dark, 'single'=>$single);
}

/* Compatibilidad: primer logo disponible. */
function picoRAD_logo($mini=false) {
	$l = picoRAD_logos("logo");
	return $l['light'];
}

/* <img> del logo: uno por esquema si hay dos ficheros distintos; CSS muestra el que toca. "" si no hay logo. */
function picoRAD_logohtml($class, $prefix="logo") {
	$l = picoRAD_logos($prefix);
	if ($l['light']=="") return "";
	$alt = picoRAD_h(strip_tags(picoRAD_sitename()));
	if ($l['light']==$l['dark']) {
		return "<img src='".picoRAD_h($l['light'])."' alt='".$alt."' class='".$class.picoRAD_logoclass()."'>";
	}
	return "<img src='".picoRAD_h($l['light'])."' alt='".$alt."' class='".$class." rad-logo-light'>"
		."<img src='".picoRAD_h($l['dark'])."' alt='' class='".$class." rad-logo-dark'>";
}

/* Contenedor de Pico: .container (como picocss.com) o .container-fluid con 'fluid' => 1. */
function picoRAD_container() {
	$v = picoRAD_cfg('fluid', '');
	return ($v!="" && $v!="0") ? "container-fluid" : "container";
}

/* Clase extra del logo: con 'logo_invert' => 1 se invierte en esquema claro (logos blancos). */
function picoRAD_logoclass() {
	$v = picoRAD_cfg('logo_invert', '');
	return ($v!="" && $v!="0") ? " rad-logo-invert" : "";
}

/*
 * Solapas → acordeón. En la ficha se pide a RAD la vista "todas las solapas" (V_lap=x, la del botón ↔) y
 * themefooter() publica a qué solapa pertenece cada campo; rad-pico.js pone una cabecera <details> por solapa.
 * En edición/alta se mantiene una solapa por página (RAD no guarda con V_lap=x): la actual va abierta y las demás son
 * cabeceras cerradas que llevan a su solapa.
 * 'tabs' => "tabs" deja las solapas de RAD.
 */
function picoRAD_tabsmode() {
	return strtolower(picoRAD_cfg('tabs', 'accordion'))=="tabs" ? "tabs" : "accordion";
}
/*
 * Imprimir / enviar (subfunc=list|sendlist, V_typePrint, V_typeSend): sin acordeón, como RAD (una solapa, sin sub-listados).
 * El enlace "Imprimir" de la ficha arrastra el V_lap=x que pone el tema, y con él la impresión salía con los sub-listados
 * vacíos y descolocados. Se llama al cargar theme.php porque esas páginas (headeroff) no pasan por themeheader().
 */
function picoRAD_lapsprint() {
	$g = function ($k) { return isset($GLOBALS[$k]) ? (string)$GLOBALS[$k] : ""; };
	if ($g('subfunc')!="list" && $g('subfunc')!="sendlist" && $g('V_typePrint')=="" && $g('V_typeSend')=="") return false;
	if ($g('V_lap')=="x") $GLOBALS['V_lap'] = "";
	return true;
}
function picoRAD_lapsall() {
	global $func, $V_lap, $V_lapnew;
	if (picoRAD_tabsmode()!="accordion") return;
	if (picoRAD_lapsprint()) return;
	// Ficha: siempre todas las solapas; si se pidió una (p. ej. al volver de guardar), rad-pico.js abre esa.
	if ($func=="detail" && $V_lapnew=="") { if ($V_lap!="" && $V_lap!="x") $GLOBALS['picoRAD_lapopen'] = $V_lap; $V_lap = "x"; }
	// En edición NO: con V_lap=x RAD no guarda (también pasa con su botón ↔). El enlace "Editar" de la ficha arrastra V_lap=x: se quita.
	if (($func=="edit" || $func=="update" || $func=="new" || $func=="insert") && $V_lap=="x") $V_lap = "";
}
function picoRAD_lapsmap() {
	global $fields, $numf, $func, $V_lap;
	if (picoRAD_tabsmode()!="accordion" || $V_lap!="x" || $func!="detail" || !is_array($fields)) return "";
	$n = ($numf>0) ? $numf : count($fields);
	$last = ""; $laps = array(); $map = array();
	for ($i=0; $i<$n; $i++) {
		if (!isset($fields[$i]) || !is_object($fields[$i]) || !isset($fields[$i]->name)) continue;
		$o = isset($fields[$i]->overlap) ? trim($fields[$i]->overlap) : "";
		if ($o!="") $last = $o;
		if ($last=="") continue; // campos anteriores a la primera solapa: siempre visibles
		$k = array_search(urlencode($last), $laps);
		if ($k===false) { $laps[] = urlencode($last); $k = count($laps)-1; }
		$name = preg_replace('/[^A-Za-z0-9_\/.-]/', '', $fields[$i]->name);
		$map[] = '"'.$name.'":'.$k;
		if (strpos($name, "/")!==false) $map[] = '"'.basename($name).'":'.$k; // sub-listados de otra carpeta: div#browse<MODULO>
	}
	if (count($laps)<2) return "";
	$open = isset($GLOBALS['picoRAD_lapopen']) ? array_search(urlencode($GLOBALS['picoRAD_lapopen']), $laps) : false;
	foreach ($laps as $j=>$l) $laps[$j] = '"'.preg_replace('/[^A-Za-z0-9%+._*-]/', '', $l).'"';
	return "\n<script>window.picoRAD_laps={laps:[".implode(",", $laps)."],map:{".implode(",", $map)."},open:".($open===false ? "-1" : (int)$open)."};</script>\n";
}

/* Juego de caracteres de la página (_CHARSET de RAD; utf-8 por defecto). */
function picoRAD_charset() {
	return (defined('_CHARSET') && _CHARSET!="_CHARSET" && _CHARSET!="") ? _CHARSET : "utf-8";
}

/* Texto escrito en UTF-8 (en el código del tema) convertido al juego de caracteres de la página. */
function picoRAD_u($s) {
	if (stripos(picoRAD_charset(), "utf")!==false) return $s;
	return function_exists('mb_convert_encoding') ? mb_convert_encoding($s, "ISO-8859-1", "UTF-8") : utf8_decode($s);
}

/*
 * Página completa de acceso con el aspecto del login (article de Pico centrado, logo o nombre del sitio y un subtítulo).
 * La usan login2FA.php y las páginas de acceso de RAD que lo comprueban con function_exists('picoRAD_authpage'),
 * p. ej. el restablecimiento de contraseña. $html es el cuerpo de la tarjeta, ya escapado; $head, HTML extra para <head>.
 */
function picoRAD_authpage($subtitle, $html, $head="") {
	global $RAD_SITENAMELOGIN;
	$title = ($RAD_SITENAMELOGIN!="") ? $RAD_SITENAMELOGIN : picoRAD_sitename();
	$logo = picoRAD_logohtml("rad-login-logo", "logo.login");
	while (ob_get_level()>0) ob_end_clean();
	echo "<!DOCTYPE html>\n".picoRAD_htmltag();
	echo "<head>\n<meta charset='".picoRAD_h(picoRAD_charset())."'>\n<title>".picoRAD_sitename()."</title>\n"
		."<meta name='viewport' content='width=device-width, initial-scale=1'>\n<meta name='robots' content='noindex'>\n"
		."<meta name='color-scheme' content='".(picoRAD_scheme()=="auto" ? "light dark" : picoRAD_scheme())."'>\n"
		.(file_exists("favicon.ico") ? "<link rel='icon' href='favicon.ico'>\n" : "")
		."<link rel='stylesheet' href='".picoRAD_vurl(picoRAD_cssfile())."'>\n"
		."<link rel='stylesheet' href='".picoRAD_vurl("css/font-awesome.min.css")."'>\n"
		."<link rel='stylesheet' href='".picoRAD_vurl("css/rad-pico.css")."'>\n"
		."<style>\nbody.rad-login { min-height: 100vh; display: flex; align-items: center; }\n"
		.".rad-login main { width: 100%; max-width: 30rem; }\n.rad-login header { text-align: center; }\n"
		.".rad-login .rad-login-logo { max-height: 4rem; width: auto; margin-bottom: var(--pico-spacing); }\n"
		.".rad-login hgroup h1 { font-size: clamp(1.375rem, 5vw, 1.75rem); }\n</style>\n".$head."</head>\n";
	echo "<body class='rad-login'>\n<main class='container'>\n  <article>\n    <header>\n"
		.($logo!="" ? "      ".$logo."\n" : "")
		."      <hgroup>\n        <h1>".$title."</h1>\n        <p>".$subtitle."</p>\n      </hgroup>\n    </header>\n"
		.$html."\n  </article>\n</main>\n</body>\n</html>\n";
}

/* Nombre del sitio. */
/* Nombre del sitio: 'site_name' de la config del tema > _DEF_SITENAME > "RAD". */
function picoRAD_sitename() {
	$n = picoRAD_cfg('site_name');
	if ($n!="") return picoRAD_lit($n);
	return (defined('_DEF_SITENAME') && _DEF_SITENAME!="_DEF_SITENAME") ? _DEF_SITENAME : "RAD";
}

}
?>
