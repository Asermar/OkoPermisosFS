<p align="center">
  <a href="#changelog"><img alt="Versión" src="https://img.shields.io/badge/Versi%C3%B3n-2.0-blue?style=for-the-badge"/></a>
  <img src="https://img.shields.io/badge/FacturaScripts-≥%20v2026.7-1f4e79?style=for-the-badge" alt="FacturaScripts"/>
  <img src="https://img.shields.io/badge/PHP-≥%208.1-777bb4?style=for-the-badge" alt="PHP"/>
  <a href="#licencia"><img src="https://img.shields.io/badge/licencia-LGPL--3.0--or--later-green?style=for-the-badge" alt="licencia"/></a>
</p>

# OkoPermisos

**Explica los permisos de FacturaScripts.** Lo único que cambia son los grupos de un usuario, para darle
los mismos que a otro.

En FacturaScripts los permisos vienen **sólo** de roles —no hay tabla usuario–página— y la interfaz
muestra los accesos *de un rol* o los roles *de un usuario*, nunca el cruce. Eso deja sin responder la
pregunta que bloquea cualquier limpieza: **si quito este acceso de este rol, ¿alguien lo pierde de
verdad, o lo tiene también por otro?**

Funciona con los dos motores de base de datos que admite FacturaScripts: **MySQL/MariaDB y PostgreSQL**.
Requiere **FacturaScripts 2026.7** o posterior: es la primera que firma el token de los formularios, la
defensa contra CSRF que hace falta ahora que el plugin escribe grupos de usuario (0008). Con un core
anterior, quédate en la **1.09**, que no escribe nada.

La firma sólo protege si el `config.php` tiene una **`FS_APP_KEY`** de al menos 32 caracteres. Sin ella,
FacturaScripts deriva la clave de la carpeta de instalación y de los datos de conexión a la base, que se
pueden adivinar, y entonces OkoPermisos enseña la comparación pero **no cambia ningún grupo**, y avisa de qué
falta. La página de actualizaciones del core propone la línea que hay que añadir, y desde la 2026.72 la
escribe ella misma en una visita normal si `config.php` se puede escribir **y la línea no existe**; si existe
con un valor corto o vacío, sólo la propone, y hay que sustituirla a mano. **Una vez puesta, la clave no se
cambia**: con ella se firman, por ejemplo, los enlaces permanentes a ficheros, y se cifran los secretos que
guardan el core o los plugins; cambiarla los invalida.

## Funcionalidades

Todo vive en **un solo panel**, *Administración → Permisos* (`AdminPermisos`), con una entrada lateral
por listado: permisos efectivos, impacto de quitar, administradores, permisos especiales, vista del
menú, comparar usuarios, usuarios y roles.

### Permisos efectivos
- Lo que un usuario puede hacer de verdad, con **qué roles** se lo conceden y **cuántos**.
- Una fila por usuario y página, y la columna **«Tiene acceso»** dice si entra. Arranca filtrando las
  que sí —lo concedido—; con «no» o «todos» sale también lo que le falta. «Visible en el menú» dice si
  la página le sale en **su** menú: hace falta que sea de menú y que tenga acceso.
- Un administrador tiene acceso a todo, como en FacturaScripts, y su columna de roles lo marca con
  «(admin)»; los demás permisos de la fila siguen siendo los de sus roles.
- Los flags agregados por su valor **más permisivo**: un rol restrictivo no restringe si otro concede.
  «Sólo lo suyo» va al revés, como en el core: basta un rol con la restricción para que aplique.
- Distingue **entrar** de **escribir**, que en el core se confunden con facilidad.
- Incluye las páginas que no salen en ningún menú —las fichas—, que son la mayoría y las que cortan la
  navegación cuando faltan.

> **Sólo lectura no impide exportar.** `RoleAccess::clear()` pone `allowexport` e `allowimport` a
> `true`, así que un acceso creado sin tocar esos flags deja sacar los datos aunque no deje
> modificarlos, y es fácil que haya accesos así sin que nadie lo decidiera. Por eso las cuatro columnas
> se muestran por separado y no se resumen en «lectura / escritura».

### Nombres de página legibles
- En «Permisos efectivos» e «Impacto de quitar», la página se muestra con el prefijo de acción al final
  y el controlador real entre paréntesis: `ConfigEmail` se lee «EmailConfig (ConfigEmail)» y `ListUser`
  «UserList (ListUser)». Así lo que trata de lo mismo sale junto al ordenar, y el nombre que se concede en
  la ficha del rol sigue a la vista. El buscador casa por el nombre real.
- Los prefijos que se giran son **una lista de la instalación**, en *Administración → Panel de control →
  OkoPermisos*: por defecto `List, Edit, Config, Report, Admin, Send, New, Export, Import`. Añadir uno es
  una opción de configuración, no una versión nueva. Un prefijo sólo gira si detrás viene una mayúscula,
  y un valor que no sea sólo letras se ignora y se avisa.
- El orden por defecto de «Permisos efectivos» usa la misma lista: por menú y, dentro, por entidad —el
  nombre sin el prefijo— y sus prefijos en orden alfabético.

### Vista del menú
- El menú **tal como lo vería un usuario**, con el aspecto del menú real: la barra, los desplegables y
  el icono de cada página. Usa las clases del propio FacturaScripts, así que sigue al tema instalado.
- En el **orden real**, que no es el evidente: el core ordena por el título ya *traducido*, no por la
  clave de la página.
- Se abre desde «Permisos efectivos» llevándose el usuario que esté filtrado.
- Los paneles **quedan fijados** y caben varios a lo ancho, para comparar dos menús de un vistazo. Es
  lo único que se aparta del menú real, donde abrir uno cierra el anterior.
