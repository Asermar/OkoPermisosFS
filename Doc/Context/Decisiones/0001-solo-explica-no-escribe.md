# 0001. El panel explica los permisos y no los escribe

- Fecha: la decisión de no escribir es anterior a este repositorio (docblock de `AdminPermisos`, «ago-2026»); el cierre de las acciones de escritura, de la 1.05 (changelog del README)
- Commits: ninguno en este repositorio; está en el estado de `a55d619`
- Estado: vigente para `AdminPermisos`; desde la 2.0 tiene una excepción acotada, los grupos de un usuario no administrador: ver [0008](0008-escribe-los-grupos-de-un-usuario.md)

## Contexto

La poda de permisos se hace con el panel de roles del core. Una pantalla que escriba permisos puede dejar a su dueño fuera de su propia instalación.

## Decisión

`AdminPermisos` no escribe. No basta con ocultar botones: `PanelController` del core decide la escritura por la pestaña que nombra la petición (`activetab`). `deleteAction` mira `btnDelete` de esa pestaña (por omisión `true` en una `HtmlView`, y así se podían borrar usuarios desde la Vista del menú y páginas desde los permisos especiales); `editAction` e `insertAction` no miran ningún ajuste. La 1.05 cerró las tres acciones en el controlador (`deleteAction`, `editAction`, `insertAction` devuelven `noEscribe()`, que avisa con `okopermisos-no-escribe`).

El acceso al panel se concede por rol, como cualquier página, y **no** se restringe a administradores: está descartado a propósito. Consecuencia declarada: quien reciba acceso sin ser administrador ve todos los usuarios y roles, con sus emails.

## Consecuencias

- Una pestaña nueva con formulario no puede escribir sin cambiar estas tres acciones y justificarlo. La única escritura del plugin, la de los grupos de un usuario, vive fuera del panel, en `OkoPermisosEscribirGrupos` ([0008](0008-escribe-los-grupos-de-un-usuario.md)).
- Quien conceda acceso al panel decide quién ve emails y roles de todos.
- «Proponer» la poda sin escribirla está sin enunciar (niebla en la Frontera de `CLAUDE.md`).
