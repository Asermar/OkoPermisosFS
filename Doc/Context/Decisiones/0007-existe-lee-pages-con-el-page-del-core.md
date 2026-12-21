# 0007. `existe()` sale de `pages` y lee con el `Page` del core

- Fecha: 1.04 (changelog); vigente en `a55d619`
- Commits: `a55d619`
- Estado: vigente

## Contexto

El core ejecuta los `Init` por orden de activación, y `index.php` los ejecuta antes que `Kernel::run()`. Un plugin dependiente que llame a `existe()` desde su `Init` puede correr antes que el del plugin dueño (si este se reactivó) y antes del primer despliegue, cuando `Dinamic` no existe.

## Decisión

`existe()` y `motivo()` comparten `instalada()`, que lee `pages` con `FacturaScripts\Core\Model\Page` (solo `name`, `title` y `menu`, que no dependen de extensiones), no con el de `Dinamic`. No hay registro en memoria: `pages` lo escribe el despliegue y no tiene orden.

## Consecuencias

- `existe()` vale en un `Init` antes del primer despliegue; `motivo()`, `puede()` y `exigir()` contestan sin usuario (negando).
- Con un `$user` explícito sin `Dinamic` no: `User::can()` del core usa clases de `Dinamic`. Falla cerrado, pero no contesta. En un `Init`, usar `existe()`.
- Sin `Dinamic` tampoco hay traducciones y los avisos salen con la clave.
- `instalados()` sigue con el `Page` de `Dinamic`: solo la llama la pestaña del panel.
