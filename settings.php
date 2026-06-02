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

if ($ADMIN->fulltree) {
    // Settings.
    $settings->add(
        new admin_setting_heading(
            'enrol_mercadopagoar_settings',
            '',
            get_string('pluginname_desc', 'enrol_mercadopagoar')
        )
    );

    $settings->add(
        new admin_setting_configtext(
            'enrol_mercadopagoar/accesstoken',
            get_string('accesstoken', 'enrol_mercadopagoar'),
            get_string('deskaccesstoken', 'enrol_mercadopagoar'),
            '',
            PARAM_RAW
        )
    );

    $settings->add(
        new admin_setting_configtext(
            'enrol_mercadopagoar/publickey',
            get_string('publickey', 'enrol_mercadopagoar'),
            get_string('deskpublickey', 'enrol_mercadopagoar'),
            '',
            PARAM_RAW
        )
    );

    $settings->add(
        new admin_setting_configtext(
            'enrol_mercadopagoar/sdk',
            get_string('sdk', 'enrol_mercadopagoar'),
            get_string('sdkdescription', 'enrol_mercadopagoar'),
            '',
            PARAM_RAW
        )
    );

    $settings->add(
        new admin_setting_configtext(
            'enrol_mercadopagoar/ipn',
            get_string('ipn', 'enrol_mercadopagoar'),
            get_string('ipn', 'enrol_mercadopagoar'),
            '',
            PARAM_RAW
        )
    );

    $options = [
        ENROL_EXT_REMOVED_KEEP => get_string('extremovedkeep', 'enrol'),
        ENROL_EXT_REMOVED_SUSPENDNOROLES => get_string(
            'extremovedsuspendnoroles',
            'enrol'
        ),
        ENROL_EXT_REMOVED_UNENROL => get_string('extremovedunenrol', 'enrol'),
    ];

    $settings->add(
        new admin_setting_configselect(
            'enrol_mercadopagoar/expiredaction',
            get_string('expiredaction', 'enrol_mercadopagoar'),
            get_string('expiredaction_help', 'enrol_mercadopagoar'),
            ENROL_EXT_REMOVED_SUSPENDNOROLES,
            $options
        )
    );

    $settings->add(
        new admin_setting_heading(
            'enrol_mercadopagoar_defaults',
            get_string('enrolinstancedefaults', 'admin'),
            get_string('enrolinstancedefaults_desc', 'admin')
        )
    );

    $enableoptions = [
        ENROL_INSTANCE_ENABLED => get_string('yes'),
        ENROL_INSTANCE_DISABLED => get_string('no'),
    ];

    $settings->add(
        new admin_setting_configselect(
            'enrol_mercadopagoar/status',
            get_string('status', 'enrol_mercadopagoar'),
            get_string('status_desc', 'enrol_mercadopagoar'),
            ENROL_INSTANCE_DISABLED,
            $enableoptions,
        )
    );

    $settings->add(
        new admin_setting_configtext(
            'enrol_mercadopagoar/cost',
            get_string('cost', 'enrol_mercadopagoar'),
            '',
            0,
            PARAM_FLOAT,
            4,
        )
    );

    $settings->add(
        new admin_setting_configtext(
            'enrol_mercadopagoar/tax',
            get_string('tax', 'enrol_mercadopagoar'),
            '',
            0,
            PARAM_FLOAT,
            4,
        )
    );

    $currencies = enrol_get_plugin('mercadopagoar')->get_currencies();
    $settings->add(
        new admin_setting_configselect(
            'enrol_mercadopagoar/currency',
            get_string('currency', 'enrol_mercadopagoar'),
            '',
            'ARS',
            $currencies
        )
    );
    if (!during_initial_install()) {
        $defoptions = get_default_enrol_roles(context_system::instance());
        $student = get_archetype_roles('student');
        $student = reset($student);
        $settings->add(
            new admin_setting_configselect(
                'enrol_mercadopagoar/roleid',
                get_string('defaultrole', 'enrol_mercadopagoar'),
                get_string('defaultrole_desc', 'enrol_mercadopagoar'),
                $student->id,
                $defoptions,
            )
        );
    }

    $settings->add(
        new admin_setting_configduration(
            'enrol_mercadopagoar/enrolperiod',
            get_string('enrolperiod', 'enrol_mercadopagoar'),
            get_string('enrolperiod_desc', 'enrol_mercadopagoar'),
            0
        )
    );
}
