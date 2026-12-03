# 0004. `PermisoEfectivo` agrega dentro del `FROM`

- Fecha: anterior a este repositorio (docblock de `PermisoEfectivo`; la forma actual está en `a55d619`)
- Commits: ninguno propio en este repositorio
- Estado: vigente

## Contexto

Lo natural era agrupar en la consulta principal con `getGroupFields()`. Se hizo así al principio y hubo que rehacerlo: `JoinModel` construye `WHERE … GROUP BY` y no genera `HAVING`, así que un campo agregado no se puede filtrar, y `Where` no admite SQL crudo.

## Decisión

Los flags se agregan en una subconsulta derivada (`getSQLFrom()`) y salen como columnas normales, filtrables con un `Where::eq`. Es el mismo patrón que, según el docblock, ya se usó en `BuscadorAcumulado` por otro motivo.

El valor efectivo de escritura, borrado, exportación e importación es el **más permisivo** (`MAX`); desde la 1.09 también `onlyownerdata`, que el core combina con OR. Filtrar antes de agrupar daría los usuarios con *algún* rol sin escritura aunque otro se la conceda.

## Consecuencias

- Las vistas son por usuario × página, con o sin acceso (`tiene_acceso`); quien las reutilice debe filtrar (ver [02](../02-modelo-de-datos.md)).
- `ImpactoDeQuitar` sí agrupa en la principal (`getGroupFields()`), porque no filtra por el agregado.
