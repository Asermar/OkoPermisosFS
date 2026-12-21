# Arquitectura

OkoPermisos cruza usuarios, roles y páginas del core para explicar los permisos (`facturascripts.ini`: `min_version =
2026.7`, `min_php = 8.1`, sin `require`). El mínimo es 2026.7 porque es el primer core que firma el token de los
formularios, y sin `FS_APP_KEY` válida el plugin no escribe ([0008](Decisiones/0008-escribe-los-grupos-de-un-usuario.md)). No crea tablas. Lo único que escribe son los grupos de un usuario no
administrador, desde un controlador aparte ([0008](Decisiones/0008-escribe-los-grupos-de-un-usuario.md)); el panel sigue
sin escribir ([0001](Decisiones/0001-solo-explica-no-escribe.md)).

## Cómo es hoy

| Pieza | Qué hace |
|---|---|
| `Controller/AdminPermisos.php` | El panel: un `PanelController` (menú `admin`) con ocho entradas laterales, en este orden: permisos efectivos, impacto de quitar, administradores, permisos especiales, vista del menú, comparar usuarios, usuarios y roles. No escribe. |
| `Controller/OkoPermisosEscribirGrupos.php` | Lo único que escribe: clona, completa o añade los grupos de un usuario desde otro, o crea uno a partir de otro. Fuera del menú; vuelve a «Comparar usuarios». Ver [0008](Decisiones/0008-escribe-los-grupos-de-un-usuario.md). |
| `Model/Join/PermisoEfectivo.php` | Vista usuario × página con los roles que conceden el acceso y los flags agregados. |
| `Model/Join/ImpactoDeQuitar.php` | Vista rol × página: cuántos usuarios perderían el acceso de verdad. |
| `Lib/MenuDelUsuario.php` | Arma el menú de un usuario (reconstruyendo el criterio de `MenuManager`) y el nodo de permisos especiales. |
| `Lib/NombreDePagina.php` | Genera el SQL del nombre de página girado («EmailConfig (ConfigEmail)») con la lista de prefijos de la instalación. |
| `Lib/Motor.php` | Lo único del SQL que difiere entre MySQL/MariaDB y PostgreSQL. |
| `Lib/GruposDeUsuario.php` | Compara los grupos de dos usuarios y dice si se pueden copiar (las guardas de la 0008). Sólo lee. |
| `Lib/PermisoEspecial.php` | Clase abstracta que hereda el plugin que declara un permiso especial. Ver [03](03-permisos-especiales.md). |
| `Init.php` | Vacío: `init()`, `uninstall()` y `update()` no hacen nada desde que se retiró la API obsoleta (2.0, ver [0006](Decisiones/0006-api-retirada-como-esqueleto-obsoleto.md)). |
| `View/*.twig` | Fragmentos que pinta el panel con `addHtmlView` (`OkoPermisosIndice`, `OkoPermisosVistaDelMenu`, `OkoPermisosComparar`), la hoja (`OkoPermisosHoja`) y la página del fallo de `OkoPermisosEscribirGrupos`. |
| `XMLView/` | `ListPermisoEfectivo`, `ListImpactoDeQuitar` y `SettingsOkoPermisosPrefijos` (pestaña en el Panel de control). |
| `Test/main/` | Un único escenario (`main`). |

Qué toca del core: lee `roles`, `roles_access`, `roles_users`, `users` y `pages`, y sólo escribe en `roles_users` y, al
crear un usuario, en `users`, con `User::addRole()`, `removeRole()` y `save()`; usa `PanelController`, `Base\Controller`,
`JoinModel`, `Where`, `DbQuery`, `Tools::settings`, `AppKey::isDerived()`, `MenuManager` (como referencia de criterio) y
`User::can()`.

## Por qué

- **Un solo panel.** Hasta la 1.02 eran páginas sueltas; la 1.03 las unió en `AdminPermisos` (changelog del README, antes
  de este repositorio). La vista del menú y los permisos especiales entran como `addHtmlView`, que solo existe en
  `PanelController`.
- **El orden de las entradas** es el de las llamadas de `createViews()`.
- **Quién abre el panel lo decide el sistema de permisos del core**, por rol, como cualquier página. Está descartado a
  propósito ponerle un candado de administrador (`CLAUDE.md`); la consecuencia está en [0001](Decisiones/0001-solo-explica-no-escribe.md).

## Al cambiarlo

- Una entrada nueva del panel va en `createViews()` en su lugar: el orden lateral es el orden de las llamadas.
- Los nombres de plantilla son globales (`Plugins::deploy()` las junta en `Dinamic/View/`): llevan el prefijo `OkoPermisos`.
- Una clase abstracta no puede ir en `Controller/` (el despliegue instancia cada una): por eso `PermisoEspecial` está en `Lib/`.
