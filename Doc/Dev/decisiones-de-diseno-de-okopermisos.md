Estas son las siete decisiones de diseño de OkoPermisos que no se deducen leyendo una sola clase. Cada una dice qué problema resuelve, qué se decidió y qué consecuencias tiene para quien toque el código.

## 1. El panel explica los permisos y no los escribe

La poda de permisos se hace con el panel de roles del core, y una pantalla que escriba permisos puede dejar a su dueño fuera de su propia instalación. Por eso `AdminPermisos` no escribe.

No basta con ocultar botones: `PanelController` decide la escritura por la pestaña que nombra la petición (`activetab`), no por la interfaz. `deleteAction` mira el ajuste `btnDelete` de esa pestaña, que por omisión vale `true` en una `HtmlView` (así se podían borrar usuarios desde la vista del menú y páginas desde los permisos especiales), y `editAction` e `insertAction` no miran ningún ajuste. Desde la 1.05 las tres acciones están cerradas en el controlador: devuelven `noEscribe()`, que avisa con el mensaje «Esta página explica los permisos y no cambia nada: los usuarios, los roles y sus accesos se editan en sus propias fichas.»

El acceso al panel se concede por rol, como el de cualquier página, y **no** se restringe a administradores: está descartado a propósito. Consecuencias:

- Una pestaña nueva con formulario no puede escribir sin cambiar esas tres acciones y justificarlo.
- Quien reciba acceso al panel sin ser administrador ve todos los usuarios y roles, con sus emails. Lo decide quien concede el acceso.

## 2. Un permiso especial es una página

Hasta la 1.04 un permiso especial se registraba desde el `Init` de cada plugin, con un rol por permiso guardado en un ajuste: un mecanismo propio, con su pantalla y sus comprobaciones. Desde la 1.04 cada permiso es un controlador que hereda de `Lib/PermisoEspecial`; el core ya sabe concederlo (ficha del rol), comprobarlo (`User::can`) y ocultarlo (`showonmenu`). **Tenerlo es tener `update` en la página.**

- **Controlador y no fila suelta en `pages`**: el despliegue borra las páginas sin controlador.
- **En `Lib/` y no en `Controller/`**: el despliegue instancia cada clase de `Controller/` y una abstracta fallaría.
- **Menú propio `permisos-especiales`**, con `showonmenu = false`, para distinguir estas páginas de las demás. Un nombre más descriptivo no cabía en `pages.menu`, que mide 20 caracteres.
- **La familia va a `pages.submenu`** (desde la 1.06), que es lo único que agrupa en la ficha del rol. Una familia de más de 20 caracteres se niega y se avisa, no se recorta: con la base en modo estricto el `INSERT` falla, y una clave recortada ya no traduce.
- **El dueño hereda de la clase del plugin**, no de la de `Dinamic`, porque el `Init` de un plugin que dependa de este corre antes del despliegue.

Se descartó el registro en memoria (retirado en la 1.04) y una página suelta `AdminPermisosEspeciales`, sin conceder, para que solo la viera el administrador: contradecía que el acceso se concede por rol. La migración de las concesiones del diseño anterior es cosa del plugin dueño, que sabe qué página corresponde a cada código viejo.

## 3. La hoja de un permiso se abre con acceso al panel

La página del permiso es la que da el permiso, así que su acceso propio no puede decidir quién ve la hoja: un titular sin más accesos la abría por URL. `PermisoEspecial` pone `$requiresAuth = false` (el `run()` del core autentica igual, pero no exige acceso a la página) y `exigirAccesoAlPanel()` lanza `KernelException('AccessDenied', 'access-denied')` si el usuario no tiene `can('AdminPermisos')`. El administrador pasa.

La 1.08 corrigió los textos, que afirmaban que un acceso sin «Permitir modificar» deja ver la hoja: es falso, da error 403. El campo `solo_hoja` de `MenuDelUsuario::especiales()` pasó a llamarse `acceso_sin_efecto`; el cálculo no cambió. Consecuencias:

- Quien llega a la hoja lo ve todo, titulares incluidos.
- Un acceso a la página sin `update` es una fila de rol que no da nada: justo lo que interesa para una poda.
- La puerta es un método aparte para poder probarla sin pintar la página.
- `run()` pinta siempre `OkoPermisosHoja.html.twig`: un plugin dueño solo puede añadir filas con `detalles()`.

## 4. `PermisoEfectivo` agrega dentro del `FROM`

