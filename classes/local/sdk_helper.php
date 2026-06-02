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
 * Mercado Pago SDK bootstrap and helpers for enrol_mercadopagoar (dx-php v3).
 *
 * @package   enrol_mercadopagoar
 * @copyright 2026 Salmon Group
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace enrol_mercadopagoar\local;

/**
 * Default autoload path bundled with this plugin.
 */
function plugin_autoload_path(): string {
    global $CFG;
    return $CFG->dirroot . '/enrol/mercadopagoar/vendor/autoload.php';
}

/**
 * Load mercadopago/dx-php autoloader.
 *
 * @param string|null $custompath Optional path from plugin setting enrol_mercadopagoar/sdk.
 * @throws \Exception When SDK cannot be loaded.
 */
function bootstrap_sdk(?string $custompath = null): void {
    global $CFG;

    if (class_exists('\\MercadoPago\\MercadoPagoConfig')) {
        return;
    }

    $candidates = [];
    if (!empty($custompath) && file_exists($custompath)) {
        $candidates[] = $custompath;
    }
    $candidates[] = plugin_autoload_path();
    $candidates[] = $CFG->dirroot . '/vendor/autoload.php';

    foreach ($candidates as $path) {
        if (file_exists($path)) {
            require_once($path);
            if (class_exists('\\MercadoPago\\MercadoPagoConfig')) {
                return;
            }
        }
    }

    throw new \Exception('Mercado Pago SDK (dx-php v3) not found. Run composer install in enrol/mercadopagoar.');
}

/**
 * Pick SERVER vs LOCAL runtime from access token prefix (TEST- = sandbox).
 */
function detect_runtime_env(string $accesstoken): string {
    if (is_test_access_token($accesstoken)) {
        return \MercadoPago\MercadoPagoConfig::LOCAL;
    }
    return \MercadoPago\MercadoPagoConfig::SERVER;
}

/**
 * Whether the access token is for Mercado Pago sandbox (TEST-).
 */
function is_test_access_token(string $accesstoken): bool {
    return stripos(trim($accesstoken), 'TEST-') === 0;
}

/**
 * Ensure public key and access token belong to the same environment.
 *
 * @throws \moodle_exception
 */
function validate_checkout_credentials(string $accesstoken, string $publickey): void {
    if (trim($accesstoken) === '') {
        throw new \moodle_exception('missingaccesstoken', 'enrol_mercadopagoar');
    }
    if (trim($publickey) === '') {
        throw new \moodle_exception('missingpublickey', 'enrol_mercadopagoar');
    }
    $testtoken = is_test_access_token($accesstoken);
    $testpublic = stripos(trim($publickey), 'TEST-') === 0;
    if ($testtoken !== $testpublic) {
        throw new \moodle_exception('credentialmismatch', 'enrol_mercadopagoar');
    }
}

/**
 * Round amount for Mercado Pago (ARS, two decimals).
 */
function normalise_unit_price(float $amount): float {
    return round(max(0.01, $amount), 2);
}

/**
 * Build Checkout Pro preference payload.
 *
 * @param stdClass $user Moodle user paying.
 * @param string $externalreference External reference for IPN/return.
 * @param string $coursename Item title.
 * @param float $unitprice Amount in ARS.
 * @param array $backurls success, failure, pending URLs.
 * @param string $notificationurl Webhook URL.
 * @return array Preference request for SDK v3.
 */
function build_preference_request(
    \stdClass $user,
    string $externalreference,
    string $coursename,
    float $unitprice,
    array $backurls,
    string $notificationurl
): array {
    $itemtitle = \core_text::strlen($coursename) > 200 ? \core_text::substr($coursename, 0, 200) : $coursename;

    $request = [
        'external_reference' => $externalreference,
        'notification_url' => $notificationurl,
        'expires' => true,
        'expiration_date_from' => date('c'),
        'expiration_date_to' => date('c', strtotime('+3 days')),
        'back_urls' => $backurls,
        'payer' => [
            'name' => $user->firstname,
            'surname' => $user->lastname,
            'email' => $user->email,
        ],
        'items' => [[
            'id' => 'moodle-course',
            'title' => $itemtitle,
            'description' => $itemtitle,
            'quantity' => 1,
            'unit_price' => normalise_unit_price($unitprice),
            'currency_id' => 'ARS',
        ]],
    ];

    if (strpos($backurls['success'], 'https://') === 0) {
        $request['auto_return'] = 'approved';
    }

    return $request;
}

