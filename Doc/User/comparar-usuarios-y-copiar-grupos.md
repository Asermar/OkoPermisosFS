La pestaña **Comparar usuarios** pone los grupos de dos usuarios lado a lado y, desde ahí, deja darle a uno los mismos grupos que a otro, añadirle solo los que le faltan o crear un usuario nuevo a partir de otro. Es lo único de OkoPermisos que modifica datos, y solo modifica los **grupos de un usuario**: los permisos de cada grupo se siguen editando en su ficha.

## ⚙️ Requisitos: lee esto antes de actualizar

### Hace falta FacturaScripts 2026.7 o posterior

OkoPermisos 2.0 necesita **FacturaScripts 2026.7 o posterior**. Es el primer FacturaScripts que **firma** el código de seguridad (token) que lleva cada formulario con la clave de tu instalación. Hasta la 2026.65 ese código se podía adivinar: una página de otro sitio podía enviar un formulario en nombre de un administrador que tuviera la sesión abierta en FacturaScripts, sin que él se enterase. Mientras OkoPermisos solo explicaba los permisos, eso no daba para nada; ahora que cambia grupos de usuario, sí.

Con un FacturaScripts anterior a la 2026.7, quédate en **OkoPermisos 1.09**: explica los permisos igual y no modifica nada.

Qué necesita cada versión y con qué se ha probado, en [Compatibilidad](compatibilidad.md).

### Sin una FS_APP_KEY válida, OkoPermisos no modifica ningún dato

La firma solo protege si el archivo `config.php` de tu instalación tiene una **`FS_APP_KEY`** válida, de **al menos 32 caracteres**. Si falta o es más corta, FacturaScripts fabrica la clave a partir de la carpeta de instalación y de los datos de conexión a la base de datos, que se pueden adivinar, y con una clave adivinable el código de seguridad se puede falsificar desde otra web.

Por eso, sin una `FS_APP_KEY` válida, **OkoPermisos no modifica ningún dato**: la pestaña sigue enseñando la comparación, pero no ofrece ningún botón para cambiar grupos ni para crear usuarios, y avisa de lo que falta (1):

![Comparar usuarios sin FS_APP_KEY: el aviso marcado, y la comparación visible sin botones](../Assets/comparar-usuarios/01-sin-clave.png)

Cómo se arregla:

- La página de **actualizaciones** de FacturaScripts (**menú Administrador** → **Actualizador**) propone la línea que hay que añadir al `config.php`.
- **Desde la 2026.72** la escribe ella misma, en una visita normal a esa página, si **la línea no existe** y el programa puede reemplazar el archivo: hace falta poder escribir en el `config.php` y en su carpeta, y que el archivo no sea un enlace ni esté montado por separado, como pasa a veces en un contenedor. Si no puede, solo te enseña la línea y la añades tú.
- Si la línea **ya existe** con un valor vacío o de menos de 32 caracteres, no la toca: sustitúyela a mano por la que propone.

⚠️ **Una vez puesta, no cambies la clave.** FacturaScripts firma con ella, por ejemplo, los enlaces permanentes a archivos, y el programa o los plugins cifran con ella datos secretos. Si la cambias, todo eso deja de valer.

### Quién puede usarla

- Ve la pestaña quien tenga acceso al panel **Permisos** (**menú Administrador** → **Permisos**).
- Solo un **administrador** puede cambiar grupos o crear usuarios desde ella.
- Ni el usuario de origen ni el de destino pueden ser administradores: un administrador no recibe sus permisos de los grupos, así que copiar los suyos daría un usuario que parece igual y no lo es.
- Nadie puede cambiar sus propios grupos desde aquí.

## 🔍 Comparar dos usuarios

1. Abre **menú Administrador** → **Permisos** y pulsa **Comparar usuarios** en el lateral izquierdo.
2. Elige el usuario de **Origen** (1), el que tiene los grupos que quieres copiar, y el de **Destino** (2), el que los va a recibir. La página se actualiza sola al elegirlos.

