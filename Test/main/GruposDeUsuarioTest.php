<?php
/**
 * This file is part of OkoPermisos plugin for FacturaScripts
 * Copyright (C) 2026 Oko Digital Experts, S.L.L. (Okodex)
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 *
 * @author Alexis Serafín <alexis@okodex.com>
 */

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\AppKey;
use FacturaScripts\Core\Base\ControllerPermissions;
use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Base\MiniLog;
use FacturaScripts\Core\Html;
use FacturaScripts\Core\Lib\MultiRequestProtection;
use FacturaScripts\Core\Response;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Controller\AdminPermisos;
use FacturaScripts\Dinamic\Controller\OkoPermisosEscribirGrupos;
use FacturaScripts\Dinamic\Model\Role;
use FacturaScripts\Dinamic\Model\RoleAccess;
use FacturaScripts\Dinamic\Model\User;
use FacturaScripts\Plugins\OkoPermisos\Lib\GruposDeUsuario;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ReflectionProperty;
use RuntimeException;

/**
 * **Comparar y escribir los grupos de un usuario** (decisión 0008).
 *
 * La pestaña «Comparar usuarios» de `AdminPermisos` sólo lee; `OkoPermisosEscribirGrupos` es lo único que
 * escribe. Todo se ejecuta por el camino real —`privateCore` con la petición en las superglobales y un token
 * de verdad—, y cada guarda se prueba violándola y comprobando que **no se escribió nada** en `users` ni en
 * `roles_users`.
 *
 * Nicks `okogrp…` con un dígito (`setPassword()` lo exige) y grupos `okogrprol…`, que barre el `tearDown`.
 */
final class GruposDeUsuarioTest extends TestCase
{
    use LogErrorsTrait;

    /** @var string|null el grupo por defecto de Ajustes antes del test, para restaurarlo */
    private $grupoPorDefecto;

    /**
     * En proceso aparte, el volcado de `LogErrorsTrait` va a stderr, y PHPUnit lo convierte en excepción y
     * TAPA el mensaje de la aserción que falló. Ahí sólo se limpia el log (como en OkoOAuth).
     */
    private bool $procesoAparte = false;

    /**
     * @description
     * **Añadir pone un solo grupo**, y sólo uno que el origen tenga y al destino le falte: no sirve para
     * dar un grupo cualquiera.
     */
    public function testAnadirPoneUnoYSoloDelOrigen(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola', 'okogrprolb'], []);
        $this->nuevoRol('okogrprolc');
        $admin = $this->nuevoUsuario('okogrpadmin1', true);

        $this->escribir($admin, ['action' => 'anadir', 'origen' => $origen->nick, 'destino' => $destino->nick, 'codrole' => 'okogrprolb']);
        $this->assertSame(['okogrprolb'], GruposDeUsuario::codigos($destino));

        $antes = $this->huella();
        $this->escribir($admin, ['action' => 'anadir', 'origen' => $origen->nick, 'destino' => $destino->nick, 'codrole' => 'okogrprolc']);
        $this->assertSame($antes, $this->huella(), 'añadió un grupo que el origen no tiene');
    }

    /**
     * @description
     * **Cada guarda, violada, deja todo como estaba**, y avisa con su motivo. Una por línea: token ausente,
     * token reutilizado, quien pide no es admin, origen admin, destino admin, destino = uno mismo, origen =
     * destino, usuario inexistente; y las del usuario nuevo.
     */
    public function testCadaGuardaNoEscribeNada(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola'], ['okogrprolc']);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        $admin2 = $this->nuevoUsuario('okogrpadmin2', true);
        $normal = $this->nuevoUsuario('okogrpnormal1', false);
        $this->darAcceso($normal, 'OkoPermisosEscribirGrupos');
        $clonar = ['action' => 'clonar', 'origen' => $origen->nick, 'destino' => $destino->nick];
        $nuevo = ['action' => 'nuevo', 'origen' => $origen->nick, 'nick' => 'okogrpnuevo1',
            'newPassword' => 'okopermisos-nuevo1', 'newPassword2' => 'okopermisos-nuevo1'];

        $casos = [
            'token ausente' => [$admin, $clonar, 'invalid-request', false],
            'no admin' => [$normal, $clonar, 'okopermisos-grupos-solo-admin', true],
            'origen admin' => [$admin, ['origen' => $admin2->nick] + $clonar, 'okopermisos-grupos-admin', true],
            'destino admin' => [$admin, ['destino' => $admin2->nick] + $clonar, 'okopermisos-grupos-admin', true],
            'destino uno mismo' => [$admin, ['destino' => $admin->nick] + $clonar, 'okopermisos-grupos-uno-mismo', true],
            'origen = destino' => [$admin, ['destino' => $origen->nick] + $clonar, 'okopermisos-grupos-mismo-usuario', true],
            'origen inexistente' => [$admin, ['origen' => 'okogrpnoexiste9'] + $clonar, 'okopermisos-grupos-no-existe', true],
            'destino inexistente' => [$admin, ['destino' => 'okogrpnoexiste9'] + $clonar, 'okopermisos-grupos-no-existe', true],
            'acción desconocida' => [$admin, ['action' => 'borrar'] + $clonar, 'okopermisos-grupos-accion-desconocida', true],
            'nuevo: no admin' => [$normal, $nuevo, 'okopermisos-grupos-solo-admin', true],
            'nuevo: origen admin' => [$admin, ['origen' => $admin2->nick] + $nuevo, 'okopermisos-grupos-admin', true],
            'nuevo: origen inexistente' => [$admin, ['origen' => 'okogrpnoexiste9'] + $nuevo, 'okopermisos-grupos-no-existe', true],
        ];

        $antes = $this->huella();
        $fallos = [];
        foreach ($casos as $caso => [$quien, $post, $motivo, $conToken]) {
            MiniLog::clear();
            $this->escribir($quien, $post, $conToken);
            if ($antes !== $this->huella()) {
                $fallos[] = $caso . ': escribió';
                $antes = $this->huella();
            }
            if (false === in_array($motivo, $this->mensajes(), true)) {
                $fallos[] = $caso . ': no avisó con ' . $motivo;
            }
        }

        $this->assertSame([], $fallos);
        $this->assertSame(['okogrprolc'], GruposDeUsuario::codigos($destino), 'control: el destino sigue igual');
    }

