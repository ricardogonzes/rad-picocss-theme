<?php
/*
 * Tema picocss — sustituto de modules/CALENDARIO/CALENDARIO_fullcalendar.php (modules.php carga
 * themes/<tema>/modules/... si existe, así que solo se usa con este tema; el módulo original no se toca).
 *
 * Pinta el calendario con FullCalendar 7 (js/fullcalendar/, sin jQuery) y deja en el módulo original todo lo demás:
 *   op=getevents → JSON de eventos (CALENDARIO_calendario + EVENTOS_eventos)
 *   op=ical|ics  → exportación iCalendar (con su token)
 * Parámetros, los del original: noedit, nomove, view (month|week|day|list), year, month, day.
 */
if (strpos($PHP_SELF, basename(__FILE__)) !== false) die("Security Error ...");

$TMP_orig = "modules/CALENDARIO/CALENDARIO_fullcalendar.php";

if ($op != "") {
	// FullCalendar 7 pide el rango en ISO 8601 (2026-11-30T00:00:00+01:00); el original espera marcas Unix.
	if ($op == "getevents") {
		if ($start != "" && !is_numeric($start)) { $TMP_t = strtotime($start); $start = ($TMP_t ? $TMP_t : ""); }
		if ($end != "" && !is_numeric($end)) { $TMP_t = strtotime($end); $end = ($TMP_t ? $TMP_t : ""); }
		$_REQUEST['start'] = $start; $_REQUEST['end'] = $end;
	}
	include($TMP_orig);
	return;
}

// El original calcula las URL (eventos, alta, iCal) antes de mirar $op: se carga con un $op que no pinta nada.
$op = "picoRAD_urls";
include($TMP_orig);
$op = "";

