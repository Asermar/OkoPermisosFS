# Permisos especiales

Un permiso especial es un privilegio sobre una operación concreta («desbloquear un servicio cerrado»). Es **una página de
FacturaScripts** y tenerlo es tener `update` en ella.

## Cómo es hoy

- **Declaración**: el plugin dueño crea un controlador que hereda de `Lib/PermisoEspecial` (la clase del plugin, no la de
  `Dinamic`) y pone el título como clave de traducción; opcionalmente `descripcion()`, `familia()` y `detalles()`.
  Dos vías de dependencia: obligatoria (`require = 'OkoPermisos'`, controladores en `Controller/`) u opcional (sin `require`; controladores en `Controller/OkoPermisos/`, que el core solo despliega con ese plugin activo desde la 2026.65, y un único punto que comprueba `Plugins::isEnabled()`). La guía para terceros está en `Doc/Dev/registrar-un-permiso-especial.md`.
- **Dónde vive en `pages`**: bajo el menú `permisos-especiales` (`PermisoEspecial::MENU`, 20 caracteres como máximo por
  `pages.menu`) y con `showonmenu = false`. Eso la distingue de cualquier otra página: `instalados()` lista por él.
- **Comprobación**: `exigir()` (avisa si niega), `puede()` (sin avisar), `motivo()` (el texto de la negativa) y `existe()`
  (si están instalados todos los permisos de los que depende un plugin). Aceptan la clase de `Dinamic`, la del plugin o
  el nombre corto.
- **`motivo()`**: página no instalada o fuera del menú de permisos, se niega también al administrador; sin usuario en
  sesión (cron, worker, API) se niega (`sinSesion()`); si no, `User::can($pagina, 'update')`.
- **Familia**: va a `pages.submenu`. Más de `FAMILIA_MAX` (20) caracteres no se recorta: el permiso se da de alta sin
  familia y se avisa, en cada llamada.
- **La hoja** es el propio controlador: `run()` pinta siempre `OkoPermisosHoja.html.twig`. El dueño solo añade filas con
  `detalles()`.
- **Concesión**: en la ficha del rol del core, como cualquier página. `comoSeConcede()` compone el mensaje con las
  claves de traducción de esa pantalla (`roles`, `rules`, `show`, `allow-update`) para seguir lo que la instalación pinta.
- **Vista del menú**: `MenuDelUsuario::especiales()` arma un nodo aparte, evaluado por roles; un acceso sin `update` se
  marca `acceso_sin_efecto`.

## Por qué

Ver [0002](Decisiones/0002-un-permiso-especial-es-una-pagina.md), [0003](Decisiones/0003-la-hoja-se-abre-con-acceso-al-panel.md)
y [0007](Decisiones/0007-existe-lee-pages-con-el-page-del-core.md). La API anterior (registro en memoria desde el `Init`) se
retiró en la 1.04, volvió como esqueleto en la 1.06 y se retiró del todo en la 2.0: [0006](Decisiones/0006-api-retirada-como-esqueleto-obsoleto.md).

## Al cambiarlo

- Marcar el menú entero `permisos-especiales` en las Reglas de un rol concede todos a la vez, como marcar Contabilidad
  concede todo Contabilidad. Es comportamiento del core y está declarado fuera de alcance (`CLAUDE.md`).
- Una concesión sobrevive a la página desactivada hasta que alguien guarda las **Reglas** de cualquier rol: el core
  (`EditRole::removeOrphanAccess()`, según `CLAUDE.md`) borra entonces los accesos huérfanos de todos los roles. Reactivar el
  plugin dueño no la recupera en ese caso.
- La negativa sin sesión es una elección del codificador, no una regla de negocio: cambiarla es `sinSesion()` y su test.
- Pendiente de decidir (Frontera de `CLAUDE.md`): si un permiso sin usuario en sesión debe negar o pasar.
