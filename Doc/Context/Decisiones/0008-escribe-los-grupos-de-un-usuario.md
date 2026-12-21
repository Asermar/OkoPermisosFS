# 0008. Excepción a la 0001: se escriben los grupos de un usuario no administrador

- Fecha: 2.0, 2026-12-11
- Commits: los de la rama `feature/2.0-escribir-grupos`
- Estado: vigente

## Contexto

Dar de alta en una instalación un usuario con los mismos permisos que otro obligaba a abrir las dos fichas, comparar los grupos a ojo y copiarlos uno a uno en la del core. La 0001 decía que el plugin no escribe, por un motivo concreto: una pantalla que escribe permisos puede dejar a su dueño fuera de su propia instalación. Alexis decidió (11-dic-2026) abrir una excepción acotada que conserve ese motivo.

## Decisión

Se escriben **sólo los grupos de usuarios no administradores** (`roles_users`), y sólo desde un sitio:

- La pestaña «Comparar usuarios» de `AdminPermisos` **sigue siendo de lectura**: compara por GET y sus botones envían a otro controlador. El panel conserva `noEscribe()` en sus tres acciones.
- `OkoPermisosEscribirGrupos`, sin entrada en el menú, es **el único fichero del plugin que escribe**. Clona (el destino queda con exactamente los grupos del origen), completa (añade los que faltan), añade uno, o crea un usuario nuevo a partir de otro.
- Los grupos se tocan sólo con la API del core (`User::getRoles()`, `addRole()`, `removeRole()`), y el usuario nuevo se crea con el `save()` del core, que valida nick, email y contraseña. Criterio de Alexis: mantenerse tan cerca como sea posible del funcionamiento del core.
- Las varias escrituras de una acción van en una transacción: o quedan todas o ninguna.
- No se escriben accesos de grupos (`roles_access`) ni ninguna otra cosa.

**Las guardas que sostienen el motivo de la 0001**, todas en el controlador que escribe y antes de cualquier escritura (decididas por Alexis):

0. **Antes que ninguna, la clave de la instalación** (decidida por Alexis el 2026-12-20, tras un hallazgo de seguridad-php-fs): si el `config.php` no define `FS_APP_KEY` (`AppKey::isDerived()`), no se escribe nada, ni siquiera se valida el token, y se avisa de qué falta. Va la primera porque, sin esa clave, la guarda 1 no protege (ver el mínimo del core, más abajo).
1. El token del formulario, en cada acción.
2. Sólo un administrador ejecuta.
3. Ni el origen ni el destino pueden ser administradores: el flag no viene de grupos y un administrador no se clona.
4. Nunca sobre el propio usuario. Con las guardas 2 y 3 ya no puede alcanzarse —quien pide es administrador, y un destino administrador se niega—, pero se mantiene, antes que la 3, para que el motivo que se da sea éste.
5. Origen y destino existen y son distintos.

