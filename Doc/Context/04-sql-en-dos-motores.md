# SQL en dos motores

La forja de facturascripts.com rechazó la 1.06 porque fallaba en PostgreSQL (mensaje del commit `6d1f05e`). Desde la 1.07
el SQL de las vistas vale en MySQL/MariaDB y en PostgreSQL.

## Cómo es hoy

- **Lo que se escribe distinto vive solo en `Lib/Motor.php`**: comparar distinguiendo mayúsculas (`igualExacto()`),
  juntar valores en una lista (`lista()`: `GROUP_CONCAT` / `STRING_AGG`) y buscar un texto exacto dentro de otro
  (`posicion()`: `LOCATE` binario / `STRPOS`). El resto del SQL es común; no se añaden ramas por motor fuera de ahí.
- **Reglas del SQL común**: textos con comilla simple (en PostgreSQL la doble es un identificador); booleanos del core
  como `= TRUE` / `= FALSE` y agregados con `CASE … THEN 1 ELSE 0` (PostgreSQL no tiene `MAX` de un booleano; en crudo
  llegan como `'t'`/`'f'`, y `'f'` es verdadero en PHP); la mayúscula tras un prefijo, por su código
  (`ASCII(…) BETWEEN 65 AND 90`), que no depende de la colación.
- **`ORDER BY` de una vista**: un alias desnudo o una expresión sin comas. PostgreSQL no admite un alias dentro de una
  expresión y `ListView::setSelectedOrderBy` parte cada campo por las comas. Por eso existen `entidad`, `prefijo` y
  `pagina_orden`, que ya salen en minúsculas.
- **Filtro de grupo**: busca el código de rol exacto con `Where::gt(Motor::posicion(…), 0)` y no con `Where::like`, que
  pone `LOWER()` a los dos lados y trata `_` como comodín (`d9c8fed`). `posicion()` lanza `InvalidArgumentException` si la
  expresión o el texto llevan `|`; `opcionesDeGrupo()` no ofrece los códigos que incumplen la regla de `Role::test()`
  (anclada con `\z`) y avisa (`4279f3d`).
- **Colación de MySQL**: es de la instalación (`FS_MYSQL_COLLATE`): el instalador del core pone `utf8mb4_unicode_520_ci`
  (no distingue mayúsculas) en las bases nuevas y `utf8_bin` en las antiguas (`cee1f9f`). `CAST(… AS BINARY)` y no el
  operador `BINARY`, obsoleto desde MySQL 8.0.27 (`d39bd52`).

## Por qué

Ver [0005](Decisiones/0005-compatibilidad-con-postgresql.md).

## Al cambiarlo

- Probar en los dos motores. `Test/main/DosMotoresTest.php` ejecuta cada consulta que se escribe distinto con datos que
  distinguen el resultado. El caso de dos roles que solo difieren en mayúsculas se salta donde la colación no los deja
  convivir (según `CLAUDE.md`, una MariaDB con la del instalador).
- Una expresión con paréntesis es lo único que `Where` deja pasar como campo crudo; no hay SQL crudo en `Where`.
