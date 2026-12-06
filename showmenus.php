<?php
/*
 * Tema "picocss": árbol de menú lateral (artículos + módulos).
 * Misma lógica de datos que themes/adminlte242/showmenus.php (tablas articulossecciones, articulos, modulos;
 * permisos con verifyProfile(), filtro por dispositivo, literales por idioma, iconos y grupos padre-hijo),
 * pero genera el menú lateral nativo de Pico: <aside><nav><ul><li><a class="secondary"> y <details> para los grupos.
 * Devuelve el HTML con return (themeheader() lo pinta).
 */
if (preg_match("/".preg_quote(basename(__FILE__), "/")."/i", $_SERVER['PHP_SELF'])) die("Security Error ...");
include_once(dirname(__FILE__)."/pico.lib.php");

global $RAD_device, $RAD_dbi, $SESSION_SID, $V_idmod, $V_dir, $V_mod, $dbname, $id, $RAD_menuicon, $noarts, $newlang;
global $picoA_id, $picoA_orden, $picoA_item, $picoA_icono, $picoA_link, $picoA_grupo, $picoA_selitem, $picoA_gruposelitem;

$xdbname = ($dbname!="" && $dbname!=_DEF_dbname) ? "&dbname=".$dbname : "";
if ($RAD_device=="") $RAD_device = getSessionVar("SESSION_device");
$TMP_dirtheme = picoRAD_dir();
$TMP_lang = ($newlang!="") ? $newlang : getSessionVar("SESSION_lang");
$TMP_CondPublico = is_user() ? "" : " AND publico!='0' ";

$A_grupopadre = array();       // grupos raíz => orden
$A_iconogrupopadre = array();  // grupos raíz => icono
$S_seccion = array();          // secciones de artículos
$A_padreart = array();         // artículo => artículo padre
$picoA_orden = array(); $picoA_id = array(); $picoA_item = array(); $picoA_icono = array();
$picoA_link = array(); $picoA_grupo = array(); $picoA_selitem = array(); $picoA_gruposelitem = array();
$A_selitemmod = array();
$selitemencontrado = ""; $selmodencontrado = "";

if (!function_exists('picoRAD_menukey')) {
	/* Nombre normalizado para buscar iconos (sin acentos, espacios ni mayúsculas). */
	function picoRAD_menukey($s) {
		$s = trim(html_entity_decode((string)$s, ENT_NOQUOTES, "ISO-8859-1"));
		if (function_exists('RAD_cambiaAcentos')) $s = RAD_cambiaAcentos($s);
		return str_replace(array(chr(160), " "), "", strtolower($s));
	}
	/* Icono por fichero: files/<bd>/<tema>/icons/<nombre>.png o themes/<tema>/icons/<nombre>.png */
	function picoRAD_menuicon($nombre, $dbname, $dirtheme) {
		foreach (array("files/".$dbname."/".$dirtheme."/icons/", "themes/".$dirtheme."/icons/") as $d) {
			if (file_exists($d.$nombre.".png")) return "<img src='".$d.$nombre.".png' alt='' class='menuicon'>";
		}
		return "";
	}
	/* Aplica los literales del idioma de la sesión (campo_<idioma>). */
	function picoRAD_menulang($row, $lang) {
		if ($lang=="") return $row;
		foreach ($row as $k=>$v) if (isset($row[$k."_".$lang]) && $row[$k."_".$lang]!="") $row[$k] = $row[$k."_".$lang];
		return $row;
	}
	function picoRAD_devok($device, $rowdevice) {
		return ($rowdevice=="" || $device=="" || strpos(",".$rowdevice.",", ",".$device.",")!==false);
	}
	function picoRAD_val($row, $k) { return isset($row[$k]) ? $row[$k] : ""; }
	/* Artículo visible para el usuario: misma regla que is_artpermitted() (público, o sin perfiles, o con un perfil del
	   usuario), pero comparando perfiles completos. adminlte242 no lo miraba y listaba títulos de artículos restringidos. */
	function picoRAD_artok($row) {
		if ((string)picoRAD_val($row, 'publico')=="1") return true;
		$p = trim((string)picoRAD_val($row, 'perfiles'), ", ");
		if ($p=="") return true;
		$u = function_exists('getSessionVar') ? (string)getSessionVar("SESSION_profiles") : "";
		foreach (explode(",", $p) as $x) if (trim($x)!="" && strpos(",".$u.",", ",".trim($x).",")!==false) return true;
		return false;
	}
}