    /**
     * @description
     * **Clonar deja el destino idéntico al origen**: añade lo que le falta y quita lo que le sobra. Y vuelve
     * al instante a la pestaña con el mismo origen y destino y su resultado.
     */
    public function testClonarDejaElDestinoIdentico(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola', 'okogrprolb'], ['okogrprolb', 'okogrprolc']);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);

        [$controlador, $respuesta] = $this->escribir($admin, ['action' => 'clonar', 'origen' => $origen->nick, 'destino' => $destino->nick]);

        $this->assertSame(['okogrprola', 'okogrprolb'], GruposDeUsuario::codigos($destino));
        $this->assertSame('0; AdminPermisos?activetab=CompararUsuarios&origen=okogrporigen1&destino=okogrpdestino1&resultado=clonado',
            $respuesta->headers->get('Refresh'));
        $this->assertFalse($controlador->getTemplate(), 'si sale bien se vuelve sin pintar nada');
    }

    /** @description **Completar añade lo que falta y no quita nada.** */
    public function testCompletarAnadeYNoQuita(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola', 'okogrprolb'], ['okogrprolb', 'okogrprolc']);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);

        $this->escribir($admin, ['action' => 'completar', 'origen' => $origen->nick, 'destino' => $destino->nick]);

        $this->assertSame(['okogrprola', 'okogrprolb', 'okogrprolc'], GruposDeUsuario::codigos($destino));
    }

    /**
     * @description
     * **Con `FS_APP_KEY` en config.php, el escritor no da la clave por derivada.** Es la otra mitad de
     * `testElEscritorPreguntaAlCoreSiLaClaveEsDerivada`: sin ella, un `claveDerivada()` que dijera siempre
     * «derivada» pasaría en el entorno de test, que no tiene la clave. Va en proceso aparte porque la clave
     * es una constante y un `define()` no se deshace.
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testConFsAppKeyElEscritorNoLaDaPorDerivada(): void
    {
        $this->procesoAparte = true;
        if (defined('FS_APP_KEY')) {
            $this->markTestSkipped('el config.php del entorno ya define FS_APP_KEY: este caso no se puede forzar');
        }

        define('FS_APP_KEY', str_repeat('0123456789abcdef', 4));
        $this->assertFalse(AppKey::isDerived(), 'control positivo: con la constante, el core no la da por derivada');

        $controlador = new OkoPermisosEscribirGrupos('OkoPermisosEscribirGrupos');
        $this->assertFalse((new ReflectionMethod($controlador, 'claveDerivada'))->invoke($controlador));
    }

    /** @description **La página que escribe no sale en el menú.** */
    public function testElEscritorNoSaleEnElMenu(): void
    {
        $controlador = new OkoPermisosEscribirGrupos('OkoPermisosEscribirGrupos');
        $this->assertFalse($controlador->getPageData()['showonmenu']);
    }

    /**
     * @description
     * **El escritor pregunta al core si la clave es derivada**: el controlador real, sin la costura de los
     * tests, contesta lo mismo que `AppKey::isDerived()`. En el entorno de test, sin `FS_APP_KEY`, los dos
     * dicen «derivada»; el caso contrario lo prueba `testConFsAppKeyElEscritorNoLaDaPorDerivada`.
     */
    public function testElEscritorPreguntaAlCoreSiLaClaveEsDerivada(): void
    {
        $controlador = new OkoPermisosEscribirGrupos('OkoPermisosEscribirGrupos');
        $this->assertSame(AppKey::isDerived(), (new ReflectionMethod($controlador, 'claveDerivada'))->invoke($controlador));
    }

