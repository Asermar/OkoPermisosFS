# Evolución

El repositorio git empieza en la v1.06. Las versiones 1.01 a 1.05 se reconstruyen **solo** desde el changelog del
`README.md` (no hay commits de ellas aquí) y se marcan así.

## Etapas

| Versión | Fecha | Qué cambió | Commits |
|---|---|---|---|
| 1.01 (changelog) | n/d | Primera versión: permisos efectivos, impacto de quitar, vista del menú; vistas de solo lectura. | n/d |
| 1.02 (changelog) | n/d | Permisos especiales como un rol por permiso, registrados desde el `Init`. | n/d |
| 1.03 (changelog) | n/d | Se unen las páginas en el panel `AdminPermisos`; la pestaña de administradores solo lista a los admin. | n/d |
| 1.04 (changelog) | n/d | Se retira el registro desde el `Init`: un permiso especial pasa a ser una página (controlador). Rompe compatibilidad. Añade `existe()`, «Tiene acceso», nombres de página girados con prefijos configurables. | n/d |
| 1.05 (changelog) | n/d | Cierre de las tres acciones de escritura del panel. | n/d |
| 1.06 | 2026-11-03 | Arranca el repositorio público (`0021dd1`, `a55d619`): licencia LGPL-3.0-or-later, puntos de extensión, familia de permisos, esqueleto obsoleto de la API retirada, `min_php = 8.1`. | `a55d619` |
| 1.07 | 2026-11-13 | Compatibilidad con PostgreSQL, filtro de grupo exacto, cierre del código de rol con `\|`, `CAST(… AS BINARY)`. | `6d1f05e`, `d9c8fed`, `4279f3d`, `64ca2eb` |
| 1.08 | 2026-11-29 | Textos de la hoja correctos (acceso sin efecto), recuentos sin decimales; dos guías de `Doc/` para la forja. | `1b7542f`, `9fc0cf1`, `cb26ad3` |
| 1.09 | 2026-12-03 | Hotfix: «sólo lo suyo» se agrega con `MAX` como el core; la Vista del menú fija sus paneles; el plugin deja de redefinir claves de traducción del core (`roles`, `pagename`, `title`); la retirada de la API obsoleta pasa a la 1.10. | `f4c209b`, `8dc2361`, `6dfc66b`, `5df7eaf` |
| 2.0 | 2026-12-21 | La pestaña «Comparar usuarios» y la primera escritura del plugin: los grupos de un usuario no administrador, desde `OkoPermisosEscribirGrupos`, en transacción. Se retira `Lib/PermisosEspeciales` (no hubo 1.10). Rompe compatibilidad: `min_version = 2026.7`, y sin `FS_APP_KEY` válida no escribe. | `c65c5bb`, `ea53102`, `626af9b`, `20302c9`, `710bbf6`, `341bade`, `d1bfdea` |

Después de la 1.08, `7e4314b` (2026-12-03) solo guarda en `Doc/forja.json` los identificadores de las dos guías publicadas. Entre la 1.09 y la 2.0, la rama `feature/documentacion-forja-2` añadió las guías de `Doc/User` y `Doc/Dev` (`aa1e518`, `c27fc8e`) y `feature/doc-context` este `Doc/Context` (`0266777`).

## Por qué

Los cambios de enfoque están en las decisiones: [0002](Decisiones/0002-un-permiso-especial-es-una-pagina.md) (1.04),
[0001](Decisiones/0001-solo-explica-no-escribe.md) (1.05), [0006](Decisiones/0006-api-retirada-como-esqueleto-obsoleto.md) (1.06),
[0005](Decisiones/0005-compatibilidad-con-postgresql.md) (1.07) y [0008](Decisiones/0008-escribe-los-grupos-de-un-usuario.md) (2.0).

## Abandonado

Según el changelog y `CLAUDE.md`: el ajuste `okopermisos` con un rol por permiso y su pestaña (1.04); las páginas sueltas
`ListPermisoEfectivo`, `PermisosEspeciales` y `VistaDelMenu` (1.03); el orden por el `ordernum` y el título de la lista de
cada entidad (retirado por parecer desordenado, docblock de `PermisoEfectivo`); una página `AdminPermisosEspeciales`
(retirada tras la revisión, `CLAUDE.md`); en la 2.0, un `min_version = 2026.3` (`8fd196b`) que se cambió por 2026.7 el mismo día (`710bbf6`): el `SameSite=Lax` de la 2026.3 no bastaba ([0008](Decisiones/0008-escribe-los-grupos-de-un-usuario.md)). La API vieja se anunció para la 1.10 y se retiró en la **2.0** (README, «Obsoleto»; [0006](Decisiones/0006-api-retirada-como-esqueleto-obsoleto.md)).
