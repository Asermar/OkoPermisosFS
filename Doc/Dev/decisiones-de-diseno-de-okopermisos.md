Estas son las ocho decisiones de diseño de OkoPermisos que no se deducen leyendo una sola clase. Cada una dice qué problema resuelve, qué se decidió y qué consecuencias tiene para quien toque el código.

## 1. El panel explica los permisos y no los escribe

La poda de permisos se hace con el panel de roles del core, y una pantalla que escriba permisos puede dejar a su dueño fuera de su propia instalación. Por eso `AdminPermisos` no escribe. Desde la 2.0 hay una única excepción, los grupos de un usuario, y la escribe otro controlador: ver la decisión 8.

No basta con ocultar botones: `PanelController` decide la escritura por la pestaña que nombra la petición (`activetab`), no por la interfaz. `deleteAction` mira el ajuste `btnDelete` de esa pestaña, que por omisión vale `true` en una `HtmlView` (así se podían borrar usuarios desde la vista del menú y páginas desde los permisos especiales), y `editAction` e `insertAction` no miran ningún ajuste. Desde la 1.05 las tres acciones están cerradas en el controlador: devuelven `noEscribe()`, que avisa con el mensaje «Esta página explica los permisos y no cambia nada: los usuarios, los roles y sus accesos se editan en sus propias fichas.»

El acceso al panel se concede por rol, como el de cualquier página, y **no** se restringe a administradores: está descartado a propósito. Consecuencias:

- Una pestaña nueva del panel no escribe. Si hace falta escribir algo, va en `OkoPermisosEscribirGrupos`, detrás de sus guardas (decisión 8), y no abriendo esas tres acciones.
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

## 6. La API retirada volvió como esqueleto obsoleto, y se retiró en la 2.0

La 1.04 borró `Lib/PermisosEspeciales`. El registro se hacía desde el `Init` de otros plugins, y el core no recoge los errores de un `Init`: un plugin que aún la llamara tumbaba la instalación entera con `Class not found`. El core tampoco comprueba versiones mínimas de dependencias, así que nada lo avisaba.

La 1.06 la devolvió con las mismas firmas, marcadas `@deprecated`, pero sin hacer lo que hacía: no registraba, `registrados()` estaba vacío, y `puede()`, `exigir()` y `motivo()` negaban a todos salvo al administrador. Avisaba del plugin que la usaba en el gestor de plugins y una vez al día en el canal de registro `okopermisos-obsoleto`, y recordaba el día en `MyFiles/okopermisos-obsoleto.json`. Ese fichero puede seguir en las instalaciones que lo tuvieron: la 2.0 ya no lo lee ni lo escribe, y se puede borrar. Su retirada estaba anunciada para la 1.10 y se hizo en la **2.0**: se quitaron `Lib/PermisosEspeciales`, la función Twig y el espacio de nombres que registraba el `Init`, la vista `OkoPermisosAvisoObsoletos` y el gancho `MenuTemplate_HeadEnd`, y el `Init` quedó vacío. Un plugin que todavía la llame desde su `Init` vuelve a tumbar la instalación con `Class not found`, que es el riesgo que el esqueleto aplazó: hay que actualizarlo antes de instalar la 2.0. La sustituye `Lib/PermisoEspecial` (decisión 2).

## 7. `existe()` lee `pages` con el `Page` del core

El core ejecuta los `Init` por orden de activación, y `index.php` los ejecuta antes que `Kernel::run()`. Un plugin dependiente que llame a `existe()` desde su `Init` puede correr antes que el del plugin dueño (si este se reactivó) y antes del primer despliegue, cuando `Dinamic` no existe.

Por eso `existe()` y `motivo()` comparten `instalada()`, que lee `pages` con el modelo `Page` del core (solo `name`, `title` y `menu`, que no dependen de extensiones) y no con el de `Dinamic`. No hay registro en memoria: `pages` lo escribe el despliegue y no tiene orden. Consecuencias:

- `existe()` vale en un `Init` antes del primer despliegue; `motivo()`, `puede()` y `exigir()` contestan sin usuario, negando.
- Con un `$user` explícito sin `Dinamic` no funcionan: `User::can()` del core usa clases de `Dinamic`. Falla cerrado, pero no contesta. En un `Init` hay que usar `existe()`.
- Sin `Dinamic` tampoco hay traducciones, y los avisos salen con la clave.
- `instalados()` sigue con el `Page` de `Dinamic`: solo la llama la pestaña del panel.

## 8. La única escritura: los grupos de un usuario, con la clave de la instalación como primera guarda

