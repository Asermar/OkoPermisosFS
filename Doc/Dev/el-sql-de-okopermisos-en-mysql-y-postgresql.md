Las vistas de OkoPermisos funcionan en MySQL/MariaDB y en PostgreSQL desde la 1.07. La 1.06 falló en PostgreSQL y se corrigió: esta página resume cómo se escribe el SQL del plugin para que valga en los dos motores y dónde vive lo que no tiene forma común.

## 1. Lo que se escribe distinto vive solo en `Lib/Motor.php`

`Lib/Motor.php` tiene una rama por motor, como hace el core con `Tools::config('db_type')`, y es el único sitio donde se permite:

| Método | Qué resuelve | MySQL/MariaDB | PostgreSQL |
|---|---|---|---|
| `igualExacto()` | Comparar distinguiendo mayúsculas | `CAST(… AS BINARY) = …` | comparación normal, que ya distingue |
| `lista()` | Juntar valores en una lista ordenada y sin repetidos | `GROUP_CONCAT(DISTINCT … ORDER BY …)` | `STRING_AGG(DISTINCT …, ',' ORDER BY …)` |
| `posicion()` | Buscar un texto exacto dentro de otro | `LOCATE(CAST(texto AS BINARY), …)` | `STRPOS(…, texto)` |

No se añaden ramas por motor fuera de esa clase. Además, `Motor::texto()` devuelve un texto como literal SQL, entre comillas simples y escapado por el motor.

## 2. Reglas del SQL común

- **Textos con comilla simple.** En PostgreSQL la comilla doble es un identificador.
- **Booleanos del core como `= TRUE` / `= FALSE`**, y los permisos agregados con `CASE … THEN 1 ELSE 0`. PostgreSQL no tiene `MAX` de un booleano, y en crudo los booleanos llegan como `'t'` / `'f'`, donde `'f'` es verdadero en PHP.
- **La mayúscula tras un prefijo, por su código** (`ASCII(…) BETWEEN 65 AND 90`), que no depende de la colación. Lo usa `Lib/NombreDePagina.php` para girar nombres como `EmailConfig (ConfigEmail)`.
- **`ORDER BY` de una vista: un alias desnudo o una expresión sin comas.** PostgreSQL no admite un alias dentro de una expresión, y `ListView::setSelectedOrderBy` parte cada campo por las comas. Por eso existen los campos `entidad`, `prefijo` y `pagina_orden`, que ya salen en minúsculas.

## 3. El filtro por rol

El filtro «Rol» de **Permisos efectivos** busca el código de rol exacto, cercado por comas, con `Where::gt(Motor::posicion(…), 0)` y no con `Where::like`, porque `Where::like` pone `LOWER()` a los dos lados (mezclaría `Ventas` con `VENTAS`) y trata `_` como comodín.

Como `posicion()` va como campo de un `Where`, y el core separa los campos por `|`, un código con `|` podría sacar texto de la comilla. Por eso:

- `posicion()` lanza `InvalidArgumentException` si la expresión o el texto llevan `|`.
- `opcionesDeGrupo()` en `AdminPermisos` no ofrece los códigos que incumplen la regla de `Role::test()` (`/^[A-Z0-9_\+\.\-]{1,20}\z/i`, anclada con `\z`) y avisa de cada uno. Esos códigos no se pueden crear desde el programa, pero pueden llegar por SQL directo, por otro plugin o por datos migrados.

## 4. La colación de MySQL es de la instalación

La colación la fija la instalación (`FS_MYSQL_COLLATE`): el instalador del core pone `utf8mb4_unicode_520_ci`, que no distingue mayúsculas, en las bases nuevas, y `utf8_bin` en las antiguas. Por eso la comparación exacta usa `CAST(… AS BINARY)` y no el operador `BINARY`, obsoleto desde MySQL 8.0.27.

## 5. Al cambiarlo

- Hay que probar en los dos motores. `Test/main/DosMotoresTest.php` ejecuta cada consulta que se escribe distinto con datos que distinguen el resultado.
- El caso de dos roles que solo difieren en mayúsculas se salta donde la colación no los deja convivir: en una base con la colación del instalador (que no distingue mayúsculas) el test se marca como saltado.
- Una expresión con paréntesis es lo único que `Where` deja pasar como campo crudo: no hay SQL crudo en `Where`.

## Ver también

- [De dónde salen los datos de OkoPermisos](de-donde-salen-los-datos-de-okopermisos.md)
- [Decisiones de diseño de OkoPermisos](decisiones-de-diseno-de-okopermisos.md)
