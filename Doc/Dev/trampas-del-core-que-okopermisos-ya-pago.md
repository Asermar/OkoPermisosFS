Al construir OkoPermisos aparecieron comportamientos del core que no son evidentes y que costaron un fallo medido cada uno. Esta lista sirve a quien programe un panel, una vista `JoinModel` o un plugin que dependa de este: lo que se rompe con facilidad y cómo se evita.

## 1. Vistas y paneles

- **`JoinModel` no genera `HAVING`.** Un campo agregado no se puede filtrar. La solución del plugin es agregar dentro de una subconsulta derivada del `FROM` (ver [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md)).
- **`PanelController` decide la escritura por `activetab`, no por la interfaz.** Quitar un botón no impide que una petición borre, edite o cree. Hay que cerrar las acciones en el controlador.
- **Un panel hecho solo de listas enseña una única entrada** si no se pone `$this->hasData = true` en `loadData()`: el panel desactiva las demás vistas mientras la principal no tenga datos.
- **`execPreviousAction` corre antes de poblar los filtros.** El botón **Vista del menú** de la lista de permisos efectivos lee el usuario de la petición (`filternick`), no del filtro, porque el valor del filtro no es accesible desde ahí.
- **`addButton()` no hace nada si el XMLView no declara `<row type="actions"/>`**, y falla en silencio.
- **Las filas de `PermisoEfectivo` e `ImpactoDeQuitar` no se pueden pulsar.** `JoinModel::url()` devuelve una cadena vacía cuando no hay modelo maestro, y con un destino vacío el clic llevaba al usuario a su página de inicio. Por eso esas dos vistas llevan `clickable` a `false`.
- **Los `Where` sobre una vista van cualificados** (`e.nick`, `ra.codrole`): el `WHERE` se aplica sobre las tablas, no sobre los alias del `SELECT`.

## 2. Plantillas y puntos de extensión

- **`getIncludeViews` y los huecos.** El nombre de un hueco no puede llevar `_`, porque el core parte el nombre del fichero por ese carácter (un tercer trozo numérico es el orden). Además, `getIncludeViews` recorre `Extension/View` de todos los plugins activos en cada llamada, así que las plantillas lo llaman una vez por vista y pasan la lista resuelta a las macros, en lugar de llamarlo en cada fila.
- **Los nombres de plantilla son globales**: `Plugins::deploy()` las junta en `Dinamic/View/`. Las del plugin llevan el prefijo `OkoPermisos`.

## 3. El menú

- **El menú real no se ordena por `ordernum`.** `MenuManager::sortMenu()` reordena por el título ya traducido (`strcasecmp`), en los tres niveles, así que `ordernum` solo desempata. `Lib/MenuDelUsuario.php` copia ese criterio.
- **`MenuManager` lee `Session::user()` en su constructor**, así que no sirve para armar el menú de otro usuario. Por eso el plugin reconstruye el criterio en vez de llamarlo.
- **Longitudes de `pages`**: `pages.menu` y `pages.submenu` son `varchar(20)`; con la base en modo SQL estricto, un valor más largo hace fallar el `INSERT` sin que el modelo diga por qué.

## 4. `Init`, despliegue y dependencias

- **Un `Init` corre antes que el controlador y puede correr antes del despliegue.** Por eso `existe()` lee `pages` con el `Page` del core.
- **`Plugins::init()` no recoge los errores de un `Init`**: una clase que no existe tumba la instalación entera. Por eso la API retirada volvió como esqueleto en la 1.06 y vivió avisando hasta la 2.0, que la quitó: un plugin que todavía la llame desde su `Init` tumba la instalación.
- **El despliegue instancia cada clase de `Controller/`** y detecta las abstractas por la palabra clave `abstract`; el despliegue hace `new` de cada una, así que una clase abstracta en `Controller/` no es viable. Por eso la base abstracta está en `Lib/`.
- **El despliegue borra las páginas sin controlador**, y `roles_access` no tiene clave ajena a `pages`: una concesión sobrevive a su página, pero el core la elimina al guardar las **Reglas** de cualquier rol (`EditRole::removeOrphanAccess()`), y borra una fila por cada página huérfana; el rol solo se borra si, tras esa limpieza, se queda sin ninguna regla.

## 5. Pruebas

- Los nicks de prueba llevan un dígito: la contraseña de prueba se compone con el nick y `User::setPassword()` rechaza las que no tienen números.
- Las páginas que siembran los tests se llaman `…OkoPermisosPrueba…`, nunca `ListOko…`, que son nombres reales.

## Ver también

- [Cómo está hecho OkoPermisos](como-esta-hecho-okopermisos.md)
- [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md)
