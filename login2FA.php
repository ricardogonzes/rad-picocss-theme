<?php
/*
 * Tema "picocss": segundo paso del acceso con doble factor (2FA por email) de RAD 3.
 * Lo incluye modules/coremods/usercontrol.php (themes/<tema de la sesión>/login2FA.php):
 *   - en login(), cuando el usuario tiene usuarios.dobleaut=1 y este navegador no tiene la cookie 2FA válida;
 *   - en sendemail2FA(), después de enviar el código (V_op=sendemail2FA).
 * El formulario envía V_op=check2FA con el campo "codigo". RAD comprueba el código (caduca a los $RAD_caducidad2FA
 * segundos, 15 min si no se define) y deja una cookie 2FA con la misma duración: mientras sea válida, ese navegador
 * no vuelve a pedir código.
 * Mismo aspecto que login.inc.php (article de Pico). No usa constantes de idioma: se pinta antes o fuera del tema.
 */
if (preg_match('/'.preg_quote(basename(__FILE__),'/').'/i', $_SERVER['PHP_SELF'])) die("Security Error ...");
include_once(dirname(__FILE__)."/pico.lib.php");
global $dbname, $PHPSESSID, $RAD_SITENAMELOGIN, $V_op, $RAD_caducidad2FA;

if ($dbname=="") $dbname = _DEF_dbname;
if ($RAD_SITENAMELOGIN=="") $RAD_SITENAMELOGIN = picoRAD_sitename();
$TMP_dir = picoRAD_dir();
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
$TMP_charset = (defined('_CHARSET') && _CHARSET!="_CHARSET" && _CHARSET!="") ? _CHARSET : "utf-8";
if (stripos($TMP_charset, "utf")===false) {
	foreach ($t as $k=>$v) $t[$k] = function_exists('mb_convert_encoding') ? mb_convert_encoding($v, "ISO-8859-1", "UTF-8") : utf8_decode($v);
}
$TMP_duracion = ($TMP_dias>=86400) ? round($TMP_dias/86400)." ".$t['days'] : round($TMP_dias/60)." ".$t['minutes'];
$TMP_sendurl = "index.php?V_dir=coremods&V_mod=usercontrol&V_op=sendemail2FA&op=sendemail2FA";
$TMP_logo = picoRAD_logohtml("rad-login-logo", "logo.login");

while (ob_get_level()>0) ob_end_clean();
echo "<!DOCTYPE html>\n".picoRAD_htmltag();
?>
<head>
<meta charset="<?php echo picoRAD_h($TMP_charset); ?>">
<title><?php echo picoRAD_sitename(); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="color-scheme" content="<?php echo picoRAD_scheme()=="auto" ? "light dark" : picoRAD_scheme(); ?>">
<?php if (file_exists("favicon.ico")) echo "<link rel='icon' href='favicon.ico'>\n"; ?>
<link rel="stylesheet" href="<?php echo picoRAD_vurl(picoRAD_cssfile()); ?>">
<link rel="stylesheet" href="<?php echo picoRAD_vurl("css/font-awesome.min.css"); ?>">
<link rel="stylesheet" href="<?php echo picoRAD_vurl("css/rad-pico.css"); ?>">
<?php if ($TMP_sent) { ?>
<script>window.alert = function () {}; /* RAD añade un alert() tras la página al enviar el código: el aviso ya está en la página */</script>
<?php } ?>
<style>
body.rad-login { min-height: 100vh; display: flex; align-items: center; }
.rad-login main { width: 100%; max-width: 30rem; }
.rad-login header { text-align: center; }
.rad-login .rad-login-logo { max-height: 4rem; width: auto; margin-bottom: var(--pico-spacing); }
.rad-login hgroup h1 { font-size: clamp(1.375rem, 5vw, 1.75rem); }
.rad-login #rad-code { font-family: var(--pico-font-family-monospace); letter-spacing: .2em; text-transform: uppercase; text-align: center; }
</style>
</head>
<body class="rad-login">
<main class="container">
  <article>
    <header>
<?php if ($TMP_logo!="") echo "      ".$TMP_logo."\n"; ?>
      <hgroup>
        <h1><?php echo $RAD_SITENAMELOGIN; ?></h1>
        <p><i class="fa fa-shield" aria-hidden="true"></i> <?php echo picoRAD_h($t['title']); ?></p>
      </hgroup>
    </header>
<?php if ($TMP_mail=="") { ?>
    <p role="alert"><mark><?php echo picoRAD_h($t['nomail']); ?></mark></p>
<?php } else if (!$TMP_sent) { ?>
    <p><?php echo picoRAD_h($t['intro']); ?> <strong><?php echo picoRAD_h($TMP_mailmask); ?></strong></p>
    <a href="<?php echo picoRAD_h($TMP_sendurl); ?>" role="button" class="rad-block"><i class="fa fa-envelope-o" aria-hidden="true"></i> <?php echo picoRAD_h($t['send']); ?></a>
<?php } else { ?>
    <p role="status"><i class="fa fa-check" aria-hidden="true"></i> <?php echo picoRAD_h($t['sentto']); ?> <strong><?php echo picoRAD_h($TMP_mailmask); ?></strong></p>
    <form action="index.php" method="post">
      <input type="hidden" name="V_dir" value="coremods">
      <input type="hidden" name="V_mod" value="usercontrol">
      <input type="hidden" name="V_op" value="check2FA">
      <input type="hidden" name="PHPSESSID" value="<?php echo picoRAD_h($PHPSESSID); ?>">
      <label for="rad-code"><?php echo picoRAD_h($t['code']); ?></label>
      <input id="rad-code" type="text" name="codigo" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" maxlength="16" required autofocus>
      <small><?php echo picoRAD_h($t['remember'])." ".picoRAD_h($TMP_duracion); ?>.</small>
      <button type="submit"><?php echo picoRAD_h($t['check']); ?></button>
    </form>
    <p><small><a href="<?php echo picoRAD_h($TMP_sendurl); ?>" class="secondary"><?php echo picoRAD_h($t['resend']); ?></a></small></p>
<?php } ?>
    <footer><small><a href="index.php?V_dir=coremods&amp;V_mod=usercontrol&amp;op=logout&amp;V_op=logout" class="secondary">&larr; <?php echo picoRAD_h($t['cancel']); ?></a></small></footer>
  </article>
</main>
<script>
(function () { var c = document.getElementById("rad-code"); if (c) c.addEventListener("input", function () { c.value = c.value.toUpperCase().replace(/\s+/g, ""); }); })();
</script>
</body>
</html>
<?php