//////////////////////////////////////// ARTÍCULOS ////////////////////////////////////////
$TMP_artid = ($id!="" && $V_mod=="articulos") ? $id : 0;
if ($noarts=="") {
	$result = sql_query("select * from articulossecciones where visible='1' order by orden ASC", $RAD_dbi);
	while ($result && ($row = sql_fetch_array($result, $RAD_dbi))) {
		$row['icono'] = trim(picoRAD_val($row, 'icono'));
		$TMP_nombre = picoRAD_menukey($row['nombre']);
		$row = picoRAD_menulang($row, $TMP_lang);
		if (trim($row['nombre'])=="") continue;
		$S_seccion[$row['id']] = $row['nombre'];
		$A_grupopadre[$row['nombre']] = $row['orden'];
		if ($row['icono']=="") $row['icono'] = picoRAD_menuicon($TMP_nombre, $dbname, $TMP_dirtheme);
		$A_iconogrupopadre[$row['nombre']] = $row['icono'];
	}
	$result = sql_query("select * from articulos where visible='1' $TMP_CondPublico order by orden ASC", $RAD_dbi);
	while ($result && ($row = sql_fetch_array($result, $RAD_dbi))) {
		$row['icono'] = trim(picoRAD_val($row, 'icono'));
		$TMP_nombre = picoRAD_menukey($row['nombre']);
		$row = picoRAD_menulang($row, $TMP_lang);
		if (!picoRAD_devok($RAD_device, picoRAD_val($row, 'device'))) continue;
		if (!picoRAD_artok($row)) continue;
		$URLArt = "index.php?V_dir=contents&V_mod=articulos&id=".$row['id'].$SESSION_SID;
		if (picoRAD_val($row, 'url_seo')!="") $URLArt = $row['url_seo'];
		$TMP_nombregrupo = isset($S_seccion[$row['idseccion']]) ? $S_seccion[$row['idseccion']] : "";
		$k = "A".$row['id'];
		$picoA_orden[$TMP_nombregrupo][$k] = $row['orden'];
		$picoA_id[$row['nombre']] = $k;
		$picoA_item[$k] = $row['nombre'];
		if ($row['icono']=="") $row['icono'] = picoRAD_menuicon($TMP_nombre, $dbname, $TMP_dirtheme);
		$picoA_icono[$k] = $row['icono'];
		$picoA_link[$k] = $URLArt;
		$picoA_grupo[$k] = $TMP_nombregrupo;
		if (picoRAD_val($row, 'idartparent')>0) $A_padreart[$row['id']] = $row['idartparent'];
		if ($row['id']==$TMP_artid) { $selitemencontrado = $k; $picoA_selitem[$k] = "X"; }
	}
}
// Los artículos hijos de otro artículo cuelgan de su padre.
foreach ($A_padreart as $TMP_id=>$TMP_idpadre) {
	$k = "A".$TMP_id; $kp = "A".$TMP_idpadre;
	if (!isset($picoA_item[$kp]) || $picoA_item[$kp]=="") continue;
	$TMP_oldgrupo = $picoA_grupo[$k];
	$TMP_orden = $picoA_orden[$TMP_oldgrupo][$k];
	unset($picoA_orden[$TMP_oldgrupo][$k]);
	$picoA_orden[$picoA_item[$kp]][$k] = $TMP_orden;
	$picoA_grupo[$k] = $picoA_item[$kp];
}

