<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Upgrade steps for enrol_mercadopagoar.
 *
 * @package   enrol_mercadopagoar
 * @copyright 2020 Jonathan López <jonathan.lopez.garcia@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the mercadopagoar enrolment plugin.
 *
 * @param int $oldversion The old version number of the plugin.
 * @return bool True if the upgrade was successful, false otherwise.
 */
function xmldb_enrol_mercadopagoar_upgrade($oldversion) {
    global $DB;

    if ($oldversion < 2026052901) {
        $DB->set_field('enrol', 'currency', 'ARS', ['enrol' => 'mercadopagoar', 'currency' => 'COP']);
        $DB->set_field_select(
            'config_plugins',
            'value',
            'ARS',
            "plugin IN ('mercadopagoar', 'enrol_mercadopagoar') AND name = 'currency' AND value = 'COP'"
        );
        upgrade_plugin_savepoint(true, 2026052901, 'enrol', 'mercadopagoar');
    }

    if ($oldversion < 2026052902) {
        $legacypaths = [
            '/var/www/vendor/autoload.php',
            'C:/xampp/vendor/autoload.php',
            'C:/wampp/vendor/autoload.php',
        ];
        $sdk = get_config('mercadopagoar', 'sdk');
        if ($sdk !== false && in_array($sdk, $legacypaths, true)) {
            set_config('sdk', '', 'mercadopagoar');
        }
        upgrade_plugin_savepoint(true, 2026052902, 'enrol', 'mercadopagoar');
    }

    if ($oldversion < 2026060100) {
        upgrade_plugin_savepoint(true, 2026060100, 'enrol', 'mercadopagoar');
    }

    if ($oldversion < 2026060101) {
        upgrade_plugin_savepoint(true, 2026060101, 'enrol', 'mercadopagoar');
    }

    if ($oldversion < 2026060102) {
        upgrade_plugin_savepoint(true, 2026060102, 'enrol', 'mercadopagoar');
    }

    if ($oldversion < 2026060103) {
        upgrade_plugin_savepoint(true, 2026060103, 'enrol', 'mercadopagoar');
    }

    if ($oldversion < 2026060104) {
        upgrade_plugin_savepoint(true, 2026060104, 'enrol', 'mercadopagoar');
    }

    if ($oldversion < 2026060105) {
        upgrade_plugin_savepoint(true, 2026060105, 'enrol', 'mercadopagoar');
    }

    return true;
}
