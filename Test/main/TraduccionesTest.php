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

use PHPUnit\Framework\TestCase;

/**
 * **El plugin no pisa traducciones del core.** Las traducciones de todos los plugins se juntan con las del
 * core, así que una clave que el plugin define y el core también cambia el texto en TODA la aplicación:
 * hasta la 1.08 el plugin definía `roles` («Roles») y el «Grupos» del core se leía «Roles» en todas partes.
 */
final class TraduccionesTest extends TestCase
{
    /**
     * Sin el prefijo y a propósito: es el código de menú de los permisos especiales (`PermisoEspecial::MENU`,
     * en `pages.menu`), que se traduce por su valor. No es del core; si el core la añade, el test cae.
     */
    private const EXCEPCIONES = ['permisos-especiales'];

    /**
     * @description
     * **Ninguna clave sin el prefijo `okopermisos` existe en el core**, salvo la excepción declarada, que
     * tampoco puede existir allí. Control positivo: la misma comprobación detecta `roles` si se vuelve a
     * poner.
     */
    public function testNingunaClaveDelPluginPisaUnaDelCore(): void
    {
        $core = $this->leer(FS_FOLDER . '/Core/Translation/es_ES.json');
        $plugin = $this->leer(FS_FOLDER . '/Plugins/OkoPermisos/Translation/es_ES.json');

        $this->assertArrayHasKey('roles', $core, 'control positivo: el core tiene «roles»');
        $this->assertContains('roles', $this->pisadas($plugin + ['roles' => 'Roles'], $core),
            'control positivo: si el plugin vuelve a definir «roles», se detecta');

        $this->assertSame([], $this->pisadas($plugin, $core), 'claves del plugin que pisan una del core');
        foreach (self::EXCEPCIONES as $clave) {
            $this->assertArrayNotHasKey($clave, $core,
                'el core ya define «' . $clave . '»: la excepción pisa una traducción del core y hay que revisarla');
        }
    }

    /** Las claves del plugin sin el prefijo, fuera de las excepciones, que también están en el core. */
    private function pisadas(array $plugin, array $core): array
    {
        $pisadas = [];
        foreach (array_keys($plugin) as $clave) {
            if (str_starts_with($clave, 'okopermisos') || in_array($clave, self::EXCEPCIONES, true)) {
                continue;
            }
            if (array_key_exists($clave, $core)) {
                $pisadas[] = $clave;
            }
        }

        return $pisadas;
    }

    private function leer(string $fichero): array
    {
        $this->assertFileExists($fichero);
        $datos = json_decode((string)file_get_contents($fichero), true);
        $this->assertIsArray($datos, 'no es JSON: ' . $fichero);
        return $datos;
    }
}
