# 0005. Compatibilidad con PostgreSQL y `Lib/Motor`

- Fecha: 2026-11-10 a 2026-11-13
- Commits: `6d1f05e`, `cee1f9f`, `d9c8fed`, `d39bd52`, `4279f3d`, `64ca2eb`
- Estado: vigente

## Contexto

La forja rechazó la 1.06 por fallar en PostgreSQL. Lo que no valía: comillas dobles en textos, `BINARY` y `REGEXP`, `GROUP_CONCAT`, booleanos comparados con enteros y agregados con `MAX`/`MIN`, `ORDER BY LOWER(alias)` y la lectura cruda de `users.admin`.

## Decisión

El SQL común se escribe para los dos; lo que no tiene forma común vive en `Lib/Motor` con una rama por motor, como hace el core con `Tools::config('db_type')`. El filtro de grupo pasó de `Where::like` a una posición exacta (`d9c8fed`), lo que abrió una inyección de gravedad baja por `|` en el código de rol (`4279f3d`), cerrada con una lista blanca y una excepción en `Motor::posicion()`. La comparación pasó de `BINARY` a `CAST(… AS BINARY)` por obsoleto desde MySQL 8.0.27 (`d39bd52`).

## Consecuencias

La batería `main` se ejecuta en los dos motores. No se añaden ramas por motor fuera de `Lib/Motor`. Detalles en [04](../04-sql-en-dos-motores.md).
