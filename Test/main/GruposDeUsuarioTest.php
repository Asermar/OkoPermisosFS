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

use FacturaScripts\Core\Base\ControllerPermissions;
use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Response;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Controller\AdminPermisos;
use FacturaScripts\Dinamic\Model\Role;
use FacturaScripts\Dinamic\Model\RoleAccess;
use FacturaScripts\Dinamic\Model\User;
use FacturaScripts\Plugins\OkoPermisos\Lib\GruposDeUsuario;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;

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

        $panel = $this->panel($admin, ['activetab' => 'CompararUsuarios', 'origen' => $admin->nick, 'destino' => $destino->nick]);
        $this->assertSame('okopermisos-grupos-admin', $panel->impedimento);

        $panel = $this->panel($admin, ['activetab' => 'CompararUsuarios', 'origen' => 'okogrpnoexiste9', 'destino' => $destino->nick]);
        $this->assertSame('', $panel->origenElegido);
        $this->assertSame([], $panel->comparacion);
        $this->assertSame('okopermisos-grupos-no-existe', $panel->impedimento);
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

        $this->logErrors();
    }

}