- Lo que **no** tiene sale atenuado al lado: la pregunta que trae aquí es doble, «qué ve» y «qué le
  falta», y un árbol con sólo lo concedido responde la mitad.
- Cada entrada lleva sus etiquetas —lectura, exportar, importar, escritura, borrado, sólo lo suyo— y
  los roles por los que le llega.
- Si el usuario es administrador lo avisa: el árbol no describe lo que ve —lo ve todo— sino lo que le
  quedaría **sin** el flag.

### Impacto de quitar
- Por cada acceso de cada rol: cuántos usuarios lo tienen y **cuántos lo perderían**, con sus nombres.
- Un `0` en «lo perderían» señala un acceso **redundante**: se puede quitar sin que nadie lo note.
- Los administradores no cuentan: para ellos el acceso es total pase lo que pase en los roles.

### Administradores
- Quiénes tienen el flag `admin` y qué les quedaría sin él, que es el único permiso ajeno a los roles.

### Comparar usuarios y copiar grupos
- Los **grupos de dos usuarios lado a lado**, origen y destino, con lo que le falta al destino y lo que le
  sobra respecto al origen. La comparación es un enlace: se puede compartir y abrirla no cambia nada.
- Desde ahí, un administrador puede:
  - **Clonar**: el destino queda con exactamente los grupos del origen. Antes pide confirmación con la
    lista de lo que se añade y lo que se quita.
  - **Añadir los que faltan**: le pone al destino los grupos del origen que no tiene, sin quitarle nada.
  - **Añadir** un grupo concreto de los que le faltan.
  - **Crear un usuario nuevo a partir de otro**: con su nick, email y contraseña, y del origen el nivel,
    la empresa, el almacén, la serie, el agente, la página de inicio, el idioma y los grupos —exactamente
    los suyos, aunque FacturaScripts añada al crearlo el grupo por defecto de Ajustes—. Nunca la
    contraseña, el email ni el permiso de administrador del origen.
- **Sin `FS_APP_KEY` en `config.php` no se escribe nada**: la comparación se sigue viendo, pero no salen
  los botones y se avisa de qué falta y de cómo se pone (ver el principio de este documento).
- **Sólo grupos, y nunca de administradores ni del propio usuario**: ni el origen ni el destino pueden ser
  administradores, nadie puede cambiar sus propios grupos desde aquí, y sólo un administrador puede
  hacerlo. Los grupos se cambian con las mismas funciones que usa FacturaScripts, y cada operación se hace
  entera o no se hace.

### Usuarios y roles
- Los listados de usuarios y roles del core, dentro del mismo panel, con su búsqueda y sus órdenes. La
  **edición sigue en el core**: una fila lleva a `EditUser` o `EditRole`, y las páginas del core no se
  tocan ni se retiran de su menú.

### Permisos especiales
- Para lo que un permiso por página no puede expresar —«desbloquear un servicio cerrado»—: **un permiso
  especial es una página de FacturaScripts** que no sale en el menú. Se concede como cualquier otra, en
  la **ficha del rol**: acceso a su página con «Permitir modificar». Sin «Permitir modificar» el acceso no
  da el permiso. El administrador lo tiene siempre.
- Cada plugin declara los suyos con un controlador que hereda de `Lib/PermisoEspecial`; aparecen y
  desaparecen con el plugin. El plugin de origen **se deriva** de la clase, no se guarda.
- La página del permiso es su **hoja**: qué permite, de qué plugin viene, quién lo tiene y por qué rol,
  y cómo se concede, con los mismos textos de la pantalla del grupo. **Se abre con acceso a
  Administración → Permisos**, no con el permiso: tenerlo no deja ver la hoja.
- La entrada **Permisos especiales** del panel los lista con un enlace a cada hoja, agrupados por la
  **familia** que declare cada uno; la ficha del rol del core también los agrupa por ella.
- El punto a controlar hace una sola llamada, y una negativa **dice qué permiso falta** y que lo concede
  un administrador en la ficha del rol. Sin usuario en sesión —cron, API— se niega.
- Como son páginas, **Permisos efectivos** e **Impacto de quitar** los enseñan sin más, y la **Vista del
  menú** los agrupa en un nodo propio, con su estado para el usuario elegido.

- Cómo se registra uno y cómo se usa, con ejemplos: ver «Permisos especiales en un plugin», abajo.

## Permisos especiales en un plugin

### Registrar un permiso

1. El plugin declara la dependencia en su `facturascripts.ini`:

   ```ini
   require = 'OkoPermisos'
   ```

2. Un controlador por permiso, en su `Controller/`, que hereda de la clase **del plugin** OkoPermisos —no
   de la de `Dinamic`, que el despliegue aún no habría copiado—. El nombre de la clase es el de la página:
   cabe en 40 caracteres.

   ```php
   namespace FacturaScripts\Plugins\MiPlugin\Controller;

   use FacturaScripts\Core\Tools;
   use FacturaScripts\Plugins\OkoPermisos\Lib\PermisoEspecial;

   class PermisoReabrirParte extends PermisoEspecial
   {
       // obligatorio: la clave de traducción del título, que va a pages.title (50 caracteres)
       protected function titulo(): string
       {
           return 'permiso-reabrir-parte';
       }

       // opcional: la clave de traducción de su familia, que va a pages.submenu (20 caracteres)
       protected function familia(): string
       {
           return 'partes';
       }

       // opcional: qué permite, en una frase
       public function descripcion(): string
       {
           return Tools::trans('permiso-reabrir-parte-desc');
       }

       // opcional: filas «etiqueta → valor» para la hoja del permiso
       public function detalles(): array
       {
           return [['etiqueta' => Tools::trans('plazo'), 'valor' => '30 días']];
       }
   }
   ```

