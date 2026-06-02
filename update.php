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

require("../../config.php");
require_once("lib.php");
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->libdir . '/filelib.php');

global $DB, $CFG;

require_login();

$id = required_param('id', PARAM_INT);
$token = optional_param('token', '', PARAM_TEXT);

if (empty($token) || $token !== $_SESSION['update_token']) {
    throw new moodle_exception('invalidkey', 'error');
}

unset($_SESSION['update_token']);

$enrolmpcpro = $DB->get_record(
    "enrol_mercadopagoar",
    [
    "id" => $id,
    ]
);

$data = new StdClass();
$data->userid = $enrolmpcpro->userid;
$data->courseid = $enrolmpcpro->courseid;
$data->instanceid = $enrolmpcpro->instanceid;
$data->payment_status = $enrolmpcpro->payment_status;

$user = $DB->get_record(
    "user",
    [
    "id" => $data->userid,
    ],
    "*",
    MUST_EXIST
);

$course = $DB->get_record(
    "course",
    [
    "id" => $data->courseid,
    ],
    "*",
    MUST_EXIST
);

$context = context_course::instance($course->id, MUST_EXIST);

$PAGE->set_context($context);

$pluginst = $DB->get_record(
    "enrol",
    [
    "id" => $data->instanceid,
    "enrol" => "mercadopagoar",
    "status" => 0,
    ],
    "*",
    MUST_EXIST
);

$plugin = enrol_get_plugin('mercadopagoar');

if ($pluginst->enrolperiod) {
    $timestart = time();
    $timeend = $timestart + $pluginst->enrolperiod;
} else {
    $timestart = 0;
    $timeend = 0;
}

// Enrol user.
$plugin->enrol_user($pluginst, $user->id, $pluginst->roleid, $timestart, $timeend);

// Pass $view=true to filter hidden caps if the user cannot see them.
if ($users = get_users_by_capability($context, 'moodle/course:update', 'u.*', 'u.id ASC', '', '', '', '', false, true)) {
    $users = sort_by_roleassignment_authority($users, $context);
    $teacher = array_shift($users);
} else {
    $teacher = false;
}

if (
    !$course = $DB->get_record(
        "course",
        [
        "id" => $data->courseid,
        ]
    )
) {
    redirect($CFG->wwwroot);
}
if (
    !$user = $DB->get_record(
        "user",
        [
        "id" => $data->userid,
        ]
    )
) {
    redirect($CFG->wwwroot);
}

if (!empty($SESSION->wantsurl)) {
    $destination = $SESSION->wantsurl;
    unset($SESSION->wantsurl);
} else {
    $destination = "$CFG->wwwroot/course/view.php?id=$course->id";
}

$fullname = format_string(
    $course->fullname,
    true,
    [
    'context' => $context,
    ]
);

// Categoría especial para membresías (cambiar si usás otro ID).
$membershipcategoryid = 2;

if (is_enrolled($context, $user, '', true)) {
    $redirecturl = new moodle_url(
        '/course/view.php',
        [
        'id' => $course->id,
        ]
    );

    // Si el curso pertenece a la categoría de membresías,
    // usar el mensaje motivador de membresía del plugin.
    if ((int)$course->category === $membershipcategoryid) {
        $message = get_string('paymentthanks', 'enrol_mercadopagoar', $fullname);
    } else {
        // Para cursos normales, usar el mensaje estándar de Moodle.
        $message = get_string('paymentthanks', '', $fullname);
    }

    redirect($redirecturl, $message);
} else {
    $PAGE->set_url($destination);
    echo $OUTPUT->header();
    $a = new stdClass();
    $a->teacher = get_string('defaultcourseteacher');
    $a->fullname = $fullname;
    notice(get_string('paymentsorry', '', $a), $destination);
}
