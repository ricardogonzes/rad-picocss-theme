/*
 * Tema "picocss" para RAD. Sin dependencias (no necesita jQuery).
 *  - Menú lateral como picocss.com/docs: fijo al desplazar (con altura máxima) y a pantalla completa en móvil.
 *  - Tablas de datos dentro de <div class="overflow-auto"> (https://picocss.com/docs/overflow-auto).
 *  - Desplegables (details.dropdown) que se cierran al pulsar fuera o con Escape.
 *  - Solapas de RAD en ficha/edición convertidas en acordeón.
 */
(function () {
	"use strict";
	var LG = "(min-width: 1024px)"; // breakpoint lg de Pico

	function wrapTables() {
		var tables = document.querySelectorAll(".rad-content table.browse, .rad-content table.detail, .rad-content table.minibrowse, .rad-content table.table, body.popup table.browse, body.popup table.detail");
		for (var i = 0; i < tables.length; i++) {
			var t = tables[i], p = t.parentNode;
			if (!p || (p.classList && p.classList.contains("overflow-auto"))) continue;
			if (t.closest && t.closest(".cke_skin_kama")) continue;
			var w = document.createElement("div");
			w.className = "overflow-auto";
			p.insertBefore(w, t);
			w.appendChild(t); // el nodo se mueve, no se copia: conserva formularios, eventos e ids
		}
		// Tablas sin clase de los módulos (utilidades de admin, HTML propio): solo si desbordan el contenido
		var main = document.querySelector(".rad-content");
		if (!main) return;
		var raw = main.querySelectorAll("table");
		for (var j = 0; j < raw.length; j++) {
			var r = raw[j], rp = r.parentNode;
			if (!rp || (r.parentElement && r.parentElement.closest("table, .overflow-auto, .cke_skin_kama, .rad-calendar"))) continue;
			if (r.getBoundingClientRect().right <= main.getBoundingClientRect().right + 2) continue;
			var rw = document.createElement("div");
			rw.className = "overflow-auto";
			rp.insertBefore(rw, r);
			rw.appendChild(r);
		}
	}

	function sidebar() {
		var aside = document.getElementById("rad-sidebar");
		if (!aside) return;
		var nav = aside.querySelector("nav");
		var toggles = document.querySelectorAll(".rad-menu-toggle");
		var html = document.documentElement;

		function setOpen(open) {
			aside.classList.toggle("is-open-on-mobile", open);
			html.classList.toggle("rad-menu-open", open);
			for (var i = 0; i < toggles.length; i++) toggles[i].setAttribute("aria-expanded", open ? "true" : "false");
		}
		for (var i = 0; i < toggles.length; i++) {
			toggles[i].addEventListener("click", function (e) { e.preventDefault(); setOpen(!aside.classList.contains("is-open-on-mobile")); });
		}
		var close = aside.querySelector(".rad-menu-close");
		if (close) close.addEventListener("click", function (e) { e.preventDefault(); setOpen(false); });
		document.addEventListener("keydown", function (e) { if (e.key === "Escape" && aside.classList.contains("is-open-on-mobile")) setOpen(false); });

		// Altura máxima del menú fijo: lo que queda de ventana bajo su posición (igual que picocss.com).
		function maxHeight() {
			if (!nav) return;
			var hdr = document.querySelector("body > header.rad-topbar");
			if (hdr) html.style.setProperty("--rad-top", hdr.offsetHeight + "px");
			var top = nav.getBoundingClientRect().top + window.scrollY;
			var sticky = parseFloat(getComputedStyle(nav).top) || 0;
			nav.style.setProperty("--max-height", Math.max(200, window.innerHeight - Math.min(top, sticky)) + "px");
		}
		maxHeight();
		window.addEventListener("resize", maxHeight);
		if (window.matchMedia) {
			var mq = window.matchMedia(LG), onChange = function () { if (mq.matches) setOpen(false); };
			if (mq.addEventListener) mq.addEventListener("change", onChange); else if (mq.addListener) mq.addListener(onChange);
		}
		// La entrada actual, visible dentro del menú si este tiene desplazamiento propio.
		var cur = nav && nav.querySelector("[aria-current='page']");
		if (cur && nav.scrollHeight > nav.clientHeight && cur.offsetTop > nav.clientHeight - 60) nav.scrollTop = cur.offsetTop - nav.clientHeight / 2;
	}

	function dropdowns() {
		document.addEventListener("click", function (e) {
			var open = document.querySelectorAll("details.dropdown[open]");
			for (var i = 0; i < open.length; i++) if (!open[i].contains(e.target)) open[i].removeAttribute("open");
		});
		document.addEventListener("keydown", function (e) {
			if (e.key !== "Escape") return;
			var open = document.querySelectorAll("details.dropdown[open]");
			for (var i = 0; i < open.length; i++) open[i].removeAttribute("open");
		});
	}

	/* Solapas de RAD → acordeón (ver picoRAD_lapsmap() en pico.lib.php). No mueve nodos: inserta una fila-cabecera con
	 * <details> por solapa y oculta/muestra sus filas, así CKEditor y los sub-listados (cargados por AJAX) no se tocan. */
	/* Edición/alta: una solapa por página (RAD). La actual queda como acordeón abierto con sus filas; las demás, cerradas,
	 * llevan a su solapa al pulsarlas (como hacían las pestañas). */
	function lapsNav(sub, table) {
		var tds = sub.querySelectorAll("td"), cur = "", others = [];
		for (var i = 0; i < tds.length; i++) {
			var a = tds[i].querySelector("a[href]"), txt = (tds[i].textContent || "").replace(/\s+/g, " ").trim();
			if (!txt || /^[\u2194\u21d4]$/.test(txt) || /[?&]V_lap=x\b/.test(a ? a.getAttribute("href") : "")) continue;
			if (!a && tds[i].classList.contains("submenuon")) cur = txt;
			else if (a) others.push({ t: txt, h: a.getAttribute("href") });
		}
		if (!cur) return false;
		var body = table.tBodies[0] || table, rows = [], submit = null, cols = 2;
		for (var r = 0; r < table.rows.length; r++) {
			var row = table.rows[r];
			if (row.parentNode.parentNode !== table) continue;
			if (row.id === "IDR_submitF") { submit = row; continue; }
			rows.push(row);
			if (row.cells.length > 1) cols = Math.max(cols, row.cells.length);
		}
		function head(label, open, href) {
			var tr = document.createElement("tr"), td = document.createElement("td"), det = document.createElement("details"), sm = document.createElement("summary");
			tr.className = "rad-lap-head"; td.colSpan = cols; sm.textContent = label; det.open = open;
			det.appendChild(sm); td.appendChild(det); tr.appendChild(td);
			if (href) sm.addEventListener("click", function (e) { e.preventDefault(); location.href = href; });
			return tr;
		}
		// Cerrada al entrar; abierta si se llegó pulsando esa solapa (V_lap en la URL) o si es la única.
		var h = head(cur, !others.length || (function (m) { return !!m && m[1] !== "" && m[1] !== "x"; })(/[?&]V_lap=([^&#]*)/.exec(location.search)), null), det = h.querySelector("details");
		body.insertBefore(h, body.firstChild);
		for (var x = 0; x < rows.length; x++) rows[x].classList.add("rad-lap-row");
		det.addEventListener("toggle", function () { for (var y = 0; y < rows.length; y++) rows[y].hidden = !det.open; });
		for (var z = 0; z < rows.length; z++) rows[z].hidden = !det.open;
		for (var o = 0; o < others.length; o++) {
			var oh = head(others[o].t, false, others[o].h);
			if (submit) submit.parentNode.insertBefore(oh, submit); else body.appendChild(oh);
		}
		return true;
	}

	// Un campo obligatorio dentro de una solapa cerrada: se abre al validar (fichas y edición).
	document.addEventListener("invalid", function (e) {
		var row = e.target.closest && e.target.closest("tr.rad-lap-row");
		if (row && row.hidden) { var p = row.previousElementSibling; while (p && !p.classList.contains("rad-lap-head")) p = p.previousElementSibling; if (p) p.querySelector("details").open = true; }
	}, true);

	function laps() {
		var cfg = window.picoRAD_laps;
		var sub = document.querySelector("table.submenu");
		if (!sub) return;
		if (!cfg || !cfg.laps) {
			var t = document.querySelector("table.detail");
			if (t && lapsNav(sub, t)) { sub.classList.add("rad-laps-done"); t.classList.add("rad-laps"); fixCols(t); }
			return;
		}
		var table = null, all = document.querySelectorAll("table.detail");
		for (var t = 0; t < all.length; t++) if (!all[t].parentNode.closest || !all[t].parentNode.closest("table.detail")) { table = all[t]; break; }
		if (!table) return;

		var links = sub.querySelectorAll("a[href]"), labels = [];
		for (var i = 0; i < cfg.laps.length; i++) {
			var raw = cfg.laps[i], label = "";
			for (var j = 0; j < links.length; j++) {
				var m = /[?&]V_lap=([^&#]*)/.exec(links[j].getAttribute("href"));
				if (m && m[1] === raw) label = (links[j].textContent || "").replace(/\s+/g, " ").trim();
			}
			if (!label) { try { label = decodeURIComponent(raw.replace(/\+/g, " ")); } catch (e) { label = raw.replace(/\+/g, " "); } }
			labels.push(label);
		}

		var groups = [], cols = 2, rows = table.rows;
		for (var r = 0; r < rows.length; r++) {
			var row = rows[r], name = null;
			if (row.parentNode.parentNode !== table) continue;
			if (row.id && row.id.indexOf("IDR_") === 0) name = row.id.substr(4);
			else if (row.classList.contains("subbrowse")) { var d = row.querySelector("div[id^='browse']"); if (d) name = d.id.substr(6); }
			else if (row.cells.length === 1 && row.cells[0].id && row.cells[0].id.indexOf("IDTD_") === 0) name = row.cells[0].id.substr(5);
			if (name === null || !(name in cfg.map)) continue;
			var k = cfg.map[name];
			(groups[k] = groups[k] || []).push(row);
			if (row.cells.length > 1) cols = Math.max(cols, row.cells.length);
		}

		// RAD pinta los campos en el orden de $fields: un campo de la 1.ª solapa puede quedar tras los sub-listados.
		// Se junta con el resto de su solapa (salvo si lleva un iframe, p. ej. un editor, que se recargaría al moverlo).
		for (var gi = 0; gi < groups.length; gi++) {
			if (!groups[gi]) continue;
			for (var ri = 1; ri < groups[gi].length; ri++) {
				var prev = groups[gi][ri - 1], cur = groups[gi][ri];
				if (prev.nextElementSibling !== cur && !cur.querySelector("iframe") && prev.parentNode === cur.parentNode) prev.parentNode.insertBefore(cur, prev.nextElementSibling);
			}
		}
		var heads = [], nGroups = 0;
		for (var c = 0; c < groups.length; c++) if (groups[c]) nGroups++;
		for (var g = 0; g < groups.length; g++) {
			if (!groups[g]) continue;
			var tr = document.createElement("tr"), td = document.createElement("td"), det = document.createElement("details"), sm = document.createElement("summary");
			tr.className = "rad-lap-head"; td.colSpan = cols; sm.textContent = labels[g] || ("" + (g + 1));
			det.appendChild(sm); td.appendChild(det); tr.appendChild(td);
			groups[g][0].parentNode.insertBefore(tr, groups[g][0]);
			// Todas cerradas al entrar; solo se abre la pedida en la URL (V_lap=<solapa>) o la única que haya.
			det.open = (cfg.open === g) || nGroups === 1;
			for (var x = 0; x < groups[g].length; x++) { groups[g][x].classList.add("rad-lap-row"); groups[g][x].hidden = !det.open; }
			(function (det, list) {
				det.addEventListener("toggle", function () {
					for (var y = 0; y < list.length; y++) list[y].hidden = !det.open;
				});
			})(det, groups[g]);
			heads.push({ d: det, k: g });
		}
		if (heads.length) {
			sub.classList.add("rad-laps-done"); table.classList.add("rad-laps");
			fixCols(table);
		}
	}

	// table-layout: fixed toma los anchos de la primera fila, que ahora es una cabecera: se fijan con <colgroup> (30 % / 70 % de RAD).
	function fixCols(table) {
		var ref = table.querySelector("tr[id^='IDR_']");
		if (!ref || table.querySelector("colgroup") || ref.cells.length < 2) return;
		var cg = document.createElement("colgroup");
		for (var c = 0; c < ref.cells.length; c++) {
			var col = document.createElement("col"), w = ref.cells[c].getAttribute("width");
			if (w) col.style.width = /^\d+$/.test(w) ? w + "px" : w;
			cg.appendChild(col);
		}
		table.insertBefore(cg, table.firstChild);
	}

	function watchTables() {
		// Los sub-listados llegan por AJAX (RAD_ajaxIncludeURL): se envuelven en .overflow-auto al aparecer.
		if (!window.MutationObserver) return;
		var root = document.querySelector(".rad-content");
		if (!root) return;
		var pending = false;
		new MutationObserver(function () {
			if (pending) return; pending = true;
			setTimeout(function () { pending = false; wrapTables(); }, 50);
		}).observe(root, { childList: true, subtree: true });
	}

	/* Ventanas emergentes de RAD: subModal (iframe #popupFrame, ver submodal/) o, con _DEF_POPUP_MARGIN distinto, #RAD_L
	 * (iframe #RAD_IFL, ver C4b en rad-pico.css). Dentro, la página se marca con html.rad-in-modal y Esc la cierra. */
	function modal() {
		var fr = null;
		try { fr = window.frameElement; } catch (e) {}
		var id = fr ? fr.id : "";
		if (id === "popupFrame" || id === "RAD_IFL") document.documentElement.className += " rad-in-modal";
		document.addEventListener("keydown", function (e) {
			if (e.key !== "Escape" || e.defaultPrevented) return;
			try {
				if (id === "popupFrame") { var b = parent.document.getElementById("popCloseBox"); if (b) b.click(); return; }
				if (id === "RAD_IFL" && typeof parent.RAD_hideL === "function") { parent.RAD_hideL(); return; }
				var l = document.getElementById("RAD_L");
				if (l && l.style.display === "block" && typeof window.RAD_hideL === "function") window.RAD_hideL();
			} catch (err) {}
		});
	}

	/* Modo claro / oscuro / automático (menú de usuario). Se guarda en la cookie picoRAD_scheme, que PHP lee para pintar
	 * <html data-theme> desde el servidor (sin parpadeo) también en las ventanas emergentes y el login. */
	/* Impresión siempre en claro (tinta y papel), aunque la pantalla esté en oscuro; se restaura al terminar. */
	function printLight() {
		var h = document.documentElement, prev = null, on = false;
		window.addEventListener("beforeprint", function () { prev = h.getAttribute("data-theme"); on = true; h.setAttribute("data-theme", "light"); });
		window.addEventListener("afterprint", function () { if (!on) return; on = false; if (prev) h.setAttribute("data-theme", prev); else h.removeAttribute("data-theme"); });
	}
	function schemes() {
		var links = document.querySelectorAll("a[data-rad-scheme]");
		if (!links.length) return;
		var metas = document.querySelectorAll("meta[name=theme-color]");
		for (var i = 0; i < links.length; i++) links[i].addEventListener("click", function (e) {
			e.preventDefault();
			var v = this.getAttribute("data-rad-scheme"), html = document.documentElement;
			document.cookie = "picoRAD_scheme=" + v + "; path=/; max-age=31536000; SameSite=Lax";
			if (v === "auto") html.removeAttribute("data-theme"); else html.setAttribute("data-theme", v);
			var cs = document.querySelector("meta[name=color-scheme]");
			if (cs) cs.setAttribute("content", v === "auto" ? "light dark" : v);
			for (var m = 0; m < metas.length; m++) {
				if (!metas[m].hasAttribute("data-media")) metas[m].setAttribute("data-media", metas[m].getAttribute("media") || "");
				var dark = metas[m].getAttribute("content") !== "#ffffff";
				if (v === "auto") { var md = metas[m].getAttribute("data-media"); if (md) metas[m].setAttribute("media", md); else metas[m].removeAttribute("media"); }
				else metas[m].setAttribute("media", (v === "dark") === dark ? "all" : "not all");
			}
			for (var j = 0; j < links.length; j++) { if (links[j] === this) links[j].setAttribute("aria-current", "true"); else links[j].removeAttribute("aria-current"); }
			var d = this.closest && this.closest("details"); if (d) d.removeAttribute("open");
		});
	}

	function init() { wrapTables(); laps(); sidebar(); dropdowns(); schemes(); printLight(); modal(); watchTables(); }
	if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", init); else init();
})();
