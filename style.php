<?php
/*
 * Tema "picocss": hojas de estilo.
 * RAD (mainfile.php → head()) incluye este fichero en el <head> de todas las páginas, también en ventanas
 * emergentes (headeroff). En modo impresión/envío/informe lo incluye dentro de un <style>, por eso
 * en ese caso se pintan @import en lugar de <link>.
 * Después de este fichero RAD añade, si existen, style.<_DEF_appname>.css, style.<_DEF_appinstance>.css
 * y style.<dbname>.css de esta carpeta: ahí van los retoques propios de cada instalación.
 */
include_once(dirname(__FILE__)."/pico.lib.php");
global $V_typePrint, $V_typeSend, $subfunc;
picoRAD_printCSS(!($V_typePrint=="" && $V_typeSend=="" && $subfunc!="report"));
?>
