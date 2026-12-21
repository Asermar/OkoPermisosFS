Qué necesita cada versión de OkoPermisos para funcionar y con qué se ha probado. Con un FacturaScripts anterior a la 2026.7, instala la **1.09**.

## Requisitos versión 2.0

| Necesita | Tipo | Mínimo | Probado con |
|---|---|---|---|
| Core de FacturaScripts | obligatoria | 2026.7 | 2026.7, 2026.71, 2026.72, 2026.8, 2026.85 y 2026.9, con MariaDB y PostgreSQL |
| PHP | obligatoria | 8.1 | 8.4 |

FacturaScripts comprueba que los plugins obligatorios estén activos, pero no su versión: los mínimos de otros plugins y las dependencias opcionales los documentamos nosotros.

Qué cambia respecto a la 1.09:

- El mínimo sube a **FacturaScripts 2026.7**, porque desde esa versión el core firma el token de los formularios con la clave de la instalación. Por qué importa y qué hay que tener en el `config.php`, en el apartado «Requisitos» de [Comparar usuarios y copiar sus grupos](comparar-usuarios-y-copiar-grupos.md).
- Se retira `Lib/PermisosEspeciales`, que estaba obsoleta. La sustituye `PermisoEspecial`: ver [Registrar un permiso especial desde un plugin](../Dev/registrar-un-permiso-especial.md).

## Requisitos versiones 1.06 a 1.09

| Necesita | Tipo | Mínimo | Probado con |
|---|---|---|---|
| Core de FacturaScripts | obligatoria | 2026 | sin registro |
| PHP | obligatoria | 8.1 | sin registro |

FacturaScripts comprueba que los plugins obligatorios estén activos, pero no su versión: los mínimos de otros plugins y las dependencias opcionales los documentamos nosotros.
