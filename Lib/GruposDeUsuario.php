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

namespace FacturaScripts\Plugins\OkoPermisos\Lib;

use FacturaScripts\Dinamic\Model\User;

/**
 * **Los grupos de dos usuarios, comparados, y si se pueden copiar de uno a otro.** Sólo lee.
 *
 * Lo usan las dos caras de la misma función: la pestaña «Comparar usuarios» de `AdminPermisos`, que pinta
 * la diferencia y decide si enseña los botones, y `OkoPermisosEscribirGrupos`, que es lo único del plugin
 * que escribe. Las guardas viven aquí para que las dos digan lo mismo, pero **la que cuenta es la del
 * controlador que escribe**: la pestaña sólo la consulta para no ofrecer un botón que se negaría.
 *
 * Los grupos se leen con `User::getRoles()` del core, no con SQL: es la misma API con la que se escriben.
 */
class GruposDeUsuario
{
    /**
     * Los códigos de los grupos de un usuario, ordenados.
     *
     * @return string[]
     */
    public static function codigos(User $usuario): array
    {
        $codigos = [];
        foreach ($usuario->getRoles() as $rol) {
            if (null !== $rol) {
                $codigos[] = (string)$rol->codrole;
            }
        }
        sort($codigos, SORT_STRING);

        return array_values(array_unique($codigos));
    }

    /**
     * Lo que le falta al destino respecto al origen y lo que le sobra, por código de grupo y en orden.
     *
     * @return array{origen: string[], destino: string[], faltan: string[], sobran: string[]}
     */
    public static function diferencia(User $origen, User $destino): array
    {
        $deOrigen = self::codigos($origen);
        $deDestino = self::codigos($destino);

        return [
            'origen' => $deOrigen,
            'destino' => $deDestino,
            'faltan' => array_values(array_diff($deOrigen, $deDestino)),
            'sobran' => array_values(array_diff($deDestino, $deOrigen)),
        ];
    }

    /**
     * Por qué no se pueden copiar los grupos de `$origen` a `$destino`, o cadena vacía si se puede.
     *
     * Devuelve la clave de traducción del motivo. El orden importa sólo para el mensaje: la primera que no
     * se cumple es la que se dice.
     *
     * - Ninguno de los dos puede faltar, ni ser el mismo.
     * - **Nunca sobre uno mismo**: el motivo de la decisión 0001 —una pantalla que escribe permisos puede
     *   dejar a su dueño fuera— se sostiene aquí. Va antes que la de administradores para que el mensaje
     *   diga eso: quien llega hasta aquí es administrador, así que su propio usuario también caería en la
     *   siguiente.
     * - Ni el origen ni el destino pueden ser administradores: el flag no viene de grupos, y un admin no
     *   se clona.
     * - Sólo un administrador ejecuta.
     */
    public static function impedimento(?User $origen, ?User $destino, User $quien): string
    {
        if (null === $origen || null === $destino) {
            return 'okopermisos-grupos-no-existe';
        }
        if ($origen->nick === $destino->nick) {
            return 'okopermisos-grupos-mismo-usuario';
        }
        if ($destino->nick === $quien->nick) {
            return 'okopermisos-grupos-uno-mismo';
        }
        if ($origen->admin || $destino->admin) {
            return 'okopermisos-grupos-admin';
        }

        return self::impedimentoDeQuien($quien);
    }

    /** Sólo un administrador escribe grupos, como en `EditUser` del core. */
    public static function impedimentoDeQuien(User $quien): string
    {
        return $quien->admin ? '' : 'okopermisos-grupos-solo-admin';
    }

    /**
     * Para el usuario nuevo a partir de otro: sólo cuenta el origen, que tiene que existir y no ser
     * administrador. El destino aún no existe.
     */
    public static function impedimentoParaNuevo(?User $origen, User $quien): string
    {
        if (null === $origen) {
            return 'okopermisos-grupos-no-existe';
        }
        if ($origen->admin) {
            return 'okopermisos-grupos-admin';
        }

        return self::impedimentoDeQuien($quien);
    }

    /** El usuario de ese nick, o `null` si no existe o el nick está vacío. */
    public static function usuario(string $nick): ?User
    {
        if ('' === $nick) {
            return null;
        }

        $usuario = new User();
        return $usuario->loadFromCode($nick) ? $usuario : null;
    }
}
