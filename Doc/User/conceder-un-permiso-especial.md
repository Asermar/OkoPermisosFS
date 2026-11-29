Algunos plugins protegen una operación concreta —reabrir un parte cerrado, anular un documento ya firmado— con un **permiso especial**. Un permiso especial es una página que no sale en el menú: se concede en la ficha del rol, igual que cualquier otra página, y OkoPermisos te enseña cuáles hay instalados, quién los tiene y por qué rol.

- **Tener el permiso** es tener acceso a su página con **Permitir modificar** marcado.
- Con el acceso pero **sin Permitir modificar**, el usuario no tiene el permiso.
- Los **administradores** lo tienen siempre.

## ⚙️ Antes de empezar

Necesitas acceso a **Administrador → Permisos**, que es donde se ven los permisos especiales, y poder editar los roles en **Administrador → Usuarios**. Los permisos especiales los declara cada plugin: si la lista está vacía, ningún plugin activo declara ninguno.

## 📋 Ver qué permisos especiales hay

1. Ve a **Administrador → Permisos** y pulsa **Permisos especiales**.
2. Los permisos salen agrupados por su familia, con los que no tienen familia al final. Cada fila dice el permiso, su página y el plugin del que viene.
3. Pulsa el nombre de un permiso para abrir su hoja.

![Entrada Permisos especiales del panel de permisos, con la familia Partes de trabajo y el permiso Reabrir un parte cerrado marcados](../Assets/conceder-un-permiso-especial/01-indice-de-permisos-especiales.png)

## ✅ Conceder un permiso especial a un rol

El permiso se concede a un **rol**, y lo tienen todos los usuarios de ese rol.

1. Ve a **Administrador → Usuarios**, pestaña **Roles**, abre el rol y pulsa la pestaña **Reglas**.
2. Despliega la fila **Menú Permisosespeciales**. Las filas de una familia llevan su nombre delante: « » Partes de trabajo » Reabrir un parte cerrado ».
3. En la fila del permiso, marca **Mostrar**.
4. Marca también **Permitir modificar**. Sin esta casilla el rol no tiene el permiso.
5. Pulsa **Guardar**.

![Pestaña Reglas de un rol, con el menú de permisos especiales desplegado y las casillas Mostrar y Permitir modificar del permiso marcadas](../Assets/conceder-un-permiso-especial/02-reglas-del-rol.png)

⚠️ La fila **Menú Permisosespeciales** tiene una casilla en cada columna. La de **Permitir modificar** concede **todos** los permisos especiales a la vez, igual que marcar un menú entero concede todas sus páginas. La de **Mostrar** no concede ninguno: sólo da acceso a sus páginas.

Para **quitarlo**, desmarca **Permitir modificar** (o las dos casillas) y guarda.

## 🔍 Ver quién tiene un permiso

### En la hoja del permiso

La hoja se abre desde **Permisos especiales** y enseña qué permite, de qué plugin viene, su familia y su página, y además:

- cómo se concede, con los mismos nombres que la pestaña **Reglas** (1);
- **Quién lo tiene, y por qué rol** (2): cada usuario con el rol que se lo da. Los administradores salen con la etiqueta **Administrador**.

![Hoja del permiso Reabrir un parte cerrado, con el recuadro de cómo se concede y la lista de quién lo tiene marcados](../Assets/conceder-un-permiso-especial/03-hoja-del-permiso.png)

La hoja la abre quien tiene acceso a **Administrador → Permisos**, no quien tiene el permiso: tener un permiso especial no deja ver su hoja.

### En Permisos efectivos

**Permisos efectivos** muestra una fila por usuario y página, también para los permisos especiales.

1. En **Administrador → Permisos**, entrada **Permisos efectivos**, escribe la página del permiso en el buscador (por ejemplo `PermisoReabrirParte`).
2. Mira la columna **Puede escribir**: los usuarios con **Sí** tienen el permiso. La columna sale de sus roles, así que un administrador puede salir con **No** aunque lo tenga siempre: se reconoce por **(admin)** en la columna **Se lo conceden**.

![Permisos efectivos filtrados por la página de un permiso especial, con el buscador y la columna Puede escribir marcados](../Assets/conceder-un-permiso-especial/04-permisos-efectivos.png)

La columna **Se lo conceden** dice por qué roles le llega a cada uno. Si quitas el permiso de un rol, **Impacto de quitar** te dice quién lo perdería de verdad y quién lo conserva por otro rol.

## ⚠️ Si a un usuario se le niega una operación

Cuando falta el permiso, el programa muestra un aviso como «Falta el permiso especial «Reabrir un parte cerrado». Lo concede un administrador en la ficha del rol: acceso a la página PermisoReabrirParte con «Permitir modificar».». Concédelo como se explica arriba.

Si el aviso dice que el permiso **no está instalado**, la operación se niega a todos, también a los administradores. Comprueba que el plugin que lo declara esté activo.

## Ver también

- [Registrar un permiso especial desde un plugin](../Dev/registrar-un-permiso-especial.md)
