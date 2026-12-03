OkoPermisos no tiene tablas ni migraciones: todo lo que muestra sale de tablas del core, a través de dos vistas `JoinModel` y del menú de cada usuario. Esta página explica qué se lee, cómo se agrega y qué hay que saber antes de reutilizar esas vistas.

## 1. Las tablas del core

| Tabla | Uso |
|---|---|
| `users` | El nick y el indicador `admin`, que salta todo permiso. |
| `roles`, `roles_users` | Qué roles tiene cada usuario. |
| `roles_access` | El acceso (`pagename`) de un rol y sus indicadores: `allowupdate`, `allowdelete`, `allowexport`, `allowimport` y `onlyownerdata`. No tiene clave ajena a `pages`. |
| `pages` | Nombre, título (clave de traducción), `menu`, `submenu`, `showonmenu`, `ordernum` e `icon`. |

Los permisos vienen **solo de roles**: no hay una tabla usuario × página, y la única asignación directa es `users.admin`. Por eso las vistas no distinguen dos orígenes, sino **cuántos y cuáles** roles conceden lo mismo.

## 2. `PermisoEfectivo`: una fila por usuario y página

`Model/Join/PermisoEfectivo.php` devuelve una fila por cada combinación de usuario y página, con o sin acceso (`tiene_acceso`). Campos cuyo significado no es evidente:

- **`roles`** lleva «(admin)» delante si el usuario es administrador; **`roles_por_rol`** es solo lo que dan los roles.
- **`roles_cercado`** es la lista de roles entre comas (`,ventas,`). Sirve para filtrar por un rol sin que `ventas` case también con `ventasconsulta`.
- **`puede_escribir`, `puede_borrar`, `puede_exportar` y `puede_importar`** valen lo que da el rol **más permisivo** de los que tiene el usuario (`MAX`). En el core, `onlyownerdata` se combina con un OR entre los roles (`ControllerPermissions.php:147`): basta un rol con la restricción para que el usuario quede restringido. Desde la 1.09 `solo_lo_suyo` se agrega con `MAX` igual que los demás permisos.
- **`en_el_menu`** es del usuario: la página sale en el menú del programa **y** el usuario tiene acceso. El filtro «Sólo las visibles en el menú / Sólo las NO visibles (fichas)» del panel mira otra cosa: la página (`p.showonmenu`).
- **`entidad`, `prefijo` y `pagina_orden`** existen solo para ordenar (ver [El SQL de OkoPermisos en MySQL/MariaDB y PostgreSQL](el-sql-de-okopermisos-en-mysql-y-postgresql.md)).
- Una fila de `roles_access` huérfana (de una página borrada) sale, pero solo para quien la tiene concedida.
- Para un administrador, `tiene_acceso` vale 1 en cualquier página que exista, igual que `User::can()`, pero los permisos y los roles de su fila siguen siendo los de sus roles.

Los permisos se agregan en una **subconsulta derivada** dentro del `FROM` (`getSQLFrom()`), no con `getGroupFields()`: `JoinModel` no genera `HAVING`, y así los permisos agregados son columnas normales que se filtran con un `Where::eq`. Filtrar antes de agrupar daría los usuarios con *algún* rol sin escritura aunque otro rol se la conceda.

## 3. `ImpactoDeQuitar`: una fila por rol y página

`Model/Join/ImpactoDeQuitar.php` calcula, por cada acceso de cada rol, `usuarios_del_rol`, `lo_perderian` (los que no lo tienen por otro rol) y `quienes` (sus nombres). Excluye a los administradores (`u.admin = FALSE`), porque para ellos el acceso es total pase lo que pase en los roles. Esta vista sí agrupa en la consulta principal (`getGroupFields()`), porque no filtra por el agregado.

## 4. El único ajuste

El plugin guarda un solo ajuste: `prefijos`, en el grupo `okopermisosprefijos`, que se edita en la pestaña de `XMLView/SettingsOkoPermisosPrefijos.xml`. Si está vacío se usa `NombreDePagina::POR_DEFECTO` (`List, Edit, Config, Report, Admin, Send, New, Export, Import`), que no se siembra en la base. Solo se admiten letras; un valor que no lo sea se ignora y se avisa. El grupo `okopermisos`, sin sufijo, es de la API retirada y lo leen otros plugins: esta pestaña no puede tocarlo.

## 5. Al reutilizar las vistas

- Quien use `PermisoEfectivo` **debe filtrar** por `e.tiene_acceso = 1` o por `e.cuantos_roles > 0`; sin eso cuenta también las páginas que el usuario no tiene. `MenuDelUsuario::accesosDe()` filtra por `e.nick` y `e.cuantos_roles > 0` (para evaluar al administrador solo por sus roles), y `PermisoEspecial::titularesDe()` filtra por `e.pagename` y `e.puede_escribir = 1`, que en una fila sin acceso vale 0.
- Los `Where` sobre estas vistas van **cualificados** (`e.nick`, `ra.codrole`): `codrole` existe en varias tablas del `FROM` y sin cualificar da un error de columna ambigua.

## Ver también

- [Cómo está hecho OkoPermisos](como-esta-hecho-okopermisos.md)
- [El SQL de OkoPermisos en MySQL/MariaDB y PostgreSQL](el-sql-de-okopermisos-en-mysql-y-postgresql.md)
