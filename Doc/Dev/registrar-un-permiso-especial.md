Un **permiso especial** sirve para lo que un permiso por página no puede expresar: una operación concreta dentro de una pantalla, como «reabrir un parte cerrado». Con OkoPermisos, cualquier plugin puede declarar los suyos sin crear tablas ni pantallas de configuración, porque **un permiso especial es una página del programa** que no sale en el menú:

- **Tenerlo es tener «Permitir modificar» en esa página.** Se concede en la ficha del rol, como cualquier otra página. El acceso sin «Permitir modificar» no da el permiso.
- **El administrador lo tiene siempre.**
- **La página es la hoja del permiso**: qué permite, de qué plugin viene, quién lo tiene y por qué rol, y cómo se concede. Se abre con acceso a **Administrador → Permisos**, no con el permiso.

El plugin declara un controlador por permiso y, en el punto a controlar, hace una sola llamada.

## 1. Declarar el permiso

Un controlador por permiso, en el `Controller/` del plugin, que hereda de **`FacturaScripts\Plugins\OkoPermisos\Lib\PermisoEspecial`**. Se hereda de la clase **del plugin** OkoPermisos y no de la de `Dinamic`, que el despliegue podría no haber copiado todavía.

```php
namespace FacturaScripts\Plugins\MiPlugin\Controller;

use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\OkoPermisos\Lib\PermisoEspecial;

class PermisoReabrirParte extends PermisoEspecial
{
    // obligatorio: la clave de traducción del título
    protected function titulo(): string
    {
        return 'permiso-reabrir-parte';
    }

    // opcional: la clave de traducción de su familia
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

- **El nombre de la clase es el nombre de la página**, así que cabe en **40 caracteres**.
- **`titulo()`** es obligatorio y devuelve una **clave de traducción**, que se guarda como título de la página: como mucho **50 caracteres**.
- **`familia()`** agrupa los permisos. Es otra clave de traducción y admite como mucho **20 caracteres** (la constante `PermisoEspecial::FAMILIA_MAX`). Una clave más larga **no se recorta**, porque recortada ya no traduciría: el permiso se da de alta sin familia y sale un aviso que dice qué clave hay que acortar.
- **`descripcion()`** y **`detalles()`** son opcionales y se pintan en la hoja. Las filas de `detalles()` se muestran escapadas.

Las claves van al `Translation/es_ES.json` del plugin: `permiso-reabrir-parte` y, si las hay, la de la descripción y la de la familia.

**El despliegue da de alta la página** —al pulsar **Reconstruir**, o al activar o actualizar el plugin— bajo el menú `permisos-especiales` y con «mostrar en el menú» desactivado, así que no aparece en el menú de nadie. Si el plugin se desactiva, el despliegue la retira.

## 2. Nombrar el permiso

Las funciones de comprobación reciben la clase del permiso. Se nombra por el espacio de nombres **de su plugin**, nunca por `Dinamic`. OkoPermisos sólo usa lo que va tras la última `\`, así que las cuatro formas dan lo mismo al ejecutar, y `::class` sólo compone el nombre: **no carga la clase**.

```php
// (a) un use por permiso
use FacturaScripts\Plugins\MiPlugin\Controller\PermisoReabrirParte;
PermisoEspecial::exigir(PermisoReabrirParte::class);

// (b) un use por plugin, con alias: la recomendada cuando se usan varios
use FacturaScripts\Plugins\MiPlugin\Controller as MiPlugin;
PermisoEspecial::exigir(MiPlugin\PermisoReabrirParte::class);
PermisoEspecial::exigir(MiPlugin\PermisoAnularParte::class);

// (c) el nombre completo, sin use
PermisoEspecial::exigir(\FacturaScripts\Plugins\MiPlugin\Controller\PermisoReabrirParte::class);

// (d) el nombre corto, como texto
PermisoEspecial::exigir('PermisoReabrirParte');
```

Con las tres primeras, el análisis estático (phpstan) marca una errata en el nombre de la clase. Con el texto, la errata sólo aparece al ejecutar. En todos los casos, un permiso que no está instalado **se niega a todos, también al administrador**: una errata no deja pasar a nadie.

## 3. Comprobar el permiso

Fuera de un `Init`, la clase se usa por `Dinamic`, como cualquier otra del ERP:

```php
use FacturaScripts\Dinamic\Lib\PermisoEspecial;
use FacturaScripts\Plugins\MiPlugin\Controller as MiPlugin;
```

- **`exigir()`** pregunta y, si niega, deja un aviso que dice qué permiso falta y que lo concede un administrador en la ficha del rol. Es la llamada del punto a controlar, por ejemplo en el modelo antes de guardar:

  ```php
  if ($reabre && false === PermisoEspecial::exigir(MiPlugin\PermisoReabrirParte::class)) {
      return false;
  }
  ```

- **`puede()`** sólo pregunta, sin avisar: sirve para decidir qué se pinta.

  ```php
  $mostrarAnular = PermisoEspecial::puede(MiPlugin\PermisoAnularParte::class);
  ```

- **`motivo()`** devuelve el texto de por qué no, o una cadena vacía si puede: para mostrarlo en la propia pantalla.
- Las tres aceptan **un usuario** como último argumento. Sin él, preguntan por el usuario de la sesión.

  ```php
  PermisoEspecial::puede(MiPlugin\PermisoReabrirParte::class, $otroUsuario);
  ```

⚠️ **Sin usuario en sesión —cron, workers, API— el permiso se niega**, y el motivo lo dice. Si una tarea en segundo plano tiene que hacer la operación, no debe pasar por esta comprobación.

- **`existe()`** dice si están instalados **todos** los permisos que se le pasan. Es para el plugin que usa permisos declarados por otro, que así puede avisar de lo que falta. Sin argumentos devuelve `true`.

### Dentro de un `Init`

El `Init` de un plugin se ejecuta antes que el controlador, y en una instalación todavía sin desplegar `Dinamic` no existe. Por eso, en un `Init` se usa la clase **del plugin** y se llama a **`existe()`**, que funciona ahí:

```php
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

