# Tema Pico CSS para RAD

Tema para RAD (EDISA) basado en [Pico CSS](https://picocss.com) 2.1.1, **usado tal como viene**: sus colores, tipografía y
componentes. La maquetación es la de la documentación de picocss.com: cabecera arriba, menú lateral y contenido.

- Modo claro, oscuro o automático, que cada usuario elige con un desplegable en su menú.
- Adaptado al móvil: menú a pantalla completa y tablas con desplazamiento.
- Ventanas emergentes como diálogos de Pico, y las solapas de RAD pasan a ser un acordeón.
- Portada con una tarjeta por grupo del menú, impresión limpia y PWA (el manifiesto se genera solo).
- Calendario con FullCalendar 7, si la instalación tiene el módulo `CALENDARIO`.
- Pantallas de acceso con el aspecto de Pico, incluida la del doble factor (2FA por email) de RAD 3.

Convive con los demás temas (`adminlte242`, `default`…) y no modifica la base de datos ni el núcleo de RAD. Funciona con RAD 2
y RAD 3, con PHP 5.3–8.4, en UTF-8 o en ISO-8859-1.

Versión actual: **1.0.0** (cambios en [CHANGELOG.md](CHANGELOG.md)).

## Instalación

1. Copia el contenido del repositorio en `themes/picocss/` de RAD, sin la carpeta `.git`. No clones el repositorio dentro de la
   web, porque `.git/` quedaría accesible desde el navegador:
   ```
   git clone https://github.com/ricardogonzes/rad-picocss-theme.git
   rsync -a --exclude=.git rad-picocss-theme/ /ruta/a/rad/themes/picocss/
   ```
2. Actívalo:
   - **Para todos:** pon `define(_DEF_THEME,"picocss");` en el `config.php` de RAD.
   - **Para probar en tu sesión:** añade `RAD_newtheme=picocss` a la URL de login.
3. Vuelve a entrar.

Para quitarlo, vuelve a poner el tema anterior en `_DEF_THEME`.

## Configuración

Es opcional. Sin configuración, el tema funciona con los valores por defecto y, si no hay logo, muestra el nombre del sitio.

Para configurarlo, copia `config.example.php` como `config.php` en la carpeta del tema. Todas las opciones están comentadas en
ese fichero; las más útiles:

| Clave | Para qué |
|---|---|
| `logo`, `logo_dark` | Logo para el modo claro y para el oscuro (ruta desde la raíz de RAD o URL) |
| `color` | Paleta de Pico: `blue`, `green`, `red`, `slate`, `violet`… (por defecto, azure) |
| `scheme` | `auto`, `light` o `dark` |
| `fluid` | `1` para usar todo el ancho de la pantalla |
| `menu_icons` | `1` para mostrar los iconos de los módulos en el menú |
| `tabs` | `tabs` para mantener las solapas de RAD en vez del acordeón |
| `home` | `0` para quitar las tarjetas de la portada |
| `pwa_short_name`, `pwa_shortcuts` | Nombre corto de la PWA y accesos directos |

**Iconos del menú:** con `menu_icons` a `1` se muestra el icono de cada módulo: el nombre de Font Awesome 4.7 del campo
`ico_font_awesome` de Administración → Módulos (p. ej. `users`), o `files/<BD>/<tema>/icons/<nombre>.png`. Un módulo o
grupo sin icono no deja hueco, ni en el menú ni en las tarjetas de la portada.

**Colores:** en `colors.css` están todas las variables de color de Pico, comentadas. Descomenta las que quieras cambiar.

**CSS propio:** `style.<BD>.css` en la carpeta del tema.

Al actualizar el tema, no sobrescribas tu `config.php` ni tu `colors.css`:
```
rsync -a --exclude=.git --exclude=/config.php --exclude=/colors.css rad-picocss-theme/ /ruta/a/rad/themes/picocss/
```

## Doble factor (2FA)

RAD 3 pide un código enviado por email a los usuarios con `usuarios.dobleaut=1`, y para ello incluye `login2FA.php` del tema.
El del tema sigue el flujo de RAD: el usuario pide el código, lo escribe y el navegador queda recordado durante
`$RAD_caducidad2FA` segundos (15 minutos si no se define). Hace falta que RAD pueda enviar correo (`_DEF_SMTP*`) y que el
usuario tenga email.

## Limitaciones

- En una ficha, el modo que muestra todas las solapas de RAD no guarda. Por eso, al editar, se ve una solapa por página.
- CKEditor 3 se queda en modo claro aunque el resto esté en oscuro.
- Los módulos que fijan colores o anchos en el propio HTML (`bgcolor`, `width`, `<font>`) los conservan.

## Licencia

El código del tema tiene licencia [MIT](LICENSE). Proyecto independiente, no afiliado a EDISA.

Incluye estas bibliotecas, cada una con su licencia (detalles en [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md)):
- Pico CSS, FullCalendar y jQuery, con licencia MIT;
- Font Awesome 4.7, con las fuentes en SIL OFL 1.1 y el CSS en MIT.

Los ficheros `lang-*.php` y `submodal/` vienen de RAD y siguen su licencia. `submodal/submodal.js` lleva un cambio del tema:
los botones de maximizar y cerrar son de Font Awesome, así que no necesita las imágenes `close.gif`/`maximize.gif`, que RAD 3
ya no trae.

Pico CSS dejó de mantenerse en 2026 y la 2.1.1 es su última versión; el tema la incluye entera, así que no depende de que siga
publicada.
