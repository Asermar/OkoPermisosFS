# Contexto de OkoPermisos

Aquí está **por qué el código de OkoPermisos es como es**: lo que no se entiende leyendo una sola clase. Lo leen el
equipo y los agentes antes de cambiar el plugin. Qué hace para quien lo usa está en `README.md` de la raíz y en
`Doc/User`; cómo se programa contra él, en `Doc/Dev`; las reglas de trabajo, en `CLAUDE.md`.

Fuentes: el historial git de este repositorio, que **empieza en la v1.06** (`a55d619`, 2026-11-03), y el código
actual. Lo anterior (v1.01 a v1.05) vivía en otro repositorio privado que no está aquí: de esas versiones solo
se cita lo que cuenta el changelog del `README.md` y los comentarios del código, y se marca así.

## Temas

- [`01-arquitectura.md`](01-arquitectura.md): piezas del plugin, qué lee del core y qué extiende.
- [`02-modelo-de-datos.md`](02-modelo-de-datos.md): no crea tablas; las vistas `JoinModel` y el único ajuste.
- [`03-permisos-especiales.md`](03-permisos-especiales.md): un permiso especial es una página; cómo se declara, se comprueba y se retira la API vieja.
- [`04-sql-en-dos-motores.md`](04-sql-en-dos-motores.md): MySQL/MariaDB y PostgreSQL, y qué vive solo en `Lib/Motor`.
- [`05-puntos-delicados.md`](05-puntos-delicados.md): trampas del core ya pagadas y lo que se rompe con facilidad.
- [`06-evolucion.md`](06-evolucion.md): etapas del plugin, de la v1.01 a la v2.0.

## Decisiones

- [`0001-solo-explica-no-escribe.md`](Decisiones/0001-solo-explica-no-escribe.md): por qué el panel no escribe permisos y las tres acciones de escritura están cerradas.
- [`0002-un-permiso-especial-es-una-pagina.md`](Decisiones/0002-un-permiso-especial-es-una-pagina.md): por qué se sustituyó el registro en memoria por controladores.
- [`0003-la-hoja-se-abre-con-acceso-al-panel.md`](Decisiones/0003-la-hoja-se-abre-con-acceso-al-panel.md): quién ve la hoja de un permiso.
- [`0004-agregacion-en-subconsulta-derivada.md`](Decisiones/0004-agregacion-en-subconsulta-derivada.md): por qué `PermisoEfectivo` agrega dentro del `FROM`.
- [`0005-compatibilidad-con-postgresql.md`](Decisiones/0005-compatibilidad-con-postgresql.md): la 1.07 y `Lib/Motor`.
- [`0006-api-retirada-como-esqueleto-obsoleto.md`](Decisiones/0006-api-retirada-como-esqueleto-obsoleto.md): `Lib/PermisosEspeciales` volvió como esqueleto que niega y avisa; retirado en la 2.0.
- [`0007-existe-lee-pages-con-el-page-del-core.md`](Decisiones/0007-existe-lee-pages-con-el-page-del-core.md): por qué `PermisoEspecial::existe()` sale de `pages` y sin `Dinamic`.
- [`0008-escribe-los-grupos-de-un-usuario.md`](Decisiones/0008-escribe-los-grupos-de-un-usuario.md): la excepción a la 0001: los grupos de un usuario no administrador se escriben desde un controlador aparte, con sus guardas: la 0, la clave de la instalación, y el mínimo del core 2026.7.
