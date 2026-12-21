OkoPermisos responde a las preguntas que la ficha de un rol no contesta: **qué puede hacer de verdad un usuario**, por qué rol le llega cada permiso y **quién perdería un acceso** si lo quitas de un rol. Es un panel de consulta: no cambia ningún permiso, los roles se siguen editando en su ficha. Lo único que modifica son los **grupos de un usuario**, desde la entrada **Comparar usuarios**, para darle los mismos que a otro: se explica en [Comparar usuarios y copiar sus grupos](comparar-usuarios-y-copiar-grupos.md).

## ⚙️ Antes de empezar

Abre el panel desde **menú Administrador** → **Permisos**. Lo ve un administrador y cualquier usuario cuyo rol tenga acceso a la página **Permisos**.

⚠️ Quien tenga acceso al panel sin ser administrador ve todos los usuarios y roles, con sus emails. Concede ese acceso con cuidado.

Fuera de **Comparar usuarios**, el panel no ofrece botones para crear, guardar ni borrar. Si una petición lo intenta, el programa avisa: «Esta página explica los permisos y no cambia nada: los usuarios, los roles y sus accesos se editan en sus propias fichas.»

## 🗂️ Las entradas del panel

El panel tiene ocho entradas en el lateral izquierdo, de arriba abajo:

![Entradas del panel Permisos, numeradas del 1 al 8](../Assets/como-usar-okopermisos/01-entradas-del-panel.png)

- **Permisos efectivos** (1): una fila por usuario y página, con los roles que le dan el acceso.
- **Impacto de quitar** (2): quién perdería un acceso si lo quitas de un rol.
- **Administradores** (3): los usuarios con el indicador de administrador.
- **Permisos especiales** (4): los permisos especiales que declaran los plugins instalados.
- **Vista del menú** (5): el menú tal como lo vería un usuario.
- **Comparar usuarios** (6): los grupos de dos usuarios lado a lado y, para un administrador, los botones para copiarlos. Ver [Comparar usuarios y copiar sus grupos](comparar-usuarios-y-copiar-grupos.md).
- **Usuarios** (7) y **Grupos** (8): los listados del programa, con su búsqueda y sus órdenes. Al pulsar una fila se abre su ficha, donde se editan.

## 👤 Ver qué puede hacer un usuario

**Permisos efectivos** contesta a «¿qué puede hacer este usuario y por qué?».

Pulsa **Filtros** y elige el usuario en el primer desplegable (1). Después lee la fila de cada página:

- **Tiene acceso** (2) dice si el usuario entra en ella, y **Visible en el menú** (3) si la encuentra en su menú. Una ficha como **ClienteEdit** suele tener acceso y no salir en el menú: se llega a ella desde la lista.
- **Puede escribir** (4), **Puede borrar**, **Puede exportar**, **Puede importar** y **Sólo lo suyo** dicen qué puede hacer dentro. Con varios roles, **Puede escribir**, **Puede borrar**, **Puede exportar** y **Puede importar** valen lo que dé cualquiera de ellos. **Sólo lo suyo** funciona al revés: basta con que un solo rol de los que tiene el usuario lo marque para que quede limitado a los registros que haya creado o tenga asignados.
- **Se lo conceden** (5) trae los roles que le dan ese acceso y **Nº de roles**, cuántos son.

![Permisos efectivos filtrados por un usuario, con el filtro de usuario y las columnas Tiene acceso, Visible en el menú, Puede escribir y Se lo conceden marcadas](../Assets/como-usar-okopermisos/02-permisos-efectivos.png)

La lista arranca con el filtro **Tiene acceso: Si**, que es lo concedido. Cámbialo a **Tiene acceso: No** o **Tiene acceso: Todos** para ver también lo que le falta. Además puedes filtrar por **Menú**, por **Rol**, por si la página sale en el menú (**Sólo las visibles en el menú** o **Sólo las NO visibles (fichas)**) y por cada permiso (**Puede escribir: Si**, **Puede escribir: No**...). El buscador mira el usuario, la página, el menú y los roles.

Algunos detalles:

- **El nombre de la página** sale con el prefijo de acción al final y el nombre real entre paréntesis: la página **ListCliente** se lee «ClienteList (ListCliente)», para que lo que trata de lo mismo salga junto al ordenar. El buscador funciona con el nombre real. La lista de prefijos que se giran se cambia en **menú Administrador** → **Panel de control**, pestaña **OkoPermisos**; vacía, usa List, Edit, Config, Report, Admin, Send, New, Export e Import.
- **Un administrador** tiene acceso a todo. En **Se lo conceden** sale con **(admin)** delante. **Tiene acceso** vale **Si** en todas las páginas, y **Visible en el menú** también en las que salen en el menú; los demás permisos (**Puede escribir**...) siguen siendo los de sus roles.
- **Sin modificar no es sin exportar**: tener la página sin **Permitir modificar** no impide exportar ni importar si esas casillas están marcadas, y un acceso creado por código (otro plugin, una importación) las trae marcadas por omisión. Por eso las columnas se muestran por separado.
- El orden por defecto es **Menú y página**; el selector de orden ofrece también **Como aparece en el menú**, **Nº de roles**, **Usuario** y **Página**.
- Las filas no se pulsan: no hay ficha que abrir, porque cada fila es el cruce de un usuario con una página.

