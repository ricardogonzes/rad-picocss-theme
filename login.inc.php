<?php
/*
 * Tema "picocss": página de inicio de sesión (la usan loginwhite.php, login.php y logincab.php).
 * config.php la incluye antes de cargar el tema y los idiomas, así que es autónoma.
 * Variables que respeta (mismas que adminlte242): $RAD_SITENAMELOGIN, $RAD_loginmsg, $RAD_loginuser,
 * $RAD_loginpassword, $RAD_logintext, $RAD_loginremember. Logo: logo_login / logo_login_dark (o logo / logo_dark) de config.php del tema; sin logo, el nombre del sitio.
 * Fondo opcional: files/<bd>/wallpaper.login.png (o .jpg/.webp).
 * $picoRAD_forceTheme=true hace que, al entrar, la sesión use este tema (como loginwhite.php de adminlte242).
 */
include_once(dirname(__FILE__)."/pico.lib.php");
global $dbname, $PHPSESSID, $PHP_SELF, $RAD_SITENAMELOGIN, $RAD_loginmsg, $RAD_loginuser, $RAD_loginpassword, $RAD_logintext, $RAD_loginremember, $picoRAD_forceTheme;

if ($dbname=="") $dbname = _DEF_dbname;
if ($RAD_SITENAMELOGIN=="") $RAD_SITENAMELOGIN = picoRAD_sitename();
$TMP_dir = picoRAD_dir();
$TMP_numpass = uniqid();

$TMP_logo = picoRAD_logohtml("rad-login-logo", "logo.login"); // config: logo_login > logo
$TMP_wallpaper = "";
foreach (array("png","jpg","webp") as $e) {
	if (file_exists("files/".$dbname."/wallpaper.login.".$e)) { $TMP_wallpaper = "files/".$dbname."/wallpaper.login.".$e; break; }
}
$TMP_homepage = "";
if (isset($_SERVER["REQUEST_URI"]) && $_SERVER["REQUEST_URI"]!=$PHP_SELF) {
	$TMP_homepage = "<input type='hidden' name='homepage' value='".picoRAD_h(urlencode($_SERVER["REQUEST_URI"]))."'>\n";
}
// Textos: el login se pinta antes de cargar los idiomas, así que van aquí.
$TMP_l = defined('_DEF_LANGUAGE') ? _DEF_LANGUAGE : "spanish";
$T = array(
	'spanish'  => array('user'=>'Usuario o email','pass'=>'Contraseña','login'=>'Entrar','forgot'=>'He olvidado mi contraseña','email'=>'Tu email','remember'=>'Recordar contraseña','send'=>'Enviar','back'=>'Volver','keep'=>'Mantener la sesión','intro'=>'Inicia sesión para continuar','intro2'=>'Te enviaremos los datos de acceso a tu email'),
	'galician' => array('user'=>'Usuario ou email','pass'=>'Contrasinal','login'=>'Entrar','forgot'=>'Esquecín o contrasinal','email'=>'O teu email','remember'=>'Lembrar contrasinal','send'=>'Enviar','back'=>'Volver','keep'=>'Manter a sesión','intro'=>'Inicia sesión para continuar','intro2'=>'Enviarémosche os datos de acceso ao teu email'),
	'english'  => array('user'=>'User or email','pass'=>'Password','login'=>'Sign in','forgot'=>'I forgot my password','email'=>'Your email','remember'=>'Remember password','send'=>'Send','back'=>'Back','keep'=>'Keep me signed in','intro'=>'Sign in to continue','intro2'=>'We will email you your access details'),
);
$t = isset($T[$TMP_l]) ? $T[$TMP_l] : $T['spanish'];
$tj = $t; // copia UTF-8 para JavaScript (json_encode escapa a \uXXXX, válido con cualquier juego de caracteres)
$TMP_charset = (defined('_CHARSET') && _CHARSET!="_CHARSET" && _CHARSET!="") ? _CHARSET : "utf-8";
if (stripos($TMP_charset, "utf")===false) { // instalaciones en ISO-8859-1
	foreach ($t as $k=>$v) $t[$k] = function_exists('mb_convert_encoding') ? mb_convert_encoding($v, "ISO-8859-1", "UTF-8") : utf8_decode($v);
}
$TMP_newtheme = $picoRAD_forceTheme ? "RAD_newtheme" : "NORAD_newtheme";

