# 0002. Un permiso especial es una página de FacturaScripts

- Fecha: 1.04 (changelog del README); el código vigente está en `a55d619` (2026-11-03)
- Commits: `a55d619`
- Estado: vigente; sustituye al registro en memoria de la 1.02

## Contexto

Hasta la 1.04, un permiso especial se registraba desde el `Init` de cada plugin (`PermisosEspeciales::registrar()`), con un rol por permiso guardado en el ajuste `okopermisos`. Era un mecanismo propio, con su pantalla y sus propias comprobaciones.

## Decisión

Cada permiso es un controlador que hereda de `Lib/PermisoEspecial`; el core ya sabe concederlo (ficha del rol), comprobarlo (`User::can`) y ocultarlo (`showonmenu`). Tenerlo es tener `update` en la página.

- **Controlador y no fila suelta en `pages`**: el despliegue borra las páginas sin controlador (`PluginsDeploy::removeOldPages`).
- **En `Lib/` y no en `Controller/`**: el despliegue instancia cada clase de `Controller/` y una abstracta reventaría (`CLAUDE.md`).
- **Menú propio `permisos-especiales`**, `showonmenu = false`: distingue estas páginas de las demás. `okopermisos-especiales` no cabía en `pages.menu` (20).
- **Familia a `pages.submenu`** (1.06): es lo único que agrupa en la ficha del rol. Más de 20 caracteres se niega y se avisa, no se recorta, porque con la base en modo estricto el `INSERT` falla y una clave recortada no traduce.
- El dueño extiende la clase del plugin, no la de `Dinamic`, porque el `Init` de un consumidor corre antes del despliegue.

## Alternativas

El registro en memoria (retirado en la 1.04); una página suelta `AdminPermisosEspeciales` sin conceder, para que solo la viera el administrador (retirada en revisión, por contradecir que el acceso se concede por rol).

## Consecuencias

El permiso se concede como cualquier página. La migración de las concesiones del diseño anterior es del plugin dueño (que sabe qué página corresponde a cada código viejo), con una migración propia que lea el ajuste antiguo.
