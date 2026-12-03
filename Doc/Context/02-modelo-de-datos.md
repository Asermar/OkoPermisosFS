# Modelo de datos

El plugin **no tiene tablas ni migraciones** (`Init.php` lo declara). Todo lo que muestra sale de tablas del core.

## Cómo es hoy

| Tabla del core | Uso |
|---|---|
| `users` | nick y flag `admin` (salta todo permiso). |
| `roles`, `roles_users` | qué roles tiene cada usuario. |
| `roles_access` | el acceso (`pagename`) de un rol y sus flags: `allowupdate`, `allowdelete`, `allowexport`, `allowimport`, `onlyownerdata`. No tiene clave ajena a `pages`. |
| `pages` | nombre, título (clave de traducción), `menu`, `submenu`, `showonmenu`, `ordernum`, `icon`. |

Los permisos vienen **solo de roles**; la única «asignación directa» es `users.admin`.

### Vistas (`JoinModel`)

- **`PermisoEfectivo`** (`e.*`): una fila por usuario × página, con o sin acceso (`tiene_acceso`). Campos con significado
  no evidente:
  - `roles` lleva «(admin)» delante si lo es; `roles_por_rol` es solo lo que dan los roles; `roles_cercado` es la lista
    entre comas (`,ventas,`) para filtrar por un rol sin casar `ventasconsulta`.
  - `puede_*` van con el valor **más permisivo** de todos los roles (`MAX`). El core combina `onlyownerdata` con OR (`ControllerPermissions.php:147`): basta un rol con la restricción para restringir; desde la 1.09 `solo_lo_suyo` también va con `MAX`.
  - `en_el_menu` es del usuario: la página sale en menú **y** tiene acceso. El filtro «solo menú / solo fichas» mira la
    página (`p.showonmenu`), que es otra pregunta.
  - `entidad`, `prefijo` y `pagina_orden` existen para ordenar (ver [04](04-sql-en-dos-motores.md)).
  - Una fila de `roles_access` huérfana (página borrada) sale, pero solo a quien la tiene concedida.
- **`ImpactoDeQuitar`** (`ra.*`): por rol × página, `usuarios_del_rol`, `lo_perderian` (los que no lo tienen por otro
  rol) y `quienes`. Excluye a los administradores (`u.admin = FALSE`).

### Ajuste

El único: `prefijos` en el grupo `okopermisosprefijos` (pestaña `XMLView/SettingsOkoPermisosPrefijos.xml`). Vacío equivale
a `NombreDePagina::POR_DEFECTO` (List, Edit, Config, Report, Admin, Send, New, Export, Import), que no se siembra en la
base. El grupo `okopermisos` es de la API retirada y lo leen otros plugins: esta pestaña no puede tocarlo.

## Al cambiarlo

- Quien reutilice `PermisoEfectivo` **debe filtrar** `e.tiene_acceso = 1` o `e.cuantos_roles > 0`: sin eso cuenta también
  las páginas que el usuario no tiene (`MenuDelUsuario::accesosDe()` filtra `e.nick` y `e.cuantos_roles > 0`, para evaluar al admin solo por sus roles; `PermisoEspecial::titularesDe()` filtra `e.pagename` y `e.puede_escribir = 1`, que en una fila sin acceso es 0).
- Los `Where` sobre estas vistas van cualificados (`e.nick`, `ra.codrole`).
