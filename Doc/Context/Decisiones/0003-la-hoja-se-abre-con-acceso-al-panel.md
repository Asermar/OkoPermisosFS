# 0003. La hoja de un permiso se abre con acceso a `AdminPermisos`

- Fecha: 1.04 (changelog); aclarado en la 1.08, 2026-11-29
- Commits: `1b7542f`
- Estado: vigente

## Contexto

La página del permiso es la que da el permiso, así que su acceso propio no puede decidir quién ve la hoja: un titular sin más accesos la abría por URL.

## Decisión

`PermisoEspecial` pone `$requiresAuth = false` (el `run()` del core autentica igual, pero no exige acceso a la página) y `exigirAccesoAlPanel()` lanza `KernelException('AccessDenied', 'access-denied')` si el usuario no tiene `can('AdminPermisos')`. El administrador pasa.

En la 1.08 (`1b7542f`) se corrigieron los textos: varios afirmaban que un acceso sin «Permitir modificar» deja ver la hoja, y es falso (403). El campo `solo_hoja` de `MenuDelUsuario::especiales()` pasó a `acceso_sin_efecto`; el cálculo no cambió. También se dejó de prometer una plantilla propia para la hoja: `run()` pinta siempre `OkoPermisosHoja.html.twig`; solo cabe `detalles()`.

## Consecuencias

- Quien llega a la hoja lo ve todo, titulares incluidos.
- Un acceso a la página sin `update` es una fila de rol que no da nada: justo lo que interesa para una poda.
- La puerta está en un método aparte para poder probarla sin pintar la página.