Dar de alta un usuario con los mismos permisos que otro obligaba a comparar los grupos a ojo y copiarlos uno a uno en la ficha del core. La 2.0 abre una excepción a la decisión 1, acotada para conservar su motivo (que nadie se quede fuera de su propia instalación):

- Se escriben **solo los grupos de usuarios no administradores** (`roles_users`) y, al crear un usuario a partir de otro, ese usuario. Nunca accesos de grupos (`roles_access`).
- La pestaña **Comparar usuarios** de `AdminPermisos` sigue siendo de lectura: compara por GET y sus botones envían a `OkoPermisosEscribirGrupos`, el único fichero que escribe, fuera del menú.
- Se escribe solo con la API del core (`User::addRole()`, `removeRole()` y `save()`), en una transacción: un `commit()` que devuelve `false` cuenta como fallo, porque en MySQL deja la conexión dentro de la transacción.

Las guardas van todas en el escritor y antes de cualquier escritura:

0. **La clave de la instalación.** Si el `config.php` no tiene una `FS_APP_KEY` de al menos 32 caracteres (`AppKey::isDerived()`), no se escribe nada, ni siquiera se valida el token, y se avisa. La pestaña sigue enseñando la comparación, sin botones.
1. El token del formulario.
2. Solo un administrador ejecuta.
3. Ni el origen ni el destino son administradores: el flag no viene de grupos, y un administrador no se clona.
4. Nunca sobre el propio usuario. Con la 2 y la 3 ya no se puede alcanzar, pero se comprueba antes que la 3 para que el motivo que se da sea este.
5. Origen y destino existen y son distintos.

**El mínimo del core es 2026.7.** Hasta la 2026.65 el token de los formularios (`multireqtoken`) era el `sha1` de una semilla adivinable (GHSA-jrgg-j699-qm3h); desde la 2026.7 se firma con `AppKey::sign`. Mientras el plugin solo explicaba, un token débil no daba para nada; ahora que escribe, una web ajena podría crear una cuenta con la contraseña que quisiera. El `SameSite=Lax` de la 2026.3 no basta: la cookie solo se emite así al iniciar sesión, y una sesión abierta antes conserva su cookie sin ese atributo hasta un año. Con un core anterior hay que quedarse en la 1.09, que no escribe.

**Y la firma solo protege con `FS_APP_KEY`**: sin ella, `AppKey::get()` deriva la clave de `FS_FOLDER` y de las credenciales de la base, tan adivinable como la semilla vieja. De ahí la guarda 0. La página de actualizaciones del core propone la línea en la 2026.7, y desde la 2026.72 la escribe sola si la constante no está definida y `AppKey::saveToConfig()` puede reemplazar el fichero (que el `config.php` y su carpeta se puedan escribir, que no sea un enlace y que el `rename` funcione, lo que falla con un `config.php` montado en un contenedor); si no puede, solo la propone; si la línea existe con un valor corto o vacío, hay que sustituirla a mano. Una vez puesta, no se cambia: el core firma con ella los enlaces permanentes a ficheros (`MyFilesToken`) y cifra secretos (`AppKey::encrypt`).

Lo que se asume aun con la clave, porque es del core: un token filtrado sirve hasta 5 horas y cualquier número de veces (la firma cubre solo la semilla y la hora), y `isDerived()` mide la longitud de la clave, no su entropía.

Consecuencias:

- En el escritor, la pregunta por la clave pasa por un método protegido, `claveDerivada()`, que existe solo para los tests: el core lee la clave de una constante, y un `define()` no se deshace.
- `OkoPermisosEscribirGrupos` hereda de `Core\Base\Controller`, no de `Template\Controller`, que valida el token sin el nick en la semilla.
- Como el core no conserva los mensajes tras una redirección, si sale bien vuelve al instante con `?resultado=` de una lista cerrada; si falla, pinta los mensajes y vuelve sola a los 5 segundos.
- El usuario nuevo copia del origen nivel, empresa, almacén, serie, agente, página de inicio, idioma y exactamente sus grupos (quitando el grupo por defecto de Ajustes si el origen no lo tiene); nunca contraseña, email ni `admin`. Un nick que ya existe se rechaza, porque `save()` lo actualizaría.

## Ver también

- [Cómo está hecho OkoPermisos](como-esta-hecho-okopermisos.md)
- [Trampas del core que OkoPermisos ya pagó](trampas-del-core-que-okopermisos-ya-pago.md)
- [Registrar un permiso especial desde un plugin](registrar-un-permiso-especial.md)
