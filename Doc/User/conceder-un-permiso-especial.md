En el programa los permisos se dan **a los roles**, no a cada usuario: un usuario puede hacer lo que le permitan los roles que tiene, y los administradores lo pueden todo. Esta guía explica cómo dar permisos a un rol, cómo asignar el rol a un usuario y cómo conceder un **permiso especial**, que es una página más que no sale en el menú. OkoPermisos sirve después para comprobar el resultado.

## ⚙️ Antes de empezar

Necesitas poder editar los roles en **menú Administrador** → **Usuarios**. Para comprobar el resultado, acceso a **menú Administrador** → **Permisos**.

## 🔐 Dar permisos a un rol

Ve a **menú Administrador** → **Usuarios**, pulsa la pestaña **Grupos** (la de los roles) y abre el rol que quieras cambiar (o pulsa **Nuevo** para crear uno).

![Pestaña Grupos de la lista de usuarios, con el rol Jefatura de taller marcado](../Assets/conceder-un-permiso-especial/05-lista-de-roles.png)

Dentro de la ficha del rol:

1. Pulsa la pestaña **Reglas**. La tabla **Permisos por página** agrupa las páginas por menú.
2. Despliega el menú que quieras pulsando su nombre, por ejemplo **Menú Informes**. Si no sabes dónde está una página, escribe su nombre en **Buscar**: busca por el nombre del controlador y despliega los menús donde lo encuentra.
3. En la fila de la página, marca **Mostrar**: es lo que da acceso a la página.
4. Marca las casillas de lo que el rol puede hacer en ella: **Permitir modificar**, **Permitir importar**, **Permitir exportar** y **Permitir eliminar**. La casilla **Mostrar solamente registros del usuario** limita al rol a los registros que haya creado el usuario o que tenga asignados.
5. Pulsa **Guardar**, el botón del cuadro **Permisos por página**.

![Pestaña Reglas de un rol, con el menú Informes desplegado y las casillas Mostrar y Permitir modificar de una página marcadas](../Assets/conceder-un-permiso-especial/06-reglas-de-un-rol.png)

Algunas casillas ahorran trabajo:

- Marcar cualquier casilla de una página marca también **Mostrar**, y desmarcar **Mostrar** desmarca todas las demás de esa página.
- Cada fila de menú (**Menú Informes**...) tiene una casilla por columna que marca esa columna en todas sus páginas, y un contador (por ejemplo, 2/18) con las páginas marcadas. La fila **Todos** hace lo mismo con todo el programa.

Para **quitar** un acceso, desmarca **Mostrar** de esa página y pulsa **Guardar**: la página deja de estar en el rol. Antes de hacerlo, mira en **Administrador → Permisos**, entrada **Impacto de quitar**, quién lo perdería de verdad.

## 👥 Asignar el rol a un usuario

El rol no hace nada hasta que lo tiene algún usuario. Se asigna desde la ficha del rol:

1. Pulsa la pestaña **Usuarios**.
2. Pulsa **Añadir**.
3. Elige el usuario en el desplegable **Usuario**.
4. Pulsa **Guardar**.

![Pestaña Usuarios de un rol, con el botón Añadir, el desplegable Usuario y el botón Guardar marcados](../Assets/conceder-un-permiso-especial/07-usuarios-de-un-rol.png)

También puedes hacerlo desde la ficha del usuario (**menú Administrador** → **Usuarios**, abre el usuario y pulsa su pestaña **Grupos**, que solo ve un administrador): pulsa **Añadir** y elige el rol en el desplegable **Grupo**. Un usuario puede tener varios roles: puede escribir, borrar, exportar o importar si lo permite cualquiera de ellos, pero basta que un rol marque **Mostrar solamente registros del usuario** para que quede limitado a esos registros. Los administradores no necesitan rol: lo ven todo, y su ficha no tiene esa pestaña.

Para comprobar el resultado, abre **Administrador → Permisos**, entrada **Permisos efectivos**, y filtra por el usuario: ahí ves cada página que tiene, qué puede hacer y por qué rol le llega.

## 📋 Ver qué permisos especiales hay

