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

namespace FacturaScripts\Plugins\OkoPermisos\Controller;

use FacturaScripts\Core\AppKey;
use FacturaScripts\Core\Base\Controller;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\User;
use FacturaScripts\Plugins\OkoPermisos\Lib\GruposDeUsuario;
use Throwable;

/**
 * **Lo único de OkoPermisos que escribe**: los grupos de un usuario no administrador (decisión 0008).
 *
 * Recibe por POST una acción de la pestaña «Comparar usuarios» de `AdminPermisos`, la ejecuta y vuelve allí
 * con el mismo origen y destino. No sale en el menú.
 *
 * - **Clonar**: el destino queda con exactamente los grupos del origen.
 * - **Completar**: añade al destino los grupos del origen que le faltan; no quita nada.
 * - **Añadir**: un grupo del origen que le falta al destino.
 * - **Usuario nuevo a partir de otro**: lo crea con el `save()` del core y le deja los grupos del origen.
 *
 * ## Las guardas, todas aquí y antes de cualquier escritura
 *
 * Primero, que la instalación tenga `FS_APP_KEY` en `config.php` (`claveDerivada()`): sin ella el token se
 * podría falsificar desde otra web, así que no se escribe nada, ni siquiera se valida el token. Después, el
 * token (el core no lo valida solo para acciones propias), que quien pide sea administrador, y las de
 * `GruposDeUsuario::impedimento()`: origen y destino existen y son distintos, el destino no es uno mismo y
 * ninguno es administrador. La pestaña consulta las mismas para no enseñar botones que se negarían, pero
 * la que cuenta es ésta.
 *
 * Hereda de `Core\Base\Controller` y no de `Template\Controller`: éste valida el token sin el nick en la
 * semilla, y el de la pestaña se emite con él (`Base\Controller::privateCore`), así que no valdría.
 *
 * ## La vuelta
 *
 * El core no conserva los mensajes tras una redirección. Si sale bien, se vuelve al instante con
 * `?resultado=<código>` de una lista cerrada (`AdminPermisos::RESULTADOS`), como el `save-ok` de
 * `PanelController`. Si falla, se pinta esta página con los mensajes —también los del core: contraseña
 * débil, nick no válido…— y se vuelve sola a la pestaña, como `SendMail`.
 */
class OkoPermisosEscribirGrupos extends Controller
{
    /** Segundos que se queda la página de un fallo antes de volver a la pestaña. */
    public const ESPERA = 5;

    /** @var string la URL de la pestaña «Comparar usuarios» a la que se vuelve, con origen y destino */
    public string $volver = '';

    /**
     * Fuera del menú, en el de administración.
     *
     * @return array<string, mixed>
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'admin';
        $data['title'] = 'okopermisos-grupos-escribir';
        $data['icon'] = 'fa-solid fa-user-pen';
        $data['showonmenu'] = false;
        return $data;
    }

    /**
     * Ejecuta la acción y vuelve. Si sale bien, redirige al instante con su resultado; si no, pinta los
     * mensajes y vuelve sola.
     */
    public function privateCore(&$response, $user, $permissions)
    {
        parent::privateCore($response, $user, $permissions);

        $origen = (string)$this->request->input('origen', '');
        $destino = (string)$this->request->input('destino', '');
        $this->volver = 'AdminPermisos?activetab=CompararUsuarios&origen=' . rawurlencode($origen)
            . '&destino=' . rawurlencode($destino);

        $resultado = $this->ejecutar((string)$this->request->input('action', ''), $origen, $destino);
        if ('' === $resultado) {
            $this->redirect($this->volver, self::ESPERA);
            return;
        }

        $this->redirect($this->volver . '&resultado=' . $resultado);
    }

