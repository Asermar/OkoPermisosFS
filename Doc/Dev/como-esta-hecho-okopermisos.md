OkoPermisos es un plugin de **solo lectura**: cruza usuarios, roles y páginas del core para explicar los permisos, y no crea tablas ni escribe permisos. Esta página es el mapa para quien quiera entender el código o colaborar con él; los detalles de cada tema están en las páginas hijas.

Datos de partida (`facturascripts.ini`): versión 1.08, `min_version = 2026`, `min_php = 8.1` y sin dependencias (`require` vacío).

## 1. Las piezas

| Pieza | Qué hace |
|---|---|
| `Controller/AdminPermisos.php` | Único controlador de pantalla: un `PanelController` en el menú **Administrador** con siete entradas laterales, en este orden: permisos efectivos, impacto de quitar, administradores, permisos especiales, vista del menú, usuarios y roles. |
| `Model/Join/PermisoEfectivo.php` | Vista usuario × página, con los roles que conceden el acceso y los permisos agregados. |
| `Model/Join/ImpactoDeQuitar.php` | Vista rol × página: cuántos usuarios perderían el acceso de verdad. |
| `Lib/MenuDelUsuario.php` | Arma el menú de un usuario (reconstruyendo el criterio del menú del core) y el nodo de permisos especiales. |
| `Lib/NombreDePagina.php` | Genera el SQL del nombre de página girado («EmailConfig (ConfigEmail)») con la lista de prefijos de la instalación. |
| `Lib/Motor.php` | Lo único del SQL que difiere entre MySQL/MariaDB y PostgreSQL. |
| `Lib/PermisoEspecial.php` | Clase abstracta de la que heredan los plugins que declaran un permiso especial. Se explica en [Registrar un permiso especial desde un plugin](registrar-un-permiso-especial.md). |
| `Lib/PermisosEspeciales.php` | Esqueleto obsoleto de la API que se retiró en la 1.04. |
| `Init.php` | Registra la función Twig `okopermisosAvisarObsoletos` y el espacio de nombres `@OkoPermisosAviso`. `uninstall()` y `update()` están vacíos. |
| `View/*.twig` | Fragmentos que el panel pinta con `addHtmlView` (`OkoPermisosIndice`, `OkoPermisosVistaDelMenu`), la hoja de un permiso (`OkoPermisosHoja`) y el aviso del gestor de plugins (`OkoPermisosAvisoObsoletos`). |
| `Extension/View/MenuTemplate_HeadEnd.html.twig` | Gancho del menú del core que incluye el aviso de la API obsoleta. |
| `XMLView/` | `ListPermisoEfectivo`, `ListImpactoDeQuitar` y `SettingsOkoPermisosPrefijos` (la pestaña de ajustes del plugin en el Panel de control). |
| `Test/main/` | El escenario de pruebas del plugin. |

## 2. Qué toca del core

El plugin lee las tablas `roles`, `roles_access`, `roles_users`, `users` y `pages`, y consulta `logs` para frenar el aviso de la API obsoleta. De la API del core usa `PanelController`, `JoinModel`, `Where`, `DbQuery`, `Tools::settings`, `MenuManager` (solo como referencia de criterio, no se llama) y `User::can()`. El detalle está en [De dónde salen los datos de OkoPermisos](de-donde-salen-los-datos-de-okopermisos.md).

## 3. Un solo panel

Hasta la 1.02 eran páginas sueltas; la 1.03 las unió en `AdminPermisos`. La vista del menú y los permisos especiales entran como `addHtmlView`, que solo existe en `PanelController`. El orden de las entradas laterales es el de las llamadas de `createViews()`: una entrada nueva se añade ahí, en su lugar.

Quién abre el panel lo decide el sistema de permisos del core, por rol, como con cualquier otra página. Ponerle un candado de administrador está descartado a propósito, y la consecuencia está en [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md).

## 4. El aviso de la API obsoleta

El plugin conserva la API de permisos especiales de la 1.02 como un esqueleto que niega y avisa. El aviso sale en el gestor de plugins gracias a un gancho del menú (`MenuTemplate_HeadEnd`) que incluye la plantilla con `ignore missing`. Se hace así porque, en la petición que activa el plugin, el `Init` todavía no ha corrido: llamar a la función Twig directamente impediría compilar la plantilla. El `Init` registra la función y el espacio de nombres `@OkoPermisosAviso`; mientras no corra, el gancho queda vacío.

## 5. Al cambiarlo

- Una entrada nueva del panel va en `createViews()` en su lugar: el orden lateral es el orden de las llamadas.
- Los nombres de plantilla son globales (`Plugins::deploy()` las junta en `Dinamic/View/`), así que llevan el prefijo `OkoPermisos`.
- Una clase abstracta no puede ir en `Controller/`: el despliegue instancia cada clase de esa carpeta. Por eso `PermisoEspecial` está en `Lib/`.
- Si algún día se retira la API obsoleta, hay que quitar también el `Init` que registra la función Twig, la vista `OkoPermisosAvisoObsoletos` y el gancho `MenuTemplate_HeadEnd`.

## Ver también

- [De dónde salen los datos de OkoPermisos](de-donde-salen-los-datos-de-okopermisos.md)
- [El SQL de OkoPermisos en MySQL/MariaDB y PostgreSQL](el-sql-de-okopermisos-en-mysql-y-postgresql.md)
- [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md)
- [Trampas del core que OkoPermisos ya pagó](trampas-del-core-que-okopermisos-ya-pago.md)
- [Registrar un permiso especial desde un plugin](registrar-un-permiso-especial.md)
