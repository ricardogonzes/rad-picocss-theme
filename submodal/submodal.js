/**
 * SUBMODAL v1.6
 * Used for displaying DHTML only popups instead of using buggy modal windows.
 *
 * By Subimage LLC
 * http://www.subimage.com
 *
 * Contributions by:
 * 	Eric Angel - tab index code
 * 	Scott - hiding/showing selects for IE users
 *	Todd Huss - inserting modal dynamically and anchor classes
 *
 * Up to date code can be found at http://submodal.googlecode.com
 */

// Popup code
var gPopupMask = null;
var gPopupContainer = null;
var gPopFrame = null;
var gReturnFunc;
var gPopupIsShown = false;
var gDefaultPage = "images/submodal/loading.html";
var gHideSelects = false;
var gReturnVal = null;
var stringSTOP = null;
var imageMAX = ''; // Tema picocss: sin imágenes (ver los botones de popupControls)
var imageRES = '';

var gTabIndexes = new Array();
// Pre-defined list of tags we want to disable/enable tabbing into
var gTabbableTags = new Array("A","BUTTON","TEXTAREA","INPUT","IFRAME");

// If using Mozilla or Firefox, use Tab-key trap.
if (!document.all) {
	document.onkeypress = keyDownHandler;
}

/**
 * Initializes popup code on load.
 */