![Comparar usuarios con origen y destino elegidos, las etiquetas y los botones numerados del 1 al 8](../Assets/comparar-usuarios/02-comparacion.png)

En la columna del origen, los grupos que el destino no tiene llevan la etiqueta **le falta al destino** (3). En la del destino, los que el origen no tiene llevan **no lo tiene el origen** (4). Si los dos tienen los mismos grupos, el programa lo dice: «Los dos usuarios tienen los mismos grupos.»

La comparación no cambia nada. La dirección de la página lleva los dos usuarios, así que puedes guardarla o enviarla para que otro la vea igual.

## ➕ Añadir un grupo concreto

Pulsa **Añadir** (5) junto a un grupo de los que le faltan al destino. Se le añade solo ese grupo y la página vuelve con el aviso «Grupo añadido al destino.»

## ➕ Añadir todos los que faltan

Pulsa **Añadir los que faltan** (7). El destino recibe todos los grupos del origen que no tenía y **conserva** los suyos, también los que el origen no tiene. Al terminar, el programa avisa: «Añadidos al destino los grupos del origen que le faltaban.»

## 🧬 Clonar los grupos

Pulsa **Clonar grupos** (6) para que el destino quede con **exactamente** los grupos del origen: se le añaden los que le faltan y se le **quitan** los que el origen no tiene. Antes de hacerlo, el programa enseña la lista de lo que se añade y de lo que se quita:

![Confirmación de Clonar grupos, con los grupos que se añaden y los que se quitan](../Assets/comparar-usuarios/03-confirmar-clonar.png)

Pulsa **Clonar grupos** para confirmar o **Cancelar** para dejarlo como está. Al terminar, el programa avisa: «El destino tiene ahora exactamente los grupos del origen.»

## 👤 Crear un usuario nuevo a partir de otro

1. Elige el **Origen**: el usuario cuyos permisos quieres repetir. No hace falta elegir destino.
2. Pulsa **Usuario nuevo a partir del origen** (8).
3. Escribe el **Usuario**, el **Email** (opcional), la **Nueva contraseña** y **Repite la contraseña**.
4. Pulsa **Usuario nuevo a partir del origen**.

![Ventana para crear un usuario nuevo a partir del origen, con sus cuatro campos](../Assets/comparar-usuarios/04-usuario-nuevo.png)

Del origen se copian sus grupos, el nivel, la empresa, el almacén, la serie, el agente, la página de inicio y el idioma. **Nunca** la contraseña, el email ni el permiso de administrador.

El usuario nuevo queda con **exactamente** los grupos del origen. Al crear un usuario, FacturaScripts le pone el grupo por defecto de **Ajustes**; si el origen no lo tiene, OkoPermisos se lo quita. Si el origen no tiene ningún grupo, el usuario nuevo se queda con lo que le pone FacturaScripts.

Al terminar, el programa avisa «Usuario creado con los grupos del origen.» y vuelve a la comparación, con el origen y el usuario nuevo como destino.

## Si algo sale mal

- Cada operación se hace **entera o no se hace**: si un paso falla, se deshacen los anteriores y el usuario queda como estaba.
- Si el programa no puede hacer lo que pides, enseña una página con el motivo y vuelve sola a la comparación a los 5 segundos. Los motivos más habituales: «Ni el origen ni el destino pueden ser administradores…», «No se pueden cambiar los grupos de tu propio usuario desde aquí.», «Falta la contraseña del usuario nuevo o su repetición.» o que el usuario nuevo ya existe.
- Un formulario se puede enviar **una sola vez**. Si vuelves atrás con el navegador y lo repites, se rechaza: recarga la página antes.

## Ver también

- [Cómo usar OkoPermisos para ver quién puede hacer qué](como-usar-okopermisos.md)
- [Cómo asignar permisos a un grupo, incluidos los permisos especiales](conceder-un-permiso-especial.md)