3. Las claves en el `Translation/es_ES.json` del plugin: `permiso-reabrir-parte` y, si las hay, la de la
   descripción (`permiso-reabrir-parte-desc`) y la de la familia (`partes`).
   - **La familia agrupa los permisos**: en la entrada **Permisos especiales** del panel, por su traducción
     y con los que no tienen familia al final; en la hoja del permiso sale como una fila más; y en la
     ficha del rol (`EditRole`, del core) las filas de una familia salen seguidas y con el prefijo
     « » familia » ». El core ordena allí por la **clave**, no por la traducción, y los que no tienen
     familia van primero, así que el orden de los grupos puede no ser el mismo que en el panel.
   - **Como mucho 20 caracteres** (`PermisoEspecial::FAMILIA_MAX`), que es lo que cabe en `pages.submenu`.
     Una clave más larga **no se recorta**, porque recortada ya no traduce: el permiso se da de alta sin
     familia y sale un aviso, en el despliegue y al abrir su hoja, que dice qué clave hay que acortar.
4. **El despliegue da de alta la página** (Reconstruir, o al activar o actualizar el plugin), fuera de todo
   menú y bajo el de permisos especiales. Desactivar el plugin la retira.
5. Se concede en la **ficha del rol**, pestaña de reglas: acceso a la página **con «Permitir modificar»**.
   Sin esa casilla el acceso no da el permiso. La hoja del permiso no depende de él: se abre con acceso a
   **Administrador → Permisos**.

### Nombrar el permiso

Las cuatro formas dan lo mismo al ejecutar: OkoPermisos se queda con lo que va tras la última `\`. La
clase del permiso se nombra por el namespace **de su plugin**, nunca por `Dinamic`. Y `::class` sólo
compone el nombre, **no carga la clase**: nombrar un permiso de otro plugin no crea dependencia al
ejecutar.

```php
// (a) un use por permiso
use FacturaScripts\Plugins\MiPlugin\Controller\PermisoReabrirParte;
PermisoEspecial::exigir(PermisoReabrirParte::class);

// (b) un use por PLUGIN, con alias: la recomendada cuando se usan varios
use FacturaScripts\Plugins\MiPlugin\Controller as MiPlugin;
PermisoEspecial::exigir(MiPlugin\PermisoReabrirParte::class);
PermisoEspecial::exigir(MiPlugin\PermisoAnularParte::class);

// (c) el nombre completo, sin use
PermisoEspecial::exigir(\FacturaScripts\Plugins\MiPlugin\Controller\PermisoReabrirParte::class);