Lo natural era agrupar en la consulta principal con `getGroupFields()`. Se hizo así al principio y hubo que rehacerlo: `JoinModel` construye `WHERE … GROUP BY` y no genera `HAVING`, así que un campo agregado no se puede filtrar, y `Where` no admite SQL crudo.

Los permisos se agregan en una subconsulta derivada (`getSQLFrom()`) y salen como columnas normales, filtrables con `Where::eq`. El valor efectivo de los permisos de escritura, borrado, exportación e importación es el más permisivo (`MAX`), como en el core. `onlyownerdata` también se agrega con `MAX` desde la 1.09: el core combina esa restricción con un OR entre los roles, y basta uno que la tenga para que el usuario quede restringido. `ImpactoDeQuitar` sí agrupa en la principal, porque no filtra por el agregado. Quien reutilice `PermisoEfectivo` debe filtrar por `tiene_acceso` o `cuantos_roles`; ver [De dónde salen los datos de OkoPermisos](de-donde-salen-los-datos-de-okopermisos.md).

## 5. Compatibilidad con PostgreSQL y `Lib/Motor`

La forja rechazó la 1.06 por fallar en PostgreSQL. No valían las comillas dobles en textos, `BINARY` y `REGEXP`, `GROUP_CONCAT`, los booleanos comparados con enteros y agregados con `MAX`/`MIN`, `ORDER BY LOWER(alias)` ni la lectura cruda de `users.admin`.

El SQL común se escribe para los dos motores, y lo que no tiene forma común vive en `Lib/Motor` con una rama por motor. El filtro de grupo pasó de `Where::like` a una posición exacta, lo que abrió una inyección de gravedad baja por `|` en el código de rol, cerrada con una lista blanca y una excepción en `Motor::posicion()`. La comparación pasó de `BINARY` a `CAST(… AS BINARY)`. Detalle en [El SQL de OkoPermisos en MySQL/MariaDB y PostgreSQL](el-sql-de-okopermisos-en-mysql-y-postgresql.md).

## 6. La API retirada vuelve como esqueleto obsoleto

La 1.04 borró `Lib/PermisosEspeciales`. El registro se hacía desde el `Init` de otros plugins, y el core no recoge los errores de un `Init`: un plugin que aún la llamara tumbaba la instalación entera con `Class not found`. El core tampoco comprueba versiones mínimas de dependencias, así que nada lo avisaba.

La 1.06 la devolvió con las mismas firmas, marcadas `@deprecated`, pero sin hacer lo que hacía: no registra, `registrados()` está vacío, y `puede()`, `exigir()` y `motivo()` niegan a todos salvo al administrador. Avisa del plugin que la usa en el gestor de plugins y una vez al día en el canal de registro `okopermisos-obsoleto`. El día se recuerda en `MyFiles/okopermisos-obsoleto.json` y no en la caché, cuyas entradas caducan a la hora; si el fichero no se puede escribir, se frena con la caché y, si esta no recuerda, con una consulta a `logs`. Se retira en la 1.10; al hacerlo hay que quitar también el `Init` que registra la función Twig, la vista `OkoPermisosAvisoObsoletos` y el gancho `MenuTemplate_HeadEnd`.

## 7. `existe()` lee `pages` con el `Page` del core

El core ejecuta los `Init` por orden de activación, y `index.php` los ejecuta antes que `Kernel::run()`. Un plugin dependiente que llame a `existe()` desde su `Init` puede correr antes que el del plugin dueño (si este se reactivó) y antes del primer despliegue, cuando `Dinamic` no existe.

Por eso `existe()` y `motivo()` comparten `instalada()`, que lee `pages` con el modelo `Page` del core (solo `name`, `title` y `menu`, que no dependen de extensiones) y no con el de `Dinamic`. No hay registro en memoria: `pages` lo escribe el despliegue y no tiene orden. Consecuencias:

- `existe()` vale en un `Init` antes del primer despliegue; `motivo()`, `puede()` y `exigir()` contestan sin usuario, negando.
- Con un `$user` explícito sin `Dinamic` no funcionan: `User::can()` del core usa clases de `Dinamic`. Falla cerrado, pero no contesta. En un `Init` hay que usar `existe()`.
- Sin `Dinamic` tampoco hay traducciones, y los avisos salen con la clave.
- `instalados()` sigue con el `Page` de `Dinamic`: solo la llama la pestaña del panel.

## Ver también

- [Cómo está hecho OkoPermisos](como-esta-hecho-okopermisos.md)
- [Trampas del core que OkoPermisos ya pagó](trampas-del-core-que-okopermisos-ya-pago.md)
- [Registrar un permiso especial desde un plugin](registrar-un-permiso-especial.md)
