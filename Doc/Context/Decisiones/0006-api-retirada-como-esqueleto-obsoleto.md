# 0006. La API retirada vuelve como esqueleto obsoleto

- Fecha: 1.06, 2026-11-03
- Commits: `a55d619`
- Estado: vigente; se retira en la 1.10 según el README (el plazo era la 1.09, pero la 1.09 es un arreglo y no la retira)

## Contexto

La 1.04 borró `Lib/PermisosEspeciales`. El registro se hacía desde el `Init` de otros plugins y `Plugins::init()` del core no recoge los errores de un `Init`: un plugin que aún la llamara tumbaba la instalación entera con `Class not found`. El core no comprueba versiones mínimas de dependencias (`require_min`), así que nada lo avisaba.

## Decisión

`Lib/PermisosEspeciales` conserva las firmas, marcadas `@deprecated`, y ya no hace lo que hacía: no registra, `registrados()` está vacío, y `puede()`, `exigir()` y `motivo()` niegan a todos salvo al administrador (que en la API vieja tenía siempre el permiso). Avisa del plugin que la usa en el gestor de plugins y una vez al día en el canal `okopermisos-obsoleto`.

El día se recuerda en `MyFiles/okopermisos-obsoleto.json` y no en `Cache`, cuyas entradas caducan a la hora. Si el fichero no se puede escribir, se frena con `Cache` y, si esta no recuerda, con una consulta a `logs`.

## Consecuencias

El README tiene la sección «Obsoleto» con el plazo (1.10: el plazo era la 1.09, tres versiones después de la 1.06, pero la 1.09 no la retira). Al retirarla hay que quitar también el `Init` que registra la función Twig, la vista `OkoPermisosAvisoObsoletos` y el gancho `MenuTemplate_HeadEnd`.
