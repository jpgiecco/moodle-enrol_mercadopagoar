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
 * AJAX endpoint for Payment Brick (inline checkout, no new tab).
 *
 * @package   enrol_mercadopagoar
 * @copyright 2026 Salmon Group
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);

require('../../config.php');
require_once($CFG->dirroot . '/enrol/mercadopagoar/classes/local/sdk_helper.php');

require_login();

header('Content-Type: application/json; charset=utf-8');

global $USER;

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    throw new moodle_exception('invaliddata', 'error');
}

$sesskey = $body['sesskey'] ?? '';
if (empty($sesskey) || !confirm_sesskey($sesskey)) {
    throw new moodle_exception('invalidsesskey', 'error');
}

$sessiontoken = $body['sessiontoken'] ?? '';
$formdata = $body['formData'] ?? null;

if (
    empty($sessiontoken) || empty($_SESSION['mercadopagoar_token']) ||
        !hash_equals($_SESSION['mercadopagoar_token'], $sessiontoken)
) {
    throw new moodle_exception('invalidtoken', 'error');
}

$externalreference = $_SESSION['mercadopagoar_external_ref'] ?? '';
$preferenceid = $_SESSION['mercadopagoar_preference_id'] ?? '';
if (empty($externalreference)) {
    throw new moodle_exception('invaliddata', 'error');
}

$plugin = enrol_get_plugin('mercadopagoar');
$accesstoken = (string) $plugin->get_config('accesstoken');
$ipn = (string) $plugin->get_config('ipn');
$notificationurl = !empty($ipn) ? $ipn : (new moodle_url('/enrol/mercadopagoar/ipn.php'))->out(false);

try {
    \enrol_mercadopagoar\local\bootstrap_sdk();
    \enrol_mercadopagoar\local\validate_checkout_credentials($accesstoken, (string) $plugin->get_config('publickey'));
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
    die;
}

// Wallet / account money: redirect using the existing preference checkout URL.
if (empty($formdata['token'])) {
    \enrol_mercadopagoar\local\bootstrap_sdk();
    \MercadoPago\MercadoPagoConfig::setAccessToken($accesstoken);
    \MercadoPago\MercadoPagoConfig::setRuntimeEnviroment(\enrol_mercadopagoar\local\detect_runtime_env($accesstoken));
    $client = new \MercadoPago\Client\Preference\PreferenceClient();
    try {
        $preference = $client->get($preferenceid);
    } catch (Exception $e) {
        echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
        die;
    }
    $initpoint = $preference->init_point ?? '';
    if (\enrol_mercadopagoar\local\is_test_access_token($accesstoken) && !empty($preference->sandbox_init_point)) {
        $initpoint = $preference->sandbox_init_point;
    }
    echo json_encode(['ok' => true, 'redirect' => $initpoint]);
    die;
}

$description = $formdata['description'] ?? get_string('pluginname', 'enrol_mercadopagoar');
$idempotencykey = 'mpar-' . $USER->id . '-' . md5($externalreference . ($formdata['token'] ?? ''));

try {
    $payment = \enrol_mercadopagoar\local\create_payment_from_brick(
        $accesstoken,
        $formdata,
        $externalreference,
        $notificationurl,
        $description,
        $idempotencykey
    );
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
    die;
}

$status = $payment->status ?? 'rejected';
$payid = $payment->id ?? 0;

$redirectparams = [
    'token' => $sessiontoken,
    'payment_id' => $payid,
    'status' => $status,
    'external_reference' => $externalreference,
    'preference_id' => $preferenceid,
    'collection_status' => $status,
];

if ($status === 'approved') {
    $redirect = new moodle_url('/enrol/mercadopagoar/response.php', $redirectparams);
} else if ($status === 'pending' || $status === 'in_process') {
    $redirect = new moodle_url('/enrol/mercadopagoar/pending.php', $redirectparams);
} else {
    $redirect = new moodle_url('/enrol/mercadopagoar/failure.php', $redirectparams);
}

echo json_encode([
    'ok' => true,
    'status' => $status,
    'redirect' => $redirect->out(false),
]);
die;