// (d) el nombre corto, como texto
PermisoEspecial::exigir('PermisoReabrirParte');
```

| forma | ¿marca phpstan una errata? |
|---|---|
| (a) `use` de la clase | sí, donde se usa |
| (b) `use` del namespace con alias | sí |
| (c) nombre completo | sí |
| (d) texto | **no**: la errata sólo aparece al ejecutar, como permiso no instalado |

Con una errata, las cuatro **niegan** al ejecutar, también al administrador: un permiso que no está
instalado no deja pasar a nadie.

### Comprobar el permiso

La clase se llama por `Dinamic`, como cualquier otra del ERP:

```php
use FacturaScripts\Dinamic\Lib\PermisoEspecial;
use FacturaScripts\Plugins\MiPlugin\Controller as MiPlugin;
```

- **`exigir()`** — niega y deja el aviso con el motivo. Es la del punto a controlar, en el modelo antes de
  escribir:

  ```php
  if ($reabre && false === PermisoEspecial::exigir(MiPlugin\PermisoReabrirParte::class)) {
      return false;
  }
  ```

- **`puede()`** — sólo pregunta, sin avisar: para decidir qué se pinta.

  ```php
  $mostrarAnular = PermisoEspecial::puede(MiPlugin\PermisoAnularParte::class);
  ```

- **`motivo()`** — el texto de por qué no, o cadena vacía si puede: para ponerlo en la propia pantalla.
- **`$user`** — las tres aceptan un usuario como último argumento; sin él, preguntan por el de la sesión.
  **Sin usuario en sesión —cron, workers, API— niegan.**

  ```php
  PermisoEspecial::puede(MiPlugin\PermisoReabrirParte::class, $otroUsuario);
  ```

- **`existe()`** — si están instalados **todos** los permisos que se le pasan: para el plugin que depende
  de permisos de otro. Sin argumentos da `true`.

  ```php
  // Init.php del plugin que usa permisos de MiPlugin
  use FacturaScripts\Core\Tools;
  use FacturaScripts\Plugins\OkoPermisos\Lib\PermisoEspecial;
  use FacturaScripts\Plugins\MiPlugin\Controller as MiPlugin;

  public function update(): void
  {
      if (false === PermisoEspecial::existe(MiPlugin\PermisoReabrirParte::class, MiPlugin\PermisoAnularParte::class)) {
          Tools::log()->warning('faltan-permisos-de-miplugin');
      }
  }
  ```

**Dentro de un `Init`** se llama a la clase **del plugin** (`Plugins\OkoPermisos\Lib`), no a la de
`Dinamic`: el core ejecuta los `Init` antes que el controlador, y en una instalación sin desplegar
`Dinamic` todavía no existe. **En un `Init` se usa `existe()`**, que funciona ahí. `puede()` y `exigir()`
niegan por falta de sesión; y con un `$user` explícito necesitan `Dinamic`, porque `User::can()` del core
la usa: sin desplegar lanzan un `Error` en vez de contestar.

## Puntos de extensión

Otro plugin puede pintar algo suyo **junto a cada permiso** en las vistas de OkoPermisos, sin que
OkoPermisos lo conozca. Usa el mecanismo del core, `getIncludeViews()`: basta con poner un fichero
en el `Extension/View/` del plugin, con el nombre del hueco. No hace falta declarar dependencia, y si
el plugin se desactiva, su fichero deja de pintarse.

| fichero en `Extension/View/` | dónde sale | `hueco.nick` | `hueco.tiene` |
|---|---|---|---|
| `OkoPermisosVistaDelMenu_pagina.html.twig` | en cada página del menú del usuario elegido, concedida o no | el usuario elegido | si tiene acceso a la página |
| `OkoPermisosVistaDelMenu_especial.html.twig` | en cada permiso especial del mismo usuario | el usuario elegido | si tiene el permiso (`update` en su página) |
| `OkoPermisosIndice_permiso.html.twig` | en cada fila del índice de permisos especiales, junto al título | `null` | `null` |
| `OkoPermisosHoja_titular.html.twig` | en cada usuario de «quién lo tiene», en la hoja del permiso | ese usuario | `true` |
| `OkoPermisosHoja_permiso.html.twig` | una vez por hoja, debajo de cómo se concede | `null` | `null` |

**El contrato es la variable `hueco`**, y en todos los huecos tiene las mismas tres claves:

- **`hueco.pagina`** — el nombre de la página del permiso (`EditCliente`, `PermisoAnularParte`…), siempre
  como cadena.
- **`hueco.nick`** — el usuario del que habla esa línea, o `null` donde la vista no habla de ninguno.
- **`hueco.tiene`** — si ese usuario lo tiene, o `null` donde no hay usuario.

**Lo que pinte un hueco lo ve quien tenga acceso a `AdminPermisos`**, que no tiene por qué ser
administrador: el acceso al panel se concede por rol, como cualquier otra página.

El fichero ve también las variables de la propia vista, porque Twig hereda el contexto en un `include`.
**No forman parte del contrato**: sus nombres y su forma son internos y pueden cambiar sin aviso.

Un ejemplo, que marca en el menú del usuario las páginas que tiene:

```twig
{# Plugins/MiPlugin/Extension/View/OkoPermisosVistaDelMenu_pagina.html.twig #}
{% if hueco.tiene %}
    <span class="badge bg-info">{{ trans('mi-plugin-marca') }}</span>
{% endif %}
```

Los huecos son **por permiso**, así que sale una vez por línea. Dos plugins que rellenen el mismo hueco
salen los dos, en el orden del core: un tercer trozo numérico en el nombre lo cambia
(`OkoPermisosHoja_titular_20.html.twig`; sin él vale 10).

**El plugin dueño de un permiso tiene además su propia vía**: `detalles()` (ver «Permisos especiales en
un plugin»). Los huecos son para los demás plugins.

Las listas de las demás pestañas —«Permisos efectivos», «Impacto de quitar»— son vistas XML del core y
**no tienen huecos**.

## Lo que NO hace, a propósito

- **No escribe accesos de grupos.** La limpieza se hace con el panel de roles del core; una pantalla que
  escriba permisos puede dejar a su dueño fuera de su instalación. Los permisos especiales tampoco: se
  conceden en la ficha del rol. Lo único que escribe son los **grupos de un usuario** no administrador
  (ver «Comparar usuarios y copiar grupos»), y lo hace una página aparte, nunca el panel: sus tres
  acciones de escritura —borrar, editar y crear— están cerradas **en el controlador**, no únicamente
  ocultas en la interfaz, porque el core decide la escritura por la pestaña que nombra la petición y no
  por lo que la pantalla enseñe.
- **No dice «esto no se usa».** No se puede saber: `logs` registra escrituras, logins y errores, no
  navegación, así que medir «páginas visitadas» ahí cuenta como sin usar cualquier permiso de lectura
  ejercido con normalidad. Esta herramienta responde por **redundancia**, que es exacta.
- **No crea tablas.** Lee `roles`, `roles_access`, `roles_users`, `users` y `pages`, todas del core, y
  sólo escribe en `roles_users` y, al crear un usuario a partir de otro, en `users`. Su
  único ajuste es la lista de prefijos de acción (ver «Nombres de página legibles»), que se guarda con la
  pantalla de ajustes del core, en un grupo propio.

## Obsoleto

### `Lib/PermisosEspeciales` — retirada en la 2.0

- **Qué era**: la API vieja de permisos especiales (`registrar()` en el `Init`, `puede()`, `exigir()`,
  `motivo()`, `registrados()`, `rolDe()`, `plugin()`, `olvidar()` y la constante `AJUSTES`). Se quitó en la
  1.04 y volvió en la 1.06 como esqueleto obsoleto: conservaba las firmas, negaba a todos salvo al
  administrador y avisaba en el gestor de plugins y en el canal `okopermisos-obsoleto` del registro.
- **Se retiró**: en la 2.0, con su aviso (la función Twig que registraba el `Init`, la vista
  `OkoPermisosAvisoObsoletos` y el gancho `Extension/View/MenuTemplate_HeadEnd`). Estaba anunciada para la
  1.10. Un plugin que todavía la llame desde su `Init` tumba la instalación con un
  `Class "…\Lib\PermisosEspeciales" not found`: hay que actualizarlo **antes** de instalar la 2.0.
- **La sustituye**: `Lib/PermisoEspecial`. Cada permiso es un controlador que hereda de ella, y el punto a
  controlar llama a `PermisoEspecial::exigir(MiPermiso::class)`; ver «Permisos especiales en un plugin».
  Las concesiones del diseño anterior —el ajuste `okopermisos`, un rol por código— las convierte el plugin
  dueño con una migración propia.

## Changelog

### v2.0

> **Al actualizar, dos cosas pueden pararte, y las dos hay que mirarlas ANTES de instalar.**
>
> **1. Si otro plugin tuyo llama a `Lib\PermisosEspeciales` desde su `Init`, actualízalo primero.**
> Esta versión retira esa API y la llamada tumba la instalación con un `Class "…\Lib\PermisosEspeciales"
> not found`. La sustituye `Lib/PermisoEspecial`; cómo se pasa de una a otra está en «Obsoleto».
>
> **2. Pon una `FS_APP_KEY` en tu `config.php` si no la tienes.** Sin ella el plugin se instala y
> funciona, pero **no cambia ningún grupo**: enseña la comparación y avisa de lo que falta. No es una
> restricción de producto, es que sin clave la defensa contra CSRF no defiende.
>
> No hay migración, y los permisos concedidos no se tocan.

- **Pestaña «Comparar usuarios»**: los grupos de dos usuarios lado a lado, con lo que le falta al
  destino y lo que le sobra. Desde ahí un administrador puede **clonar** los grupos del origen,
  **añadir sólo los que faltan**, añadir **uno concreto**, o **crear un usuario nuevo a partir de otro**.
  **Por qué**: hasta aquí el plugin sólo explicaba, y la pregunta que seguía sin respuesta era la de
  después —«pues ponle a éste lo mismo que a aquél»—, que había que resolver a mano rol por rol,
  que es justo donde se cuela el permiso de más.
- **Cada operación se hace entera o no se hace.** Va en una transacción, usa las mismas funciones que
  FacturaScripts y **un `commit()` que falla se trata como fallo**, con su `rollback()` detrás.
  **Por qué**: en MySQL un `commit()` fallido deja la conexión dentro de la transacción, así que darlo
  por bueno dejaría a medias un cambio de permisos — el peor sitio para quedarse a medias.
- **Guardas de quién puede y sobre quién**: sólo un administrador escribe; ni el origen ni el destino
  pueden serlo; y nadie cambia sus propios grupos desde aquí. **Por qué**: el flag de administrador no
  viene de grupos, así que clonar los de un admin daría una copia que parece igual y no lo es; y la
  regla de que uno no se toca a sí mismo es la que impide quedarse fuera de su propia instalación.
- **Crear un usuario a partir de otro** copia el nivel, la empresa, el almacén, la serie, el agente, la
  página de inicio, el idioma y **exactamente los grupos del origen** —aunque FacturaScripts añada al
  crearlo el grupo por defecto de Ajustes—. Nunca la contraseña, el email ni el permiso de
  administrador. **Por qué**: «dale lo mismo que a éste» tiene que significar eso y no «eso y además lo
  que diga Ajustes», o el usuario nuevo nace con un acceso que nadie pidió.

#### Cambios que rompen

- **Retirada la API obsoleta `Lib/PermisosEspeciales`.** La sustituye `Lib/PermisoEspecial`, donde cada
  permiso es un controlador y el punto a controlar llama a `PermisoEspecial::exigir(MiPermiso::class)`.
  **Por qué ahora**: se quitó en la 1.04, volvió en la 1.06 como esqueleto que negaba a todos salvo al
  administrador y avisaba una vez al día, y su retirada estaba anunciada para la 1.10. **No ha habido
  ninguna 1.10**: este salto a la 2.0 la cumple y la pasa, así que la API vivió avisando cuatro
  versiones en vez de las tres del plazo. Con ella se van su aviso en el gestor de plugins, la función
  Twig que lo pintaba y el gancho del menú. **Un plugin que aún la llame desde su `Init` tumba la
  instalación entera**, porque el core no recoge los errores del `Init` de un plugin.
- **Ahora hace falta FacturaScripts 2026.7 o posterior** (antes 2026). **Por qué**: es el primer core
  que **firma** el token de los formularios (`AppKey::sign`); hasta la 2026.65 era un `sha1` de una
  semilla adivinable, que es la vulnerabilidad GHSA-jrgg-j699-qm3h. Mientras el plugin sólo explicaba,
  un token débil no daba para nada; desde que escribe grupos de usuario, sí. Y el `SameSite=Lax` que
  la 2026.3 puso en la cookie **no basta como sustituto**: sólo se aplica al iniciar sesión, así que
  una sesión abierta antes conserva su cookie sin ese atributo hasta un año. **Con un core anterior,
  quédate en la 1.09**, que no escribe nada y sigue explicando igual.
- **Sin una `FS_APP_KEY` válida en `config.php`, OkoPermisos no cambia grupos.** Enseña la comparación,
  oculta los botones y dice qué falta. **Por qué**: si la clave no está, FacturaScripts la deriva de la
  carpeta de instalación y de los datos de conexión a la base —cosas que se pueden adivinar—, y con una
  clave adivinable el token se puede **falsificar desde otro sitio**, que es exactamente el ataque del
  que la firma protege. Una firma que se puede imitar no es una firma. La página de actualizaciones del
  core propone la línea, y **desde la 2026.72 la escribe ella misma** en una visita normal si
  `config.php` se puede escribir y la línea **no existe**; si existe con un valor corto o vacío, sólo la
  propone y hay que sustituirla a mano. **Una vez puesta, la clave no se cambia**: con ella se firman
  los enlaces permanentes a ficheros y se cifran secretos del core y de los plugins, y cambiarla los
  invalida.

### v1.09
- **«Sólo lo suyo» se calcula como lo calcula el core**: basta con que **uno** de los roles del usuario
  tenga la restricción en esa página para que «Permisos efectivos» y la «Vista del menú» la marquen.
  **Por qué**: el plugin la agregaba con `MIN()`, así que sólo la marcaba si la tenían **todos** los
  roles del usuario, mientras que el core las combina con un O lógico
  (`ControllerPermissions::applyAccessRules`). Un usuario con un rol restringido y otro sin restringir
  salía aquí como no restringido y en el core lo estaba — es decir, el plugin decía lo contrario de lo
  que hace el programa que explica. Lo fija un test que cae al volver al `MIN()`, en los dos motores.
- **El plugin deja de cambiar textos del core**: con OkoPermisos activo, «Grupos» se leía «Roles» y
  «Nombre de página» se leía «Página» **en toda la aplicación**, no sólo en sus pantallas. **Por qué**:
  su `Translation/es_ES.json` definía `roles`, `pagename` y `title`, que son claves del core, y las
  traducciones de un plugin se juntan con las del core. Se han borrado las tres, y la pestaña del panel
  y el mensaje de cómo se concede un permiso especial dicen el texto del core. Lo vigila un test que cae
  si se restaura `roles`.
- **La «Vista del menú» vuelve a fijar sus paneles**: el `custom.css` del core declara
  `.dropdown-menu { position: absolute !important }`, y ese `!important` anulaba la clase
  `position-static` con la que el panel se quedaba en su sitio. Medido en Chrome a 1600 px de ancho con
  tres menús abiertos: los paneles medían 1585 px y se solapaban entre sí y con «Permisos especiales»,
  y la página se iba a 2720 px; con el arreglo, 426 px cada uno, sin solaparse, y la página se queda en
  1585 px.
- **La API obsoleta `Lib/PermisosEspeciales` se retira en la 1.10, no en la 1.09**, como anunciaban el
  README y su `@deprecated`. **Por qué**: la 1.09 es un arreglo, y un arreglo no se mezcla con un cambio
  que puede romper a otros plugins. Los changelogs ya publicados que anunciaban la 1.09 no se tocan: son
  lo que se dijo entonces.

  **Al actualizar**: no hay migración ni dependencia nueva, y los permisos concedidos no se tocan.

### v1.08
- **La Vista del menú ya no dice que un acceso sin «Permitir modificar» deja ver la hoja del permiso**:
  lo marca como **acceso sin efecto**, que no da el permiso. Medido con sesiones reales: ese usuario
  recibe un 403 en la hoja, que se abre con acceso a **Administrador → Permisos**. El campo `solo_hoja`
  de `MenuDelUsuario::especiales()` pasa a `acceso_sin_efecto` por lo mismo; el cálculo no cambia.
- **La ayuda de «Permisos especiales» y el aviso de permiso denegado nombran la casilla como la ficha
  del rol**, «Permitir modificar» —sale de `Tools::trans('allow-update')`, así que sigue a la traducción
  de la instalación—, y la ayuda dice además que la hoja se abre con acceso a **Administrador → Permisos**.
- **La documentación ya no promete al plugin dueño de un permiso una plantilla propia para su hoja**:
  `run()` pinta siempre `OkoPermisosHoja.html.twig` y `Response::view()` la envía en el acto, así que en
  la v1.07 no había forma de elegir otra. Lo corrigen el README, el docblock de `detalles()` y la
  cabecera de la plantilla. `detalles()` sigue siendo la vía para añadir filas a la hoja.
- **«Nº de roles», «Usuarios del rol» y «Lo perderían» salen sin decimales.** Son recuentos, y
  `WidgetNumber` sin el atributo `decimal` toma los de la instalación (`FS_NF0`), así que se pintaban
  «1,00».
- **Dos guías para la forja** (carpeta `Doc`): cómo registra un plugin su propio permiso especial (Dev) y
  cómo se concede y se ve quién lo tiene (User), con capturas. No cambian el plugin ni viajan en el zip;
  se publican aparte en la forja.

  **Al actualizar**: no hay migración ni dependencia nueva, y los permisos concedidos no se tocan.

### v1.07
- **OkoPermisos funciona también con PostgreSQL.** El SQL de las vistas vale en MySQL/MariaDB y en
  PostgreSQL. **Por qué**: es lo que pidió la forja de facturascripts.com al rechazar la 1.06 —«parece
  que falla al probarlo en PostgreSQL»—.
- **El filtro por grupo de `AdminPermisos` devuelve exactamente las filas del rol elegido**: distingue
  mayúsculas, y el `_` del código de rol ya no hace de comodín. Antes usaba `LIKE` con `LOWER`, así que
  `A_B` casaba también con `AXB`.
- **Un código de rol que el core no admite ya no rompe la consulta del filtro por grupo**: no se ofrece,
  y se avisa en el registro por el canal `okopermisos-rol-no-valido`. Un código con `|` —sólo posible
  escribiendo directo en la base o con datos migrados— sacaba texto fuera de la comilla.
- **La comparación que distingue mayúsculas en MySQL/MariaDB usa `CAST(… AS BINARY)`** y no el operador
  `BINARY`, obsoleto desde MySQL 8.0.27.

  **Al actualizar**: no hay migración ni dependencia nueva —este plugin no crea tablas—, y los permisos
  concedidos no se tocan.

### v1.06
- **La API retirada en la 1.04 vuelve como esqueleto obsoleto.** `Lib/PermisosEspeciales` conserva las
  firmas, ya no registra nada y **niega a todos salvo al administrador**, y avisa —nombrando el plugin que
  hay que actualizar— en el gestor de plugins y una vez al día en el registro, canal `okopermisos-obsoleto`.
  **Por qué**: el registro se hacía desde el `Init`, y `Plugins::init()` del core no recoge los errores del
  `init()` de un plugin, así que en la 1.04 un plugin que todavía la llamara no se caía solo: tumbaba la
  instalación entera. **Se retira en la 1.09**; ver «Obsoleto».
- **Puntos de extensión en las vistas.** Otro plugin puede pintar algo suyo **junto a cada permiso** con el
  mecanismo del core (`getIncludeViews()`), sin declarar dependencia y sin que OkoPermisos lo conozca: basta
  un fichero en su `Extension/View/` con el nombre del hueco —`OkoPermisosVistaDelMenu_pagina` y
  `_especial`, `OkoPermisosIndice_permiso`, `OkoPermisosHoja_titular` y `OkoPermisosHoja_permiso`—. El
  contrato del hueco (`pagina`, `nick`, `tiene`) está en «Puntos de extensión».
- **Un permiso especial puede declarar su familia**, con `protected function familia(): string` y una clave
  de traducción de **20 caracteres como máximo**, que es lo que mide `pages.submenu`. El índice y la hoja la
  muestran, y la ficha del rol del core agrupa por ella. **Por qué**: un plugin puede declarar decenas de
  permisos especiales, y caían todos en un único grupo.
- **Se publica con licencia LGPL-3.0-or-later**: `COPYING`, la cabecera LGPL en los PHP como las del core, y
  la sección «Licencia» en el README.
- **`min_php = 8.1`** en `facturascripts.ini`, que el core sí comprueba al activar.
- **El README deja de prometer un aviso que no existe.** El changelog de la 1.04 decía que
  `require_min = 'OkoPermisos:1.04'` avisaría antes de instalar; es falso, porque el core no lee
  `require_min`. Ahora dice lo que hay que hacer de verdad: desactivar los plugins que usen la API vieja
  **antes** de actualizar.

  **Al actualizar**: no hay migración ni dependencia nueva —este plugin no crea tablas—. Si algún plugin
  todavía llama a `Lib/PermisosEspeciales`, actualizar ya no es urgente para que la instalación arranque,
  pero sigue siéndolo: mientras no se actualice, lo que ese permiso protegía sólo lo puede hacer el
  administrador, y en la 1.09 el esqueleto desaparece.

### v1.05
- **Seguridad: `AdminPermisos` ya no escribe nada desde ninguna pestaña.** Hasta la 1.04, un usuario con
  un rol que le diera acceso a la página y permiso de **borrar** podía, con una sola petición, borrar
  usuarios —**administradores incluidos**— desde «Vista del menú», y páginas desde «Permisos especiales».
  El panel explica los permisos y no los cambia: ahora rechaza borrar, editar y crear, lo avisa en
  pantalla y no ofrece los botones.

  **Por qué pasaba**: `PanelController` del core decide la escritura por la pestaña que **nombra la
  petición** (`activetab`), no por lo que enseña la interfaz. `deleteAction` sólo exige «borrar», el token
  y el `btnDelete` de la pestaña activa —y en una `HtmlView` ese ajuste vale `true` por omisión—, mientras
  que `editAction` e `insertAction` no miran ningún ajuste de la vista: sólo «modificar» y el token. Que
  esas dos no llegaran a escribir era una coincidencia —ninguna pestaña lee el formulario—, y dejaría de
  serlo con el primer `modalInsert`. Por eso el cierre está en las tres acciones del controlador y no en
  los ajustes de cada vista.

  **Al actualizar**: no hay migración ni dependencia nueva. Mientras no se instale, la vía es quitar
  «borrar» a los roles que tengan acceso a `AdminPermisos`.

### v1.04
- **Aviso de actualización, y rompe compatibilidad**: desaparecen `Lib/PermisosEspeciales` con su
  `registrar()`, el ajuste «okopermisos» —el rol por permiso— y su pestaña. Un plugin que los use tiene
  que pasar a declarar controladores. Y no degrada: como el registro se hacía **desde el `Init`**, al
  activar los plugins salta un `Error: Class "…\Lib\PermisosEspeciales" not found` que **nadie
  recoge** —`Plugins::init()` no envuelve el `init()` de cada plugin—, así que no se cae sólo el plugin
  que llama. FacturaScripts no comprueba la versión mínima de una dependencia, así que nada lo avisa
  antes de instalar: hay que **desactivar los plugins que usen la API vieja ANTES de actualizar**.
- **Un permiso especial es una página de FacturaScripts.** El plugin lo declara con un controlador que
  hereda de `Lib/PermisoEspecial`, se concede en la **ficha del rol** con «Permitir modificar», y se comprueba
  con `PermisoEspecial::exigir()`, `puede()` o `motivo()`. El cambio de fondo es dejar de tener
  mecanismo propio: como es una página, el core ya sabe concederla, comprobarla y ocultarla, y todas
  las vistas la enseñan sin código especial.
- **`PermisoEspecial::existe()`** comprueba que estén instalados los permisos especiales de los que
  depende un plugin. Funciona también desde el `Init` de otro plugin antes del primer despliegue, que
  es donde `Dinamic` todavía no existe y las otras dos formas de preguntar no sirven.
- **Índice «Permisos especiales»** dentro del panel Permisos, sólo para administradores, y una **hoja
  por permiso**: qué permite, de qué plugin viene, quién lo tiene y por qué rol, y cómo se concede. La
  hoja se abre con acceso al panel, no con el permiso: tenerlo no deja verla.
- **«Tiene acceso»**, columna y filtro en «Permisos efectivos», arrancando en «sí» y delante de
  «Visible en el menú». Con «no» o «todos» sale también lo que **falta**, que es la otra mitad de la
  pregunta. Y «Visible en el menú» pasa a ser del **usuario**: que la página salga en su menú y que
  además tenga acceso.
- **La columna «Página» enseña el nombre que se lee y el técnico**, «EmailConfig (ConfigEmail)», en
  efectivos y en impacto. Los prefijos que se separan son **configurables** —por defecto `List`,
  `Edit`, `Config`, `Report`, `Admin`, `Send`, `New`, `Export` e `Import`—, así que añadir uno es una
  opción de la instalación y no una versión nueva. Un prefijo no válido **se avisa** en vez de
  descartarse en silencio.
- **El README explica cómo se registra un permiso especial**, con ejemplos de cada forma de nombrarlo y
  de comprobarlo.
- **Orden por defecto «Menú y página»**: menú, submenú, entidad y prefijo. Se retira el orden
  alternativo, que duplicaba éste.
- **La «Vista del menú» enseña los permisos especiales** con su estado para el usuario elegido.
- **El mensaje de cómo se concede un permiso** usa los textos de la pantalla del grupo, para que la
  negativa y lo que se ve al conceder digan la misma frase.
- **`min_version` sube a 2026**: el plugin usa `Core\Template\JoinModel`.

**Comprobado antes de etiquetar, en una copia con base de datos propia y el entorno de pruebas
rehecho desde cero**: `main` **49 de 49**, 499 aserciones, en 11,6 s. **Control del cambio**: con
`PermisoEspecial::existe()` devolviendo siempre `true` caen **5**, y son justo las suyas
—`testNoExisteUnPermisoSinInstalar`, `testUnaPaginaCualquieraNoExisteComoPermiso`,
`testExisteExigeQueEstenTodos`, `testFuncionanSinDinamic` y `testLasCuatroFormasDeNombrarUnPermiso`—;
al deshacer la mutación vuelven las 49. Y la **incompatibilidad de arriba está medida, no supuesta**:
con un plugin que todavía llame a `PermisosEspeciales::registrar()` desde su `Init`, construir el
esquema de pruebas muere con ese `Error` y no llega a montarse nada.

### v1.03
- **Aviso de actualización**: las páginas `ListPermisoEfectivo`, `PermisosEspeciales` y `VistaDelMenu`
  dejan de existir. Los accesos de rol concedidos a ellas quedan **huérfanos** —`roles_access` no tiene
  clave ajena a `pages`, así que nada lo avisa— y hay que volver a concederlos sobre `AdminPermisos`. A
  los administradores no les afecta.
- **Un solo panel, `AdminPermisos`**, con una entrada lateral por listado: permisos efectivos, impacto
  de quitar, administradores, permisos especiales, vista del menú, usuarios y roles. Las tres entradas
  de menú anteriores desaparecen. Se llama `Admin…` y no `List…` por la convención del framework: un
  panel de administración hecho de listas es `Admin…`, como `AdminCRM` o `AdminPlugins`.
- **Usuarios y roles** del core se listan dentro del panel, con su búsqueda y sus órdenes. La edición
  sigue en `EditUser` y `EditRole`, adonde lleva cada fila, y las páginas del core no se tocan.
- **Arreglo**: la pestaña de administradores listaba **todos** los usuarios y presentaba como
  administrador a quien no lo es. Ahora lista sólo los que tienen el flag `admin`, y se puede seguir
  buscando dentro de ella. Hacían falta dos cosas y no una: acotar en `loadData()` y desactivar la
  megabúsqueda, que llama al `loadData()` de la vista directamente y se salta el del controlador. Con
  el panel, la megabúsqueda ya no alcanza la página, y un test fija que no vuelva a llamarse `List…`.
- **Cambios de comportamiento** por ser panel, para que nadie los dé por iguales:
  - `onlyOwnerData` deja de aplicarse a estas listas: el `PanelController` del core tampoco lo aplica
    a las suyas, porque el filtro de propietario es de `ListController`.
  - La megabúsqueda ya no las alcanza: sólo consulta páginas que empiezan por `List`.
  - Quien tenga acceso al panel sin ser administrador ve **todos** los usuarios y roles, con sus
    emails, aunque no pueda editarlos sin el permiso correspondiente del core.

### v1.02
- **Permisos especiales**: un rol sin accesos cuya pertenencia **es** el permiso. Cada plugin lo
  registra desde su `Init.php` declarando el modelo o controlador al que afecta, y el punto que hay que
  controlar hace una sola llamada. Nace porque FacturaScripts no tiene permisos por campo: son por
  página, y el administrador los pasa todos.
- Página **«Permisos especiales»**: qué rol tiene cada uno. Sólo la cambia un administrador —elegir el
  rol **es** conceder el privilegio— y marca en rojo lo que no tiene rol asignado o apunta a uno
  borrado.
- El plugin de cada permiso se **deriva** del namespace de la clase, no se guarda: un nombre almacenado
  envejecería al renombrar el plugin.
- En la **Vista del menú** cada permiso especial sale junto a la página de su entidad, y los que no
  tienen página, al pie. Toda negativa dice **qué rol** hace falta, o que no hay ninguno asignado.

### v1.01
- Primera versión publicada.
- **Permisos efectivos**: el cruce usuario × página con los roles que lo conceden y cuántos son, los
  cuatro flags agregados por su valor más permisivo y `sólo lo suyo` por el más restrictivo. Nueve
  filtros, entre ellos los cuatro permisos por sí/no y el filtro por rol, que casa el código **cercado
  por comas** para que `ventas` no arrastre a `ventasconsulta`.
- **Impacto de quitar**: por cada acceso de cada rol, cuántos usuarios lo perderían de verdad. Es la
  pregunta que la interfaz del core no responde y la que decide si un acceso es redundante.
- **Vista del menú**: el menú de un usuario con el aspecto del real, con lo que no ve atenuado en su
  sitio y las etiquetas de lo que puede hacer en cada entrada.
- Las listas y las fichas salen **juntas y en el orden del menú**: una ficha se ordena por el sitio de
  su lista, no por el suyo, porque en el menú sólo aparecen las listas.
- Las tres vistas son de **sólo lectura y no clicables**: sus filas no son registros, así que no hay
  ficha que abrir.

## Licencia

Copyright (C) 2026 Oko Digital Experts, S.L.L. (Okodex)
@author Alexis Serafín <alexis@okodex.com>

Software libre bajo la **GNU Lesser General Public License v3.0 o posterior** (`LGPL-3.0-or-later`),
la misma que el core de FacturaScripts. El texto completo está en [`COPYING`](COPYING).