`puede()` y `exigir()` no sirven en un `Init`: no hay usuario en sesión, así que niegan, y con un usuario explícito necesitan `Dinamic`.

## 4. Depender de OkoPermisos

### Dependencia obligatoria

Si el plugin no tiene sentido sin sus permisos, se declara en su `facturascripts.ini`:

```ini
require = 'OkoPermisos'
```

OkoPermisos 2.0 necesita FacturaScripts **2026.7** o posterior, así que un plugin que lo requiera no se podrá activar en un programa anterior aunque su propio `min_version` sea menor. Con un programa anterior, la versión de OkoPermisos que se puede instalar es la 1.09, que tiene la misma API de permisos especiales.

Los controladores van en `Controller/`, como en el paso 1, y las comprobaciones se escriben tal cual.

### Dependencia opcional

Si el plugin debe funcionar también sin OkoPermisos, **no se declara en `require`**: el programa no dejaría activarlo sin él. Hacen falta tres cosas:

1. **Los permisos van en `Controller/OkoPermisos/`.** A partir de la versión **2026.65** del programa, los controladores de una subcarpeta de `Controller/` que se llama como un plugin sólo se despliegan si ese plugin está activado. Sin OkoPermisos, la clase del permiso no se carga nunca, y su padre ausente no rompe nada. El plugin tiene que pedir esa versión en su `facturascripts.ini`:

   ```ini
   min_version = 2026.65
   ```

   Ese mínimo es el del plugin dueño, que funciona sin OkoPermisos. Para que los permisos se activen hace falta además OkoPermisos, que desde la 2.0 pide FacturaScripts 2026.7.

   ```php
   namespace FacturaScripts\Plugins\MiPlugin\Controller\OkoPermisos;

   use FacturaScripts\Plugins\OkoPermisos\Lib\PermisoEspecial;

   class PermisoReabrirParte extends PermisoEspecial
   {
       protected function titulo(): string
       {
           return 'permiso-reabrir-parte';
       }
   }
   ```

2. **Se comprueba en un único punto** si OkoPermisos está activo, antes de tocar ninguna de sus clases, con **`FacturaScripts\Core\Plugins::isEnabled()`**. Por ejemplo, una clase propia del plugin a la que llaman todos los puntos a controlar:

   ```php
   namespace FacturaScripts\Plugins\MiPlugin\Lib;

   use FacturaScripts\Core\Plugins;
   use FacturaScripts\Core\Session;
   use FacturaScripts\Core\Tools;
   use FacturaScripts\Dinamic\Lib\PermisoEspecial;

   class Permisos
   {
       public static function exigir(string $clase): bool
       {
           if (Plugins::isEnabled('OkoPermisos')) {
               return PermisoEspecial::exigir($clase);
           }

           // sin OkoPermisos: en este ejemplo, sólo el administrador
           if (Session::user()->admin) {
               return true;
           }

           Tools::log()->warning('miplugin-sin-okopermisos');
           return false;
       }
   }
   ```

   El `use` de `Dinamic\Lib\PermisoEspecial` no carga la clase: sólo se carga si OkoPermisos está activo y se llega a llamarla.

3. **Qué se hace sin OkoPermisos lo decide el plugin**: dejar la operación sólo al administrador, como en el ejemplo, dejarla a todos o no ofrecerla. Lo importante es que **avise**, para que quien administra la instalación sepa que la operación no está protegida como se espera.

Desde la clase **del plugin** y en un `Init`, el mismo `Plugins::isEnabled('OkoPermisos')` va antes de llamar a `existe()`.

Algunos plugins anotan la dependencia opcional en su `facturascripts.ini` con una clave `compatible`; es sólo informativa: el programa no la lee ni comprueba nada con ella.

## Ver también

- [Conceder un permiso especial y ver quién lo tiene](../User/conceder-un-permiso-especial.md)