    /**
     * @description
     * **El resultado que trae la vuelta se pinta sólo si es de la lista cerrada.** Uno inventado no pinta
     * nada: la pestaña no repite texto que llegue por la URL.
     */
    public function testElResultadoDeLaVueltaEsDeUnaListaCerrada(): void
    {
        $admin = $this->nuevoUsuario('okogrpadmin1', true);

        MiniLog::clear();
        $this->panel($admin, ['activetab' => 'CompararUsuarios', 'resultado' => 'clonado']);
        $this->assertContains('okopermisos-grupos-clonado', $this->mensajes());

        MiniLog::clear();
        $this->panel($admin, ['activetab' => 'CompararUsuarios', 'resultado' => 'okopermisos-grupos-clonado']);
        $this->assertSame([], array_filter($this->mensajes(), static fn ($m) => str_starts_with($m, 'okopermisos-grupos')));
    }

    /**
     * @description
     * **La pestaña dice qué le falta y qué le sobra al destino**, con datos que distinguen los dos lados: un
     * grupo común, uno sólo del origen y uno sólo del destino. Y no escribe nada.
     */
    public function testLaPestanaComparaFaltanYSobran(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola', 'okogrprolb'], ['okogrprolb', 'okogrprolc']);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        $antes = $this->huella();

        $panel = $this->panel($admin, ['activetab' => 'CompararUsuarios', 'origen' => $origen->nick, 'destino' => $destino->nick]);

        $this->assertSame(['okogrprola', 'okogrprolb'], $panel->comparacion['origen']);
        $this->assertSame(['okogrprolb', 'okogrprolc'], $panel->comparacion['destino']);
        $this->assertSame(['okogrprola'], $panel->comparacion['faltan']);
        $this->assertSame(['okogrprolc'], $panel->comparacion['sobran']);
        $this->assertSame('', $panel->impedimento, 'un admin sobre dos no admin puede escribir');
        $this->assertSame('Rol de prueba okogrprola', $panel->descripciones['okogrprola']);
        $this->assertSame($antes, $this->huella(), 'la pestaña escribió');
    }

    /**
     * @description
     * **La pestaña no ofrece escribir si una guarda no se cumple**, y no compara con un nick que no existe.
     */
    public function testLaPestanaConsultaLasGuardas(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola'], []);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        $normal = $this->nuevoUsuario('okogrpnormal1', false);
        $this->darAcceso($normal, 'AdminPermisos');

        $panel = $this->panel($normal, ['activetab' => 'CompararUsuarios', 'origen' => $origen->nick, 'destino' => $destino->nick]);
        $this->assertSame('okopermisos-grupos-solo-admin', $panel->impedimento);
        $this->assertSame('okopermisos-grupos-solo-admin', $panel->impedimentoNuevo);

        $panel = $this->panel($admin, ['activetab' => 'CompararUsuarios', 'origen' => $admin->nick, 'destino' => $destino->nick]);
        $this->assertSame('okopermisos-grupos-admin', $panel->impedimento);

        $panel = $this->panel($admin, ['activetab' => 'CompararUsuarios', 'origen' => 'okogrpnoexiste9', 'destino' => $destino->nick]);
        $this->assertSame('', $panel->origenElegido);
        $this->assertSame([], $panel->comparacion);
        $this->assertSame('okopermisos-grupos-no-existe', $panel->impedimento);
    }

    /**
     * @description
     * **Sin `FS_APP_KEY`, la pestaña enseña la comparación pero no ofrece escribir**: no pinta ningún formulario
     * hacia el escritor —añadir, clonar, completar, usuario nuevo— y avisa de qué falta. La propiedad la decide
     * el core (`AppKey::isDerived()`), y el fragmento se pinta de verdad con el Twig del core.
     *
     * El caso contrario, que con la clave fuerte sí salgan los botones, NO se prueba: el entorno de test no
     * define `FS_APP_KEY` y forzarla exige un `define()` en proceso aparte, donde no se pinta el panel. Se
     * decidió no probarlo (asistente, 20-dic-2026); los botones con clave fuerte son los de antes de esta guarda.
     */
    public function testSinClaveFuerteLaPestanaEnsenaYNoOfreceEscribir(): void
    {
        if (false === AppKey::isDerived()) {
            $this->markTestSkipped('el entorno define FS_APP_KEY: el caso sin clave no se puede forzar aquí');
        }
        [$origen, $destino] = $this->parConGrupos(['okogrprola', 'okogrprolb'], ['okogrprolb', 'okogrprolc']);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);