function initPopUp() {
	// Add the HTML to the body
	theBody = document.getElementsByTagName('BODY')[0];
	popmask = document.createElement('div');
	popmask.id = 'popupMask';
	popcont = document.createElement('div');
	popcont.id = 'popupContainer';
	popcont.innerHTML = '' +
		'<div id="popupInner">' +
			'<div id="popupTitleBar">' +
				'<div id="popupTitle"></div>' +
				'<div id="popupControls">' +
					// Tema picocss: botones con Font Awesome en vez de maximize.gif/close.gif (RAD 3 ya no trae esas imágenes)
					'<button type="button" class="rad-pop-btn secondary" onclick="maximizePopWin();" id="popMaximize" title="Maximizar" aria-label="Maximizar"><i class="fa fa-expand" aria-hidden="true"></i></button>' +
					'<button type="button" class="rad-pop-btn secondary" onclick="if (window.frames[\'popupFrame\'].closePop()) doThreshold();" id="popCloseBox" title="Cerrar" aria-label="Cerrar"><i class="fa fa-times" aria-hidden="true"></i></button>' +
				'</div>' +
			'</div>' +
			'<iframe src="'+ gDefaultPage +'" style="width:100%;height:100%;background-color:transparent;" scrolling="auto" frameborder="0" allowtransparency="true" id="popupFrame" name="popupFrame" width="100%" height="100%"></iframe>' +
		'</div>';
	theBody.appendChild(popmask);
	theBody.appendChild(popcont);
	gPopupMask = document.getElementById("popupMask");
	gPopupContainer = document.getElementById("popupContainer");
	gPopFrame = document.getElementById("popupFrame");
	// check to see if this is IE version 6 or lower. hide select boxes if so maybe they'll fix this in version 7?
	var brsVersion = parseInt(window.navigator.appVersion.charAt(0), 10);
	if (brsVersion <= 6 && window.navigator.userAgent.indexOf("MSIE") > -1) {
		gHideSelects = true;
	}
	// Add onclick handlers to 'a' elements of class submodal or submodal-width-height
	var elms = document.getElementsByTagName('a');
	for (i = 0; i < elms.length; i++) {
		if (elms[i].className.indexOf("submodal") == 0) {
			// var onclick = 'function (){showPopWin(\''+elms[i].href+'\','+width+', '+height+', null,true,false);return false;};';
			// elms[i].onclick = eval(onclick);
			elms[i].onclick = function(){
				// default width and height
				var width = 400;
				var height = 200;
				// Parse out optional width and height from className
				params = this.className.split('-');
				if (params.length == 3) {
					width = parseInt(params[1]);
					height = parseInt(params[2]);
				}
				showPopWin(this.href,width,height,null,true,false); return false;
			}
		}
	}
}
addEvent(window, "load", initPopUp);
/**
* @argument width - int in pixels
* @argument height - int in pixels
* @argument url - url to display
* @argument returnFunc - function to call when returning true from the window.
* @argument showCloseBox - show the close box - default true
*/
var defwidth=0;
var defheight=0;
var defmaximized=false;
var defurl="";
function showPopWin(url, width, height, returnFunc, showCloseBox, maximized) {
	if (defwidth==0) defwidth=width;
	if (defheight==0) defheight=height;
	if (defwidth==1) defwidth=800;
	if (defheight==1) defheight=500;
	defurl=url;
	if (maximized == null) maximized=false;
	defmaximized=maximized;
	if (maximized===true) {
		height = getViewportHeight()-18;
		width = getViewportWidth()-18;
	}
	// show or hide the window close widget
	// (tema picocss: el icono de maximizar lo pone showPopWin, al final del fichero)
	if (showCloseBox == null || showCloseBox == true) {
		document.getElementById("popCloseBox").style.display = "inline";
		document.getElementById("popMaximize").style.display = "inline";
	} else {
		document.getElementById("popCloseBox").style.display = "none";
		document.getElementById("popMaximize").style.display = "none";
	}
	gPopupIsShown = true;
	disableTabIndexes();
	gPopupMask.style.display = "block";
	gPopupContainer.style.display = "block";
        theBody.style.overflow = "hidden";
	// calculate where to place the window on screen
	centerPopWin(width, height);
	var titleBarHeight = parseInt(document.getElementById("popupTitleBar").offsetHeight, 10);
	if (maximized===true) {
            gPopupContainer.style.left = 0 + "px";
            gPopupContainer.style.top = 10 + "px";
            gPopupContainer.style.width = width + "px";
        }else{
            gPopupContainer.style.width = width + "px";
	    gPopupContainer.style.height = (height+titleBarHeight-50) + "px";
        }
	setMaskSize();
	// need to set the width of the iframe to the title bar width because of the dropshadow
	// some oddness was occuring and causing the frame to poke outside the border in IE6
	gPopFrame.style.width = parseInt(document.getElementById("popupTitleBar").offsetWidth, 10) + "px";
	gPopFrame.style.height = (height-50) + "px";
	// set the url
	gPopFrame.src = url;
	gReturnFunc = returnFunc;
	// for IE
	if (gHideSelects == true) {
		hideSelectBoxes();
	}
	window.setTimeout("setPopTitle();", 600);
}
//
var gi = 0;
function centerPopWin(width, height) {
	if (gPopupIsShown == true) {
		if (width == null || isNaN(width)) {
			width = gPopupContainer.offsetWidth;
		}
		if (height == null) {
			height = gPopupContainer.offsetHeight;
		}
		//var theBody = document.documentElement;
		var theBody = document.getElementsByTagName("BODY")[0];
		//theBody.style.overflow = "hidden";
		var scTop = parseInt(getScrollTop(),10);
		var scLeft = parseInt(theBody.scrollLeft,10);
                var scWidth = theBody.offsetWidth - theBody.clientWidth;
                var scHeight = theBody.offsetHeight - theBody.clientHeight;
                var scHeight = 0; // se situa arriba el popup
		setMaskSize();
		//window.status = gPopupMask.style.top + " " + gPopupMask.style.left + " " + gi++;
		var titleBarHeight = parseInt(document.getElementById("popupTitleBar").offsetHeight, 10);
		var fullHeight = getViewportHeight();
		var fullWidth = getViewportWidth();
                var styleTop=((scTop + ((fullHeight - (height + 20)) + scHeight) / 2));
                var styleTop=(scTop + ((fullHeight - (height+titleBarHeight)) / 2));
		if (styleTop<0) {
                    gPopupContainer.style.top = "0px";
                } else {
                    gPopupContainer.style.top = styleTop + "px";
                }
		gPopupContainer.style.left =  (scLeft + (fullWidth - width) / 2) + "px";
		//alert(fullWidth+".w="+width+".l="+gPopupContainer.style.left+".t="+gPopupContainer.style.top);
	}
}
addEvent(window, "resize", centerPopWin);
addEvent(window, "scroll", centerPopWin);
window.onscroll = centerPopWin;

function maximizePopWin() {
	var fullHeight = getViewportHeight();
	var fullWidth = getViewportWidth();
        var scTop = parseInt(getScrollTop(),10);
        var scLeft = parseInt(theBody.scrollLeft,10);
	if (defmaximized==false) {
		defmaximized=true;
		//showPopWin(defurl,fullWidth,fullHeight,null,true,true); return false;
                theBody.style.overflow = "hidden";
                gPopupContainer.style.left = (scLeft+2) + "px";
                gPopupContainer.style.top = (scTop+2) + "px";
                gPopupContainer.style.width = (fullWidth-20) + "px";
                gPopupContainer.style.height = (fullHeight-60) + "px";
                gPopFrame.style.width = (fullWidth-22) + "px";
                gPopFrame.style.height = (fullHeight-58) + "px";
		document.getElementById("popMaximize").src=imageRES;
	} else {
		defmaximized=false;
		//hidePopWin(false);
		//showPopWin('',defwidth,defheight,null,true,false); return false;
                gPopupContainer.style.width = defwidth + "px";
                gPopupContainer.style.height = defheight + "px";
                gPopFrame.style.width = defwidth + "px";
                gPopFrame.style.height = defheight + "px";
                centerPopWin(defwidth,defheight);
		document.getElementById("popMaximize").src=imageMAX;
	}
}
/**
 * Sets the size of the popup mask.
 */
