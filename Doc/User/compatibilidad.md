Qué necesita cada versión de OkoPermisos para funcionar y con qué se ha probado. Con un FacturaScripts anterior a la 2026.7, instala la **1.09**.

## Requisitos versión 2.0

| Necesita | Tipo | Mínimo | Probado con |
|---|---|---|---|
| Core de FacturaScripts | obligatoria | 2026.7 | 2026.7, 2026.71, 2026.72, 2026.8, 2026.85, 2026.9 y 2026.95, con MariaDB y PostgreSQL |
| PHP | obligatoria | 8.1 | 8.1, 8.2, 8.3, 8.4 y 8.5 |

FacturaScripts comprueba que los plugins obligatorios estén activos, pero no su versión: los mínimos de otros plugins y las dependencias opcionales los documentamos nosotros.

Qué cambia respecto a la 1.09:

- El mínimo sube a **FacturaScripts 2026.7**, porque desde esa versión el core firma el token de los formularios con la clave de la instalación. Por qué importa y qué hay que tener en el `config.php`, en el apartado «Requisitos» de [Comparar usuarios y copiar sus grupos](comparar-usuarios-y-copiar-grupos.md).
- Se retira `Lib/PermisosEspeciales`, que estaba obsoleta. La sustituye `PermisoEspecial`: ver [Registrar un permiso especial desde un plugin](../Dev/registrar-un-permiso-especial.md).

## Requisitos versiones 1.07 a 1.09

| Necesita | Tipo | Mínimo | Probado con |
|---|---|---|---|
| Core de FacturaScripts | obligatoria | 2026 | de la 2026 a la 2026.95 (2026, 2026.1, 2026.2, 2026.3, 2026.4, 2026.5, 2026.6, 2026.65, 2026.7, 2026.71, 2026.72, 2026.8, 2026.85, 2026.9 y 2026.95), con MariaDB y PostgreSQL |
| PHP | obligatoria | 8.1 | 8.1, 8.2, 8.3, 8.4 y 8.5 |

FacturaScripts comprueba que los plugins obligatorios estén activos, pero no su versión: los mínimos de otros plugins y las dependencias opcionales los documentamos nosotros.

Qué cambia respecto a la 1.06:

- Funciona también con **PostgreSQL**.

## Requisitos versión 1.06

| Necesita | Tipo | Mínimo | Probado con |
|---|---|---|---|
| Core de FacturaScripts | obligatoria | 2026 | de la 2026 a la 2026.95 (las mismas quince versiones), solo con MariaDB o MySQL: con PostgreSQL falla |
| PHP | obligatoria | 8.1 | 8.1, 8.2, 8.3, 8.4 y 8.5 |

FacturaScripts comprueba que los plugins obligatorios estén activos, pero no su versión: los mínimos de otros plugins y las dependencias opcionales los documentamos nosotros.

Si tu instalación usa PostgreSQL, instala la **1.07** o posterior.