if (!function_exists('picoRAD_js')) {
	/* Cadena para JavaScript: ASCII puro (\uXXXX), sin <, >, &, ' ni " literales. */
	function picoRAD_js($s) {
		if (function_exists('mb_convert_encoding') && !preg_match('//u', $s)) $s = mb_convert_encoding($s, 'UTF-8', 'ISO-8859-1');
		return json_encode((string)$s, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
	}
}

$TMP_views = array("month" => "dayGridMonth", "day" => "timeGridDay", "week" => "timeGridWeek", "list" => "listMonth");
$TMP_view7 = isset($TMP_views[$view]) ? $TMP_views[$view] : "timeGridWeek";
$TMP_date7 = sprintf("%04d-%02d-%02d", $year, $month, $day);
if (!checkdate((int)$month, (int)$day, (int)$year)) $TMP_date7 = date("Y-m-d");
// El tema se carga en header.php: picoRAD_vurl() (URL con ?v=fecha) solo existe a partir de ahí.
$TMP_asset = function ($f) {
	return function_exists('picoRAD_vurl') ? picoRAD_vurl("js/fullcalendar/".$f) : "themes/picocss/js/fullcalendar/".$f;
};

include_once("header.php");
?>
<link rel="stylesheet" href="<?php echo $TMP_asset("skeleton.css"); ?>">
<link rel="stylesheet" href="<?php echo $TMP_asset("theme-classic.css"); ?>">
<script src="<?php echo $TMP_asset("fullcalendar.min.js"); ?>"></script>
<script src="<?php echo $TMP_asset("theme-classic.min.js"); ?>"></script>
<script src="<?php echo $TMP_asset("locale-es.min.js"); ?>"></script>

<h2 class="title page-title"><span class="title">Calendario</span></h2>
<div class="rad-calendar-legend">
  <span><i style="background:#2c7be5"></i>Calendario</span>
  <span><i style="background:#28a745"></i>Evento confirmado</span>
  <span><i style="background:#808080"></i>Evento sin confirmar</span>
</div>
<div id="rad-calendar" class="rad-calendar"></div>

<script>
(function () {
	var URL_EVENTS = <?php echo picoRAD_js($TMP_URLgetevents); ?>;
	var URL_NEW = <?php echo picoRAD_js($TMP_URLagrega); ?>;
	var URL_ICAL = <?php echo picoRAD_js($TMP_URLical); ?>;
	var CAN_ADD = <?php echo ($noedit == "") ? "true" : "false"; ?>;
	var el = document.getElementById("rad-calendar");
	if (!window.FullCalendar || !el) return;

	function pad(n) { return (n < 10 ? "0" : "") + n; }
	function ymd(d) { return d.getFullYear() + "-" + pad(d.getMonth() + 1) + "-" + pad(d.getDate()); }
	function ymdhms(d) { return ymd(d) + " " + pad(d.getHours()) + ":" + pad(d.getMinutes()) + ":00"; }
	function nextDay(s) { // "AAAA-MM-DD..." → día siguiente (FullCalendar 1 trataba el fin de día completo como incluido; 7, como excluido)
		var p = String(s).substr(0, 10).split("-");
		return ymd(new Date(+p[0], +p[1] - 1, +p[2] + 1));
	}
	function decode(s) { var t = document.createElement("textarea"); t.innerHTML = s; return t.value; } // RAD guarda entidades HTML
	function scheme() {
		var t = document.documentElement.getAttribute("data-theme");
		if (t) return t;
		return (window.matchMedia && matchMedia("(prefers-color-scheme: dark)").matches) ? "dark" : "light";
	}
	function openW(url) {
		if (url.charAt(0) === "/" || url.indexOf("?") === 0 || url.indexOf("index.php") === 0) RAD_OpenW(url, "900", "550");
		else window.open(url, "popupcalendario", "width=900,height=550");
	}

	// Alta desde una selección: CALENDARIO_calendario no lee start/end de la URL, así que se rellenan Inicio/Final
	// (día, mes, año, hora, minutos) en el formulario de la ventana emergente cuando termina de cargar.
	function prefillOnLoad() {
		var fr = document.getElementById("popupFrame") || document.getElementById("RAD_IFL");
		if (!fr) return;
		var onload = function () {
			var v = window.picoRAD_calPrefill, d = null;
			if (!v) { fr.removeEventListener("load", onload); return; }
			try { d = fr.contentDocument; } catch (err) {}
			if (!d || !d.forms.F || String(fr.contentWindow.location.search).indexOf("func=new") < 0) return; // p. ej. loading.html
			fr.removeEventListener("load", onload);
			window.picoRAD_calPrefill = null;
			var F = d.forms.F;
			var set = function (name, val) {
				var x = F.elements[name];
				if (!x) return;
				if (x.tagName === "SELECT") { for (var i = 0; i < x.options.length; i++) if (x.options[i].value !== "" && +x.options[i].value === +val) { x.selectedIndex = i; break; } }
				else x.value = val;
			};
			["fechaInicio", "fechaFinal"].forEach(function (f) {
				var m = /^(\d{4})-(\d\d)-(\d\d) (\d\d):(\d\d)/.exec(v[f] || "");
				if (!m) return;
				set("V0_" + f + "_day", m[3]); set("V0_" + f + "_month", m[2]); set("V0_" + f + "_year", m[1]);
				set("V0_" + f + "_hour", m[4]); set("V0_" + f + "_min", m[5]); set("V0_" + f + "_sec", "00");
			});
		};
		fr.addEventListener("load", onload);
	}

	var cal = new FullCalendar.Calendar(el, {
		locale: "es",
		firstDay: 1,
		colorScheme: scheme(),
		initialView: <?php echo picoRAD_js($TMP_view7); ?>,
		initialDate: <?php echo picoRAD_js($TMP_date7); ?>,
		headerToolbar: { start: "prev,next today", center: "title", end: "dayGridMonth,timeGridWeek,timeGridDay,listMonth" },
		footerToolbar: { start: "", center: "", end: "print,ical" },
		buttons: {
			print: { text: "Imprimir", click: function () { window.print(); } },
			ical: { text: "Exportar iCal", click: function () { window.location.href = URL_ICAL; } }
		},
		views: {
			listMonth: { buttonText: "Agenda" },
			// Semana/día: filas de una hora (24 filas, sin barra de desplazamiento interna); se puede seleccionar por medias horas.
			timeGrid: { slotDuration: "01:00:00", snapDuration: "00:30:00" }
		},
		height: "auto",
		nowIndicator: true,
		navLinks: true,
		dayMaxEvents: true,
		eventTimeFormat: { hour: "2-digit", minute: "2-digit", hour12: false },
		slotLabelFormat: { hour: "2-digit", minute: "2-digit", hour12: false, omitZeroMinute: false },
		editable: false,          // arrastrar/redimensionar nunca guardó nada en el original
		selectable: CAN_ADD,
		selectMirror: true,
		eventSources: [{ url: URL_EVENTS }],
		eventDataTransform: function (e) {
			e.editable = false;
			if (e.title) e.title = decode(e.title);
			if (e.allDay && e.end) e.end = nextDay(e.end);
			return e;
		},
		eventClick: function (info) {
			if (info.jsEvent) info.jsEvent.preventDefault();
			if (info.event.url) openW(info.event.url);
		},
		select: function (info) {
			var s = info.start, e = info.end;
			if (info.allDay) { e = new Date(e.getTime()); e.setDate(e.getDate() - 1); e.setHours(23, 59, 0, 0); }
			window.picoRAD_calPrefill = { fechaInicio: ymdhms(s), fechaFinal: ymdhms(e) };
			prefillOnLoad();
			RAD_OpenW(URL_NEW + encodeURIComponent(ymdhms(s)) + "&end=" + encodeURIComponent(ymdhms(e)) + "&allDay=" + info.allDay, "900", "550");
			cal.unselect();
		}
	});
	cal.render();

	// Al cerrar la ventana emergente (alta/edición) se recargan los eventos. subModal: hidePopWin; si no, RAD_hideL.
	["hidePopWin", "RAD_hideL"].forEach(function (name) {
		var f = window[name];
		if (typeof f === "function") window[name] = function () { var r = f.apply(this, arguments); window.picoRAD_calPrefill = null; cal.refetchEvents(); return r; };
	});
	window.refetch = function () { cal.refetchEvents(); }; // compatibilidad con el original

	// Esquema claro/oscuro del sistema.
	if (window.matchMedia) {
		var mq = matchMedia("(prefers-color-scheme: dark)");
		var upd = function () { cal.setOption("colorScheme", scheme()); };
		if (mq.addEventListener) mq.addEventListener("change", upd); else if (mq.addListener) mq.addListener(upd);
	}
})();
</script>
<?php
include_once("footer.php");
?>
