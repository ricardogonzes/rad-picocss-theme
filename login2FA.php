<?php
/*
 * Tema "picocss": segundo paso del acceso con doble factor (2FA por email) de RAD 3.
 * Lo incluye modules/coremods/usercontrol.php (themes/<tema de la sesión>/login2FA.php):
 *   - en login(), cuando el usuario tiene usuarios.dobleaut=1 y este navegador no tiene la cookie 2FA válida;
 *   - en sendemail2FA(), después de enviar el código (V_op=sendemail2FA).
 * El formulario envía V_op=check2FA con el campo "codigo". RAD comprueba el código (caduca a los $RAD_caducidad2FA
 * segundos, 15 min si no se define) y deja una cookie 2FA con la misma duración: mientras sea válida, ese navegador
 * no vuelve a pedir código.
 * Mismo aspecto que el login (picoRAD_authpage). No usa constantes de idioma: se pinta antes o fuera del tema.
 */
if (preg_match('/'.preg_quote(basename(__FILE__),'/').'/i', $_SERVER['PHP_SELF'])) die("Security Error ...");
include_once(dirname(__FILE__)."/pico.lib.php");
global $PHPSESSID, $V_op, $RAD_caducidad2FA;

$TMP_mail = (string)getSessionVar("SESSION_2mail");
if ($TMP_mail=="") $TMP_mail = (string)getSessionVar("SESSION_email");
$TMP_at = strpos($TMP_mail, "@");
$TMP_mailmask = $TMP_at===false ? "" : substr($TMP_mail, 0, min(2, $TMP_at))."***".substr($TMP_mail, $TMP_at);
$TMP_sent = ((string)$V_op=="sendemail2FA");
$TMP_dias = ($RAD_caducidad2FA>0) ? $RAD_caducidad2FA : 15*60;

$TMP_l = defined('_DEF_LANGUAGE') ? _DEF_LANGUAGE : "spanish";
$T = array(
	'spanish'  => array('title'=>'Verificación en dos pasos','intro'=>'Te enviaremos un código de un solo uso a tu email.','sentto'=>'Código enviado a','nomail'=>'Tu usuario no tiene email: pide al administrador que lo añada.','send'=>'Enviarme el código','resend'=>'Enviar otro código','code'=>'Código','check'=>'Verificar','remember'=>'Este navegador no volverá a pedirlo durante','days'=>'días','minutes'=>'minutos','cancel'=>'Cancelar'),
	'galician' => array('title'=>'Verificación en dous pasos','intro'=>'Enviarémosche un código dun só uso ao teu email.','sentto'=>'Código enviado a','nomail'=>'O teu usuario non ten email: pídelle ao administrador que o engada.','send'=>'Enviarme o código','resend'=>'Enviar outro código','code'=>'Código','check'=>'Verificar','remember'=>'Este navegador non volverá pedilo durante','days'=>'días','minutes'=>'minutos','cancel'=>'Cancelar'),
	'english'  => array('title'=>'Two-step verification','intro'=>'We will email you a one-time code.','sentto'=>'Code sent to','nomail'=>'Your user has no email: ask the administrator to add one.','send'=>'Email me the code','resend'=>'Send another code','code'=>'Code','check'=>'Verify','remember'=>'This browser will not ask again for','days'=>'days','minutes'=>'minutes','cancel'=>'Cancel'),
);
$t = isset($T[$TMP_l]) ? $T[$TMP_l] : $T['spanish'];
foreach ($t as $k=>$v) $t[$k] = picoRAD_h(picoRAD_u($v));
$TMP_duracion = ($TMP_dias>=86400) ? round($TMP_dias/86400)." ".$t['days'] : round($TMP_dias/60)." ".$t['minutes'];
$TMP_sendurl = "index.php?V_dir=coremods&amp;V_mod=usercontrol&amp;V_op=sendemail2FA&amp;op=sendemail2FA";
$TMP_mailmask = picoRAD_h($TMP_mailmask);

if ($TMP_mail=="") {
	$h = "    <p role='alert'><mark>".$t['nomail']."</mark></p>\n";
} else if (!$TMP_sent) {
	$h = "    <p>".$t['intro']." <strong>".$TMP_mailmask."</strong></p>\n"
		."    <a href='".$TMP_sendurl."' role='button' style='width:100%'><i class='fa fa-envelope-o' aria-hidden='true'></i> ".$t['send']."</a>\n";
} else {
	$h = "    <p role='status'><i class='fa fa-check' aria-hidden='true'></i> ".$t['sentto']." <strong>".$TMP_mailmask."</strong></p>\n"
		."    <form action='index.php' method='post'>\n"
		."      <input type='hidden' name='V_dir' value='coremods'>\n"
		."      <input type='hidden' name='V_mod' value='usercontrol'>\n"
		."      <input type='hidden' name='V_op' value='check2FA'>\n"
		."      <input type='hidden' name='PHPSESSID' value='".picoRAD_h($PHPSESSID)."'>\n"
		."      <label for='rad-code'>".$t['code']."</label>\n"
		."      <input id='rad-code' type='text' name='codigo' autocomplete='one-time-code' autocapitalize='characters' spellcheck='false' maxlength='16' required autofocus"
		." style='font-family:var(--pico-font-family-monospace);letter-spacing:.2em;text-transform:uppercase;text-align:center'>\n"
		."      <small>".$t['remember']." ".$TMP_duracion.".</small>\n"
		."      <button type='submit'>".$t['check']."</button>\n"
		."    </form>\n"
		."    <p><small><a href='".$TMP_sendurl."' class='secondary'>".$t['resend']."</a></small></p>\n"
		."<script>(function () { var c = document.getElementById('rad-code'); if (c) c.addEventListener('input', function () { c.value = c.value.toUpperCase().replace(/\\s+/g, ''); }); })();</script>\n";
}
$h .= "    <footer><small><a href='index.php?V_dir=coremods&amp;V_mod=usercontrol&amp;op=logout&amp;V_op=logout' class='secondary'>&larr; ".$t['cancel']."</a></small></footer>";

// RAD añade un alert() después de la página al enviar el código: el aviso ya está en la página.
$TMP_head = $TMP_sent ? "<script>window.alert = function () {};</script>\n" : "";
picoRAD_authpage("<i class='fa fa-shield' aria-hidden='true'></i> ".$t['title'], $h, $TMP_head);