## ✂️ Saber qué se pierde al quitar un acceso

Antes de quitar una página de un rol, mira **Impacto de quitar**. Cada fila es un acceso de un rol:

![Impacto de quitar filtrado por un rol, con las columnas Usuarios del rol, Lo perderían y Quiénes marcadas](../Assets/como-usar-okopermisos/03-impacto-de-quitar.png)

- **Usuarios del rol** (1): cuántos usuarios tienen ese rol.
- **Lo perderían** (2): cuántos de ellos se quedarían sin entrar en esa página, porque ningún otro de sus roles se la da.
- **Quiénes** (3): sus nombres.

Un **0** en **Lo perderían** significa que el acceso es redundante: puedes quitarlo sin que nadie lo note. Los administradores no cuentan, porque para ellos el acceso es total pase lo que pase en los roles.

Se ordena por **Lo perderían**, de más a menos, para que lo que más gente afecta salga primero. Puedes buscar por rol o por página y filtrar por **Rol**.

⚠️ **Impacto de quitar** mide si el usuario sigue **entrando** en la página por otro rol. No distingue qué casillas tiene cada rol: si solo vas a quitar **Permitir modificar** y no la página entera, compruébalo en **Permisos efectivos**. Tampoco dice si un permiso se usa o no; solo si es redundante.

## 🌳 Ver el menú de un usuario

**Vista del menú** enseña lo que se encontraría un usuario al entrar, y también lo que no ve.

1. Elige el usuario en el desplegable **Usuario** (1). Si vienes de **Permisos efectivos** con un usuario filtrado, pulsa el botón **Vista del menú** y llegas con ese usuario ya elegido.
2. La barra azul (2) trae sus menús, cada uno con un contador: **Ventas 2/6** quiere decir que tiene acceso a 2 de las 6 páginas de ese menú. El contador es gris si no tiene ninguna y verde si las tiene todas.
3. Debajo, el nodo **Permisos especiales** (3) lista los permisos especiales instalados y cuáles tiene este usuario.

![Vista del menú de un usuario, con el desplegable Usuario, el menú Ventas con su contador y el nodo Permisos especiales marcados](../Assets/como-usar-okopermisos/04-vista-del-menu.png)

Pulsa el nombre de un menú para desplegar sus páginas: los paneles se quedan abiertos, así que puedes tener varios a la vez y compararlos. Lo que el usuario tiene sale con su icono, el nombre de la página, sus etiquetas (**lectura**, **exportar**, **importar**, **escritura**, **borrado**, **sólo lo suyo**) y los roles que se lo dan (1). Lo que no tiene sale atenuado y en una sola línea (2). Debajo, el nodo **Permisos especiales** (3) sigue en su sitio.

![Menú Ventas desplegado, con la página Clientes concedida y la página Pedidos atenuada marcadas](../Assets/como-usar-okopermisos/05-menu-desplegado.png)

En el nodo **Permisos especiales**, un permiso que el usuario tiene sale en verde con los roles que se lo dan. Si tiene el acceso a su página pero no **Permitir modificar**, sale atenuado con la etiqueta **acceso sin efecto: no tiene el permiso**: es una fila de rol que no da nada. Cómo se conceden se explica en [Cómo asignar permisos, incluidos los permisos especiales](conceder-un-permiso-especial.md).

### Si el usuario es administrador

Un administrador lo ve todo pase lo que pase en sus roles, así que el programa lo avisa. El menú que sale debajo es lo que **le quedaría sin el indicador de administrador**:

![Aviso de la Vista del menú al elegir un usuario administrador](../Assets/como-usar-okopermisos/06-vista-del-menu-de-un-administrador.png)

## 🛡️ Ver quién es administrador

**Administradores** lista solo a los usuarios con el indicador de administrador, con su email, idioma y última conexión. Las columnas de autenticación en 2 pasos (2FA), nivel y última IP están restringidas por nivel de acceso: solo las ven los usuarios con nivel 99. Puedes buscar dentro de la lista. Para saber qué conservaría uno de ellos sin el indicador, usa **Vista del menú**.

## ⭐ Ver los permisos especiales

**Permisos especiales** lista los permisos especiales que declaran los plugins instalados, agrupados por familia, con un enlace a la hoja de cada uno: qué permite, quién lo tiene y por qué rol. También los enseñan **Permisos efectivos** e **Impacto de quitar**, porque cada permiso especial es una página que no sale en el menú.

## Ver también

- [Comparar usuarios y copiar sus grupos](comparar-usuarios-y-copiar-grupos.md)
- [Cómo asignar permisos, incluidos los permisos especiales](conceder-un-permiso-especial.md)
