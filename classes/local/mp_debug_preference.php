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
 * CLI: prueba crear una Preference en Mercado Pago (sin pasar por el navegador).
 *
 * Uso:
 *   docker exec moodle-web php /var/www/public/enrol/mercadopagoar/classes/local/mp_debug_preference.php
 *
 * Salida: JSON con status, runtime env, request enviado y respuesta/error de MP.
 * Borrar este archivo en producción si no lo necesitás.
 *
 * @copyright 2026 Juan Pablo Giecco <jpgiecco@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
define('CLI_SCRIPT', true);
require('/var/www/config.php');
ini_set('display_errors', '1');
error_reporting(E_ALL);
require_once($CFG->dirroot . '/enrol/mercadopagoar/classes/local/sdk_helper.php');

$plugin = enrol_get_plugin('mercadopagoar');
$token = (string) $plugin->get_config('accesstoken');
$ipn = (string) $plugin->get_config('ipn');
$wwwroot = $CFG->wwwroot;

$out = [
    'time' => date('c'),
    'wwwroot' => $wwwroot,
    'token_prefix' => substr($token, 0, 12) . '...',
    'runtime' => null,
    'ipn' => $ipn,
];

if (empty($token)) {
    $out['error'] = 'accesstoken vacío en enrol_mercadopagoar';
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(1);
}

\enrol_mercadopagoar\local\bootstrap_sdk();
$runtime = \enrol_mercadopagoar\local\detect_runtime_env($token);
$out['runtime'] = $runtime;

$request = [
    'external_reference' => 'debug-' . time(),
    'notification_url' => $ipn ?: ($wwwroot . '/enrol/mercadopagoar/ipn.php'),
    'back_urls' => [
        'success' => $wwwroot . '/enrol/mercadopagoar/response.php',
        'failure' => $wwwroot . '/enrol/mercadopagoar/failure.php',
        'pending' => $wwwroot . '/enrol/mercadopagoar/pending.php',
    ],
    'payer' => [
        'name' => 'Test',
        'surname' => 'User',
        'email' => 'test_user_' . time() . '@testuser.com',
    ],
    'items' => [[
        'title' => 'Debug Membresia',
        'quantity' => 1,
        'unit_price' => 100.0,
        'currency_id' => 'ARS',
    ]],
];

if (strpos($request['back_urls']['success'], 'https://') === 0) {
    $request['auto_return'] = 'approved';
}
$out['request'] = $request;

try {
    $pref = \enrol_mercadopagoar\local\create_preference($token, $request);
    $out['ok'] = true;
    $out['preference_id'] = $pref->id ?? null;
    $out['init_point'] = $pref->init_point ?? null;
} catch (Throwable $e) {
    $out['ok'] = false;
    $out['error'] = $e->getMessage();
    echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(1);
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
exit(0);