//////////////////////////////////////// MÓDULOS ////////////////////////////////////////
$result = sql_query("select * from modulos where activo='1' and visible='1' ORDER BY orden", $RAD_dbi);
while ($result && ($row = sql_fetch_array($result, $RAD_dbi))) {
	$row['icono'] = trim(picoRAD_val($row, 'icono'));
	$fa = trim(picoRAD_val($row, 'ico_font_awesome'));
	if (strlen($fa)>0 && strlen($fa)<20) $fa = "<i class='fa fa-".str_replace("fa-", "", $fa)."' aria-hidden='true'></i>";
	if (strlen($fa)>0) $row['icono'] = $fa;
	$TMP_nombre = picoRAD_menukey($row['grupomenu']);
	$TMP_nombrelit = picoRAD_menukey($row['literalmenu']);
	$row = picoRAD_menulang($row, $TMP_lang);
	if (!picoRAD_devok($RAD_device, picoRAD_val($row, 'device'))) continue;
	if (trim($row['grupomenu'])=="") continue;
	if (!verifyProfile($row['perfiles'], $row['publico'])) continue;
	if (trim($row['literalmenu'])=="" || trim($row['literalmenu'])==trim($row['grupomenu'])) {
		// Fila que define un grupo raíz (y, si tiene literal igual al grupo, además es un enlace).
		$TMP_icono = $row['icono'];
		if ($TMP_icono=="") $TMP_icono = picoRAD_menuicon($TMP_nombre, $dbname, $TMP_dirtheme);
		$A_grupopadre[$row['grupomenu']] = $row['orden'];
		$A_iconogrupopadre[$row['grupomenu']] = $TMP_icono;
		if (trim($row['literalmenu'])=="") continue;
	}
	$TMP_pars = ($row['fichero']!="") ? "&V_mod=".$row['fichero'] : "";
	$URLMod = "index.php?V_dir=".$row['directorio']."&V_idmod=".$row['idmodulo'].$TMP_pars.$xdbname.$SESSION_SID;
	if (picoRAD_val($row, 'url_seo')!="") $URLMod = $row['url_seo'];
	if ($row['fichero']=="" && picoRAD_val($row, 'url_seo')=="") $URLMod = ""; // grupo padre-hijo
	$k = "M".$row['idmodulo'];
	$picoA_orden[$row['grupomenu']][$k] = $row['orden'];
	$picoA_id[$row['literalmenu']] = $k;
	$picoA_item[$k] = $row['literalmenu'];
	if ($row['icono']=="") $row['icono'] = picoRAD_menuicon($TMP_nombrelit, $dbname, $TMP_dirtheme);
	$picoA_icono[$k] = $row['icono'];
	$picoA_link[$k] = $URLMod;
	$picoA_grupo[$k] = $row['grupomenu'];
	if ($row['idmodulo']==$V_idmod && $selitemencontrado=="") { $selitemencontrado = $k; $picoA_selitem[$k] = "X"; }
	if ($row['fichero']==$V_mod && $selmodencontrado=="") { $selmodencontrado = $k; $A_selitemmod[$k] = "X"; }
}
if (count($A_grupopadre)==0) return "";

if ($selitemencontrado=="" && $selmodencontrado!="") { $selitemencontrado = $selmodencontrado; $picoA_selitem[$selitemencontrado] = "X"; }

// Rama de grupos del elemento seleccionado (para abrirla).
$TMP_cont = 0; $TMP_selitem = $selitemencontrado;
while ($TMP_selitem!="" && $TMP_cont++<1000) {
	$TMP_grupo = isset($picoA_grupo[$TMP_selitem]) ? $picoA_grupo[$TMP_selitem] : "";
	$picoA_gruposelitem[$TMP_grupo] = "x";
	$TMP_selitem = isset($picoA_id[$TMP_grupo]) ? $picoA_id[$TMP_grupo] : "";
	if ($TMP_selitem!="") $picoA_selitem[$TMP_selitem] = "X";
}