        $panel = $this->panel($admin, ['activetab' => 'CompararUsuarios', 'origen' => $origen->nick, 'destino' => $destino->nick]);
        $this->assertTrue($panel->claveDerivada);
        $this->assertSame(['okogrprola'], $panel->comparacion['faltan'], 'la comparación se sigue calculando');
        $this->assertSame('', $panel->impedimento, 'control positivo: sin la clave, el par se podría copiar');

        $html = Html::render('OkoPermisosComparar.html.twig', ['fsc' => $panel]);
        $this->assertStringContainsString(Tools::trans('okopermisos-grupos-le-falta'), $html, 'control positivo: se pinta la comparación');
        $this->assertStringContainsString('okogrprolc', $html, 'control positivo: se pinta la comparación');
        $this->assertStringContainsString(Tools::trans('okopermisos-grupos-sin-clave'), $html, 'no avisa de qué falta');
        $this->assertStringNotContainsString('OkoPermisosEscribirGrupos', $html, 'ofrece escribir sin clave fuerte');
    }

    /**
     * @description
     * **Sin `FS_APP_KEY`, no se escribe nada**, sea cual sea la acción y aunque el token sea bueno: con la
     * clave derivada el token se podría falsificar desde otra web. Se avisa de qué falta. La guarda va antes
     * de validar el token, así que no lo consume: el control positivo es que ESE MISMO token, después y con
     * clave fuerte, sí escribe.
     */
    public function testSinClaveFuerteNoEscribeNada(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola'], ['okogrprolc']);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        $token = $this->token($admin);
        $par = ['origen' => $origen->nick, 'destino' => $destino->nick, 'multireqtoken' => $token];
        $antes = $this->huella();

        foreach ([
                     ['action' => 'anadir', 'codrole' => 'okogrprola'],
                     ['action' => 'clonar'],
                     ['action' => 'completar'],
                     ['action' => 'nuevo', 'nick' => 'okogrpnuevo1', 'email' => 'okogrpnuevo1@okopermisos.test',
                         'newPassword' => 'okopermisos-nuevo1', 'newPassword2' => 'okopermisos-nuevo1'],
                 ] as $accion) {
            MiniLog::clear();
            [$controlador] = $this->escribir($admin, $accion + $par, false, true);
            $this->assertContains('okopermisos-grupos-sin-clave', $this->mensajes(), $accion['action']);
            $this->assertSame('OkoPermisosEscribirGrupos.html.twig', $controlador->getTemplate(), 'el fallo se pinta');
            $this->assertSame($antes, $this->huella(), $accion['action'] . ' escribió sin clave fuerte');
        }

        $this->escribir($admin, ['action' => 'clonar'] + $par, false);
        $this->assertSame(['okogrprola'], GruposDeUsuario::codigos($destino),
            'control positivo: con clave fuerte, el mismo token escribe (la guarda no lo consumió)');
    }

    /**
     * @description
     * **Si una escritura intermedia falla, el destino queda como estaba**: se añade un grupo, se intenta otro
     * que no existe, y la transacción deshace el primero. Control positivo: sin el fallo, el primero queda.
     */
    public function testUnaEscrituraQueFallaDeshaceLasAnteriores(): void
    {
        [, $destino] = $this->parConGrupos([], ['okogrprolc']);
        $this->nuevoRol('okogrprola');
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        [$controlador] = $this->escribir($admin, []);
        $aplicar = new ReflectionMethod($controlador, 'aplicar');
        $enTransaccion = new ReflectionMethod($controlador, 'enTransaccion');

        $hecho = $enTransaccion->invoke($controlador,
            fn (): bool => $aplicar->invoke($controlador, $destino, ['okogrprola', 'okogrpnoexiste'], ['okogrprolc']));
        $this->assertFalse($hecho);
        $this->assertSame(['okogrprolc'], GruposDeUsuario::codigos($destino), 'quedó a medias');

        $hecho = $enTransaccion->invoke($controlador,
            fn (): bool => $aplicar->invoke($controlador, $destino, ['okogrprola'], ['okogrprolc']));
        $this->assertTrue($hecho, 'control positivo');
        $this->assertSame(['okogrprola'], GruposDeUsuario::codigos($destino));
    }

    /**
     * @description
     * **Si una escritura lanza, se deshace y no queda la transacción abierta**: se añade un grupo y después
     * salta una excepción. La excepción llega a quien llama, el grupo no queda y la conexión no sigue dentro
     * de una transacción que arrastraría lo que viniera después.
     */
    public function testUnaEscrituraQueLanzaDeshaceYCierraLaTransaccion(): void
    {
        [, $destino] = $this->parConGrupos([], ['okogrprolc']);
        $this->nuevoRol('okogrprola');
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        [$controlador] = $this->escribir($admin, []);
        $enTransaccion = new ReflectionMethod($controlador, 'enTransaccion');
        $db = new DataBase();

        $lanzada = null;
        try {
            $enTransaccion->invoke($controlador, function () use ($destino): bool {
                $this->assertTrue($destino->addRole('okogrprola'), 'control positivo: la escritura llega a hacerse');
                throw new RuntimeException('okogrp-lanza');
            });
        } catch (RuntimeException $excepcion) {
            $lanzada = $excepcion->getMessage();
        } finally {
            $abierta = $db->inTransaction();
            if ($abierta) {
                $db->rollback();
            }
        }

        $this->assertSame('okogrp-lanza', $lanzada, 'la excepción no llegó a quien llama');
        $this->assertFalse($abierta, 'la transacción quedó abierta');
        $this->assertSame(['okogrprolc'], GruposDeUsuario::codigos($destino), 'la escritura no se deshizo');
    }

    /**
     * @description
     * **Un commit que falla sin lanzar no se informa como éxito**: las escrituras salen bien, pero `commit()`
     * devuelve `false`. `enTransaccion` tiene que devolver lo mismo que una escritura fallida, deshacer lo
     * escrito y no dejar la transacción abierta. `DataBase` es `final`, así que el fallo se simula con un
     * objeto que delega en la base real y sólo cambia `commit()`.
     */
    public function testUnCommitFallidoNoSeInformaComoExito(): void
    {
        [, $destino] = $this->parConGrupos([], ['okogrprolc']);
        $this->nuevoRol('okogrprola');
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        [$controlador] = $this->escribir($admin, []);
        $db = new DataBase();
        $sinCommit = new class($db) {
            private $db;

            public function __construct(DataBase $db)
            {
                $this->db = $db;
            }

            public function beginTransaction(): bool
            {
                return $this->db->beginTransaction();
            }

            public function commit(): bool
            {
                return false;
            }

            public function inTransaction(): bool
            {
                return $this->db->inTransaction();
            }

            public function rollback(): bool
            {
                return $this->db->rollback();
            }
        };
        $propiedad = new ReflectionProperty($controlador, 'dataBase');
        $propiedad->setAccessible(true);
        $propiedad->setValue($controlador, $sinCommit);
        $enTransaccion = new ReflectionMethod($controlador, 'enTransaccion');

        MiniLog::clear();
        try {
            $hecho = $enTransaccion->invoke($controlador, function () use ($destino): bool {
                return $destino->addRole('okogrprola');
            });
        } finally {
            $abierta = $db->inTransaction();
            if ($abierta) {
                $db->rollback();
            }
        }

        $this->assertFalse($hecho, 'un commit fallido se informó como éxito');
        $this->assertContains('okopermisos-grupos-sin-cambios', $this->mensajes());
        $this->assertFalse($abierta, 'la transacción quedó abierta');
        $this->assertSame(['okogrprolc'], GruposDeUsuario::codigos($destino), 'la escritura no se deshizo');
    }

    /**
     * @description
     * **Un token manipulado no escribe nada**: se cambia un carácter de la parte firmada de un token válido
     * y la petición se rechaza (`invalid-request`) sin tocar `users` ni `roles_users`. Control positivo: el
     * mismo token sin manipular, en la misma situación, sí escribe; así lo único que cambia es la firma.
     * Desde la 2026.7, el mínimo del plugin, la firma es la de `AppKey::sign`.
     */
    public function testUnTokenManipuladoNoEscribe(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola'], []);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        $token = $this->token($admin);
        [$firma, $azar] = explode('|', $token, 2);
        $ultimo = substr($firma, -1);
        $manipulado = substr($firma, 0, -1) . ('a' === $ultimo ? 'b' : 'a') . '|' . $azar;
        $this->assertNotSame($token, $manipulado);
        $post = ['action' => 'anadir', 'origen' => $origen->nick, 'destino' => $destino->nick, 'codrole' => 'okogrprola'];
        $antes = $this->huella();

        MiniLog::clear();
        $this->escribir($admin, ['multireqtoken' => $manipulado] + $post, false);
        $this->assertContains('invalid-request', $this->mensajes());
        $this->assertSame($antes, $this->huella(), 'el token manipulado escribió');

        $this->escribir($admin, ['multireqtoken' => $token] + $post, false);
        $this->assertSame(['okogrprola'], GruposDeUsuario::codigos($destino), 'control positivo: el token bueno escribe');
    }

    /**
     * @description
     * **Un token no vale dos veces**: la segunda petición con el mismo no escribe. Control positivo: la
     * primera sí.
     */
    public function testUnTokenReutilizadoNoEscribe(): void
    {
        [$origen, $destino] = $this->parConGrupos(['okogrprola', 'okogrprolb'], []);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        $token = $this->token($admin);

        $post = ['action' => 'anadir', 'origen' => $origen->nick, 'destino' => $destino->nick, 'multireqtoken' => $token];
        $this->escribir($admin, ['codrole' => 'okogrprola'] + $post, false);
        $this->assertSame(['okogrprola'], GruposDeUsuario::codigos($destino), 'control positivo: la primera escribe');

        MiniLog::clear();
        $this->escribir($admin, ['codrole' => 'okogrprolb'] + $post, false);
        $this->assertSame(['okogrprola'], GruposDeUsuario::codigos($destino), 'el token reutilizado escribió');
        $this->assertContains('duplicated-request', $this->mensajes());
    }

    /**
     * @description
     * **El usuario nuevo copia los siete campos y nada más**: ni `admin`, ni la contraseña, ni el email del
     * origen. Y queda con exactamente los grupos del origen, **sin** el grupo por defecto de Ajustes que el
     * core le pone al crearlo si el origen no lo tiene.
     */
    public function testUsuarioNuevoCopiaLoSuyoYNoElGrupoPorDefecto(): void
    {
        [$origen] = $this->parConGrupos(['okogrprola', 'okogrprolb'], []);
        $this->nuevoRol('okogrpdefecto');
        Tools::settingsSet('default', 'codrole', 'okogrpdefecto');
        $origen->level = 7;
        $origen->homepage = 'AdminPermisos';
        $origen->langcode = 'es_ES';
        $this->assertTrue($origen->save());
        $admin = $this->nuevoUsuario('okogrpadmin1', true);

        [, $respuesta] = $this->escribir($admin, ['action' => 'nuevo', 'origen' => $origen->nick, 'nick' => 'okogrpnuevo1',
            'email' => 'okogrpnuevo1@okopermisos.test', 'newPassword' => 'okopermisos-nuevo1', 'newPassword2' => 'okopermisos-nuevo1']);

        $nuevo = GruposDeUsuario::usuario('okogrpnuevo1');
        $this->assertNotNull($nuevo, 'no se creó el usuario');
        foreach (['level', 'idempresa', 'codalmacen', 'codserie', 'codagente', 'homepage', 'langcode'] as $campo) {
            $this->assertSame($origen->{$campo}, $nuevo->{$campo}, $campo);
        }
        $this->assertFalse((bool)$nuevo->admin);
        $this->assertSame('okogrpnuevo1@okopermisos.test', $nuevo->email);
        $this->assertNotSame($origen->password, $nuevo->password);
        $this->assertTrue(password_verify('okopermisos-nuevo1', $nuevo->password));
        $this->assertSame(['okogrprola', 'okogrprolb'], GruposDeUsuario::codigos($nuevo),
            'el nuevo tiene que quedar sin el grupo por defecto que el origen no tiene');
        $this->assertStringEndsWith('origen=okogrporigen1&destino=okogrpnuevo1&resultado=creado', $respuesta->headers->get('Refresh'));
    }

    /**
     * @description
     * **Con un origen sin grupos, el nuevo queda como lo deja el core**: con el grupo por defecto de Ajustes.
     */
    public function testUsuarioNuevoDeOrigenSinGruposQuedaComoElCore(): void
    {
        [$origen] = $this->parConGrupos([], []);
        $this->nuevoRol('okogrpdefecto');
        Tools::settingsSet('default', 'codrole', 'okogrpdefecto');
        $admin = $this->nuevoUsuario('okogrpadmin1', true);

        $this->escribir($admin, ['action' => 'nuevo', 'origen' => $origen->nick, 'nick' => 'okogrpnuevo1',
            'email' => 'okogrpnuevo1@okopermisos.test', 'newPassword' => 'okopermisos-nuevo1', 'newPassword2' => 'okopermisos-nuevo1']);

        $nuevo = GruposDeUsuario::usuario('okogrpnuevo1');
        $this->assertNotNull($nuevo, 'no se creó el usuario');
        $this->assertSame(['okogrpdefecto'], GruposDeUsuario::codigos($nuevo));
    }

    /**
     * @description
     * **Un usuario nuevo que el core no deja crear no se crea, y se dice por qué**: la contraseña débil la
     * rechaza `User::test()`, y la página del fallo se pinta con ese mensaje y vuelve sola a la pestaña. Un
     * nick que ya existe no se pisa: `save()` lo actualizaría.
     */
    public function testUsuarioNuevoQueElCoreRechazaNoSeCrea(): void
    {
        [$origen] = $this->parConGrupos(['okogrprola'], []);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        $otro = $this->nuevoUsuario('okogrpotro1', false);
        $antes = $this->huella();

        MiniLog::clear();
        [$controlador, $respuesta] = $this->escribir($admin, ['action' => 'nuevo', 'origen' => $origen->nick,
            'nick' => 'okogrpnuevo1', 'newPassword' => 'corta', 'newPassword2' => 'corta']);
        $this->assertContains('weak-password', $this->mensajes());
        $this->assertSame('5; AdminPermisos?activetab=CompararUsuarios&origen=okogrporigen1&destino=', $respuesta->headers->get('Refresh'));
        $this->assertSame('OkoPermisosEscribirGrupos.html.twig', $controlador->getTemplate(), 'el fallo se pinta');

        foreach ([[$otro->nick, 'okopermisos-pisa1'], ['okogrpnuevo2', '']] as [$nick, $contrasena]) {
            $this->escribir($admin, ['action' => 'nuevo', 'origen' => $origen->nick, 'nick' => $nick,
                'newPassword' => $contrasena, 'newPassword2' => $contrasena]);
        }
        $this->assertSame($antes, $this->huella(), 'se creó o se pisó un usuario');
    }

    /**
     * @description
     * **Sin la repetición de la contraseña no se intenta crear**: `User::test()` sólo valida la contraseña si
     * llegan las dos, así que con `newPassword2` vacía —un POST forzado, el modal la exige— el core dejaría la
     * contraseña nula y fallaría en el INSERT con un error de base de datos. Se avisa antes y no se escribe.
     */
    public function testUsuarioNuevoSinRepetirLaContrasenaNoSeIntenta(): void
    {
        [$origen] = $this->parConGrupos(['okogrprola'], []);
        $admin = $this->nuevoUsuario('okogrpadmin1', true);
        $antes = $this->huella();

        MiniLog::clear();
        $this->escribir($admin, ['action' => 'nuevo', 'origen' => $origen->nick, 'nick' => 'okogrpnuevo1',
            'email' => 'okogrpnuevo1@okopermisos.test', 'newPassword' => 'okopermisos-nuevo1', 'newPassword2' => '']);

        $this->assertContains('okopermisos-grupos-falta-contrasena', $this->mensajes());
        $errores = array_filter(MiniLog::read(), static fn (array $m): bool => in_array($m['level'], ['critical', 'error'], true));
        $this->assertSame([], array_values($errores), 'llegó a la base de datos');
        $this->assertSame($antes, $this->huella(), 'se escribió algo');
    }

    /** Un rol con acceso a una página, para que la petición de un no admin llegue más allá del kernel. */
    private function darAcceso(User $usuario, string $pagina): void
    {
        $rol = new Role();
        $codrole = 'okogrprolacc' . strtolower(substr(md5($pagina), 0, 6));
        if (false === $rol->loadFromCode($codrole)) {
            $rol = $this->nuevoRol($codrole);
        }
        $acceso = new RoleAccess();
        $acceso->codrole = $rol->codrole;
        $acceso->pagename = $pagina;
        $acceso->allowupdate = true;
        $acceso->allowdelete = true;
        $this->assertTrue($acceso->save(), 'no se pudo dar acceso a ' . $pagina);
        $this->assertTrue($usuario->addRole($rol->codrole));
        $this->assertTrue((new ControllerPermissions($usuario, $pagina))->allowAccess,
            'control positivo: el no admin tiene que poder entrar en ' . $pagina . ', o la guarda no se alcanza');
    }

    /**
     * Ejecuta `OkoPermisosEscribirGrupos` como el kernel: la petición en las superglobales antes de
     * construirlo, y un token emitido con el nick, como el que pinta la pestaña.
     *
     * La clave de la instalación se fija con `escritor()`: fuerte salvo que se pida derivada.
     *
     * @return array{0: OkoPermisosEscribirGrupos, 1: Response}
     */
    private function escribir(User $usuario, array $post, bool $conToken = true, bool $derivada = false): array
    {
        if ($conToken) {
            $post['multireqtoken'] = $this->token($usuario);
        } else {
            // la semilla es estática y cada `privateCore` le añade el nick: en una petición real empieza limpia
            (new MultiRequestProtection())->clearSeed();
        }

        $antes = [$_POST, $_GET, $_SERVER['REQUEST_METHOD'] ?? null];
        $_POST = $post;
        $_GET = [];
        $_SERVER['REQUEST_METHOD'] = 'POST';
        try {
            $controlador = $this->escritor($derivada);
            $respuesta = new Response();
            $controlador->privateCore($respuesta, $usuario, new ControllerPermissions($usuario, 'OkoPermisosEscribirGrupos'));
        } finally {
            $this->restaurar($antes);
        }

        return [$controlador, $respuesta];
    }

    /**
     * El escritor con la respuesta de `claveDerivada()` fijada. El config.php del entorno de test no define
     * `FS_APP_KEY`, así que la clave real es derivada, y el core sólo la lee de una constante, que no se puede
     * deshacer: sin esto, ningún test de escritura llegaría a escribir. Que el método real pregunte al core lo
     * prueban `testElEscritorPreguntaAlCoreSiLaClaveEsDerivada` y `testConFsAppKeyElEscritorNoLaDaPorDerivada`.
     */
    private function escritor(bool $derivada): OkoPermisosEscribirGrupos
    {
        // el constructor no se puede redefinir: tiene que seguir el de ControllerInterface
        $escritor = new class('OkoPermisosEscribirGrupos') extends OkoPermisosEscribirGrupos {
            /** @var bool */
            public $derivada = false;

            protected function claveDerivada(): bool
            {
                return $this->derivada;
            }
        };
        $escritor->derivada = $derivada;

        return $escritor;
    }

    /** `users` y `roles_users`: lo único que este plugin puede tocar. */
    private function huella(): array
    {
        $db = new DataBase();
        $huella = [];
        foreach (['users' => 'nick', 'roles_users' => 'id'] as $tabla => $orden) {
            $huella[$tabla] = array_map('json_encode', $db->select('SELECT * FROM ' . $tabla . ' ORDER BY ' . $orden));
        }

        return $huella;
    }

    /** @return string[] los mensajes registrados, sin traducir */
    private function mensajes(): array
    {
        return array_map(static fn (array $m): string => (string)($m['original'] ?? $m['message']), MiniLog::read());
    }

    private function nuevoRol(string $codrole): Role
    {
        $rol = new Role();
        $rol->codrole = $codrole;
        $rol->descripcion = 'Rol de prueba ' . $codrole;
        $this->assertTrue($rol->save(), 'no se pudo sembrar el rol ' . $codrole);
        return $rol;
    }

    /** Los nicks llevan un dígito: `setPassword()` lo exige y sin él el `save()` falla. */
    private function nuevoUsuario(string $nick, bool $admin): User
    {
        $usuario = new User();
        $usuario->nick = $nick;
        $usuario->email = $nick . '@okopermisos.test';
        $usuario->setPassword('okopermisos-' . $nick);
        $usuario->admin = $admin;
        $this->assertTrue($usuario->save(), 'no se pudo sembrar el usuario ' . $nick);
        return $usuario;
    }

    /**
     * Ejecuta el panel con la petición por GET, que es como viaja la comparación.
     */
    private function panel(User $usuario, array $get): AdminPermisos
    {
        $antes = [$_POST, $_GET, $_SERVER['REQUEST_METHOD'] ?? null];
        $_POST = [];
        $_GET = $get;
        $_SERVER['REQUEST_METHOD'] = 'GET';
        try {
            $controlador = new AdminPermisos('AdminPermisos');
            $respuesta = new Response();
            $controlador->privateCore($respuesta, $usuario, new ControllerPermissions($usuario, 'AdminPermisos'));
        } finally {
            $this->restaurar($antes);
        }

        return $controlador;
    }

    /**
     * Un origen y un destino no administradores, sin grupos de partida —se les quita el que ponga el core—,
     * con los grupos pedidos.
     *
     * @return User[] [origen, destino]
     */
    private function parConGrupos(array $deOrigen, array $deDestino): array
    {
        $usuarios = [];
        foreach (['okogrporigen1' => $deOrigen, 'okogrpdestino1' => $deDestino] as $nick => $grupos) {
            $usuario = $this->nuevoUsuario($nick, false);
            foreach (GruposDeUsuario::codigos($usuario) as $codrole) {
                $this->assertTrue($usuario->removeRole($codrole));
            }
            foreach ($grupos as $codrole) {
                $rol = new Role();
                if (false === $rol->loadFromCode($codrole)) {
                    $this->nuevoRol($codrole);
                }
                $this->assertTrue($usuario->addRole($codrole));
            }
            $usuarios[] = $usuario;
        }

        return $usuarios;
    }

    private function restaurar(array $antes): void
    {
        [$_POST, $_GET] = $antes;
        if (null === $antes[2]) {
            unset($_SERVER['REQUEST_METHOD']);
        } else {
            $_SERVER['REQUEST_METHOD'] = $antes[2];
        }
    }

    protected function setUp(): void
    {
        $this->grupoPorDefecto = Tools::settings('default', 'codrole');
    }

    protected function tearDown(): void
    {
        Tools::settingsSet('default', 'codrole', $this->grupoPorDefecto);

        $db = new DataBase();
        $db->connect();
        $db->exec('DELETE FROM roles_users WHERE nick LIKE \'okogrp%\' OR codrole LIKE \'okogrp%\';');
        $db->exec('DELETE FROM roles_access WHERE codrole LIKE \'okogrp%\';');
        $db->exec('DELETE FROM roles WHERE codrole LIKE \'okogrp%\';');
        $db->exec('DELETE FROM users WHERE nick LIKE \'okogrp%\';');

        $this->procesoAparte ? MiniLog::clear() : $this->logErrors();
    }

    /**
     * Un token con la semilla que tendrá la petición: `MultiRequestProtection` la guarda estática y
     * `privateCore` le AÑADE el nick, así que se vacía, se genera con el nick y se vuelve a vaciar.
     */
    private function token(User $usuario): string
    {
        $proteccion = new MultiRequestProtection();
        $proteccion->clearSeed();
        $proteccion->addSeed($usuario->nick);
        $token = $proteccion->newToken();
        $proteccion->clearSeed();

        return $token;
    }
}
