# Arquitectura

OkoPermisos es un plugin de **solo lectura**: cruza usuarios, roles y páginas del core para explicar los permisos
(`facturascripts.ini`: versión 1.08, `min_version = 2026`, `min_php = 8.1`, sin `require`). No crea tablas ni escribe
permisos.

## Cómo es hoy

| Pieza | Qué hace |
|---|---|
| `Controller/AdminPermisos.php` | Único controlador: un `PanelController` (menú `admin`) con siete entradas laterales, en este orden: permisos efectivos, impacto de quitar, administradores, permisos especiales, vista del menú, usuarios y roles. |
| `Model/Join/PermisoEfectivo.php` | Vista usuario × página con los roles que conceden el acceso y los flags agregados. |
| `Model/Join/ImpactoDeQuitar.php` | Vista rol × página: cuántos usuarios perderían el acceso de verdad. |
| `Lib/MenuDelUsuario.php` | Arma el menú de un usuario (reconstruyendo el criterio de `MenuManager`) y el nodo de permisos especiales. |
| `Lib/NombreDePagina.php` | Genera el SQL del nombre de página girado («EmailConfig (ConfigEmail)») con la lista de prefijos de la instalación. |
| `Lib/Motor.php` | Lo único del SQL que difiere entre MySQL/MariaDB y PostgreSQL. |
| `Lib/PermisoEspecial.php` | Clase abstracta que hereda el plugin que declara un permiso especial. Ver [03](03-permisos-especiales.md). |
| `Lib/PermisosEspeciales.php` | Esqueleto obsoleto de la API retirada en la 1.04. Ver [0006](Decisiones/0006-api-retirada-como-esqueleto-obsoleto.md). |
| `Init.php` | Registra la función Twig `okopermisosAvisarObsoletos` y el espacio de nombres `@OkoPermisosAviso`; `uninstall()` y `update()` están vacíos. |
| `View/*.twig` | Fragmentos que pinta el panel con `addHtmlView` (`OkoPermisosIndice`, `OkoPermisosVistaDelMenu`) y la hoja (`OkoPermisosHoja`); `OkoPermisosAvisoObsoletos` es el aviso del gestor de plugins. |
| `Extension/View/MenuTemplate_HeadEnd.html.twig` | Gancho del menú del core que incluye el aviso de la API obsoleta. |
| `XMLView/` | `ListPermisoEfectivo`, `ListImpactoDeQuitar` y `SettingsOkoPermisosPrefijos` (pestaña en el Panel de control). |
| `Test/main/` | Un escenario con nueve ficheros de test. |

Qué toca del core: lee `roles`, `roles_access`, `roles_users`, `users` y `pages`; usa `PanelController`,
`JoinModel`, `Where`, `DbQuery`, `Tools::settings`, `MenuManager` (como referencia de criterio) y `User::can()`.

## Por qué

- **Un solo panel.** Hasta la 1.02 eran páginas sueltas; la 1.03 las unió en `AdminPermisos` (changelog del README, antes
  de este repositorio). La vista del menú y los permisos especiales entran como `addHtmlView`, que solo existe en
  `PanelController`.
- **El orden de las entradas** es el de las llamadas de `createViews()`.
- **Quién abre el panel lo decide el sistema de permisos del core**, por rol, como cualquier página. Está descartado a
  propósito ponerle un candado de administrador (`CLAUDE.md`); la consecuencia está en [0001](Decisiones/0001-solo-explica-no-escribe.md).
- **El aviso de la API obsoleta** pasa por `Init` y un gancho `ignore missing` porque, en la petición que activa el
  plugin, el `Init` no ha corrido y llamar a la función directamente impediría compilar la plantilla (comentario de
  `Extension/View/MenuTemplate_HeadEnd.html.twig`).

## Al cambiarlo

- Una entrada nueva del panel va en `createViews()` en su lugar: el orden lateral es el orden de las llamadas.
- Los nombres de plantilla son globales (`Plugins::deploy()` las junta en `Dinamic/View/`): llevan el prefijo `OkoPermisos`.
- Una clase abstracta no puede ir en `Controller/` (el despliegue instancia cada una): por eso `PermisoEspecial` está en `Lib/`.