function setMaskSize() {
	var theBody = document.getElementsByTagName("BODY")[0];
	var fullHeight = getViewportHeight();
	var fullWidth = getViewportWidth();
	// Determine what's bigger, scrollHeight or fullHeight / width
	if (fullHeight > theBody.scrollHeight) {
		popHeight = fullHeight;
	} else {
		popHeight = theBody.scrollHeight;
	}
	if (fullWidth > theBody.scrollWidth) {
		popWidth = fullWidth;
	} else {
		popWidth = theBody.scrollWidth;
	}
	if (window.navigator.userAgent.indexOf("MSIE") > -1) popHeight+=parseInt(getScrollTop(),10); // IE mask Size FIX!
	gPopupMask.style.height = popHeight + "px";
	gPopupMask.style.width = popWidth + "px";
}

/**
 * @argument callReturnFunc - bool - determines if we call the return function specified
 * @argument returnVal - anything - return value
 */

function hidePopWin(callReturnFunc) {
	gPopupIsShown = false;
	var theBody = document.getElementsByTagName("BODY")[0];
	theBody.style.overflow = "auto";
	restoreTabIndexes();
	if (gPopupMask == null) {
		return;
	}
	gPopupMask.style.display = "none";
	gPopupContainer.style.display = "none";
	if (callReturnFunc == true && gReturnFunc != null) {
		// Set the return code to run in a timeout.
		// Was having issues using with an Ajax.Request();
		gReturnVal = window.frames["popupFrame"].returnVal;
		window.setTimeout('gReturnFunc(gReturnVal);', 1);
	}
	gPopFrame.src = gDefaultPage;
	// display all select boxes
	if (gHideSelects == true) {
		displaySelectBoxes();
	}
}

/**
 * Sets the popup title based on the title of the html document it contains.
 * Uses a timeout to keep checking until the title is valid.
 */
function setPopTitle() {
	//return;
	if (window.frames["popupFrame"].document.title == null) {
		window.setTimeout("setPopTitle();", 10);
	} else {
		document.getElementById("popupFrame").focus();
		document.getElementById("popupTitle").innerHTML = window.frames["popupFrame"].document.title;
	}
}

// Tab key trap. iff popup is shown and key was [TAB], suppress it.
// @argument e - event - keyboard event that caused this function to be called.

function keyDownHandler(e) {
    if (e == null) keycode = event.keyCode; // ie
    else keycode = e.which; // mozilla
    if (gPopupIsShown && keycode == 9) return false;
    if(keycode == 27) hidePopWin(false); // close
}

// For IE.  Go through predefined tags and disable tabbing into them.
function disableTabIndexes() {
	if (document.all) {
		var i = 0;
		for (var j = 0; j < gTabbableTags.length; j++) {
			var tagElements = document.getElementsByTagName(gTabbableTags[j]);
			for (var k = 0 ; k < tagElements.length; k++) {
				gTabIndexes[i] = tagElements[k].tabIndex;
				tagElements[k].tabIndex="-1";
				i++;
			}
		}
	}
}

// For IE. Restore tab-indexes.
function restoreTabIndexes() {
	if (document.all) {
		var i = 0;
		for (var j = 0; j < gTabbableTags.length; j++) {
			var tagElements = document.getElementsByTagName(gTabbableTags[j]);
			for (var k = 0 ; k < tagElements.length; k++) {
				tagElements[k].tabIndex = gTabIndexes[i];
				tagElements[k].tabEnabled = true;
				i++;
			}
		}
	}
}


/**
 * Hides all drop down form select boxes on the screen so they do not appear above the mask layer.
 * IE has a problem with wanted select form tags to always be the topmost z-index or layer
 *
 * Thanks for the code Scott!
 */
function hideSelectBoxes() {
  var x = document.getElementsByTagName("SELECT");

  for (i=0;x && i < x.length; i++) {
    x[i].style.visibility = "hidden";
  }
}

/**
 * Makes all drop down form select boxes on the screen visible so they do not
 * reappear after the dialog is closed.
 *
 * IE has a problem with wanting select form tags to always be the
 * topmost z-index or layer.
 */