if (ob_get_level()>0) ob_end_clean();
echo "<!DOCTYPE html>\n".picoRAD_htmltag();
?>
<head>
<meta charset="<?php echo picoRAD_h($TMP_charset); ?>">
<title><?php echo picoRAD_sitename(); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<meta name="color-scheme" content="<?php echo picoRAD_scheme()=="auto" ? "light dark" : picoRAD_scheme(); ?>">
<?php echo picoRAD_pwa(); ?>
<?php if (file_exists("favicon.ico")) echo "<link rel='icon' href='favicon.ico'>\n"; ?>
<link rel="stylesheet" href="<?php echo picoRAD_vurl(picoRAD_cssfile()); ?>">
<link rel="stylesheet" href="<?php echo picoRAD_vurl("css/font-awesome.min.css"); ?>">
<link rel="stylesheet" href="<?php echo picoRAD_vurl("css/rad-pico.css"); ?>">
<?php
foreach (array(defined('_DEF_appname') ? _DEF_appname : "", defined('_DEF_appinstance') ? _DEF_appinstance : "") as $a) {
	if ($a!="" && file_exists("themes/".$TMP_dir."/style.".$a.".css")) echo "<link rel='stylesheet' href='themes/".$TMP_dir."/style.".$a.".css'>\n";
}
?>
<style>
/* Página de acceso con componentes de Pico tal cual: main.container + article (tarjeta) con header, formulario y footer. */
body.rad-login { min-height: 100vh; display: flex; align-items: center;<?php if ($TMP_wallpaper!="") echo " background: url('".picoRAD_h($TMP_wallpaper)."') center / cover no-repeat fixed;"; ?> }
.rad-login main { width: 100%; max-width: 30rem; }
.rad-login header { text-align: center; }
.rad-login .rad-login-logo { max-height: 4rem; width: auto; margin-bottom: var(--pico-spacing); }
.rad-login hgroup h1 { font-size: clamp(1.375rem, 5vw, 1.75rem); }
.rad-login .rad-sr { position: absolute !important; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
</style>
</head>
<body class="rad-login">
<main class="container">
  <article>
    <header>
<?php if ($TMP_logo!="") echo "      ".$TMP_logo."\n"; ?>
      <hgroup>
        <h1><?php echo $RAD_SITENAMELOGIN; ?></h1>
        <p id="rad-intro"><?php echo picoRAD_h($t['intro']); ?></p>
      </hgroup>
    </header>

    <div id="loginform">
<?php if (trim(strip_tags($RAD_loginmsg))!="") echo "      <p role='alert'><mark>".$RAD_loginmsg."</mark></p>\n"; ?>
      <form action="index.php" method="post">
        <input type="hidden" name="V_dir" value="coremods">
        <input type="hidden" name="V_mod" value="usercontrol">
        <input type="hidden" name="V_op" value="login">
        <input type="hidden" name="<?php echo $TMP_newtheme; ?>" value="<?php echo picoRAD_h($TMP_dir); ?>">
        <input type="hidden" name="numpass" value="<?php echo $TMP_numpass; ?>">
        <input type="hidden" name="PHPSESSID" value="<?php echo picoRAD_h($PHPSESSID); ?>">
<?php echo $TMP_homepage; ?>
        <label for="rad-uname"><?php echo picoRAD_h($t['user']); ?></label>
        <input id="rad-uname" type="text" name="uname" value="<?php echo picoRAD_h($RAD_loginuser); ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
        <label for="rad-pass"><?php echo picoRAD_h($t['pass']); ?></label>
        <input id="rad-pass" type="password" name="pass_<?php echo $TMP_numpass; ?>" value="<?php echo picoRAD_h($RAD_loginpassword); ?>" autocomplete="current-password" required>
<?php if ($RAD_loginremember!="") { ?>
        <fieldset><label><input type="checkbox" role="switch" name="remember" value="x"> <?php echo picoRAD_h($t['keep']); ?></label></fieldset>
<?php } ?>
        <button type="submit"><?php echo picoRAD_h($t['login']); ?></button>
      </form>
      <p><small><a href="#" id="rad-forgot" class="secondary"><?php echo picoRAD_h($t['forgot']); ?></a></small></p>
    </div>

    <div id="rememberform" hidden>
      <form action="index.php" method="post">
        <input type="hidden" name="V_dir" value="coremods">
        <input type="hidden" name="V_mod" value="rememberuser">
        <input type="hidden" name="conf" value="remember">
        <input type="hidden" name="<?php echo $TMP_newtheme; ?>" value="<?php echo picoRAD_h($TMP_dir); ?>">
        <input type="hidden" name="PHPSESSID" value="<?php echo picoRAD_h($PHPSESSID); ?>">
        <label for="rad-email"><?php echo picoRAD_h($t['email']); ?></label>
        <input id="rad-email" type="email" name="email" value="<?php echo picoRAD_h($RAD_loginuser); ?>" autocomplete="email">
        <button type="submit"><?php echo picoRAD_h($t['remember']); ?></button>
      </form>
      <p><small><a href="#" id="rad-back" class="secondary">&larr; <?php echo picoRAD_h($t['back']); ?></a></small></p>
    </div>
  </article>
<?php if ($RAD_logintext!="") echo "  <p><small>".$RAD_logintext."</small></p>\n"; ?>
</main>
<script>
(function () {
	var a = document.getElementById("loginform"), b = document.getElementById("rememberform"), intro = document.getElementById("rad-intro");
	function show(remember) {
		a.hidden = remember; b.hidden = !remember;
		intro.textContent = remember ? <?php echo json_encode($tj['intro2']); ?> : <?php echo json_encode($tj['intro']); ?>;
		(remember ? document.getElementById("rad-email") : document.getElementById("rad-uname")).focus();
	}
	document.getElementById("rad-forgot").addEventListener("click", function (e) { e.preventDefault(); show(true); });
	document.getElementById("rad-back").addEventListener("click", function (e) { e.preventDefault(); show(false); });
})();
</script>
</body>
</html>
