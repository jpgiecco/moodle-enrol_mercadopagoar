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
 * This page handles responses from MercadoPago for failed payments.
 *
 * @package   enrol_mercadopagoar
 * @copyright 2020 Jonathan López <jonathan.lopez.garcia@gmail.com>
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_login();

if (!isset($_SESSION['mercadopagoar_token'])) {
    $_SESSION['mercadopagoar_token'] = bin2hex(random_bytes(32));
}

global $DB, $USER, $CFG;

$accesstoken = $this->get_config('accesstoken');
$publickey = $this->get_config('publickey');
$sdk = $this->get_config('sdk');
$ipn = $this->get_config('ipn');

$_SESSION['timestamp'] = $timestamp = time();
$extra1 = $instance->courseid . '-' . $USER->id . '-' . $instance->id . '-' . $context->id;

require_once($CFG->dirroot . '/enrol/mercadopagoar/classes/local/sdk_helper.php');

try {
    \enrol_mercadopagoar\local\bootstrap_sdk(!empty($sdk) ? $sdk : null);
    \enrol_mercadopagoar\local\validate_checkout_credentials($accesstoken, $publickey);
} catch (\Exception $e) {
    if ($e instanceof moodle_exception) {
        throw $e;
    }
    throw new moodle_exception('sdkerr', 'enrol_mercadopagoar', '', null, $e->getMessage());
}

if ($instance->currency !== 'ARS') {
    throw new moodle_exception('unsupportedcurrency', 'enrol_mercadopagoar', '', $instance->currency);
}

$tax = isset($instance->customint1) ? (float) $instance->customint1 : 0;
$unitprice = \enrol_mercadopagoar\local\normalise_unit_price((float) $cost + $tax);

$token = $_SESSION['mercadopagoar_token'];
$backurls = [
    'success' => (new moodle_url('/enrol/mercadopagoar/response.php', ['token' => $token]))->out(false),
    'failure' => (new moodle_url('/enrol/mercadopagoar/failure.php', ['token' => $token]))->out(false),
    'pending' => (new moodle_url('/enrol/mercadopagoar/pending.php', ['token' => $token]))->out(false),
];
$notificationurl = !empty($ipn) ? $ipn : (new moodle_url('/enrol/mercadopagoar/ipn.php'))->out(false);

$preferencerequest = \enrol_mercadopagoar\local\build_preference_request(
    $USER,
    $extra1,
    $coursefullname,
    $unitprice,
    $backurls,
    $notificationurl
);

$preference = \enrol_mercadopagoar\local\create_preference($accesstoken, $preferencerequest);
$preferenceid = $preference->id;
$istest = \enrol_mercadopagoar\local\is_test_access_token($accesstoken);
$locale = 'es-AR';

$_SESSION['mercadopagoar_external_ref'] = $extra1;
$_SESSION['mercadopagoar_preference_id'] = $preferenceid;

// phpcs:disable moodle.Commenting.MissingDocblock
?>

<link rel="stylesheet" href="<?php echo $CFG->wwwroot; ?>/enrol/mercadopagoar/styles.css?v=2026060105">

<div class="mercadopagoar-enrolment-wrapper">
    <div class="mercadopagoar-enrolment-container">
        <div class="mercadopagoar-header">
            <h2 class="mercadopagoar-title"><?php echo format_string($instancename); ?></h2>
        </div>

        <div class="mercadopagoar-cost-section">
            <div class="mercadopagoar-cost-badge">
                <span class="mercadopagoar-cost-value"><?php echo $instance->currency . ' ' . $localisedcost; ?></span>
            </div>
            <?php if ((float)$instance->cost >= 50000) : ?>
                <p style="color:#27ae60;font-weight:600;margin-top:4px;margin-bottom:0;">
                    Hasta 3 cuotas sin interés
                </p>
            <?php endif; ?>
        </div>

        <div class="mercadopagoar-logo-section">
            <img alt="mercadopagoar"
                src="<?php echo $CFG->wwwroot; ?>/enrol/mercadopagoar/pix/pagos_procesados_por_mercadopago.gif"
                class="mercadopagoar-logo" />
        </div>

        <?php if ($istest) : ?>
        <p class="mercadopagoar-test-hint alert alert-info">
            <?php echo get_string('testmodehint', 'enrol_mercadopagoar'); ?>
        </p>
        <?php endif; ?>

        <div class="mercadopagoar-payment-container">
            <script src="https://sdk.mercadopago.com/js/v2"></script>
            <div id="walletBrick_container" class="cho-container"></div>
        </div>
    </div>
</div>

<script>
(function() {
    const mp = new MercadoPago(<?php echo json_encode($publickey); ?>, {
        locale: <?php echo json_encode($locale); ?>
    });
    const preferenceId = <?php echo json_encode($preferenceid); ?>;

    mp.bricks().create('wallet', 'walletBrick_container', {
        initialization: {
            preferenceId: preferenceId,
            redirectMode: 'blank',
        },
        customization: {
            theme: 'default',
            customStyle: {
                valueProp: 'security',
                valuePropColor: 'white',
                borderRadius: '10px',
                buttonHeight: '52px',
                verticalPadding: '12px',
                horizontalPadding: '16px',
            },
        },
    });
})();
</script>
<?php
// phpcs:enable moodle.Commenting.MissingDocblock