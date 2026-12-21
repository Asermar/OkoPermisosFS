# 0006. La API retirada vuelve como esqueleto obsoleto

- Fecha: 1.06, 2026-11-03
- Commits: `a55d619`
- Estado: cumplida; el esqueleto se retiró en la 2.0 (anunciado para la 1.10, lo movió Alexis a la 2.0)

## Contexto

La 1.04 borró `Lib/PermisosEspeciales`. El registro se hacía desde el `Init` de otros plugins y `Plugins::init()` del core no recoge los errores de un `Init`: un plugin que aún la llamara tumbaba la instalación entera con `Class not found`. El core no comprueba versiones mínimas de dependencias (`require_min`), así que nada lo avisaba.

## Decisión

`Lib/PermisosEspeciales` conserva las firmas, marcadas `@deprecated`, y ya no hace lo que hacía: no registra, `registrados()` está vacío, y `puede()`, `exigir()` y `motivo()` niegan a todos salvo al administrador (que en la API vieja tenía siempre el permiso). Avisa del plugin que la usa en el gestor de plugins y una vez al día en el canal `okopermisos-obsoleto`.

El día se recuerda en `MyFiles/okopermisos-obsoleto.json` y no en `Cache`, cuyas entradas caducan a la hora. Si el fichero no se puede escribir, se frena con `Cache` y, si esta no recuerda, con una consulta a `logs`.

## Consecuencias

El README tiene la sección «Obsoleto» con el plazo (1.10: el plazo era la 1.09, tres versiones después de la 1.06, pero la 1.09 no la retira). Al retirarla hay que quitar también el `Init` que registra la función Twig, la vista `OkoPermisosAvisoObsoletos` y el gancho `MenuTemplate_HeadEnd`.

## Retirada (2.0)

Se quitaron `Lib/PermisosEspeciales`, la función Twig `okopermisosAvisarObsoletos` y el espacio de nombres `@OkoPermisosAviso` que registraba el `Init`, la vista `OkoPermisosAvisoObsoletos`, el gancho `Extension/View/MenuTemplate_HeadEnd`, la constante `AJUSTES`, `Test/main/PermisosEspecialesObsoletaTest.php` y las traducciones `okopermisos-obsoleto-*`. Antes de retirarla se midió que nada fuera de OkoPermisos la llamaba en las instalaciones conocidas. Un plugin que todavía la llame desde su `Init` vuelve a tumbar la instalación con `Class not found`, que es el riesgo que esta decisión aplazó: el README lo dice en «Obsoleto».

`MyFiles/okopermisos-obsoleto.json`, si una instalación llegó a escribirlo, se queda: no lo lee nadie.
