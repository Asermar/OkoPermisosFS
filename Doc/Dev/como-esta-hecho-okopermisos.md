OkoPermisos cruza usuarios, roles y páginas del core para explicar los permisos, y no crea tablas ni escribe permisos. Desde la 2.0 hay una única excepción, acotada: los **grupos de un usuario** no administrador, que escribe un controlador aparte (`OkoPermisosEscribirGrupos`), nunca el panel. Esta página es el mapa para quien quiera entender el código o colaborar con él; los detalles de cada tema están en las páginas hijas.

Datos de partida (`facturascripts.ini`): versión 2.0, `min_version = 2026.7`, `min_php = 8.1` y sin dependencias (`require` vacío). El mínimo del core es 2026.7 porque es el primero que firma el token de los formularios; se explica en [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md).

## 1. Las piezas

| Pieza | Qué hace |
|---|---|
| `Controller/AdminPermisos.php` | El panel: un `PanelController` en el menú **Administrador** con ocho entradas laterales, en este orden: permisos efectivos, impacto de quitar, administradores, permisos especiales, vista del menú, comparar usuarios, usuarios y roles. No escribe: sus acciones `delete`, `edit` e `insert` están cerradas. |
| `Controller/OkoPermisosEscribirGrupos.php` | Lo único del plugin que escribe: clona, completa o añade grupos de un usuario, o crea uno a partir de otro, con la API de `User` del core y en transacción. Fuera del menú (`showonmenu = false`). Sus guardas van todas aquí, antes de escribir. |
| `Lib/GruposDeUsuario.php` | La diferencia de grupos entre dos usuarios y las guardas de quién y sobre quién, que consultan la pestaña (para no pintar botones que se negarían) y el escritor. |
| `Model/Join/PermisoEfectivo.php` | Vista usuario × página, con los roles que conceden el acceso y los permisos agregados. |
| `Model/Join/ImpactoDeQuitar.php` | Vista rol × página: cuántos usuarios perderían el acceso de verdad. |
| `Lib/MenuDelUsuario.php` | Arma el menú de un usuario (reconstruyendo el criterio del menú del core) y el nodo de permisos especiales. |
| `Lib/NombreDePagina.php` | Genera el SQL del nombre de página girado («EmailConfig (ConfigEmail)») con la lista de prefijos de la instalación. |
| `Lib/Motor.php` | Lo único del SQL que difiere entre MySQL/MariaDB y PostgreSQL. |
| `Lib/PermisoEspecial.php` | Clase abstracta de la que heredan los plugins que declaran un permiso especial. Se explica en [Registrar un permiso especial desde un plugin](registrar-un-permiso-especial.md). |
| `Init.php` | Vacío: `init()`, `uninstall()` y `update()` no hacen nada desde que la 2.0 retiró la API obsoleta `Lib/PermisosEspeciales`. |
| `View/*.twig` | Fragmentos que el panel pinta con `addHtmlView` (`OkoPermisosIndice`, `OkoPermisosVistaDelMenu`, `OkoPermisosComparar`), la hoja de un permiso (`OkoPermisosHoja`) y la página que enseña por qué falló una escritura de grupos (`OkoPermisosEscribirGrupos`). |
| `XMLView/` | `ListPermisoEfectivo`, `ListImpactoDeQuitar` y `SettingsOkoPermisosPrefijos` (la pestaña de ajustes del plugin en el Panel de control). |
| `Test/main/` | El escenario de pruebas del plugin. |

## 2. Qué toca del core

El plugin lee las tablas `roles`, `roles_access`, `roles_users`, `users` y `pages`, y solo escribe en `roles_users` y, al crear un usuario a partir de otro, en `users`, siempre con `User::addRole()`, `removeRole()` y `save()` del core. De la API del core usa además `PanelController`, `Base\Controller`, `JoinModel`, `Where`, `DbQuery`, `Tools::settings`, `AppKey::isDerived()`, `MenuManager` (solo como referencia de criterio, no se llama) y `User::can()`. El detalle está en [De dónde salen los datos de OkoPermisos](de-donde-salen-los-datos-de-okopermisos.md).

## 3. Un solo panel

Hasta la 1.02 eran páginas sueltas; la 1.03 las unió en `AdminPermisos`. La vista del menú y los permisos especiales entran como `addHtmlView`, que solo existe en `PanelController`. El orden de las entradas laterales es el de las llamadas de `createViews()`: una entrada nueva se añade ahí, en su lugar.

Quién abre el panel lo decide el sistema de permisos del core, por rol, como con cualquier otra página. Ponerle un candado de administrador está descartado a propósito, y la consecuencia está en [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md).

## 4. La escritura de grupos

La pestaña **Comparar usuarios** lee por GET (`origen`, `destino`) y no escribe. Cada botón envía su propio formulario, con su `formToken()`, a `OkoPermisosEscribirGrupos`, que aplica sus guardas antes de cualquier escritura (numeradas como en la decisión 8):

0. La instalación tiene `FS_APP_KEY` en `config.php` (`AppKey::isDerived()` falso). Sin ella no se escribe nada y el token ni se valida.
1. El token del formulario es válido y no se ha usado.
2. Quien pide es administrador.
3. Ni el origen ni el destino son administradores.
4. El destino no es uno mismo.
5. Origen y destino existen y son distintos.

Hereda de `Core\Base\Controller` y no de `Template\Controller`, porque éste valida el token sin el nick en la semilla y el de la pestaña lo lleva. Cada operación va en una transacción, y un `commit()` que devuelve `false` cuenta como fallo. Si sale bien, vuelve al instante a la pestaña con `?resultado=` de una lista cerrada (`AdminPermisos::RESULTADOS`); si falla, pinta los mensajes y vuelve a los 5 segundos, porque el core no conserva los mensajes tras una redirección. El porqué de cada guarda está en [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md).

## 5. Al cambiarlo

- Una entrada nueva del panel va en `createViews()` en su lugar: el orden lateral es el orden de las llamadas.
- Los nombres de plantilla son globales (`Plugins::deploy()` las junta en `Dinamic/View/`), así que llevan el prefijo `OkoPermisos`.
- Una clase abstracta no puede ir en `Controller/`: el despliegue instancia cada clase de esa carpeta. Por eso `PermisoEspecial` está en `Lib/`.
- Toda escritura nueva va en `OkoPermisosEscribirGrupos`, detrás de sus guardas, nunca en `AdminPermisos`. Y la pestaña consulta las guardas solo para no pintar botones: la que protege es la del escritor.

## Ver también

- [De dónde salen los datos de OkoPermisos](de-donde-salen-los-datos-de-okopermisos.md)
- [El SQL de OkoPermisos en MySQL/MariaDB y PostgreSQL](el-sql-de-okopermisos-en-mysql-y-postgresql.md)
- [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md)
- [Trampas del core que OkoPermisos ya pagó](trampas-del-core-que-okopermisos-ya-pago.md)
- [Registrar un permiso especial desde un plugin](registrar-un-permiso-especial.md)