**El mínimo del core es 2026.7** (decidido por Alexis). Hasta la 2026.65 el token `multireqtoken` es el `sha1` de una semilla adivinable (GHSA-jrgg-j699-qm3h); desde la 2026.7 se firma con `AppKey::sign` (`Lib/MultiRequestProtection.php`), y una petición forjada desde otro sitio no puede fabricarlo **siempre que el `config.php` tenga `FS_APP_KEY`**. Sin ella, `AppKey::get()` deriva la clave de `FS_FOLDER` y de las credenciales de la base, tan adivinable como la semilla vieja, y con `action=nuevo` una web ajena podría crear una cuenta con la contraseña que quisiera. Ningún core lo cierra solo: la página de actualizaciones (`Updater`) sólo propone la línea en la 2026.7, y desde la 2026.72 la escribe en una visita normal si `config.php` se puede escribir y la constante no está definida (`defined('FS_APP_KEY') ? null : AppKey::saveToConfig()`); si la línea existe con un valor corto o vacío, sólo la propone y hay que sustituirla a mano. Por eso, sin la clave, el plugin no escribe (guarda 0): la pestaña sigue enseñando la comparación, no pinta los botones y avisa. **Una vez puesta, la clave no se cambia**: el core firma con ella los enlaces permanentes a ficheros (`MyFilesToken`), y el core o los plugins cifran con ella sus secretos (`AppKey::encrypt`); cambiarla invalida todo eso. Primero se fijó 2026.3, la primera que pone `SameSite=Lax` a las cookies de sesión, pero **no bastaba**: la cookie sólo se emite así al iniciar sesión, y una sesión abierta antes de actualizar el core conserva la cookie sin `SameSite` hasta que caduca (`cookies_expire`, un año por defecto). Con esa cookie, Firefox o Safari mandan la sesión en un POST de otro sitio, y la única barrera vuelve a ser el token. El token firmado con `FS_APP_KEY` cierra el hueco sea cual sea la cookie. **Con un core anterior a 2026.7 hay que quedarse en la 1.09**, que no escribe.

**Lo que se asume aun con `FS_APP_KEY`** (señalado por seguridad-php-fs el 2026-12-20; medido en `Lib/MultiRequestProtection.php` de la 2026.72 a la 2026.9):

- **Un token filtrado sirve para escribir durante hasta 5 horas, y cualquier número de veces.** La firma del core cubre sólo la semilla (el nick) y la hora: `validate()` acepta la hora actual y las `MAX_TOKEN_AGE = 4` anteriores, y no verifica el sufijo aleatorio, así que basta cambiarlo para que `tokenExist()` no lo vea repetido. Y el core pone tokens en URLs GET (por ejemplo, los enlaces de `AdminPlugins` y del `Updater`), que pueden acabar en el historial, en registros o en una cabecera `Referer`. Un token de un administrador vale para este escritor. Lo mitiga `SameSite=Lax` (2026.3), que no deja mandar la sesión en un POST de otra web, y es un defecto del core, no de este plugin.
- **`isDerived()` mide la longitud, no la entropía.** Una `FS_APP_KEY` de 32 caracteres o más pasa la guarda 0 aunque sea predecible, esté copiada de otra instalación o venga de una variable de entorno compartida entre instalaciones. Que la clave sea secreta y propia es cosa de cada instalación.

La pestaña consulta las mismas guardas (`Lib/GruposDeUsuario`) para no enseñar botones que se negarían; la que cuenta es la del controlador.

Del usuario nuevo se copian del origen nivel, empresa, almacén, serie, agente, página de inicio e idioma; nunca contraseña, 2FA, `logkey`, datos de sesión ni `admin`. Si el origen tiene grupos, el nuevo queda con exactamente los suyos, también quitando el grupo por defecto de Ajustes que el core pone en `User::saveInsert()`; si no tiene ninguno, se deja lo que hizo el core. Un nick que ya existe se rechaza: `save()` lo actualizaría.

**La vuelta a la pestaña es mixta**, porque el core no conserva los mensajes tras una redirección: si sale bien, vuelve al instante con `?resultado=` de una lista cerrada que la pestaña traduce, como el `save-ok` de `PanelController`; si falla, pinta los mensajes —también los del core— y vuelve sola, como `SendMail`. Esto lo decidió el asistente del plugin, con el criterio de Alexis de estar lo más cerca posible del core; se descartó un aviso diferido guardado en `Cache`, que es un mecanismo que el core no tiene.

## Consecuencias

- Quien tenga acceso al panel **ve** la comparación de cualquier par de usuarios, como ya veía usuarios y roles (0001); escribir sigue reservado al administrador.
- `OkoPermisosEscribirGrupos` es una página más de `pages` (menú `admin`, fuera del menú). Concederla por rol no da nada: la guarda de administrador se comprueba dentro.
- Una acción de escritura nueva va en ese controlador, con sus guardas; no en `AdminPermisos`.