/**
 * Turn MPApiException into a readable message for Moodle debug.
 */
function format_mp_api_exception(\Throwable $e): string {
    if ($e instanceof \MercadoPago\Exceptions\MPApiException && $e->getApiResponse()) {
        $status = $e->getApiResponse()->getStatusCode();
        $content = $e->getApiResponse()->getContent();
        if (is_array($content)) {
            $content = json_encode($content, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }
        return "Mercado Pago API error HTTP {$status}: {$content}";
    }
    return $e->getMessage();
}

/**
 * Create a Checkout Pro preference (SDK v3).
 *
 * @param string $accesstoken Access token.
 * @param array $request Preference payload.
 * @return \MercadoPago\Resources\Preference
 */
function create_preference(string $accesstoken, array $request) {
    bootstrap_sdk();
    \MercadoPago\MercadoPagoConfig::setAccessToken($accesstoken);
    \MercadoPago\MercadoPagoConfig::setRuntimeEnviroment(detect_runtime_env($accesstoken));
    $client = new \MercadoPago\Client\Preference\PreferenceClient();
    try {
        return $client->create($request);
    } catch (\MercadoPago\Exceptions\MPApiException $e) {
        throw new \Exception(format_mp_api_exception($e));
    }
}

/**
 * Create a payment from Payment Brick formData (cards and similar).
 *
 * @param string $accesstoken
 * @param array $formdata Payload from Payment Brick onSubmit.
 * @param string $externalreference
 * @param string $notificationurl
 * @param string $description
 * @param string $idempotencykey
 * @return \MercadoPago\Resources\Payment
 */
function create_payment_from_brick(
    string $accesstoken,
    array $formdata,
    string $externalreference,
    string $notificationurl,
    string $description,
    string $idempotencykey
) {
    bootstrap_sdk();
    \MercadoPago\MercadoPagoConfig::setAccessToken($accesstoken);
    \MercadoPago\MercadoPagoConfig::setRuntimeEnviroment(detect_runtime_env($accesstoken));

    $request = [
        'transaction_amount' => (float) ($formdata['transaction_amount'] ?? 0),
        'token' => $formdata['token'] ?? '',
        'description' => $description,
        'installments' => (int) ($formdata['installments'] ?? 1),
        'payment_method_id' => $formdata['payment_method_id'] ?? '',
        'external_reference' => $externalreference,
        'notification_url' => $notificationurl,
        'payer' => [
            'email' => $formdata['payer']['email'] ?? '',
        ],
    ];

    if (!empty($formdata['issuer_id'])) {
        $request['issuer_id'] = $formdata['issuer_id'];
    }
    if (!empty($formdata['payer']['identification']['type']) && !empty($formdata['payer']['identification']['number'])) {
        $request['payer']['identification'] = [
            'type' => $formdata['payer']['identification']['type'],
            'number' => $formdata['payer']['identification']['number'],
        ];
    }

    $options = new \MercadoPago\Client\Common\RequestOptions();
    $options->setCustomHeaders(['X-Idempotency-Key: ' . $idempotencykey]);

    $client = new \MercadoPago\Client\Payment\PaymentClient();
    try {
        return $client->create($request, $options);
    } catch (\MercadoPago\Exceptions\MPApiException $e) {
        throw new \Exception(format_mp_api_exception($e));
    }
}

/**
 * Fetch a payment by id (SDK v3).
 *
 * @param string $accesstoken Access token.
 * @param string $paymentid Payment id.
 * @param string|null $custompath Optional custom autoload path.
 * @return \MercadoPago\Resources\Payment
 */
function get_payment(string $accesstoken, string $paymentid, ?string $custompath = null) {
    bootstrap_sdk($custompath);
    \MercadoPago\MercadoPagoConfig::setAccessToken($accesstoken);
    \MercadoPago\MercadoPagoConfig::setRuntimeEnviroment(detect_runtime_env($accesstoken));
    $client = new \MercadoPago\Client\Payment\PaymentClient();
    try {
        return $client->get($paymentid);
    } catch (\MercadoPago\Exceptions\MPApiException $e) {
        throw new \Exception(format_mp_api_exception($e));
    }
}