    /**
     * Añade y quita grupos del usuario, con la API del core. Si una escritura falla devuelve `false` al
     * momento: deshacer lo anterior es cosa de la transacción que la envuelve.
     *
     * @param string[] $anadir
     * @param string[] $quitar
     */
    protected function aplicar(User $usuario, array $anadir, array $quitar): bool
    {
        foreach ($anadir as $codrole) {
            if (false === $usuario->addRole($codrole)) {
                return false;
            }
        }
        foreach ($quitar as $codrole) {
            if (false === $usuario->removeRole($codrole)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Si la clave de la instalación es derivada: falta `FS_APP_KEY` en `config.php` y `AppKey` la saca de
     * `FS_FOLDER` y los datos de conexión, que se pueden adivinar. Entonces el token anti-CSRF firmado con
     * ella no protege nada y este controlador no escribe.
     *
     * Es un método aparte sólo para que los tests puedan fijar la respuesta: el core sólo lee la clave de una
     * constante, que no se puede deshacer en el mismo proceso.
     */
    protected function claveDerivada(): bool
    {
        return AppKey::isDerived();
    }

    /**
     * Copia grupos de `$origen` a `$destino`: clonar (añade y quita), completar (sólo añade) o añadir uno.
     *
     * @return string el código del resultado, o vacío si no se hizo
     */
    protected function copiar(string $accion, string $nickOrigen, string $nickDestino): string
    {
        $origen = GruposDeUsuario::usuario($nickOrigen);
        $destino = GruposDeUsuario::usuario($nickDestino);
        $impedimento = GruposDeUsuario::impedimento($origen, $destino, $this->user);
        if ('' !== $impedimento) {
            Tools::log()->warning($impedimento);
            return '';
        }

        $diferencia = GruposDeUsuario::diferencia($origen, $destino);
        switch ($accion) {
            case 'clonar':
                $anadir = $diferencia['faltan'];
                $quitar = $diferencia['sobran'];
                $resultado = 'clonado';
                break;

            case 'completar':
                $anadir = $diferencia['faltan'];
                $quitar = [];
                $resultado = 'completado';
                break;

            default:
                // añadir: sólo un grupo que el origen tenga y al destino le falte
                $codrole = (string)$this->request->input('codrole', '');
                if (false === in_array($codrole, $diferencia['faltan'], true)) {
                    Tools::log()->warning('okopermisos-grupos-no-falta', ['%codrole%' => $codrole]);
                    return '';
                }
                $anadir = [$codrole];
                $quitar = [];
                $resultado = 'anadido';
                break;
        }

        return $this->enTransaccion(fn (): bool => $this->aplicar($destino, $anadir, $quitar)) ? $resultado : '';
    }

    /**
     * Las guardas comunes —token y administrador— y la acción.
     *
     * @return string el código del resultado, o vacío si no se hizo
     */
    protected function ejecutar(string $accion, string $origen, string $destino): string
    {
        // sin FS_APP_KEY el token se firma con una clave derivada y adivinable: no hay defensa contra CSRF
        if ($this->claveDerivada()) {
            Tools::log()->warning('okopermisos-grupos-sin-clave');
            return '';
        }

        if (false === $this->validateFormToken()) {
            return '';
        }

        $impedimento = GruposDeUsuario::impedimentoDeQuien($this->user);
        if ('' !== $impedimento) {
            Tools::log()->warning($impedimento);
            return '';
        }

        switch ($accion) {
            case 'anadir':
            case 'clonar':
            case 'completar':
                return $this->copiar($accion, $origen, $destino);

            case 'nuevo':
                return $this->nuevo($origen);

            default:
                Tools::log()->warning('okopermisos-grupos-accion-desconocida');
                return '';
        }
    }

    /**
     * Ejecuta las escrituras en una transacción: o quedan todas, o ninguna. Si lanzan, se deshace y se
     * relanza: la transacción no se queda abierta para lo que venga después en la petición. Un `commit()`
     * que falla sin lanzar cuenta como una escritura fallida: no se informa de éxito.
     *
     * @param callable(): bool $escrituras
     */
    protected function enTransaccion(callable $escrituras): bool
    {
        $this->dataBase->beginTransaction();
        try {
            if ($escrituras() && $this->dataBase->commit()) {
                return true;
            }
        } catch (Throwable $excepcion) {
            $this->dataBase->rollback();
            throw $excepcion;
        }

        // una escritura negada, o un commit fallido: en MySQL éste deja la conexión dentro de la transacción
        if ($this->dataBase->inTransaction()) {
            $this->dataBase->rollback();
        }
        Tools::log()->warning('okopermisos-grupos-sin-cambios');
        return false;
    }

    /**
     * Crea un usuario a partir de otro: nick, email y contraseña del formulario, y del origen lo que
     * describe cómo trabaja. Nunca la contraseña, el 2FA, la `logkey`, la sesión ni el flag `admin`.
     *
     * Se crea con el `save()` del core, que valida nick, email y contraseña y le pone el grupo por defecto
     * de Ajustes. Después, si el origen tiene grupos, el nuevo queda con **exactamente** los suyos —también
     * quitando ese grupo por defecto si el origen no lo tiene—; si no tiene ninguno, se deja lo del core.
     *
     * @return string `creado`, o vacío si no se hizo
     */
    protected function nuevo(string $nickOrigen): string
    {
        $origen = GruposDeUsuario::usuario($nickOrigen);
        $impedimento = GruposDeUsuario::impedimentoParaNuevo($origen, $this->user);
        if ('' !== $impedimento) {
            Tools::log()->warning($impedimento);
            return '';
        }

        // `save()` de un nick que ya existe lo ACTUALIZARÍA: se pisaría ese usuario
        $nick = trim((string)$this->request->input('nick', ''));
        if (null !== GruposDeUsuario::usuario($nick)) {
            Tools::log()->warning('duplicate-record');
            return '';
        }

        // `User::test()` sólo valida la contraseña si llegan las DOS: con una vacía se salta la validación, la
        // contraseña queda nula y el core no se queja hasta el INSERT, con un error de base de datos
        $contrasena = (string)$this->request->input('newPassword', '');
        $repetida = (string)$this->request->input('newPassword2', '');
        if ('' === $contrasena || '' === $repetida) {
            Tools::log()->warning('okopermisos-grupos-falta-contrasena');
            return '';
        }

        $nuevo = new User();
        $nuevo->nick = $nick;
        $nuevo->email = (string)$this->request->input('email', '');
        $nuevo->newPassword = $contrasena;
        $nuevo->newPassword2 = $repetida;
        $nuevo->admin = false;
        foreach (['level', 'idempresa', 'codalmacen', 'codserie', 'codagente', 'homepage', 'langcode'] as $campo) {
            $nuevo->{$campo} = $origen->{$campo};
        }

        $grupos = GruposDeUsuario::codigos($origen);
        $hecho = $this->enTransaccion(function () use ($nuevo, $origen, $grupos): bool {
            if (false === $nuevo->save()) {
                return false;
            }
            if (empty($grupos)) {
                return true;
            }

            $diferencia = GruposDeUsuario::diferencia($origen, $nuevo);
            return $this->aplicar($nuevo, $diferencia['faltan'], $diferencia['sobran']);
        });
        if (false === $hecho) {
            return '';
        }

        $this->volver = 'AdminPermisos?activetab=CompararUsuarios&origen=' . rawurlencode($nickOrigen)
            . '&destino=' . rawurlencode($nuevo->nick);
        return 'creado';
    }
}
