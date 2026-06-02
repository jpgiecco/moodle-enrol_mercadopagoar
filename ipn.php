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
 * Server-to-server endpoint to process Mercado Pago notifications.
 *
 * This complements the browser-based flow handled by response.php/update.php:
 * if a user closes the window before returning to Moodle, Mercado Pago can
 * still notify this endpoint so we verify the payment and enrol the user.
 *
 * URL example (to configure in plugin settings and Mercado Pago webhooks):
 *   https://yourmoodle.example.com/enrol/mercadopagoar/ipn.php
 *
 * @package   enrol_mercadopagoar
 * @copyright 2026
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('NO_DEBUG_DISPLAY', true);

// phpcs:ignore moodle.Files.RequireLogin.Missing
require('../../config.php');
require_once('lib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->libdir . '/filelib.php');

global $CFG, $DB;

// This endpoint must not require login – it is called by Mercado Pago's servers.

/** @var enrol_mercadopagoar_plugin $plugin */
$plugin = enrol_get_plugin('mercadopagoar');

if (!$plugin) {
    // If the plugin is disabled or missing, just return 503 so MP can retry or log appropriately.
    http_response_code(503);
    exit;
}

$accesstoken = $plugin->get_config('accesstoken');
$sdkpath     = $plugin->get_config('sdk');

if (empty($accesstoken)) {
    // Without an access token we cannot verify payments securely.
    http_response_code(503);
    exit;
}

require_once($CFG->dirroot . '/enrol/mercadopagoar/classes/local/sdk_helper.php');

// Extract payment id from webhook / notification payload.
// Supports webhook JSON and GET/POST fallback parameters.
$paymentid = null;

$rawbody = file_get_contents('php://input');
if (!empty($rawbody)) {
    $payload = json_decode($rawbody, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($payload)) {
        if (
            !empty($payload['type']) && $payload['type'] === 'payment' &&
            !empty($payload['data']['id'])
        ) {
            $paymentid = $payload['data']['id'];
        } else if (
            !empty($payload['id']) && !empty($payload['topic']) &&
            $payload['topic'] === 'payment'
        ) {
            // Old notification_url format.
            $paymentid = $payload['id'];
        }
    }
}

// Fallbacks from query string or form data, if provided.
if (empty($paymentid)) {
    if (!empty($_GET['id']) && (!empty($_GET['topic']) && $_GET['topic'] === 'payment')) {
        $paymentid = $_GET['id'];
    } else if (!empty($_POST['id']) && (!empty($_POST['topic']) && $_POST['topic'] === 'payment')) {
        $paymentid = $_POST['id'];
    }
}

if (empty($paymentid)) {
    // Nothing we can do; reply 200 so MP doesn't keep retrying forever.
    http_response_code(200);
    exit;
}

try {
    // Look up the payment in Mercado Pago using server-side credentials (SDK v3).
    $payment = \enrol_mercadopagoar\local\get_payment($accesstoken, (string)$paymentid, $sdkpath ?: null);
} catch (Exception $e) {
    // If MP is unreachable or returns an error, signal temporary failure.
    http_response_code(503);
    exit;
}

if (empty($payment) || empty($payment->status)) {
    http_response_code(200);
    exit;
}

// Only process approved payments. Pending / rejected / cancelled are ignored here.
if ($payment->status !== 'approved') {
    http_response_code(200);
    exit;
}

// External reference is created as "{$courseid}-{$userid}-{$instanceid}-{$contextid}".
$extref = isset($payment->external_reference) ? (string)$payment->external_reference : '';

if (empty($extref) || strpos($extref, '-') === false) {
    http_response_code(200);
    exit;
}

[$courseid, $userid, $instanceid, $contextid] = explode('-', $extref);
$courseid   = (int)$courseid;
$userid     = (int)$userid;
$instanceid = (int)$instanceid;
$contextid  = (int)$contextid;

if (!$courseid || !$userid || !$instanceid) {
    http_response_code(200);
    exit;
}

// Make sure the basic entities exist before trying to enrol.
if (
    !$DB->record_exists('user', ['id' => $userid, 'deleted' => 0]) ||
    !$DB->record_exists('course', ['id' => $courseid])
) {
    http_response_code(200);
    exit;
}

// Prevent duplicate processing of the same payment.
if ($DB->record_exists('enrol_mercadopagoar', ['payment_id' => $paymentid])) {
    http_response_code(200);
    exit;
}

// Store the payment in enrol_mercadopagoar table, mimicking response.php.
$record = new stdClass();
$preforderid = null;
if (!empty($payment->order) && is_object($payment->order) && !empty($payment->order->id)) {
    $preforderid = $payment->order->id;
}
$record->preference_id      = $preforderid;
$record->courseid           = $courseid;
$record->userid             = $userid;
$record->instanceid         = $instanceid;
$record->contextid          = $contextid;
$record->payment_id         = $paymentid;
$record->payment_status     = $payment->status;
$record->external_reference = $extref;
$record->timeupdated        = time();

$newid = $DB->insert_record('enrol_mercadopagoar', $record, true);

// Now perform the actual enrolment (similar to update.php).
$enrolinstance = $DB->get_record('enrol', [
    'id'    => $instanceid,
    'enrol' => 'mercadopagoar',
    'status' => ENROL_INSTANCE_ENABLED,
], '*', IGNORE_MISSING);

if ($enrolinstance) {
    $user   = $DB->get_record('user', ['id' => $userid, 'deleted' => 0], '*', MUST_EXIST);
    $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

    $context = context_course::instance($course->id, MUST_EXIST);

    if ($enrolinstance->enrolperiod) {
        $timestart = time();
        $timeend   = $timestart + $enrolinstance->enrolperiod;
    } else {
        $timestart = 0;
        $timeend   = 0;
    }

    $plugin->enrol_user($enrolinstance, $user->id, $enrolinstance->roleid, $timestart, $timeend);
}

// Always respond 200 OK so Mercado Pago does not keep retrying.
http_response_code(200);
echo 'OK';