1. Ve a **Administrador → Permisos** y pulsa **Permisos especiales**.
2. Los permisos salen agrupados por su familia, con los que no tienen familia al final. Cada fila dice el permiso, su página y el plugin del que viene.
3. Pulsa el nombre de un permiso para abrir su hoja.

![Entrada Permisos especiales del panel de permisos, con la familia Partes de trabajo y el permiso Reabrir un parte cerrado marcados](../Assets/conceder-un-permiso-especial/01-indice-de-permisos-especiales.png)

## ⭐ Conceder un permiso especial a un rol

El permiso se concede a un **rol**, y lo tienen todos los usuarios de ese rol.

1. Ve a **Administrador → Usuarios**, pestaña **Grupos**, abre el rol y pulsa la pestaña **Reglas**.
2. Despliega la fila **Menú Permisosespeciales**. Las filas de una familia llevan su nombre delante: « » Partes de trabajo » Reabrir un parte cerrado ».
3. En la fila del permiso, marca **Mostrar**.
4. Marca también **Permitir modificar**. Sin esta casilla el rol no tiene el permiso.
5. Pulsa **Guardar**.

![Pestaña Reglas de un rol, con el menú de permisos especiales desplegado y las casillas Mostrar y Permitir modificar del permiso marcadas](../Assets/conceder-un-permiso-especial/02-reglas-del-rol.png)

⚠️ La fila **Menú Permisosespeciales** tiene una casilla en cada columna. La de **Permitir modificar** concede **todos** los permisos especiales a la vez, igual que marcar un menú entero concede todas sus páginas. La de **Mostrar** solo da acceso a sus páginas, sin conceder ninguno.

Para **quitarlo**, desmarca **Permitir modificar** (o las dos casillas) y guarda.

## 🔍 Ver quién tiene un permiso

### En la hoja del permiso

La hoja se abre desde **Permisos especiales** y enseña qué permite, de qué plugin viene, su familia y su página, y además:

- cómo se concede (1), con los nombres de la pestaña **Reglas** salvo en el menú: la hoja dice «Permisos especiales» y **Reglas** lo escribe sin espacios, **Menú Permisosespeciales**;
- **Quién lo tiene, y por qué rol** (2): cada usuario con el rol que se lo da. Los administradores salen con la etiqueta **Administrador**.

![Hoja del permiso Reabrir un parte cerrado, con el recuadro de cómo se concede y la lista de quién lo tiene marcados](../Assets/conceder-un-permiso-especial/03-hoja-del-permiso.png)

La hoja la abre quien tiene acceso a **Administrador → Permisos**, no quien tiene el permiso: tener un permiso especial no deja ver su hoja.

### En Permisos efectivos

**Permisos efectivos** muestra una fila por usuario y página, también para los permisos especiales.

1. En **Administrador → Permisos**, entrada **Permisos efectivos**, escribe la página del permiso en el buscador (por ejemplo `PermisoReabrirParte`).
2. Mira la columna **Puede escribir**: los usuarios con **Si** tienen el permiso. La columna sale de sus roles, así que un administrador puede salir con **No** aunque lo tenga siempre: se reconoce por **(admin)** en la columna **Se lo conceden**.

![Permisos efectivos filtrados por la página de un permiso especial, con el buscador y la columna Puede escribir marcados](../Assets/conceder-un-permiso-especial/04-permisos-efectivos.png)

La columna **Se lo conceden** dice por qué roles le llega a cada uno. Si quitas el permiso de un rol, **Impacto de quitar** te dice quién lo perdería de verdad y quién lo conserva por otro rol.

## ⚠️ Si a un usuario se le niega una operación

Cuando falta el permiso, el programa muestra un aviso como «Falta el permiso especial «Reabrir un parte cerrado». Lo concede un administrador en la ficha del rol: acceso a la página PermisoReabrirParte con «Permitir modificar».». Concédelo como se explica arriba.

Si el aviso dice que el permiso **no está instalado**, la operación se niega a todos, también a los administradores. Comprueba que el plugin que lo declara esté activo.

## Ver también

- [Cómo usar OkoPermisos](como-usar-okopermisos.md)
- [Registrar un permiso especial desde un plugin](../Dev/registrar-un-permiso-especial.md)