function displaySelectBoxes() {
  var x = document.getElementsByTagName("SELECT");

  for (i=0;x && i < x.length; i++){
    x[i].style.visibility = "visible";
  }
}
/* Common functions */
function addEvent(obj, evType, fn){
 if (obj.addEventListener){
    obj.addEventListener(evType, fn, false);
    return true;
 } else if (obj.attachEvent){
    var r = obj.attachEvent("on"+evType, fn);
    return r;
 } else {
    return false;
 }
}
function removeEvent(obj, evType, fn, useCapture){
  if (obj.removeEventListener){
    obj.removeEventListener(evType, fn, useCapture);
    return true;
  } else if (obj.detachEvent){
    var r = obj.detachEvent("on"+evType, fn);
    return r;
  } else {
    alert("Handler could not be removed");
  }
}
function getViewportHeight() {
	if (window.innerHeight!=window.undefined) return window.innerHeight;
	if (document.compatMode=='CSS1Compat') return document.documentElement.clientHeight;
	if (document.body) return document.body.clientHeight; 

	return window.undefined; 
}
function getViewportWidth() {
	var offset = 17;
	var width = null;
	if (window.innerWidth!=window.undefined) return window.innerWidth; 
	if (document.compatMode=='CSS1Compat') return document.documentElement.clientWidth; 
	if (document.body) return document.body.clientWidth; 
}
function getScrollTop() {
	if (self.pageYOffset) {
		return self.pageYOffset;
	} else if (document.documentElement && document.documentElement.scrollTop) {
		return document.documentElement.scrollTop;
	} else if (document.body) {
		return document.body.scrollTop;
	}
}
function getScrollLeft() {
	if (self.pageXOffset) {
		return self.pageXOffset;
	} else if (document.documentElement && document.documentElement.scrollLeft) {
		return document.documentElement.scrollLeft;
	} else if (document.body) {
		return document.body.scrollLeft;
	}
}

/* ===========================================================================================================
 * Tema picocss: lo de arriba es images/submodal/submodal.js de RAD 2 (mainfile.php carga este fichero en lugar del
 * original cuando existe themes/<tema>/submodal/submodal.css), con un único cambio: los botones de maximizar y cerrar son
 * <button> con Font Awesome en vez de maximize.gif/restore.gif/close.gif, que RAD 3 ya no trae. Lo de abajo añade:
 *   - el tamaño pedido (showPopWin(url, ancho, alto)) se guarda como --rad-pop-w/--rad-pop-h y submodal.css lo
 *     limita a la ventana (antes se usaban píxeles fijos y la ventana podía quedar fuera de la pantalla);
 *   - si una versión antigua de la página aún pinta los GIF, se cambian por los botones (mismo onclick);
 *   - maximizar alterna una clase en vez de recalcular píxeles.
 * =========================================================================================================== */
(function () {
	function patchControls() {
		var c = document.getElementById("popupContainer");
		if (!c || c.getAttribute("data-pico")) return;
		c.setAttribute("data-pico", "1");
		c.setAttribute("role", "dialog");
		c.setAttribute("aria-modal", "true");
		var swap = function (id, icon, label) {
			var img = document.getElementById(id);
			if (!img || img.tagName !== "IMG") return;
			var b = document.createElement("button");
			b.type = "button"; b.id = id; b.className = "rad-pop-btn secondary"; b.title = label;
			b.setAttribute("aria-label", label);
			b.innerHTML = "<i class='fa " + icon + "' aria-hidden='true'></i>";
			b.onclick = img.onclick;
			img.parentNode.replaceChild(b, img);
		};
		swap("popMaximize", "fa-expand", "Maximizar");
		swap("popCloseBox", "fa-times", "Cerrar");
		var ctr = document.getElementById("popupControls");
		if (ctr) for (var n = ctr.firstChild; n; ) { var nx = n.nextSibling; if (n.nodeType === 3) ctr.removeChild(n); n = nx; } // &nbsp;
	}
	addEvent(window, "load", patchControls);

	var origShow = window.showPopWin;
	window.showPopWin = function (url, width, height, returnFunc, showCloseBox, maximized) {
		patchControls();
		var c = document.getElementById("popupContainer");
		if (c) {
			var w = parseInt(width, 10), h = parseInt(height, 10);
			if (w > 1) c.style.setProperty("--rad-pop-w", w + "px"); else c.style.removeProperty("--rad-pop-w");
			if (h > 1) c.style.setProperty("--rad-pop-h", h + "px"); else c.style.removeProperty("--rad-pop-h");
			c.className = (maximized === true) ? "rad-pop-max" : "";
		}
		var r = origShow.apply(this, arguments);
		var m = document.getElementById("popMaximize");
		if (m && m.firstChild) m.firstChild.className = "fa " + (maximized === true ? "fa-compress" : "fa-expand");
		return r;
	};
	window.maximizePopWin = function () {
		var c = document.getElementById("popupContainer");
		if (!c) return;
		var max = !/\brad-pop-max\b/.test(c.className);
		c.className = max ? "rad-pop-max" : "";
		var m = document.getElementById("popMaximize");
		if (m && m.firstChild) m.firstChild.className = "fa " + (max ? "fa-compress" : "fa-expand");
	};
})();
