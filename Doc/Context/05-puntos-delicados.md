# Puntos delicados

Trampas del framework que este plugin ya pagó. Las explica con más detalle `CLAUDE.md`; aquí el índice de lo que se
rompe con facilidad.

## Cómo es hoy

- **`JoinModel` no genera `HAVING`**: no se puede filtrar un campo agregado. De ahí [0004](Decisiones/0004-agregacion-en-subconsulta-derivada.md).
- **`PanelController` decide la escritura por `activetab`, no por la interfaz** (v1.05): ver [0001](Decisiones/0001-solo-explica-no-escribe.md).
- **Un panel solo de listas enseña una entrada** si no se pone `$this->hasData = true` en `loadData()`.
- **`execPreviousAction` corre antes de poblar los filtros**: el botón «Vista del menú» lee la petición (`filternick`), no el filtro, y `BaseFilter::$value` es protegida.
- **`addButton()` no hace nada sin `<row type="actions"/>`** en el XMLView, y falla en silencio.
- **Filas de `PermisoEfectivo`/`ImpactoDeQuitar` no clicables**: `JoinModel::url()` devuelve vacío y el clic llevaba al usuario a su página de inicio. Por eso `clickable` es `false`.
- **`getIncludeViews` y la posición del hueco**: el nombre de un hueco no puede llevar `_` (el core parte por ese carácter; un tercer trozo es el orden). Se llama una vez por vista y recorre `Extension/View` de todos los plugins, así que la lista resuelta se pasa a las macros.
- **El menú real no se ordena por `ordernum`**: `MenuManager::sortMenu()` reordena por título traducido; `MenuDelUsuario` copia ese criterio. `MenuManager` lee `Session::user()` en el constructor, así que no sirve para armar el menú de otro usuario.
- **Longitudes de `pages`**: `pages.menu` y `pages.submenu` son `varchar(20)`; un valor más largo hace fallar el `INSERT` sin que el modelo diga por qué.
- **Un `Init` corre antes que el controlador y puede correr antes del deploy**: por eso `existe()` lee con el `Page` del core ([0007](Decisiones/0007-existe-lee-pages-con-el-page-del-core.md)). Y `Plugins::init()` no recoge los errores de un `Init`: una clase que no existe tumba la instalación ([0006](Decisiones/0006-api-retirada-como-esqueleto-obsoleto.md)).
- **Pruebas**: el runner web puede colgarse con muchos tests en rojo (PHPUnit se queda en `pipe_write`); es del arnés, no del plugin. Los nicks de prueba llevan un dígito (`User::setPassword()` lo exige). Las páginas sembradas se llaman `…OkoPermisosPrueba…`, nunca `ListOko…`, que son reales.

## Por qué

Cada punto sale de un fallo medido; el historial de este repositorio solo recoge los de la 1.07 en adelante (PostgreSQL,
filtro de grupo, textos de la hoja, decimales). El resto está en `CLAUDE.md` y en el changelog del README sin commit propio
en este repo.

## Al cambiarlo

- Tras añadir clases en `Lib/`, el escenario de test necesita redesplegar (`Plugins::deploy()`); ver `CLAUDE.md`.
- Antes de reutilizar `PermisoEfectivo`, leer el docblock de la clase: tiene los filtros obligatorios.