if (!function_exists('picoRAD_showGrupo')) {
	function picoRAD_menulink($link, $icono, $texto, $sel) {
		// Como el menú lateral de picocss.com/docs: enlaces .secondary y el actual con aria-current="page".
		$attr = " class='secondary'".($sel ? " aria-current='page'" : "");
		return "<li><a href='".$link."'".$attr.">".picoRAD_menuiconif($icono).$texto."</a></li>\n";
	}
	/* Los iconos de los módulos solo se pintan con 'menu_icons' de config.php (picocss.com no lleva iconos). */
	function picoRAD_menuiconif($icono) {
		$v = picoRAD_cfg('menu_icons', '');
		return ($icono!="" && $v!="" && $v!="0") ? $icono." " : "";
	}
	function picoRAD_showGrupo($TMP_grupo, $TMP_icono, $nivel) {
		global $picoA_id, $picoA_orden, $picoA_icono, $picoA_item, $picoA_link, $picoA_selitem, $picoA_gruposelitem;
		if (!isset($picoA_orden[$TMP_grupo]) || $nivel>20) return "";
		$TMP_menu = ""; $TMP_cont = 0; $TMP_link = "";
		asort($picoA_orden[$TMP_grupo]);
		foreach ($picoA_orden[$TMP_grupo] as $k=>$orden) {
			$TMP_cont++;
			$item = $picoA_item[$k];
			$icono = isset($picoA_icono[$k]) ? $picoA_icono[$k] : "";
			$TMP_link = $picoA_link[$k];
			$tieneHijos = isset($picoA_orden[$item]) && count($picoA_orden[$item])>0 && $item!=$TMP_grupo;
			if ((!$tieneHijos || $TMP_link!="") && $TMP_link!="") $TMP_menu .= picoRAD_menulink($TMP_link, $icono, $item, isset($picoA_selitem[$k]));
			if ($tieneHijos) $TMP_menu .= picoRAD_showGrupo($item, $icono, $nivel+1);
		}
		if ($TMP_menu=="") return "";
		$idgrupo = isset($picoA_id[$TMP_grupo]) ? $picoA_id[$TMP_grupo] : "";
		$linkgrupo = ($idgrupo!="" && isset($picoA_link[$idgrupo])) ? $picoA_link[$idgrupo] : "";
		$abierto = isset($picoA_gruposelitem[$TMP_grupo]);
		if ($TMP_cont==1 && $linkgrupo!="") {
			// Grupo con un único enlace: se muestra como entrada directa.
			return picoRAD_menulink($TMP_link, $TMP_icono, $TMP_grupo, $abierto);
		}
		return "<li><details".($abierto ? " open" : "").">"
			."<summary".($abierto ? " aria-current='true'" : "").">".picoRAD_menuiconif($TMP_icono).$TMP_grupo."</summary>\n"
			."<ul>\n".$TMP_menu."</ul></details></li>\n";
	}
}

/*
 * Primer nivel, como picocss.com/docs: cada grupo es un <details> suelto dentro del <nav>.
 * Los módulos sueltos de primer nivel (sin grupo) se agrupan en un <ul class="rad-navlinks">.
 */
asort($A_grupopadre);
$TMP_content = ""; $TMP_links = "";
foreach ($A_grupopadre as $TMP_grupo=>$TMP_orden) {
	$h = picoRAD_showGrupo($TMP_grupo, isset($A_iconogrupopadre[$TMP_grupo]) ? $A_iconogrupopadre[$TMP_grupo] : "", 0);
	if ($h=="") continue;
	if (strpos($h, "<li><details")===0) {
		if ($TMP_links!="") { $TMP_content .= "<ul class='rad-navlinks'>\n".$TMP_links."</ul>\n"; $TMP_links = ""; }
		$TMP_content .= substr(trim($h), 4, -5)."\n"; // quita el <li>…</li> exterior
	} else {
		$TMP_links .= $h;
	}
}
if ($TMP_links!="") $TMP_content .= "<ul class='rad-navlinks'>\n".$TMP_links."</ul>\n";
return $TMP_content;
?>
