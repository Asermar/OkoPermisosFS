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

namespace FacturaScripts\Plugins\OkoPermisos;

use FacturaScripts\Core\Template\InitClass;

/**
 * **Este plugin no crea ni una tabla.** Lee `roles`, `roles_access`, `roles_users`, `users` y `pages`,
 * que son del core. Lo único que escribe son los grupos de un usuario (`roles_users`), con la API del core y
 * desde `OkoPermisosEscribirGrupos` (decisión 0008). De ahí que no haya `Table/` ni migraciones.
 */
class Init extends InitClass
{
    /** No hace nada: desde la 2.0 no hay aviso de la API retirada que registrar. */
    public function init(): void
    {
    }

    /** No hace nada: el plugin no crea tablas ni ajustes que retirar. */
    public function uninstall(): void
    {
    }

    /** No hace nada: el plugin no tiene migraciones. */
    public function update(): void
    {
    }
}
